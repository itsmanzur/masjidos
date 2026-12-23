<?php
/**
 * Site data records edited from inside the block editor.
 *
 * @package MasjidOS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Exposes Iqamah, Jumuah, and lists such as notices, events and khutbahs as
 * single records so the block editor can load, edit, and save them next to the
 * page being edited.
 */
final class ITMMS_Editor_Data {

	/** @var array<int,string> */
	private const PRAYER_KEYS = [ 'fajr', 'dhuhr', 'asr', 'maghrib', 'isha' ];

	private const LIST_LIMIT = 50;

	/** Capabilities that allow editing prayer information (any one is enough). */
	private const PRAYER_CAPABILITIES = [ 'manage_options', 'itmms_manage_settings', 'itmms_manage_prayers' ];

	/**
	 * Lists that can be edited, by record id. ITMMS_Editor_Lists explains the callbacks.
	 *
	 * @return array<string,array<string,callable>>
	 */
	private static function lists(): array {
		$lists = array_merge(
			[
				'announcements' => self::repository( ITMMS_Announcements::class, 'all', 'itmms_manage_announcements' ),
				'events'        => self::repository( ITMMS_Events::class, 'stored', 'itmms_manage_events' ),
			],
			ITMMS_Editor_Lists::all()
		);

		/**
		 * Filter the lists of site data that can be edited in the block editor.
		 *
		 * @param array<string,array<string,callable>> $lists Lists by record id.
		 */
		return (array) apply_filters( 'masjidos_editor_data_lists', $lists );
	}

	/**
	 * Notices and events share the same repository methods.
	 *
	 * @return array<string,callable>
	 */
	private static function repository( string $repository, string $load, string $capability ): array {
		return [
			'can'      => static function () use ( $capability ): bool {
				// phpcs:ignore WordPress.WP.Capabilities.Undetermined -- One of the fixed names in lists().
				return current_user_can( 'manage_options' ) || current_user_can( $capability );
			},
			'items'    => static function () use ( $repository, $load ): array {
				return $repository::$load( self::LIST_LIMIT );
			},
			'validate' => static function ( int $id, array $change ) use ( $repository ) {
				return $id ? $repository::validate_update( $id, $change ) : $repository::validate( $change );
			},
			'save'     => static function ( int $id, array $change ) use ( $repository ) {
				return $id ? $repository::update( $id, $change ) : $repository::create( $change );
			},
			'exists'   => static function ( int $id ) use ( $repository ): bool {
				return (bool) $repository::find( $id );
			},
			'delete'   => [ $repository, 'delete' ],
		];
	}

	/**
	 * Whether the current user may edit a record.
	 */
	public static function can_edit( string $id ): bool {
		if ( 'iqamah' === $id || 'jumuah' === $id ) {
			foreach ( self::PRAYER_CAPABILITIES as $capability ) {
				// phpcs:ignore WordPress.WP.Capabilities.Undetermined -- Capability names come from the fixed list above.
				if ( current_user_can( $capability ) ) {
					return true;
				}
			}
			return false;
		}

		$list = self::lists()[ $id ] ?? null;
		return $list && call_user_func( $list['can'] );
	}

	/**
	 * Edit permission for every record, for the editor script.
	 *
	 * @return array<string,bool>
	 */
	public static function permissions(): array {
		$permissions = [];
		foreach ( array_merge( [ 'iqamah', 'jumuah' ], array_keys( self::lists() ) ) as $id ) {
			$permissions[ $id ] = self::can_edit( $id );
		}

		return $permissions;
	}

	/**
	 * Load one record.
	 *
	 * @return array<string,mixed>
	 */
	public static function get( string $id ): array {
		switch ( $id ) {
			case 'iqamah':
				$data = self::iqamah_record();
				break;
			case 'jumuah':
				$data = [ 'jumuah' => self::jumuah_fields( ITMMS_Settings::get_all()['jumuah'] ) ];
				break;
			default:
				$list = self::lists()[ $id ];
				$data = [ 'items' => call_user_func( $list['items'] ) ];
				if ( isset( $list['extra'] ) ) {
					$data += call_user_func( $list['extra'] );
				}
		}

		if ( isset( $data['items'] ) ) {
			// Edits are sent as a list of changed items, so an unsaved record always has an empty list here.
			$data['changes'] = [];
		}

		return array_merge(
			[
				'id'       => $id,
				'revision' => md5( (string) wp_json_encode( $data ) ),
			],
			$data
		);
	}

	/**
	 * Save edits to one record.
	 *
	 * @param array<string,mixed> $input Edited fields only.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function save( string $id, array $input ) {
		if ( 'iqamah' === $id || 'jumuah' === $id ) {
			$result = 'iqamah' === $id ? self::save_iqamah( $input ) : self::save_jumuah( $input );
		} else {
			$result = self::save_list( $id, $input );
		}

		return is_wp_error( $result ) ? $result : self::get( $id );
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function iqamah_record(): array {
		$settings = ITMMS_Settings::get_all();
		$rules = ITMMS_Iqamah_Rules::normalized( $settings );
		$prayers = [];
		foreach ( self::PRAYER_KEYS as $key ) {
			$prayers[ $key ] = array_merge(
				$rules[ $key ],
				[ 'time' => (string) ( $settings['iqamah_times'][ $key ] ?? '' ) ]
			);
		}

		$today = ITMMS_Prayer_Times::today();
		$azan = [];
		foreach ( (array) ( $today['prayers'] ?? [] ) as $prayer ) {
			$key = (string) ( $prayer['key'] ?? '' );
			if ( in_array( $key, self::PRAYER_KEYS, true ) ) {
				$azan[ $key ] = (string) ( $prayer['time'] ?? '' );
			}
		}

		return [
			'prayers'          => $prayers,
			'azan'             => $azan,
			'timetable_iqamah' => self::timetable_iqamah_today( (string) $settings['timezone'] ),
		];
	}

	/**
	 * Prayers whose Iqamah comes from the imported timetable today.
	 *
	 * @return string[]
	 */
	private static function timetable_iqamah_today( string $timezone ): array {
		try {
			$date = new DateTimeImmutable( 'now', new DateTimeZone( $timezone ) );
		} catch ( Exception $e ) {
			$date = current_datetime();
		}

		$row = ITMMS_Prayer_Timetable::for_date( $date->format( 'Y-m-d' ) );
		$iqamah = is_array( $row ) && is_array( $row['iqamah'] ?? null ) ? $row['iqamah'] : [];

		return array_values(
			array_filter(
				self::PRAYER_KEYS,
				static function ( string $key ) use ( $iqamah ): bool {
					return '' !== ITMMS_Prayer_Timetable::parse_time( (string) ( $iqamah[ $key ] ?? '' ) );
				}
			)
		);
	}

	/**
	 * @param array<string,mixed> $input Raw input.
	 * @return true|WP_Error
	 */
	private static function save_iqamah( array $input ) {
		if ( ! isset( $input['prayers'] ) ) {
			return true;
		}
		if ( ! is_array( $input['prayers'] ) ) {
			return self::invalid_data();
		}

		$settings = ITMMS_Settings::get_all();
		$times = (array) $settings['iqamah_times'];
		$rules = (array) $settings['iqamah_rules'];
		foreach ( self::PRAYER_KEYS as $key ) {
			$row = $input['prayers'][ $key ] ?? null;
			if ( ! is_array( $row ) ) {
				continue;
			}
			$times[ $key ] = is_scalar( $row['time'] ?? '' ) ? (string) ( $row['time'] ?? '' ) : '';
			$rules[ $key ] = [
				'mode'    => is_scalar( $row['mode'] ?? '' ) ? (string) ( $row['mode'] ?? 'fixed' ) : 'fixed',
				'minutes' => is_scalar( $row['minutes'] ?? 0 ) ? (int) ( $row['minutes'] ?? 0 ) : 0,
				'round'   => is_scalar( $row['round'] ?? 0 ) ? (int) ( $row['round'] ?? 0 ) : 0,
			];
		}

		self::update_settings(
			[
				'iqamah_times' => $times,
				'iqamah_rules' => $rules,
			]
		);

		return true;
	}

	/**
	 * @param array<string,mixed> $jumuah Stored Jumuah settings.
	 * @return array<string,mixed>
	 */
	private static function jumuah_fields( array $jumuah ): array {
		return [
			'topic'    => (string) ( $jumuah['topic'] ?? '' ),
			'language' => (string) ( $jumuah['language'] ?? '' ),
			'khatib'   => (array) ( $jumuah['khatib'] ?? [] ),
			'sessions' => array_values( (array) ( $jumuah['sessions'] ?? [] ) ),
			'notice'   => (string) ( $jumuah['notice'] ?? '' ),
		];
	}

	/**
	 * @param array<string,mixed> $input Raw input.
	 * @return true|WP_Error
	 */
	private static function save_jumuah( array $input ) {
		if ( ! isset( $input['jumuah'] ) ) {
			return true;
		}
		if ( ! is_array( $input['jumuah'] ) ) {
			return self::invalid_data();
		}

		$jumuah = (array) ITMMS_Settings::get_all()['jumuah'];
		foreach ( [ 'topic', 'language', 'notice' ] as $field ) {
			if ( isset( $input['jumuah'][ $field ] ) && is_scalar( $input['jumuah'][ $field ] ) ) {
				$jumuah[ $field ] = (string) $input['jumuah'][ $field ];
			}
		}
		if ( isset( $input['jumuah']['khatib'] ) && is_array( $input['jumuah']['khatib'] ) ) {
			$jumuah['khatib'] = array_merge(
				(array) $jumuah['khatib'],
				array_filter( $input['jumuah']['khatib'], 'is_scalar' )
			);
		}
		if ( ! empty( $input['jumuah']['sessions'] ) && is_array( $input['jumuah']['sessions'] ) ) {
			$sessions = [];
			foreach ( $input['jumuah']['sessions'] as $session ) {
				$sessions[] = is_array( $session ) ? array_filter( $session, 'is_scalar' ) : [];
			}
			$jumuah['sessions'] = $sessions;
			// The first session is mirrored to the top level, as the settings screen does.
			$jumuah['khutbah_time'] = (string) ( $sessions[0]['khutbah_time'] ?? '' );
			$jumuah['jamaat_time'] = (string) ( $sessions[0]['jamaat_time'] ?? '' );
		}

		self::update_settings( [ 'jumuah' => $jumuah ] );

		return true;
	}

	/**
	 * Same side effects as saving these fields on the settings screen.
	 *
	 * @param array<string,mixed> $values Settings to change.
	 */
	private static function update_settings( array $values ): void {
		update_option( 'itmms_onboarding_iqamah_done', 1, false );
		ITMMS_Settings::update( $values );
		ITMMS_Prayer_Times::flush_cache();
	}

	/**
	 * Apply only the items the editor says were changed, so items
	 * added elsewhere in the meantime are never touched.
	 *
	 * @param array<string,mixed> $input Raw input.
	 * @return true|WP_Error
	 */
	private static function save_list( string $id, array $input ) {
		if ( ! isset( $input['changes'] ) ) {
			return true;
		}
		if ( ! is_array( $input['changes'] ) || count( $input['changes'] ) > 2 * self::LIST_LIMIT ) {
			return self::invalid_data();
		}

		$list = self::lists()[ $id ];
		$changes = [];
		foreach ( $input['changes'] as $change ) {
			if ( ! is_array( $change ) ) {
				return self::invalid_data();
			}
			$change = array_filter( $change, 'is_scalar' );
			$item_id = $change['id'] ?? 0;
			$item_id = is_numeric( $item_id ) ? absint( $item_id ) : 0;
			$deleted = ! empty( $change['deleted'] );
			if ( $deleted && ( ! $item_id || ! call_user_func( $list['exists'], $item_id ) ) ) {
				continue;
			}
			// Check everything before writing anything, so a failed save can be retried without duplicates.
			if ( $deleted ) {
				$valid = isset( $list['can_delete'] ) ? call_user_func( $list['can_delete'], $item_id ) : true;
			} else {
				$valid = call_user_func( $list['validate'], $item_id, $change );
			}
			if ( is_wp_error( $valid ) ) {
				return $valid;
			}
			$changes[] = [ $item_id, $deleted, $change ];
		}

		foreach ( $changes as [ $item_id, $deleted, $change ] ) {
			if ( $deleted ) {
				$result = call_user_func( $list['delete'], $item_id )
					? true
					: new WP_Error( 'itmms_editor_delete', __( 'An item could not be deleted. Reload the editor and try again.', 'masjidos' ), [ 'status' => 500 ] );
			} else {
				$result = call_user_func( $list['save'], $item_id, $change );
			}
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}

		return true;
	}

	private static function invalid_data(): WP_Error {
		return new WP_Error( 'itmms_editor_invalid', __( 'The submitted data is not valid.', 'masjidos' ), [ 'status' => 400 ] );
	}
}
