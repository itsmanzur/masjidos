<?php
/**
 * Per-block colours, type, spacing and border for every MasjidOS block.
 *
 * All values live in one `look` block attribute. A block without it renders
 * exactly the markup its shortcode returns.
 *
 * @package MasjidOS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Block look: attribute registration and front-end output.
 */
final class ITMMS_Block_Look {

	private const PRIMARY = '#176654';

	private const TEXT = '#111827';

	private const SHADOWS = [
		'none'   => 'none',
		'soft'   => '0 4px 14px rgba(16, 24, 40, 0.08)',
		'medium' => '0 12px 32px rgba(16, 24, 40, 0.14)',
		'strong' => '0 24px 60px rgba(16, 24, 40, 0.24)',
	];

	/** Pixel values: look key => [ CSS variable, minimum, maximum ]. */
	private const LENGTHS = [
		'titleSize'    => [ 'title', 14, 64 ],
		'padding'      => [ 'padding', 0, 80 ],
		'marginTop'    => [ 'margin-top', 0, 160 ],
		'marginBottom' => [ 'margin-bottom', 0, 160 ],
		'width'        => [ 'width', 280, 1600 ],
		'borderWidth'  => [ 'border-width', 0, 12 ],
		'radius'       => [ 'radius', 0, 48 ],
	];

	/**
	 * Hook in before any MasjidOS block is registered.
	 */
	public static function init(): void {
		add_filter( 'register_block_type_args', [ __CLASS__, 'extend_block' ], 10, 2 );
		// Early, so the editor script can extend the blocks before they are registered.
		add_action( 'enqueue_block_editor_assets', [ __CLASS__, 'enqueue_editor_assets' ], 1 );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_brand_color' ] );
	}

	/**
	 * Add the shared attributes to a MasjidOS or MasjidOS Pro block.
	 *
	 * @param array<string,mixed> $args Block type arguments.
	 * @param string              $name Block name.
	 * @return array<string,mixed>
	 */
	public static function extend_block( $args, $name ) {
		if ( ! preg_match( '#^masjidos(-pro)?/#', (string) $name ) || empty( $args['render_callback'] ) ) {
			return $args;
		}

		$args['attributes'] = array_merge(
			isset( $args['attributes'] ) && is_array( $args['attributes'] ) ? $args['attributes'] : [],
			[
				'look'  => [ 'type' => 'object' ],
				'align' => [ 'type' => 'string' ],
			]
		);

		$render                  = $args['render_callback'];
		$args['render_callback'] = static function ( $attributes, $content = '', $block = null ) use ( $render ) {
			$attributes = is_array( $attributes ) ? $attributes : [];
			$look       = isset( $attributes['look'] ) && is_array( $attributes['look'] ) ? $attributes['look'] : [];
			$align      = isset( $attributes['align'] ) ? (string) $attributes['align'] : '';
			unset( $attributes['look'], $attributes['align'] );

			return self::apply( (string) call_user_func( $render, $attributes, $content, $block ), $look, $align );
		};

		return $args;
	}

	/**
	 * Put the look on the widget's root element.
	 *
	 * @param string              $html  Rendered widget.
	 * @param array<string,mixed> $look  Raw look attribute.
	 * @param string              $align Block alignment.
	 */
	public static function apply( string $html, array $look, string $align = '' ): string {
		$parts = self::build( $look );
		if ( in_array( $align, [ 'wide', 'full' ], true ) ) {
			$parts['classes'][] = 'align' . $align;
		}
		if ( ! $parts['classes'] || '' === trim( $html ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $html;
		}

		$tags = new WP_HTML_Tag_Processor( $html );
		while ( $tags->next_tag() ) {
			$class = (string) $tags->get_attribute( 'class' );
			if ( ! preg_match( '/^\s*(itmms-public|mos-pro)-/', $class ) ) {
				continue;
			}
			// Popups, upgrade notices and admin-only hints keep their own look.
			if ( preg_match( '/popup|-lock\b|announcement-empty/', $class ) ) {
				return $html;
			}

			$tags->add_class( 'itmms-look' );
			foreach ( $parts['classes'] as $name ) {
				$tags->add_class( $name );
			}
			if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
				$tags->add_class( 'itmms-look--preview' );
			}

			$style = '';
			foreach ( $parts['vars'] as $name => $value ) {
				$style .= '--itmms-look-' . $name . ':' . $value . ';';
			}
			if ( '' !== $style ) {
				$own = trim( (string) $tags->get_attribute( 'style' ) );
				$tags->set_attribute( 'style', ( '' === $own ? '' : rtrim( $own, ';' ) . ';' ) . $style );
			}

			self::enqueue_style();
			return $tags->get_updated_html();
		}

		return $html;
	}

	/**
	 * Turn the raw attribute into CSS variables and modifier classes.
	 *
	 * @param array<string,mixed> $look Raw look attribute.
	 * @return array{vars:array<string,string>,classes:array<int,string>}
	 */
	public static function build( array $look ): array {
		$vars    = [];
		$classes = [];

		$color = [];
		foreach ( [ 'primary', 'accent', 'bg', 'text', 'heading', 'borderColor' ] as $key ) {
			$color[ $key ] = self::hex( $look[ $key ] ?? '' );
		}

		$surface = $color['bg'] ?: '#ffffff';

		if ( $color['primary'] ) {
			$vars['primary']      = $color['primary'];
			$vars['primary-dark'] = self::mix( $color['primary'], '#000000', 0.78 );
			$vars['primary-deep'] = self::mix( $color['primary'], '#000000', 0.64 );
			$vars['primary-rgb']  = implode( ', ', self::rgb( $color['primary'] ) );
			$classes[]            = 'itmms-look--primary';
		}
		if ( $color['accent'] ) {
			$vars['accent']     = $color['accent'];
			$vars['accent-rgb'] = implode( ', ', self::rgb( $color['accent'] ) );
			$classes[]          = 'itmms-look--accent';
		}
		// Coloured text on the surface has to stay readable whatever is picked.
		if ( $color['primary'] || $color['bg'] ) {
			$vars['ink'] = self::readable( self::mix( $color['primary'] ?: self::site_primary(), '#000000', 0.78 ), $surface );
		}
		if ( $color['accent'] || $color['bg'] ) {
			$vars['accent-ink'] = self::readable( $color['accent'] ?: '#806318', $surface );
			$vars['on-accent']  = $color['accent'] && self::contrast( '#ffffff', $color['accent'] ) < 3 ? self::TEXT : '#ffffff';
		}
		if ( $color['bg'] || $color['text'] ) {
			$text          = $color['text'] ?: ( self::contrast( self::TEXT, $surface ) >= 4.5 ? self::TEXT : '#f8faf9' );
			$vars['text']  = $text;
			$vars['muted'] = self::mix( $text, $surface, 0.68 );
			$classes[]     = 'itmms-look--text';
		}
		if ( $color['bg'] ) {
			$vars['bg']   = $color['bg'];
			$vars['soft'] = self::mix( $color['bg'], $vars['text'], 0.96 );
			$vars['line'] = self::mix( $color['bg'], $vars['text'], 0.85 );
			$classes[]    = 'itmms-look--bg';
		}
		if ( $color['heading'] ) {
			$vars['heading'] = $color['heading'];
			$classes[]       = 'itmms-look--heading';
		}

		// A border colour on its own means a thin border.
		if ( $color['borderColor'] && ! isset( $look['borderWidth'] ) ) {
			$look['borderWidth'] = 1;
		}
		foreach ( self::LENGTHS as $key => $rule ) {
			if ( ! isset( $look[ $key ] ) || ! is_numeric( $look[ $key ] ) ) {
				continue;
			}
			$vars[ $rule[0] ] = (int) max( $rule[1], min( $rule[2], round( (float) $look[ $key ] ) ) ) . 'px';
			$classes[]        = 'itmms-look--' . $rule[0];
		}
		if ( isset( $vars['border-width'] ) ) {
			$vars['border-color'] = $color['borderColor'] ?: '#d5dfdb';
		}

		if ( isset( $look['zoom'] ) && is_numeric( $look['zoom'] ) && 100 !== (int) $look['zoom'] ) {
			$vars['zoom'] = (string) ( max( 80, min( 150, (int) $look['zoom'] ) ) / 100 );
			$classes[]    = 'itmms-look--zoom';
		}
		$shadow = is_string( $look['shadow'] ?? null ) ? $look['shadow'] : '';
		if ( isset( self::SHADOWS[ $shadow ] ) ) {
			$vars['shadow'] = self::SHADOWS[ $shadow ];
			$classes[]      = 'itmms-look--shadow';
		}
		if ( 'site' === ( $look['font'] ?? '' ) ) {
			$classes[] = 'itmms-look--site-font';
		}
		if ( 'title' === ( $look['top'] ?? '' ) || 'header' === ( $look['top'] ?? '' ) ) {
			$classes[] = 'itmms-look--no-' . $look['top'];
		}
		if ( 'phone' === ( $look['hide'] ?? '' ) || 'computer' === ( $look['hide'] ?? '' ) ) {
			$classes[] = 'itmms-look--hide-' . $look['hide'];
		}

		return [
			'vars'    => $vars,
			'classes' => $classes,
		];
	}

	/**
	 * Load the look stylesheet.
	 */
	public static function enqueue_style(): void {
		wp_enqueue_style( 'itmms-block-look', ITMMS_PLUGIN_URL . 'public/assets/css/block-look.css', [], ITMMS_VERSION );
	}

	/**
	 * The brand colour from the settings, or an empty string when it is the default.
	 */
	private static function brand_color(): string {
		$hex = self::hex( ITMMS_Settings::get_all()['brand_color'] ?? '' );
		return self::PRIMARY === $hex ? '' : $hex;
	}

	/**
	 * The colour widgets have when none is picked for the block.
	 */
	public static function site_primary(): string {
		return self::brand_color() ?: self::PRIMARY;
	}

	/**
	 * Colour every MasjidOS and MasjidOS Pro widget with the brand colour.
	 *
	 * `html` in the selectors wins over the widgets' own defaults whatever the
	 * stylesheet order, and still loses to a colour picked for a single block.
	 */
	public static function enqueue_brand_color(): void {
		$brand = self::brand_color();
		if ( '' === $brand || wp_style_is( 'itmms-brand', 'enqueued' ) ) {
			return;
		}

		$look  = self::build( [ 'primary' => $brand ] )['vars'];
		$roots = [];
		foreach ( [ 'qa', 'prayer', 'monthly', 'jumuah', 'announcements', 'events', 'duas', 'calendar', 'archive', 'verse', 'hadith', 'names', 'audio-quran', 'articles', 'minbar' ] as $name ) {
			$roots[] = 'html .itmms-public-' . $name;
		}
		foreach ( [ 'prayer', 'jumuah', 'monthly', 'announce', 'donate', 'campaign', 'ramadan', 'iftar', 'financials', 'collections', 'members', 'module', 'report' ] as $name ) {
			$roots[] = 'html .mos-pro-' . $name;
		}
		$roots[] = 'html .itmms-article-entry';

		$css = '';
		foreach ( $look as $name => $value ) {
			$css .= '--itmms-look-' . $name . ':' . $value . ';';
		}
		foreach ( [ 'public', 'qa', 'notice', 'events', 'duas', 'cal', 'archive', 'edu', 'minbar' ] as $prefix ) {
			$css .= '--itmms-' . $prefix . '-primary:' . $look['primary'] . ';--itmms-' . $prefix . '-primary-dark:' . $look['primary-dark'] . ';--itmms-' . $prefix . '-primary-deep:' . $look['primary-deep'] . ';';
		}
		foreach ( [ '--itmms-primary', '--mpro-teal', '--mos-report-accent' ] as $name ) {
			$css .= $name . ':' . $look['primary'] . ';';
		}
		foreach ( [ '--itmms-primary-dark', '--mpro-teal-dark' ] as $name ) {
			$css .= $name . ':' . $look['primary-dark'] . ';';
		}
		foreach ( [ 'today-bg' => '0.07', 'today-border' => '0.4', 'friday-bg' => '0.035' ] as $name => $alpha ) {
			$css .= '--itmms-cal-' . $name . ':rgba(' . $look['primary-rgb'] . ', ' . $alpha . ');';
		}

		wp_register_style( 'itmms-brand', false, [], ITMMS_VERSION );
		wp_enqueue_style( 'itmms-brand' );
		wp_add_inline_style( 'itmms-brand', implode( ',', $roots ) . '{' . $css . '}' );
	}

	/**
	 * Load the Styles tab controls in the editor.
	 */
	public static function enqueue_editor_assets(): void {
		wp_enqueue_script(
			'itmms-block-look',
			ITMMS_PLUGIN_URL . 'admin/assets/js/block-look.js',
			[ 'wp-hooks', 'wp-compose', 'wp-components', 'wp-block-editor', 'wp-data', 'wp-element', 'wp-i18n' ],
			ITMMS_VERSION,
			true
		);
	}

	/**
	 * Normalize a colour to #rrggbb, or return an empty string.
	 *
	 * @param mixed $value Raw colour.
	 */
	public static function hex( $value ): string {
		$hex = is_string( $value ) ? strtolower( trim( $value ) ) : '';
		if ( preg_match( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $hex, $m ) ) {
			return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
		}
		return preg_match( '/^#[0-9a-f]{6}$/', $hex ) ? $hex : '';
	}

	/**
	 * @return array<int,int>
	 */
	private static function rgb( string $hex ): array {
		return array_map( 'hexdec', str_split( substr( $hex, 1 ), 2 ) );
	}

	/**
	 * Mix two colours; `$share` is how much of the first one stays.
	 */
	public static function mix( string $first, string $second, float $share ): string {
		$a   = self::rgb( $first );
		$b   = self::rgb( $second );
		$out = '#';
		foreach ( $a as $i => $value ) {
			$out .= sprintf( '%02x', (int) round( $value * $share + $b[ $i ] * ( 1 - $share ) ) );
		}
		return $out;
	}

	private static function luminance( string $hex ): float {
		$channels = array_map(
			static function ( int $value ): float {
				$value /= 255;
				return $value <= 0.03928 ? $value / 12.92 : pow( ( $value + 0.055 ) / 1.055, 2.4 );
			},
			self::rgb( $hex )
		);
		return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
	}

	private static function contrast( string $first, string $second ): float {
		$a = self::luminance( $first );
		$b = self::luminance( $second );
		return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
	}

	/**
	 * Move a colour towards black or white until it reads on the surface.
	 */
	public static function readable( string $color, string $surface ): string {
		$target = self::contrast( '#000000', $surface ) >= self::contrast( '#ffffff', $surface ) ? '#000000' : '#ffffff';
		$result = $color;
		for ( $share = 0.9; $share > 0 && self::contrast( $result, $surface ) < 4.5; $share -= 0.1 ) {
			$result = self::mix( $color, $target, $share );
		}
		return $result;
	}
}
