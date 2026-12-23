<?php
/**
 * The ready-made designs of the template library, for Elementor.
 *
 * A design is a tree of blocks. This class turns it into Elementor containers
 * and widgets, so every text, picture and colour is editable there as well.
 *
 * @package MasjidOS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class ITMMS_Elementor_Templates
 */
final class ITMMS_Elementor_Templates {

	private const INK = '#14251f';

	/** Blocks whose widget has another name, or shares one widget with other blocks. */
	private const WIDGETS = [
		'masjidos/monthly-prayer-times' => [ 'masjidos_monthly_timetable', [] ],
		'masjidos/khutbah-archive'      => [ 'masjidos_minbar', [ 'mode' => 'archive' ] ],
		'masjidos/khatib-this-week'     => [ 'masjidos_minbar', [ 'mode' => 'khatib_this_week' ] ],
		'masjidos/upcoming-khutbah'     => [ 'masjidos_minbar', [ 'mode' => 'upcoming' ] ],
		'masjidos/khutbah-search'       => [ 'masjidos_minbar', [ 'mode' => 'search' ] ],
		'masjidos/ask-imam'             => [ 'masjidos_ask_imam', [ 'mode' => 'form' ] ],
		'masjidos/imam-answers'         => [ 'masjidos_ask_imam', [ 'mode' => 'answers' ] ],
		'masjidos/quran-verse'          => [ 'masjidos_education', [ 'content_type' => 'quran_verse' ], [ 'design' => 'design_classic_compact' ] ],
		'masjidos/hadith'               => [ 'masjidos_education', [ 'content_type' => 'hadith' ], [ 'design' => 'design_classic_compact' ] ],
		'masjidos/allah-names'          => [ 'masjidos_education', [ 'content_type' => 'allah_names' ], [ 'design' => 'design_names' ] ],
		'masjidos/audio-quran'          => [ 'masjidos_education', [ 'content_type' => 'audio_quran' ], [ 'design' => 'design_classic_compact' ] ],
		'masjidos/articles'             => [ 'masjidos_education', [ 'content_type' => 'articles' ], [ 'design' => 'design_articles', 'category' => 'article_category' ] ],
		'masjidos/duas-azkar'           => [ 'masjidos_education', [ 'content_type' => 'duas_azkar' ], [ 'design' => 'design_duas', 'category' => 'dua_category' ] ],
	];

	public static function init(): void {
		// Has to be known before WordPress sets up the toolbar.
		if ( isset( $_GET['itmms_preview'] ) ) {
			add_filter( 'show_admin_bar', '__return_false' );
		}
		add_action( 'template_redirect', [ __CLASS__, 'show_preview' ] );
	}

	/**
	 * Designs need Elementor's containers, which older sites may have turned off.
	 */
	public static function is_supported(): bool {
		return did_action( 'elementor/loaded' )
			&& isset( \Elementor\Plugin::$instance->experiments )
			&& \Elementor\Plugin::$instance->experiments->is_feature_active( 'container' );
	}

	/* ------------------------------------------------------ Tree to elements */

	/**
	 * Elementor elements of a design.
	 *
	 * @param array<int,mixed> $tree  Blocks.
	 * @param string           $color Text colour the blocks inherit.
	 * @return array<int,array<string,mixed>>
	 */
	public static function convert( array $tree, string $color = self::INK ): array {
		$elements  = [];
		$questions = [];
		foreach ( $tree as $block ) {
			if ( 'core/details' === $block[0] ) {
				$questions[] = $block;
				continue;
			}
			if ( $questions ) {
				$elements[] = self::questions( $questions );
				$questions  = [];
			}
			$element = self::element( (string) $block[0], (array) $block[1], $block[2] ?? [], $color );
			if ( $element ) {
				$elements[] = $element;
			}
		}
		if ( $questions ) {
			$elements[] = self::questions( $questions );
		}
		return $elements;
	}

	/**
	 * @param array<string,mixed> $a     Block attributes.
	 * @param array<int,mixed>    $inner Inner blocks.
	 * @return array<string,mixed>|null
	 */
	private static function element( string $name, array $a, array $inner, string $color ): ?array {
		$style = $a['style'] ?? [];
		$color = $style['color']['text'] ?? $color;

		switch ( $name ) {
			case 'core/group':
				return self::container( self::box( $a ), self::convert( $inner, $color ) );

			case 'core/cover':
				$settings = [
					'content_width'                 => 'boxed',
					'boxed_width'                   => self::size( 1120 ),
					'min_height'                    => self::size( (int) ( $a['minHeight'] ?? 460 ) ),
					'flex_justify_content'          => 'center',
					'background_background'         => 'classic',
					'background_image'              => [ 'url' => $a['url'], 'id' => '', 'alt' => $a['alt'] ?? '' ],
					'background_position'           => 'center center',
					'background_size'               => 'cover',
					'background_overlay_background' => 'classic',
					'background_overlay_color'      => $a['customOverlayColor'],
					'background_overlay_opacity'    => [ 'unit' => 'px', 'size' => $a['dimRatio'] / 100 ],
				] + self::sides( 'padding', [ 'top' => '48px', 'right' => '20px', 'bottom' => '48px', 'left' => '20px' ] );
				return self::container( array_merge( self::box( $a ), $settings ), self::convert( $inner, '#ffffff' ) );

			case 'core/columns':
				return self::columns( $a, $inner, $color );

			case 'core/heading':
				return self::widget(
					'heading',
					[
						'title'       => $a['content'],
						'header_size' => 'h' . (int) ( $a['level'] ?? 2 ),
						'title_color' => $color,
					] + self::type( 'typography', $style ),
					$a
				);

			case 'core/paragraph':
				return self::widget(
					'text-editor',
					[
						'editor'     => '<p>' . $a['content'] . '</p>',
						'text_color' => $color,
					] + self::type( 'typography', $style ),
					$a
				);

			case 'core/list':
				$items = '';
				foreach ( $inner as $item ) {
					$items .= '<li>' . $item[1]['content'] . '</li>';
				}
				return self::widget( 'text-editor', [ 'editor' => '<ul class="' . esc_attr( $a['className'] ?? '' ) . '">' . $items . '</ul>' ] );

			case 'core/buttons':
				return self::buttons( $a, $inner );

			case 'core/image':
				return self::widget(
					'image',
					[
						'image'      => [ 'url' => $a['url'], 'id' => '', 'alt' => $a['alt'] ?? '' ],
						'image_size' => 'full',
					],
					$a
				);

			case 'core/embed':
				// Empty until the masjid adds its own link.
				return self::widget( 'video', [ 'youtube_url' => '' ] );
		}

		return self::module( $name, $a );
	}

	/**
	 * A MasjidOS widget.
	 *
	 * @param array<string,mixed> $a Block attributes.
	 * @return array<string,mixed>|null
	 */
	private static function module( string $name, array $a ): ?array {
		if ( 0 !== strpos( $name, 'masjidos' ) ) {
			return null;
		}
		$rule = self::WIDGETS[ $name ] ?? [ str_replace( [ '-', '/' ], '_', $name ), [] ];
		if ( ! \Elementor\Plugin::$instance->widgets_manager->get_widget_types( $rule[0] ) ) {
			return null;
		}

		$look = (array) ( $a['look'] ?? [] );
		unset( $a['look'] );
		$settings = $rule[1];
		foreach ( $a as $key => $value ) {
			$settings[ $rule[2][ $key ] ?? $key ] = $value;
		}
		return self::widget( $rule[0], $settings + ITMMS_Elementor_Look::settings( $look ) );
	}

	/**
	 * Columns beside each other, below each other on a phone.
	 *
	 * @param array<string,mixed> $a     Block attributes.
	 * @param array<int,mixed>    $inner Columns.
	 * @return array<string,mixed>
	 */
	private static function columns( array $a, array $inner, string $color ): array {
		$count   = max( 1, count( $inner ) );
		$is_many = $count > 2;
		$is_card = false !== strpos( (string) ( $a['className'] ?? '' ), 'itmms-tpl-cards' );
		$columns = [];
		foreach ( $inner as $column ) {
			$own   = (array) $column[1];
			$size  = isset( $own['width'] ) ? (float) $own['width'] : round( 100 / $count, 2 );
			$width = [
				'content_width' => 'full',
				'width'         => [ 'unit' => '%', 'size' => $size ],
				'width_tablet'  => [ 'unit' => '%', 'size' => $is_many ? 47 : $size ],
				'width_mobile'  => [ 'unit' => '%', 'size' => 100 ],
			];

			// A column with nothing but one card is the card.
			$only = 1 === count( $column[2] ) && 'core/group' === $column[2][0][0] ? $column[2][0] : null;
			$columns[] = $only
				? self::container( array_merge( self::box( (array) $only[1] ), $width ), self::convert( $only[2], $only[1]['style']['color']['text'] ?? $color ) )
				: self::container( array_merge( self::box( [] ), $width ), self::convert( $column[2], $color ) );
		}

		return self::container(
			array_merge(
				self::box( $a ),
				[
					'flex_direction'        => 'row',
					'flex_direction_mobile' => 'column',
					'flex_wrap'             => 'nowrap',
					'flex_wrap_tablet'      => $is_many ? 'wrap' : 'nowrap',
					'flex_align_items'      => $is_card ? 'stretch' : ( 'top' === ( $a['verticalAlignment'] ?? '' ) ? 'flex-start' : 'center' ),
					'flex_gap'              => self::gap( $is_card ? 24 : 48 ),
					'flex_gap_tablet'       => self::gap( $is_card ? 20 : 32 ),
					'flex_gap_mobile'       => self::gap( $is_card ? 20 : 32 ),
				]
			),
			$columns
		);
	}

	/**
	 * @param array<string,mixed> $a     Block attributes.
	 * @param array<int,mixed>    $inner Buttons.
	 * @return array<string,mixed>
	 */
	private static function buttons( array $a, array $inner ): array {
		$class    = (string) ( $a['className'] ?? '' );
		$is_chips = false !== strpos( $class, 'itmms-tpl-chips' );
		$is_end   = false !== strpos( $class, 'itmms-tpl-end' );
		$widgets  = [];
		foreach ( $inner as $button ) {
			$own   = (array) $button[1];
			$style = $own['style'] ?? [];
			if ( $is_chips ) {
				$style = [
					'color'      => [ 'background' => '#ffffff', 'text' => self::INK ],
					'border'     => [ 'radius' => '8px' ],
					'typography' => [ 'fontSize' => '16px', 'fontWeight' => '600' ],
					'spacing'    => [ 'padding' => [ 'top' => '12px', 'right' => '18px', 'bottom' => '12px', 'left' => '18px' ] ],
				];
			}
			$settings = [
				'text'              => $own['text'],
				'link'              => [ 'url' => $own['url'], 'is_external' => '', 'nofollow' => '' ],
				'background_color'  => $style['color']['background'] ?? '#ffffff',
				'button_text_color' => $style['color']['text'] ?? self::INK,
			];
			if ( $is_chips ) {
				$settings += [
					'border_border' => 'solid',
					'border_width'  => self::same( 1 ),
					'border_color'  => '#c4cbc8',
				];
			}
			$settings += [ 'border_radius' => self::same( (int) ( $style['border']['radius'] ?? 8 ) ) ]
				+ self::sides( 'text_padding', $style['spacing']['padding'] ?? [] )
				+ self::type( 'typography', $style );
			$widgets[] = self::widget( 'button', $settings, $own );
		}

		$settings = [
			'flex_direction' => 'row',
			'flex_wrap'      => 'wrap',
			'flex_gap'       => self::gap( $is_chips ? 8 : 12 ),
		];
		if ( $is_end ) {
			$settings['flex_justify_content']        = 'flex-end';
			$settings['flex_justify_content_mobile'] = 'flex-start';
		}
		return self::container( array_merge( self::box( $a ), $settings ), $widgets );
	}

	/**
	 * Questions that open on tap, as one accordion.
	 *
	 * @param array<int,mixed> $blocks Details blocks.
	 * @return array<string,mixed>
	 */
	private static function questions( array $blocks ): array {
		$tabs = [];
		foreach ( $blocks as $block ) {
			$answer = '';
			foreach ( $block[2] as $paragraph ) {
				$answer .= '<p>' . ( $paragraph[1]['content'] ?? '' ) . '</p>';
			}
			$tabs[] = [
				'_id'         => self::id(),
				'tab_title'   => $block[1]['summary'],
				'tab_content' => $answer,
			];
		}
		return self::widget(
			'accordion',
			[
				'tabs'             => $tabs,
				'title_html_tag'   => 'h3',
				'border_width'     => self::size( 1 ),
				'border_color'     => '#ccd3d0',
				'title_color'      => self::INK,
				'tab_active_color' => self::INK,
				'content_color'    => '#46584f',
				'icon_align'       => 'right',
				'_css_classes'     => 'itmms-tpl-faq',
			] + self::type( 'title_typography', [ 'typography' => [ 'fontSize' => '20px', 'fontWeight' => '600', 'lineHeight' => '1.4' ] ] )
			+ self::type( 'content_typography', [ 'typography' => [ 'fontSize' => '18px', 'lineHeight' => '1.6' ] ] )
		);
	}

	/* -------------------------------------------------------------- Settings */

	/**
	 * Container settings of a group.
	 *
	 * @param array<string,mixed> $a Block attributes.
	 * @return array<string,mixed>
	 */
	private static function box( array $a ): array {
		$style    = $a['style'] ?? [];
		$class    = trim( (string) ( $a['className'] ?? '' ) );
		// A band as wide as the window has a width of 100%.
		$is_band  = 'constrained' === ( $a['layout']['type'] ?? '' ) && 'px' === substr( (string) $a['layout']['contentSize'], -2 );
		$settings = [
			'content_width'  => $is_band ? 'boxed' : 'full',
			'flex_direction' => 'column',
			// Texts that belong together stand closer to each other.
			'flex_gap'       => self::gap( preg_match( '/(^|\s)(itmms-tpl-card|mos-pro-d-(head|hadith|line))(\s|$)/', $class ) ? 10 : 20 ),
		];
		if ( $is_band ) {
			$settings['boxed_width'] = self::size( (int) $a['layout']['contentSize'] );
		} else {
			$settings['width'] = [ 'unit' => '%', 'size' => 100 ];
		}
		$settings += self::sides( 'padding', $style['spacing']['padding'] ?? [] );

		// Widgets take over the text colour, which containers have no setting for.
		if ( isset( $style['color']['text'] ) ) {
			$class .= '#ffffff' === $style['color']['text'] ? ' itmms-tpl-on-dark' : ' itmms-tpl-on-light';
		}
		if ( '' !== $class ) {
			$settings['css_classes'] = trim( $class );
		}
		if ( isset( $a['anchor'] ) ) {
			$settings['_element_id'] = $a['anchor'];
		}
		if ( isset( $style['color']['background'] ) ) {
			$settings['background_background'] = 'classic';
			$settings['background_color']      = $style['color']['background'];
		}
		if ( isset( $style['border']['radius'] ) ) {
			$settings['border_radius'] = self::same( (int) $style['border']['radius'] );
		}
		if ( isset( $style['border']['width'] ) ) {
			$settings['border_border'] = 'solid';
			$settings['border_width']  = self::same( (int) $style['border']['width'] );
			$settings['border_color']  = $style['border']['color'] ?? '#d5dfdb';
		}
		return $settings;
	}

	/**
	 * Font settings of a text.
	 *
	 * @param array<string,mixed> $style Block style.
	 * @return array<string,mixed>
	 */
	private static function type( string $prefix, array $style ): array {
		$type     = $style['typography'] ?? [];
		$settings = [ $prefix . '_typography' => 'custom' ];
		if ( isset( $type['fontSize'] ) ) {
			foreach ( self::steps( $type['fontSize'] ) as $device => $size ) {
				$settings[ $prefix . '_font_size' . $device ] = self::size( $size );
			}
		}
		if ( isset( $type['fontWeight'] ) ) {
			$settings[ $prefix . '_font_weight' ] = $type['fontWeight'];
		}
		if ( isset( $type['lineHeight'] ) ) {
			$settings[ $prefix . '_line_height' ] = [ 'unit' => 'em', 'size' => (float) $type['lineHeight'] ];
		}
		return $settings;
	}

	/**
	 * Padding on each screen size.
	 *
	 * @param array<string,string> $values Sides.
	 * @return array<string,mixed>
	 */
	private static function sides( string $key, array $values ): array {
		$settings = [];
		foreach ( [ '', '_tablet', '_mobile' ] as $device ) {
			$box = [ 'unit' => 'px', 'isLinked' => false ];
			foreach ( [ 'top', 'right', 'bottom', 'left' ] as $side ) {
				$steps        = self::steps( $values[ $side ] ?? '0' );
				$box[ $side ] = (string) ( $steps[ $device ] ?? $steps[''] );
			}
			if ( '' === $device || $box !== $settings[ $key ] ) {
				$settings[ $key . $device ] = $box;
			}
		}
		return $settings;
	}

	/**
	 * A CSS size for computers, and for tablets and phones when it shrinks there.
	 *
	 * @return array<string,int>
	 */
	private static function steps( string $value ): array {
		if ( preg_match( '/^clamp\(\s*(\d+)px\s*,[^,]+,\s*(\d+)px\s*\)$/', $value, $m ) ) {
			return [
				''        => (int) $m[2],
				'_tablet' => (int) round( ( $m[1] + $m[2] ) / 2 ),
				'_mobile' => (int) $m[1],
			];
		}
		return [ '' => (int) $value ];
	}

	/**
	 * @return array{unit:string,size:int}
	 */
	private static function size( int $size ): array {
		return [ 'unit' => 'px', 'size' => $size ];
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function same( int $size ): array {
		$side = (string) $size;
		return [ 'unit' => 'px', 'top' => $side, 'right' => $side, 'bottom' => $side, 'left' => $side, 'isLinked' => true ];
	}

	/**
	 * @return array<string,mixed>
	 */
	private static function gap( int $size ): array {
		return [ 'unit' => 'px', 'size' => $size, 'column' => (string) $size, 'row' => (string) $size, 'isLinked' => true ];
	}

	/* -------------------------------------------------------------- Elements */

	/**
	 * @param array<string,mixed>            $settings Settings.
	 * @param array<int,array<string,mixed>> $elements Elements inside.
	 * @return array<string,mixed>
	 */
	private static function container( array $settings, array $elements ): array {
		foreach ( $elements as $i => $element ) {
			if ( 'container' === $element['elType'] ) {
				$elements[ $i ]['isInner'] = true;
			}
		}
		return [
			'id'       => self::id(),
			'elType'   => 'container',
			'isInner'  => false,
			'settings' => $settings,
			'elements' => $elements,
		];
	}

	/**
	 * @param array<string,mixed> $settings Settings.
	 * @param array<string,mixed> $a        Block attributes with an own class.
	 * @return array<string,mixed>
	 */
	private static function widget( string $type, array $settings, array $a = [] ): array {
		if ( ! empty( $a['className'] ) ) {
			$settings['_css_classes'] = $a['className'];
		}
		return [
			'id'         => self::id(),
			'elType'     => 'widget',
			'widgetType' => $type,
			'settings'   => $settings,
			'elements'   => [],
		];
	}

	private static function id(): string {
		return substr( md5( uniqid( (string) wp_rand(), true ) ), 0, 7 );
	}

	/* --------------------------------------------------------------- Preview */

	/** Address of a design's preview, without the design itself. */
	public static function preview_url(): string {
		return add_query_arg( 'itmms_preview', wp_create_nonce( 'itmms_design_preview' ), home_url( '/' ) );
	}

	/**
	 * Show a design the way Elementor will, without saving a page.
	 */
	public static function show_preview(): void {
		if ( ! isset( $_GET['itmms_preview'], $_GET['design'] ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_posts' ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['itmms_preview'] ) ), 'itmms_design_preview' ) ) {
			wp_die( esc_html__( 'This preview is no longer valid. Open the template library again.', 'masjidos' ), '', [ 'response' => 403 ] );
		}

		$template = ITMMS_Templates::all()[ sanitize_key( wp_unslash( $_GET['design'] ) ) ] ?? [];
		$language = sanitize_key( wp_unslash( $_GET['language'] ?? '' ) );
		$color    = sanitize_text_field( wp_unslash( $_GET['color'] ?? '' ) );
		if ( empty( $template['build'] ) || ! self::is_supported() ) {
			wp_die( esc_html__( 'This design was not found.', 'masjidos' ), '', [ 'response' => 404 ] );
		}
		if ( ! in_array( $language, ITMMS_Settings::ui_language_codes(), true ) ) {
			$language = ITMMS_Settings::ui_language();
		}

		$elements = self::convert( (array) ITMMS_Templates::build( $template['build'], $color, $language ) );
		require_once __DIR__ . '/class-itmms-elementor-preview-css.php';

		ITMMS_Templates::enqueue_front();
		add_action(
			'wp_enqueue_scripts',
			static function (): void {
				\Elementor\Plugin::$instance->frontend->enqueue_styles();
				\Elementor\Plugin::$instance->frontend->enqueue_scripts();
			}
		);
		$css = new ITMMS_Elementor_Preview_CSS( $elements );

		nocache_headers();
		require ITMMS_PLUGIN_DIR . 'includes/elementor/preview.php';
		exit;
	}

	/**
	 * Print the elements of a design.
	 *
	 * @param array<int,array<string,mixed>> $elements Elements.
	 */
	public static function render( array $elements ): void {
		echo '<div class="elementor elementor-0">';
		foreach ( $elements as $data ) {
			$element = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $data );
			if ( $element ) {
				$element->print_element();
			}
		}
		echo '</div>';
	}
}
