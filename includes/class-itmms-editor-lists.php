<?php
/**
 * Khutbahs, khatib schedule, duas and articles edited from the block editor.
 *
 * @package MasjidOS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lists of site data for ITMMS_Editor_Data. Every list is an array of callbacks:
 *
 * - can():bool                                   Whether the user may edit the list.
 * - items():array                                Items as flat arrays of scalars with an integer `id`.
 * - validate( int $id, array $change )           True or WP_Error, before anything is written. 0 is a new item.
 * - save( int $id, array $change )               Saved item or WP_Error.
 * - exists( int $id ):bool                       Whether the item is still there.
 * - can_delete( int $id )                        Optional. True or WP_Error, before anything is written.
 * - delete( int $id ):bool                       Delete one item.
 * - extra():array                                Optional. More fields for the record, such as choices.
 */
final class ITMMS_Editor_Lists {

	private const LIMIT = 50;

	/** Dua fields and the post meta that stores them. */
	private const DUA_META = [
		'title_bn'   => '_itmms_dua_title_bn',
		'title_ar'   => '_itmms_dua_title_ar',
		'arabic'     => '_itmms_dua_arabic',
		'latin'      => '_itmms_dua_latin',
		'meaning_en' => '_itmms_dua_meaning_en',
		'meaning_bn' => '_itmms_dua_meaning_bn',
		'meaning_ar' => '_itmms_dua_meaning_ar',
		'source'     => '_itmms_dua_source',
		'repeat'     => '_itmms_dua_repeat',
		'audio_url'  => '_itmms_dua_audio_url',
	];

	/** Article fields and the post meta that stores them. */
	private const ARTICLE_META = [
		'language' => ITMMS_Education::META_LANGUAGE,
		'author'   => ITMMS_Education::META_AUTHOR,
		'takeaway' => ITMMS_Education::META_TAKEAWAY,
		'external' => ITMMS_Education::META_EXTERNAL,
		'audio'    => ITMMS_Education::META_AUDIO,
	];

	/**
	 * @return array<string,array<string,callable>>
	 */
	public static function all(): array {
		$khutbah = static function (): bool {
			return current_user_can( 'manage_options' ) || current_user_can( 'itmms_manage_khutbah' );
		};
		$posts   = static function (): bool {
			return current_user_can( 'publish_posts' );
		};

		return [
			'khutbahs'         => [
				'can'      => $khutbah,
				'items'    => [ __CLASS__, 'khutbahs' ],
				'validate' => [ __CLASS__, 'validate_khutbah' ],
				'save'     => [ __CLASS__, 'save_khutbah' ],
				'exists'   => static function ( int $id ): bool {
					return null !== ITMMS_Khutbah::find( $id );
				},
				'delete'   => [ ITMMS_Khutbah::class, 'delete' ],
			],
			'khutbah_schedule' => [
				'can'      => $khutbah,
				'items'    => [ __CLASS__, 'schedule' ],
				'validate' => [ __CLASS__, 'validate_schedule' ],
				'save'     => [ __CLASS__, 'save_schedule' ],
				'exists'   => static function ( int $id ): bool {
					return null !== ITMMS_Minbar::schedule_find( $id );
				},
				'delete'   => [ ITMMS_Minbar::class, 'schedule_delete' ],
				'extra'    => [ __CLASS__, 'khatibs' ],
			],
			'duas'             => [
				'can'        => $posts,
				'items'      => [ __CLASS__, 'duas' ],
				'validate'   => static function ( int $id, array $change ) {
					return self::validate_post( ITMMS_Duas_Library::POST_TYPE, $id, $change );
				},
				'save'       => [ __CLASS__, 'save_dua' ],
				'exists'     => static function ( int $id ): bool {
					return self::is_post( ITMMS_Duas_Library::POST_TYPE, $id );
				},
				'can_delete' => [ __CLASS__, 'can_delete_post' ],
				'delete'     => [ __CLASS__, 'trash_post' ],
			],
			'articles'         => [
				'can'        => $posts,
				'items'      => [ __CLASS__, 'articles' ],
				'validate'   => [ __CLASS__, 'validate_article' ],
				'save'       => [ __CLASS__, 'save_article' ],
				'exists'     => static function ( int $id ): bool {
					return self::is_post( ITMMS_Education::POST_TYPE, $id );
				},
				'can_delete' => [ __CLASS__, 'can_delete_post' ],
				'delete'     => [ __CLASS__, 'trash_post' ],
			],
		];
	}

	/* Khutbah archive */

	/**
	 * @return array<int,array<string,mixed>>
	 */
	public static function khutbahs(): array {
		return array_map(
			static function ( array $khutbah ): array {
				return [
					'id'               => $khutbah['id'],
					'topic'            => $khutbah['topic'],
					'khatib'           => $khutbah['khatib'],
					'date'             => $khutbah['date'],
					'category'         => $khutbah['category'],
					'language'         => $khutbah['language'],
					'summary'          => $khutbah['summary'],
					'duration_minutes' => (int) $khutbah['duration_minutes'],
					'audio_url'        => $khutbah['audio_url'],
					'doc_url'          => $khutbah['doc_url'],
					'is_public'        => $khutbah['is_public'],
				];
			},
			ITMMS_Khutbah::all( self::LIMIT )
		);
	}

	/**
	 * @param array<string,mixed> $change Raw values.
	 * @return true|WP_Error
	 */
	public static function validate_khutbah( int $id, array $change ) {
		if ( $id && ! ITMMS_Khutbah::find( $id ) ) {
			return self::missing();
		}
		return ITMMS_Khutbah::validate( wp_slash( $change ) );
	}

	/**
	 * References, tags and the outline are not part of the change, so they stay as they are.
	 *
	 * @param array<string,mixed> $change Raw values.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function save_khutbah( int $id, array $change ) {
		return $id ? ITMMS_Khutbah::update( $id, wp_slash( $change ) ) : ITMMS_Khutbah::create( wp_slash( $change ) );
	}

	/* Khatib schedule */

	/**
	 * @return array<int,array<string,mixed>>
	 */
	public static function schedule(): array {
		return array_map(
			static function ( array $entry ): array {
				return [
					'id'             => (int) $entry['id'],
					'scheduled_date' => (string) $entry['scheduled_date'],
					'khatib_id'      => (int) $entry['khatib_id'],
					'topic'          => (string) $entry['topic'],
					'status'         => (string) $entry['status'],
				];
			},
			ITMMS_Minbar::schedule_all( self::LIMIT )
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	public static function khatibs(): array {
		$khatibs = [];
		foreach ( ITMMS_Minbar::profiles_all() as $profile ) {
			$khatibs[] = [
				'id'   => (int) $profile['id'],
				'name' => (string) $profile['name'],
			];
		}
		return [ 'khatibs' => $khatibs ];
	}

	/**
	 * @param array<string,mixed> $change Raw values.
	 * @return true|WP_Error
	 */
	public static function validate_schedule( int $id, array $change ) {
		if ( $id && ! ITMMS_Minbar::schedule_find( $id ) ) {
			return self::missing();
		}

		$khatib = absint( $change['khatib_id'] ?? 0 );
		if ( $khatib ? ! ITMMS_Minbar::profile_find( $khatib ) : '' === sanitize_text_field( (string) ( $change['new_khatib'] ?? '' ) ) ) {
			return new WP_Error( 'itmms_schedule_khatib', __( 'Valid khatib is required.', 'masjidos' ), [ 'status' => 400 ] );
		}

		$value = substr( (string) ( $change['scheduled_date'] ?? '' ), 0, 10 );
		$date  = DateTimeImmutable::createFromFormat( 'Y-m-d', $value );
		if ( ! $date || $date->format( 'Y-m-d' ) !== $value ) {
			return new WP_Error( 'itmms_schedule_date', __( 'Valid schedule date is required.', 'masjidos' ), [ 'status' => 400 ] );
		}
		return true;
	}

	/**
	 * @param array<string,mixed> $change Raw values.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function save_schedule( int $id, array $change ) {
		if ( ! absint( $change['khatib_id'] ?? 0 ) ) {
			$name = sanitize_text_field( (string) ( $change['new_khatib'] ?? '' ) );
			foreach ( ITMMS_Minbar::profiles_all() as $profile ) {
				if ( $name === $profile['name'] ) {
					$change['khatib_id'] = (int) $profile['id'];
				}
			}
			if ( empty( $change['khatib_id'] ) ) {
				$profile = ITMMS_Minbar::profile_create(
					wp_slash(
						[
							'name'      => $name,
							'is_active' => 1,
						]
					)
				);
				if ( is_wp_error( $profile ) ) {
					return $profile;
				}
				$change['khatib_id'] = (int) ( $profile['id'] ?? 0 );
			}
		}

		if ( ! $id ) {
			return ITMMS_Minbar::schedule_create( wp_slash( $change ) );
		}

		// Notes and the type of the entry are only edited in Minbar.
		$stored = (array) ITMMS_Minbar::schedule_find( $id );
		return ITMMS_Minbar::schedule_update( $id, wp_slash( array_merge( $stored, $change ) ) );
	}

	/* Duas */

	/**
	 * @return array<int,array<string,mixed>>
	 */
	public static function duas(): array {
		$items = [];
		foreach ( self::posts( ITMMS_Duas_Library::POST_TYPE, 'menu_order title', 'ASC' ) as $post ) {
			$item = [
				'id'           => $post->ID,
				'title'        => $post->post_title,
				'is_published' => 'publish' === $post->post_status,
				'categories'   => implode( ', ', self::term_names( $post->ID, ITMMS_Duas_Library::TAXONOMY ) ),
			];
			foreach ( self::DUA_META as $field => $key ) {
				$item[ $field ] = (string) get_post_meta( $post->ID, $key, true );
			}
			$item['repeat'] = max( 1, (int) $item['repeat'] );
			$items[]        = $item;
		}
		return $items;
	}

	/**
	 * @param array<string,mixed> $change Raw values.
	 * @return true|WP_Error
	 */
	public static function save_dua( int $id, array $change ) {
		$post_id = self::save_post( ITMMS_Duas_Library::POST_TYPE, $id, $change );
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		foreach ( self::DUA_META as $field => $key ) {
			if ( ! isset( $change[ $field ] ) ) {
				continue;
			}
			$value = (string) $change[ $field ];
			if ( 'audio_url' === $field ) {
				$value = esc_url_raw( $value );
			} elseif ( 'repeat' === $field ) {
				$value = (string) max( 1, min( 1000, absint( $value ) ) );
			} else {
				$value = in_array( $field, [ 'title_bn', 'title_ar', 'source' ], true ) ? sanitize_text_field( $value ) : sanitize_textarea_field( $value );
			}
			update_post_meta( $post_id, $key, wp_slash( $value ) );
		}

		if ( isset( $change['categories'] ) ) {
			$names = array_filter( array_map( 'sanitize_text_field', preg_split( '/[,،]/u', (string) $change['categories'] ) ?: [] ) );
			if ( ! current_user_can( get_taxonomy( ITMMS_Duas_Library::TAXONOMY )->cap->edit_terms ) ) {
				// Without the right to add categories, only existing ones can be chosen.
				$names = array_filter(
					$names,
					static function ( string $name ): bool {
						return (bool) term_exists( $name, ITMMS_Duas_Library::TAXONOMY );
					}
				);
			}
			wp_set_object_terms( $post_id, array_values( $names ), ITMMS_Duas_Library::TAXONOMY );
		}

		// The post was saved before its fields, so the list is cached without them.
		ITMMS_Duas_Library::get_instance()->clear_items_cache();
		return true;
	}

	/* Articles */

	/**
	 * @return array<int,array<string,mixed>>
	 */
	public static function articles(): array {
		$items = [];
		foreach ( self::posts( ITMMS_Education::POST_TYPE, 'date', 'DESC' ) as $post ) {
			$image = (int) get_post_thumbnail_id( $post );
			$terms = get_the_terms( $post, ITMMS_Education::TAXONOMY );
			$item  = [
				'id'           => $post->ID,
				'title'        => $post->post_title,
				'excerpt'      => $post->post_excerpt,
				'is_published' => 'publish' === $post->post_status,
				'category'     => is_array( $terms ) && $terms ? $terms[0]->slug : '',
				'image_id'     => $image,
				'image_url'    => $image ? (string) wp_get_attachment_image_url( $image, 'medium' ) : '',
				'edit_url'     => (string) get_edit_post_link( $post, 'raw' ),
			];
			foreach ( self::ARTICLE_META as $field => $key ) {
				$item[ $field ] = (string) get_post_meta( $post->ID, $key, true );
			}
			$item['language'] = ITMMS_Education::sanitize_language( $item['language'] );
			$items[]          = $item;
		}
		return $items;
	}

	/**
	 * @param array<string,mixed> $change Raw values.
	 * @return true|WP_Error
	 */
	public static function validate_article( int $id, array $change ) {
		$image = absint( $change['image_id'] ?? 0 );
		if ( $image && $image !== (int) get_post_thumbnail_id( $id ) && ! wp_attachment_is_image( $image ) ) {
			return new WP_Error( 'itmms_article_image', __( 'Choose an image from the media library.', 'masjidos' ), [ 'status' => 400 ] );
		}
		return self::validate_post( ITMMS_Education::POST_TYPE, $id, $change );
	}

	/**
	 * @param array<string,mixed> $change Raw values.
	 * @return true|WP_Error
	 */
	public static function save_article( int $id, array $change ) {
		$fields = [];
		if ( isset( $change['excerpt'] ) ) {
			$fields['post_excerpt'] = sanitize_textarea_field( (string) $change['excerpt'] );
		}
		if ( ! $id && ! empty( $change['body'] ) ) {
			// Only for a new article: the text of an existing one is edited on its own screen.
			$fields['post_content'] = self::paragraphs( (string) $change['body'] );
		}

		$post_id = self::save_post( ITMMS_Education::POST_TYPE, $id, $change, $fields );
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		foreach ( self::ARTICLE_META as $field => $key ) {
			if ( ! isset( $change[ $field ] ) ) {
				continue;
			}
			$value = (string) $change[ $field ];
			if ( 'language' === $field ) {
				$value = ITMMS_Education::sanitize_language( $value );
			} else {
				$value = in_array( $field, [ 'external', 'audio' ], true ) ? esc_url_raw( $value ) : sanitize_text_field( $value );
			}
			update_post_meta( $post_id, $key, wp_slash( $value ) );
		}

		if ( isset( $change['image_id'] ) && absint( $change['image_id'] ) !== (int) get_post_thumbnail_id( $post_id ) ) {
			if ( absint( $change['image_id'] ) ) {
				set_post_thumbnail( $post_id, absint( $change['image_id'] ) );
			} else {
				delete_post_thumbnail( $post_id );
			}
		}

		if ( isset( $change['category'] ) ) {
			// The editor shows one category, so further ones are kept unless it was changed.
			$terms   = get_the_terms( $post_id, ITMMS_Education::TAXONOMY );
			$current = is_array( $terms ) && $terms ? $terms[0]->slug : '';
			$slug    = sanitize_title( (string) $change['category'] );
			if ( $slug !== $current ) {
				$term = $slug ? get_term_by( 'slug', $slug, ITMMS_Education::TAXONOMY ) : false;
				wp_set_object_terms( $post_id, $term ? [ (int) $term->term_id ] : [], ITMMS_Education::TAXONOMY );
			}
		}
		return true;
	}

	/**
	 * Plain text to paragraph blocks, one for every blank line.
	 */
	private static function paragraphs( string $text ): string {
		$blocks = [];
		foreach ( preg_split( '/\R\s*\R/', trim( sanitize_textarea_field( $text ) ) ) ?: [] as $part ) {
			if ( '' !== trim( $part ) ) {
				$html     = preg_replace( '/\R/', '<br>', esc_html( trim( $part ) ) );
				$blocks[] = "<!-- wp:paragraph -->\n<p>{$html}</p>\n<!-- /wp:paragraph -->";
			}
		}
		return implode( "\n\n", $blocks );
	}

	/* Duas and articles are posts, so the rights of WordPress for each post apply. */

	/**
	 * @return WP_Post[]
	 */
	private static function posts( string $type, string $orderby, string $order ): array {
		$posts = get_posts(
			[
				'post_type'        => $type,
				'post_status'      => [ 'publish', 'future', 'pending', 'draft' ],
				'posts_per_page'   => self::LIMIT,
				'orderby'          => $orderby,
				'order'            => $order,
				'suppress_filters' => false,
			]
		);

		return array_values(
			array_filter(
				$posts,
				static function ( WP_Post $post ): bool {
					return current_user_can( 'edit_post', $post->ID );
				}
			)
		);
	}

	private static function is_post( string $type, int $id ): bool {
		$post = get_post( $id );
		return $post instanceof WP_Post && $type === $post->post_type && 'trash' !== $post->post_status;
	}

	/**
	 * @param array<string,mixed> $change Raw values.
	 * @return true|WP_Error
	 */
	private static function validate_post( string $type, int $id, array $change ) {
		if ( $id && ! self::is_post( $type, $id ) ) {
			return self::missing();
		}
		if ( $id && ! current_user_can( 'edit_post', $id ) ) {
			return self::forbidden();
		}
		if ( '' === sanitize_text_field( (string) ( $change['title'] ?? '' ) ) ) {
			return new WP_Error( 'itmms_editor_title', __( 'Title is required.', 'masjidos' ), [ 'status' => 400 ] );
		}
		return true;
	}

	/**
	 * @param array<string,mixed>  $change Raw values.
	 * @param array<string,string> $fields More sanitized post fields.
	 * @return int|WP_Error
	 */
	private static function save_post( string $type, int $id, array $change, array $fields = [] ) {
		$fields['post_title'] = sanitize_text_field( (string) $change['title'] );
		$publish              = ! empty( $change['is_published'] );

		if ( $id ) {
			$fields['ID'] = $id;
			// Leave a scheduled or pending post alone unless its switch was used.
			if ( isset( $change['is_published'] ) && $publish !== ( 'publish' === get_post_status( $id ) ) ) {
				$fields['post_status'] = $publish ? 'publish' : 'draft';
			}
			return wp_update_post( wp_slash( $fields ), true );
		}

		$fields['post_type']   = $type;
		$fields['post_status'] = $publish ? 'publish' : 'draft';
		return wp_insert_post( wp_slash( $fields ), true );
	}

	/**
	 * @return true|WP_Error
	 */
	public static function can_delete_post( int $id ) {
		return current_user_can( 'delete_post', $id ) ? true : self::forbidden();
	}

	public static function trash_post( int $id ): bool {
		return (bool) wp_trash_post( $id );
	}

	/**
	 * @return string[]
	 */
	private static function term_names( int $post_id, string $taxonomy ): array {
		$terms = get_the_terms( $post_id, $taxonomy );
		return is_array( $terms ) ? wp_list_pluck( $terms, 'name' ) : [];
	}

	private static function missing(): WP_Error {
		return new WP_Error( 'itmms_editor_missing', __( 'This item no longer exists. Reload the editor and try again.', 'masjidos' ), [ 'status' => 404 ] );
	}

	private static function forbidden(): WP_Error {
		return new WP_Error( 'itmms_editor_forbidden', __( 'You are not allowed to change this item.', 'masjidos' ), [ 'status' => 403 ] );
	}
}
