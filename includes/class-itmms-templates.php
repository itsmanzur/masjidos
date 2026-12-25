<?php
/**
 * Ready-made designs for the block editor.
 *
 * A design is a tree of [ block name, attributes, inner blocks ]. The editor
 * turns it into blocks, so the saved markup always matches the running
 * WordPress version and every text, picture and colour stays editable.
 *
 * @package MasjidOS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Template library: registry, designs, page layout and assets.
 */
final class ITMMS_Templates {

	/** Page template that drops the theme's page title and width limit. */
	private const PAGE_TEMPLATE = 'itmms-full-width';

	private const ACCENT = '#e3b23c';

	/** Language of the design being built: en, bn or ar. */
	private static $language = 'en';

	public static function init(): void {
		add_action( 'init', [ __CLASS__, 'register_page_template' ] );
		add_filter( 'theme_page_templates', [ __CLASS__, 'list_page_template' ] );
		add_filter( 'template_include', [ __CLASS__, 'load_page_template' ] );
		add_action( 'rest_api_init', [ __CLASS__, 'register_route' ] );
		add_action( 'enqueue_block_editor_assets', [ __CLASS__, 'enqueue_library' ] );
		add_action( 'enqueue_block_assets', [ __CLASS__, 'enqueue_canvas_style' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_for_post' ] );
		add_filter( 'render_block_core/group', [ __CLASS__, 'enqueue_for_block' ], 10, 2 );
		add_filter( 'render_block_core/cover', [ __CLASS__, 'enqueue_for_block' ], 10, 2 );
		add_action( 'elementor/frontend/container/before_render', [ __CLASS__, 'enqueue_for_container' ] );
	}

	/**
	 * Every design in the library.
	 *
	 * `kind` is website, page or section and `thumb` names a drawing in the
	 * library script. An unlocked design has a `build` callback, which receives
	 * the colours and returns a block tree, or block markup as a string.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function all(): array {
		$pro = __( 'Available in MasjidOS Pro.', 'masjidos' );

		$templates = [
			'noor'                => [
				'title'       => __( 'Noor', 'masjidos' ),
				'description' => __( 'A complete homepage for any masjid: prayer times, Jumuah and news.', 'masjidos' ),
				'kind'        => 'website',
				'tier'        => 'free',
				'thumb'       => 'noor',
				'build'       => [ __CLASS__, 'build_noor' ],
			],
			'mahalla'             => [
				'title'       => __( 'Mahalla', 'masjidos' ),
				'description' => __( 'A simple one-page website for a small masjid, with a menu that follows the visitor.', 'masjidos' ),
				'kind'        => 'website',
				'tier'        => 'free',
				'thumb'       => 'mahalla',
				'build'       => [ __CLASS__, 'build_mahalla' ],
			],
			'jumuah-khutbah'      => [
				'title'       => __( 'Jumuah & Khutbah', 'masjidos' ),
				'description' => __( 'This week\'s khatib and topic, a Friday checklist and past khutbahs.', 'masjidos' ),
				'kind'        => 'page',
				'tier'        => 'free',
				'thumb'       => 'jumuah',
				'build'       => [ __CLASS__, 'build_jumuah' ],
			],
			'prayer-section'      => [
				'title'       => __( 'Prayer Times Section', 'masjidos' ),
				'description' => __( 'Five prayer cards with a countdown, ready for any page.', 'masjidos' ),
				'kind'        => 'section',
				'tier'        => 'free',
				'thumb'       => 'prayer',
				'build'       => [ __CLASS__, 'build_prayer_section' ],
			],
			'pro-minar'           => [
				'title'       => __( 'Minar', 'masjidos' ),
				'description' => __( 'A large website for an Islamic center: hall booking, maktab, zakat and donations.', 'masjidos' ),
				'kind'        => 'website',
				'tier'        => 'pro',
				'thumb'       => 'minar',
			],
			'pro-ramadan'         => [
				'title'       => __( 'Ramadan', 'masjidos' ),
				'description' => __( 'Suhoor and iftar for all 30 days, iftar sponsoring and the program of the month.', 'masjidos' ),
				'kind'        => 'page',
				'tier'        => 'pro',
				'thumb'       => 'ramadan',
			],
			'pro-donation-center' => [
				'title'       => __( 'Donation Center', 'masjidos' ),
				'description' => __( 'Causes to choose from, the donation form and an open account of the money.', 'masjidos' ),
				'kind'        => 'page',
				'tier'        => 'pro',
				'thumb'       => 'donate',
			],
			'pro-maktab'          => [
				'title'       => __( 'Maktab Admission', 'masjidos' ),
				'description' => __( 'Help parents find the right class for their child and apply online.', 'masjidos' ),
				'kind'        => 'page',
				'tier'        => 'pro',
				'thumb'       => 'maktab',
			],
		];

		/**
		 * Filter the designs in the template library.
		 *
		 * MasjidOS Pro replaces its locked entries and adds the rest here.
		 *
		 * @param array<string,array<string,mixed>> $templates Designs by id.
		 */
		$filtered = apply_filters( 'masjidos_templates', $templates );
		return is_array( $filtered ) ? $filtered : $templates;
	}

	/* ------------------------------------------------------------------ REST */

	public static function register_route(): void {
		register_rest_route(
			'masjidos/v1',
			'/templates/(?P<id>[a-z0-9-]+)',
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ __CLASS__, 'get_template' ],
				'permission_callback' => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
				'args'                => [
					'color'    => [
						'type'    => 'string',
						'default' => '',
					],
					'language' => [
						'type'    => 'string',
						'enum'    => ITMMS_Settings::ui_language_codes(),
						'default' => ITMMS_Settings::ui_language(),
					],
					'builder'  => [
						'type'    => 'string',
						'enum'    => [ 'blocks', 'elementor' ],
						'default' => 'blocks',
					],
				],
			]
		);
	}

	/**
	 * One design in the requested colour and language.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_template( WP_REST_Request $request ) {
		$template = self::all()[ (string) $request['id'] ] ?? null;
		if ( ! $template ) {
			return new WP_Error( 'itmms_template_missing', __( 'This design was not found.', 'masjidos' ), [ 'status' => 404 ] );
		}
		if ( empty( $template['build'] ) || ! is_callable( $template['build'] ) ) {
			return new WP_Error( 'itmms_template_locked', __( 'This design is available in MasjidOS Pro.', 'masjidos' ), [ 'status' => 403 ] );
		}

		$blocks = self::build( $template['build'], (string) $request['color'], (string) $request['language'] );
		if ( 'elementor' !== $request['builder'] ) {
			return rest_ensure_response( [ 'blocks' => $blocks ] );
		}
		if ( ! class_exists( 'ITMMS_Elementor_Templates' ) || ! ITMMS_Elementor_Templates::is_supported() || ! is_array( $blocks ) ) {
			return new WP_Error( 'itmms_template_elementor', __( 'This design cannot be used in Elementor on this site.', 'masjidos' ), [ 'status' => 400 ] );
		}
		return rest_ensure_response( [ 'elements' => ITMMS_Elementor_Templates::convert( $blocks ) ] );
	}

	/**
	 * Build a design with its texts in one language, whatever language the plugin itself uses.
	 *
	 * @param callable $build    Design callback.
	 * @param string   $color    Main colour.
	 * @param string   $language Language code.
	 * @return array<int,mixed>|string
	 */
	public static function build( callable $build, string $color, string $language ) {
		return self::in_language(
			$language,
			static function () use ( $build, $color ) {
				return call_user_func( $build, self::colors( $color ) );
			}
		);
	}

	/**
	 * Run a callback with the plugin's texts in one language.
	 *
	 * @param string   $language Language code.
	 * @param callable $callback What to run.
	 * @return mixed What the callback returns.
	 */
	public static function in_language( string $language, callable $callback ) {
		/**
		 * Filter the language packs a design may use.
		 *
		 * @param array<string,string> $packs Path of the pack without locale and extension, by text domain.
		 */
		$packs    = (array) apply_filters( 'masjidos_template_packs', [ 'masjidos' => ITMMS_PLUGIN_DIR . 'languages/masjidos' ] );
		$filters  = [];
		$previous = self::$language;

		self::$language = $language;
		foreach ( $packs as $domain => $path ) {
			$pack = self::pack( (string) $domain, (string) $path, $language );

			$filters[ 'gettext_' . $domain ]              = static function ( $translation, $text ) use ( $pack ) {
				return $pack ? $pack->translate( $text ) : $text;
			};
			$filters[ 'gettext_with_context_' . $domain ] = static function ( $translation, $text, $context ) use ( $pack ) {
				return $pack ? $pack->translate( $text, $context ) : $text;
			};
			$filters[ 'ngettext_' . $domain ]             = static function ( $translation, $single, $plural, $number ) use ( $pack ) {
				return $pack ? $pack->translate_plural( $single, $plural, $number ) : ( 1 === (int) $number ? $single : $plural );
			};
		}
		foreach ( $filters as $hook => $filter ) {
			add_filter( $hook, $filter, 10, 4 );
		}
		try {
			return call_user_func( $callback );
		} finally {
			self::$language = $previous;
			foreach ( $filters as $hook => $filter ) {
				remove_filter( $hook, $filter, 10 );
			}
		}
	}

	/**
	 * A language pack, read once per request. English has none.
	 */
	private static function pack( string $domain, string $path, string $language ): ?MO {
		static $loaded = [];

		$locale = ITMMS_Settings::ui_locale_map()[ $language ] ?? 'en_US';
		if ( 'en_US' === $locale ) {
			return null;
		}
		require_once ABSPATH . WPINC . '/pomo/mo.php';
		if ( ! isset( $loaded[ $domain . $locale ] ) ) {
			$site_file = WP_LANG_DIR . '/plugins/' . $domain . '-' . $locale . '.mo';
			$pack      = new MO();
			$pack->import_from_file( is_readable( $site_file ) ? $site_file : $path . '-' . $locale . '.mo' );
			$loaded[ $domain . $locale ] = $pack;
		}
		return $loaded[ $domain . $locale ];
	}

	/** Language of the design being built. */
	public static function language(): string {
		return self::$language;
	}

	/**
	 * Class for a band that reads the other way than the site, with a leading space.
	 */
	public static function direction_class(): string {
		$is_rtl = 'ar' === self::$language;
		return is_rtl() === $is_rtl ? '' : ( $is_rtl ? ' itmms-tpl--rtl' : ' itmms-tpl--ltr' );
	}

	/**
	 * Every colour a design needs, from one main colour.
	 *
	 * @return array<string,mixed>
	 */
	public static function colors( string $color ): array {
		$site    = ITMMS_Block_Look::site_primary();
		$primary = ITMMS_Block_Look::hex( $color ) ?: $site;
		// White text sits on this colour, so a pale one has to get darker.
		$band = ITMMS_Block_Look::readable( $primary, '#ffffff' );

		return [
			'primary' => $band,
			'deep'    => ITMMS_Block_Look::mix( $band, '#000000', 0.7 ),
			'tint'    => ITMMS_Block_Look::mix( $band, '#ffffff', 0.06 ),
			'line'    => ITMMS_Block_Look::mix( $band, '#ffffff', 0.22 ),
			'accent'  => self::ACCENT,
			'ink'     => '#14251f',
			'muted'   => '#46584f',
			// Widgets follow the site colour by themselves.
			'look'    => $primary === $site ? [] : [ 'primary' => $primary ],
		];
	}

	/* --------------------------------------------------------- Block helpers */

	/**
	 * A full-width band whose content keeps to one width.
	 *
	 * @param array<string,mixed> $options class, bg, color, top, bottom, anchor, width.
	 * @param array<int,mixed>    $inner   Inner blocks.
	 * @return array<int,mixed>
	 */
	public static function band( array $options, array $inner ): array {
		$style = [
			'spacing' => [
				'margin'  => [ 'top' => '0', 'bottom' => '0' ],
				'padding' => [
					'top'    => $options['top'] ?? 'clamp(48px, 7vw, 84px)',
					'bottom' => $options['bottom'] ?? 'clamp(48px, 7vw, 84px)',
					'left'   => '20px',
					'right'  => '20px',
				],
			],
		];
		if ( isset( $options['bg'] ) ) {
			$style['color']['background'] = $options['bg'];
		}
		if ( isset( $options['color'] ) ) {
			$style['color']['text'] = $options['color'];
		}

		$attributes = [
			'align'     => 'full',
			'className' => 'itmms-tpl' . self::direction_class() . ( isset( $options['class'] ) ? ' ' . $options['class'] : '' ),
			'style'     => $style,
			'layout'    => [ 'type' => 'constrained', 'contentSize' => $options['width'] ?? '1120px' ],
		];
		if ( isset( $options['anchor'] ) ) {
			$attributes['anchor'] = $options['anchor'];
		}
		return [ 'core/group', $attributes, $inner ];
	}

	/**
	 * @param array<int,mixed> $inner Inner blocks.
	 * @return array<int,mixed>
	 */
	public static function group( string $class, array $inner, string $anchor = '' ): array {
		$attributes = [ 'className' => $class, 'layout' => [ 'type' => 'default' ] ];
		if ( '' !== $anchor ) {
			$attributes['anchor'] = $anchor;
		}
		return [ 'core/group', $attributes, $inner ];
	}

	/**
	 * @return array<int,mixed>
	 */
	public static function heading( string $text, int $level, string $size, string $color = '' ): array {
		$style = [ 'typography' => [ 'fontSize' => $size, 'fontWeight' => '800', 'lineHeight' => '1.2' ] ];
		if ( '' !== $color ) {
			$style['color'] = [ 'text' => $color ];
		}
		return [ 'core/heading', [ 'level' => $level, 'content' => $text, 'style' => $style ], [] ];
	}

	/**
	 * @return array<int,mixed>
	 */
	public static function title( string $text ): array {
		return self::heading( $text, 2, 'clamp(28px, 4vw, 40px)' );
	}

	/**
	 * @return array<int,mixed>
	 */
	public static function text( string $text, string $size = '18px', string $color = '', string $class = '' ): array {
		$style = [ 'typography' => [ 'fontSize' => $size, 'lineHeight' => '1.6' ] ];
		if ( '' !== $color ) {
			$style['color'] = [ 'text' => $color ];
		}
		$attributes = [ 'content' => $text, 'style' => $style ];
		if ( '' !== $class ) {
			$attributes['className'] = $class;
		}
		return [ 'core/paragraph', $attributes, [] ];
	}

	/**
	 * @param array<int,array<int,string>> $buttons Text, link, background, text colour.
	 * @return array<int,mixed>
	 */
	public static function buttons( array $buttons, string $class = '' ): array {
		$inner = [];
		foreach ( $buttons as $button ) {
			$inner[] = [
				'core/button',
				[
					'text'  => $button[0],
					'url'   => $button[1],
					'style' => [
						'color'      => [ 'background' => $button[2], 'text' => $button[3] ],
						'border'     => [ 'radius' => '8px' ],
						'typography' => [ 'fontSize' => '17px', 'fontWeight' => '700' ],
						'spacing'    => [ 'padding' => [ 'top' => '13px', 'bottom' => '13px', 'left' => '26px', 'right' => '26px' ] ],
					],
				],
				[],
			];
		}
		return [ 'core/buttons', '' === $class ? (object) [] : [ 'className' => $class ], $inner ];
	}

	/**
	 * Small link buttons coloured by the stylesheet: a page menu or a filter.
	 *
	 * @param array<int,array<int,string>> $links Text and link.
	 * @return array<int,mixed>
	 */
	public static function chips( string $class, array $links ): array {
		$inner = [];
		foreach ( $links as $link ) {
			$inner[] = [ 'core/button', [ 'text' => $link[0], 'url' => $link[1] ], [] ];
		}
		return [ 'core/buttons', [ 'className' => $class ], $inner ];
	}

	/**
	 * @return array<int,mixed>
	 */
	public static function image( string $file, string $class, string $alt = '' ): array {
		return [
			'core/image',
			[
				'url'       => false === strpos( $file, '://' ) ? ITMMS_PLUGIN_URL . 'public/assets/img/' . $file : $file,
				'alt'       => $alt,
				'className' => $class,
			],
			[],
		];
	}

	/**
	 * @param array<int,array<int,mixed>> $columns Inner blocks of each column.
	 * @param array<int,string>           $widths  Column widths.
	 * @return array<int,mixed>
	 */
	public static function columns( array $columns, array $widths = [], string $align = 'center', string $class = '' ): array {
		$inner = [];
		foreach ( $columns as $index => $blocks ) {
			$inner[] = [ 'core/column', isset( $widths[ $index ] ) ? [ 'width' => $widths[ $index ] ] : (object) [], $blocks ];
		}
		return [
			'core/columns',
			[
				'verticalAlignment' => $align,
				'className'         => $class,
				'style'             => [ 'spacing' => [ 'blockGap' => [ 'top' => '32px', 'left' => 'clamp(28px, 5vw, 56px)' ] ] ],
			],
			$inner,
		];
	}

	/**
	 * A MasjidOS block in the design's colours.
	 *
	 * @param array<string,mixed> $c          Colours.
	 * @param array<string,mixed> $attributes Block attributes.
	 * @param array<string,mixed> $look       Extra style options.
	 * @return array<int,mixed>
	 */
	public static function widget( string $name, array $c, array $attributes = [], array $look = [] ): array {
		// A block without a title falls back to one in the plugin's language, not the design's.
		$titles = [
			'jumuah'           => __( 'Jumuah Prayer', 'masjidos' ),
			'announcements'    => __( 'Masjid Notices', 'masjidos' ),
			'events'           => __( 'Upcoming Events', 'masjidos' ),
			'khatib-this-week' => __( 'This Week\'s Khatib', 'masjidos' ),
			'khutbah-archive'  => __( 'Khutbah Archive', 'masjidos' ),
			'ask-imam'         => __( 'Ask the Imam', 'masjidos' ),
		];
		if ( ! isset( $attributes['title'] ) && isset( $titles[ $name ] ) ) {
			$attributes['title'] = $titles[ $name ];
		}
		$attributes['language'] = self::$language;
		$attributes['look']     = (object) array_merge( $c['look'], [ 'marginTop' => 0, 'marginBottom' => 0, 'width' => 1120 ], $look );
		return [ false === strpos( $name, '/' ) ? 'masjidos/' . $name : $name, $attributes, [] ];
	}

	/**
	 * A question that opens on tap.
	 *
	 * @return array<int,mixed>
	 */
	public static function question( string $question, string $answer, bool $open = false ): array {
		// The Details block needs WordPress 6.3.
		if ( ! WP_Block_Type_Registry::get_instance()->is_registered( 'core/details' ) ) {
			return self::group( 'itmms-tpl-question', [ self::heading( $question, 3, '20px' ), self::text( $answer ) ] );
		}
		return [
			'core/details',
			[ 'summary' => $question, 'showContent' => $open, 'className' => 'itmms-tpl-question' ],
			[ [ 'core/paragraph', [ 'content' => $answer ], [] ] ],
		];
	}

	public static function masjid_name(): string {
		return trim( (string) ( ITMMS_Settings::get_all()['masjid_name'] ?? '' ) ) ?: __( 'Your Masjid', 'masjidos' );
	}

	/**
	 * Closing band with the address and phone of the masjid.
	 *
	 * @param array<string,mixed> $c Colours.
	 * @return array<int,mixed>
	 */
	public static function contact( array $c, string $anchor ): array {
		$settings = ITMMS_Settings::get_all();
		$map      = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $settings['latitude'] . ',' . $settings['longitude'] );

		return self::band(
			[ 'bg' => $c['deep'], 'color' => '#ffffff', 'top' => '48px', 'bottom' => '48px', 'anchor' => $anchor ],
			[
				self::columns(
					[
						[
							self::heading( esc_html( self::masjid_name() ), 2, '26px' ),
							self::text( __( '[Write the address here] · [Phone number]', 'masjidos' ), '17px' ),
						],
						[ self::buttons( [ [ __( 'Open the map', 'masjidos' ), $map, '#ffffff', $c['deep'] ] ], 'itmms-tpl-end' ) ],
					],
					[ '66.66%', '33.33%' ]
				),
			]
		);
	}

	/* --------------------------------------------------------------- Designs */

	/**
	 * @param array<string,mixed> $c Colours.
	 * @return array<int,mixed>
	 */
	public static function build_noor( array $c ): array {
		$answer = __( '[Write your masjid\'s answer here]', 'masjidos' );

		return [
			self::band(
				[ 'class' => 'itmms-tpl-hero', 'bg' => $c['primary'], 'color' => '#ffffff', 'top' => 'clamp(56px, 8vw, 96px)', 'bottom' => 'clamp(130px, 14vw, 170px)' ],
				[
					self::image( 'template-skyline.svg', 'itmms-tpl-hero__art' ),
					self::heading( __( 'Come, pray in jamaat', 'masjidos' ), 1, 'clamp(38px, 6vw, 68px)' ),
					self::text( __( 'Open to everyone for the five daily prayers, Quran learning and the whole neighbourhood.', 'masjidos' ), '20px' ),
					self::buttons( [ [ __( 'See today\'s times', 'masjidos' ), '#prayer', '#ffffff', $c['primary'] ] ] ),
				]
			),
			self::band(
				[ 'class' => 'itmms-tpl-lift', 'top' => '0', 'bottom' => '0', 'anchor' => 'prayer' ],
				[ self::widget( 'prayer-times', $c, [ 'title' => __( 'Next prayer', 'masjidos' ), 'design' => 'tiles' ] ) ]
			),
			self::band(
				[ 'anchor' => 'jumuah' ],
				[
					self::columns(
						[
							[
								[
									'core/group',
									[
										'className' => 'itmms-tpl-frame',
										'style'     => [ 'color' => [ 'background' => $c['primary'] ], 'border' => [ 'radius' => '14px' ] ],
										'layout'    => [ 'type' => 'default' ],
									],
									[ self::image( 'template-mihrab.svg', '', __( 'Drawing of a mihrab and minbar', 'masjidos' ) ) ],
								],
							],
							[
								self::title( __( 'Jumuah this Friday', 'masjidos' ) ),
								self::text( __( 'Come early and listen to the khutbah from the beginning.', 'masjidos' ), '18px', $c['muted'] ),
								self::widget( 'jumuah', $c, [], [ 'top' => 'header', 'shadow' => 'none', 'marginTop' => 20 ] ),
							],
						],
						[ '45%', '55%' ]
					),
				]
			),
			self::news( $c ),
			self::band(
				[ 'anchor' => 'questions' ],
				[
					self::columns(
						[
							[
								self::title( __( 'Common questions', 'masjidos' ) ),
								self::text( __( 'Answers visitors look for before they come to the masjid.', 'masjidos' ), '18px', $c['muted'] ),
							],
							[
								self::question( __( 'Is there a prayer space for women?', 'masjidos' ), $answer, true ),
								self::question( __( 'How do children join the maktab?', 'masjidos' ), $answer ),
								self::question( __( 'Is there parking and wheelchair access?', 'masjidos' ), $answer ),
							],
						],
						[ '40%', '60%' ],
						'top'
					),
				]
			),
			self::contact( $c, 'contact' ),
		];
	}

	/**
	 * Notices and events with All / Notices / Events buttons.
	 *
	 * @param array<string,mixed> $c Colours.
	 * @return array<int,mixed>
	 */
	public static function news( array $c ): array {
		return self::band(
			[ 'class' => 'itmms-tpl-filter', 'bg' => $c['tint'], 'anchor' => 'news' ],
			[
				self::group(
					'itmms-tpl-row',
					[
						self::title( __( 'Masjid news', 'masjidos' ) ),
						self::chips(
							'itmms-tpl-chips',
							[
								[ __( 'All', 'masjidos' ), '#news' ],
								[ __( 'Notices', 'masjidos' ), '#news-notices' ],
								[ __( 'Events', 'masjidos' ), '#news-events' ],
							]
						),
					]
				),
				self::group( 'itmms-tpl-panel', [ self::widget( 'announcements', $c, [ 'design' => 'cards' ], [ 'top' => 'header', 'marginTop' => 20 ] ) ], 'news-notices' ),
				self::group( 'itmms-tpl-panel', [ self::widget( 'events', $c, [ 'limit' => '3' ], [ 'top' => 'header', 'marginTop' => 20 ] ) ], 'news-events' ),
			]
		);
	}

	/**
	 * @param array<string,mixed> $c Colours.
	 * @return array<int,mixed>
	 */
	public static function build_mahalla( array $c ): array {
		$cards = [];
		foreach ( [
			[ __( 'Quran for children', 'masjidos' ), __( '[Write the days, time and teacher]', 'masjidos' ) ],
			[ __( 'Nikah and janazah', 'masjidos' ), __( '[Write whom to call and what to bring]', 'masjidos' ) ],
			[ __( 'Help for neighbours', 'masjidos' ), __( '[Write how people can give or ask for help]', 'masjidos' ) ],
		] as $card ) {
			$cards[] = [
				[
					'core/group',
					[
						'className' => 'itmms-tpl-card',
						'style'     => [
							'color'   => [ 'background' => '#ffffff' ],
							'border'  => [ 'radius' => '12px', 'width' => '1px', 'color' => $c['line'] ],
							'spacing' => [ 'padding' => [ 'top' => '24px', 'bottom' => '24px', 'left' => '24px', 'right' => '24px' ] ],
						],
						'layout'    => [ 'type' => 'default' ],
					],
					[ self::heading( $card[0], 3, '22px' ), self::text( $card[1], '17px', $c['muted'] ) ],
				],
			];
		}

		return [
			self::band(
				[ 'class' => 'itmms-tpl-street', 'bg' => $c['primary'], 'color' => '#ffffff', 'top' => 'clamp(44px, 6vw, 72px)', 'bottom' => '0' ],
				[
					self::columns(
						[
							[
								self::text( esc_html( self::masjid_name() ), '19px', $c['accent'] ),
								self::heading( __( 'The masjid of our mahalla', 'masjidos' ), 1, 'clamp(36px, 5vw, 56px)' ),
								self::text( __( 'Prayer, learning and standing by each other, close to home.', 'masjidos' ), '20px' ),
								self::buttons( [ [ __( 'Contact us', 'masjidos' ), '#contact', $c['accent'], '#14251f' ] ] ),
							],
							[ self::widget( 'prayer-times', $c, [ 'title' => __( 'Next prayer', 'masjidos' ), 'design' => 'tiles' ] ) ],
						],
						[ '50%', '50%' ]
					),
					self::image( 'template-mahalla.svg', 'itmms-tpl-street__art' ),
				]
			),
			self::band(
				[ 'class' => 'itmms-tpl-menu', 'bg' => '#ffffff', 'top' => '10px', 'bottom' => '10px' ],
				[
					self::chips(
						'itmms-tpl-chips',
						[
							[ __( 'Jumuah', 'masjidos' ), '#jumuah' ],
							[ __( 'Notices', 'masjidos' ), '#notices' ],
							[ __( 'Services', 'masjidos' ), '#services' ],
							[ __( 'Ask the imam', 'masjidos' ), '#ask' ],
							[ __( 'Contact', 'masjidos' ), '#contact' ],
						]
					),
				]
			),
			self::band(
				[ 'anchor' => 'jumuah', 'width' => '760px' ],
				[ self::title( __( 'Jumuah this Friday', 'masjidos' ) ), self::widget( 'jumuah', $c, [], [ 'top' => 'header', 'width' => 760, 'marginTop' => 20 ] ) ]
			),
			self::band(
				[ 'class' => 'itmms-tpl-auto', 'anchor' => 'notices', 'bg' => $c['tint'] ],
				[ self::title( __( 'Notices', 'masjidos' ) ), self::widget( 'announcements', $c, [ 'design' => 'cards' ], [ 'top' => 'header', 'marginTop' => 20 ] ) ]
			),
			self::band(
				[ 'anchor' => 'services' ],
				[ self::title( __( 'What we do together', 'masjidos' ) ), self::columns( $cards, [], 'top', 'itmms-tpl-cards' ) ]
			),
			self::band(
				[ 'anchor' => 'ask', 'bg' => $c['tint'], 'width' => '860px' ],
				[ self::widget( 'ask-imam', $c, [], [ 'width' => 860 ] ) ]
			),
			self::contact( $c, 'contact' ),
		];
	}

	/**
	 * @param array<string,mixed> $c Colours.
	 * @return array<int,mixed>
	 */
	public static function build_jumuah( array $c ): array {
		$items = [];
		foreach ( [
			__( 'Take a bath and wear clean clothes', 'masjidos' ),
			__( 'Go to the masjid early', 'masjidos' ),
			__( 'Recite Surah al-Kahf', 'masjidos' ),
			__( 'Send salawat often', 'masjidos' ),
			__( 'Listen to the khutbah in silence', 'masjidos' ),
			__( 'Make dua, especially late in the afternoon', 'masjidos' ),
		] as $item ) {
			$items[] = [ 'core/list-item', [ 'content' => $item ], [] ];
		}

		return [
			self::band(
				[ 'class' => 'itmms-tpl-arch', 'bg' => $c['deep'], 'color' => '#ffffff', 'top' => 'clamp(52px, 7vw, 88px)', 'bottom' => 'clamp(120px, 13vw, 160px)' ],
				[
					self::image( 'template-mihrab.svg', 'itmms-tpl-arch__art' ),
					self::heading( __( 'Jumuah & Khutbah', 'masjidos' ), 1, 'clamp(38px, 6vw, 64px)' ),
					self::text( __( 'Time, khatib and topic for this Friday, and the khutbahs of past weeks.', 'masjidos' ), '20px' ),
				]
			),
			self::band(
				[ 'class' => 'itmms-tpl-lift', 'top' => '0', 'bottom' => '0' ],
				[
					self::columns(
						[
							[ self::widget( 'jumuah', $c, [], [ 'shadow' => 'medium' ] ) ],
							[ self::widget( 'khatib-this-week', $c, [], [ 'shadow' => 'medium' ] ) ],
						],
						[],
						'top'
					),
				]
			),
			self::band(
				[],
				[
					self::columns(
						[
							[
								self::title( __( 'Preparing for Jumuah', 'masjidos' ) ),
								self::text( __( 'Tap what you have done. The list starts again next Friday.', 'masjidos' ), '18px', $c['muted'] ),
							],
							[ [ 'core/list', [ 'className' => 'itmms-tpl-check' ], $items ] ],
						],
						[ '40%', '60%' ],
						'top'
					),
				]
			),
			self::band(
				[ 'bg' => $c['tint'], 'anchor' => 'khutbahs' ],
				[
					self::title( __( 'Past khutbahs', 'masjidos' ) ),
					self::widget( 'khutbah-archive', $c, [], [ 'top' => 'header', 'marginTop' => 20 ] ),
				]
			),
		];
	}

	/**
	 * @param array<string,mixed> $c Colours.
	 * @return array<int,mixed>
	 */
	public static function build_prayer_section( array $c ): array {
		return [
			self::band(
				[ 'bg' => $c['tint'] ],
				[
					self::title( __( 'Today\'s prayer times', 'masjidos' ) ),
					self::widget( 'prayer-times', $c, [ 'title' => __( 'Next prayer', 'masjidos' ), 'design' => 'tiles' ], [ 'marginTop' => 20 ] ),
				]
			),
		];
	}

	/* ----------------------------------------------------------- Page layout */

	/**
	 * Whether this site can show a page without the theme's title and width limit.
	 */
	private static function has_page_template(): bool {
		return ! wp_is_block_theme() || function_exists( 'register_block_template' );
	}

	public static function register_page_template(): void {
		if ( ! wp_is_block_theme() || ! function_exists( 'register_block_template' ) ) {
			return;
		}

		register_block_template(
			'masjidos//' . self::PAGE_TEMPLATE,
			[
				'title'       => __( 'MasjidOS Full Width', 'masjidos' ),
				'description' => __( 'The site header and footer with the page content across the full width, without the page title.', 'masjidos' ),
				'post_types'  => [ 'page' ],
				'content'     => '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' .
					'<!-- wp:group {"tagName":"main","align":"full","style":{"spacing":{"margin":{"top":"0","bottom":"0"}}},"layout":{"type":"default"}} -->' .
					'<main class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0"><!-- wp:post-content {"align":"full","layout":{"type":"constrained"}} /--></main>' .
					'<!-- /wp:group -->' .
					'<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->',
			]
		);
	}

	/**
	 * Offer the page template in classic themes.
	 *
	 * @param array<string,string> $templates Page templates.
	 * @return array<string,string>
	 */
	public static function list_page_template( $templates ) {
		if ( ! wp_is_block_theme() ) {
			$templates[ self::PAGE_TEMPLATE ] = __( 'MasjidOS Full Width', 'masjidos' );
		}
		return $templates;
	}

	/**
	 * @param string $template Template file.
	 * @return string
	 */
	public static function load_page_template( $template ) {
		if ( ! wp_is_block_theme() && is_page() && self::PAGE_TEMPLATE === get_page_template_slug( get_queried_object_id() ) ) {
			self::enqueue_style();
			return ITMMS_PLUGIN_DIR . 'public/templates/page-full-width.php';
		}
		return $template;
	}

	/* ---------------------------------------------------------------- Assets */

	public static function enqueue_style(): void {
		wp_enqueue_style( 'itmms-fonts', ITMMS_PLUGIN_URL . 'public/assets/css/tv-fonts.css', [], ITMMS_VERSION );
		wp_enqueue_style( 'itmms-templates', ITMMS_PLUGIN_URL . 'public/assets/css/templates.css', [ 'itmms-fonts' ], ITMMS_VERSION );
		if ( did_action( 'elementor/loaded' ) ) {
			wp_enqueue_style( 'itmms-templates-elementor', ITMMS_PLUGIN_URL . 'public/assets/css/templates-elementor.css', [ 'itmms-templates' ], ITMMS_VERSION );
		}
	}

	public static function enqueue_front(): void {
		self::enqueue_style();
		wp_enqueue_script( 'itmms-templates', ITMMS_PLUGIN_URL . 'public/assets/js/templates.js', [], ITMMS_VERSION, true );
	}

	/**
	 * Load the style in the head when the page uses a design.
	 */
	public static function enqueue_for_post(): void {
		$post = is_singular() ? get_queried_object() : null;
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		$elements = did_action( 'elementor/loaded' ) ? get_post_meta( $post->ID, '_elementor_data', true ) : '';
		if ( false !== strpos( $post->post_content . ( is_string( $elements ) ? $elements : '' ), 'itmms-tpl' ) ) {
			self::enqueue_front();
		}
	}

	/**
	 * Load the style for a design in an Elementor template, such as a header or a loop.
	 *
	 * @param \Elementor\Element_Base $element Container about to be printed.
	 */
	public static function enqueue_for_container( $element ): void {
		if ( false !== strpos( (string) $element->get_settings( 'css_classes' ), 'itmms-tpl' ) ) {
			self::enqueue_front();
		}
	}

	/**
	 * Load the style for a design placed in a template, widget area or loop,
	 * and leave out a notice or event area while the masjid has none.
	 *
	 * @param string              $html  Rendered block.
	 * @param array<string,mixed> $block Parsed block.
	 * @return string
	 */
	public static function enqueue_for_block( $html, $block ) {
		$class = (string) ( $block['attrs']['className'] ?? '' );
		if ( false === strpos( $class, 'itmms-tpl' ) ) {
			return $html;
		}
		if ( preg_match( '/\bitmms-tpl-(auto|panel|filter)\b/', $class ) && false === strpos( (string) $html, 'itmms-public-' ) ) {
			return '';
		}

		self::enqueue_front();
		return $html;
	}

	public static function enqueue_canvas_style(): void {
		if ( is_admin() ) {
			self::enqueue_style();
		}
	}

	/**
	 * The library button and window in the post editor.
	 */
	public static function enqueue_library(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'post' !== $screen->base ) {
			return;
		}
		self::enqueue_library_assets(
			[ 'itmms-block-editor', 'wp-block-editor', 'wp-blocks', 'wp-editor', 'wp-notices', 'wp-plugins' ],
			self::has_page_template() && 'page' === $screen->post_type ? self::PAGE_TEMPLATE : ''
		);
	}

	/**
	 * The library window, for any editor.
	 *
	 * @param array<int,string> $dependencies  Scripts of the editor it opens in.
	 * @param string            $page_template Page template for designs that need the full width.
	 */
	public static function enqueue_library_assets( array $dependencies, string $page_template ): void {
		wp_enqueue_style( 'itmms-template-library', ITMMS_PLUGIN_URL . 'admin/assets/css/template-library.css', [ 'wp-components' ], ITMMS_VERSION );
		wp_enqueue_script(
			'itmms-template-library',
			ITMMS_PLUGIN_URL . 'admin/assets/js/template-library.js',
			array_merge( $dependencies, [ 'wp-api-fetch', 'wp-components', 'wp-data', 'wp-element', 'wp-i18n', 'wp-url' ] ),
			ITMMS_VERSION,
			true
		);

		$list = [];
		foreach ( self::all() as $id => $template ) {
			$list[] = [
				'id'          => $id,
				'title'       => (string) $template['title'],
				'description' => (string) $template['description'],
				'kind'        => (string) $template['kind'],
				'tier'        => (string) $template['tier'],
				'thumb'       => (string) $template['thumb'],
				'locked'      => empty( $template['build'] ),
			];
		}
		wp_localize_script(
			'itmms-template-library',
			'itmmsTemplates',
			[
				'list'         => $list,
				'language'     => ITMMS_Settings::ui_language(),
				'siteColor'    => ITMMS_Block_Look::site_primary(),
				'pageTemplate' => $page_template,
				/**
				 * Filter the button on a locked design.
				 *
				 * @param array{url:string,label:string} $unlock Link and text.
				 */
				'unlock'       => apply_filters( 'masjidos_templates_unlock', [ 'url' => masjidos_pro_page_url(), 'label' => __( 'See MasjidOS Pro', 'masjidos' ) ] ),
			]
		);
	}
}
