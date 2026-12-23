<?php
/**
 * The look options of the MasjidOS blocks, for Elementor widgets.
 *
 * Values are saved as `look_*` widget settings. A widget without them renders
 * exactly as before, so pages made with an older version keep their design.
 *
 * @package MasjidOS
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;

/**
 * Class ITMMS_Elementor_Look
 */
final class ITMMS_Elementor_Look {

	/** Ready colour sets: main and accent colour. The site colour is no set at all. */
	private const SETS = [
		'emerald'  => [ '#176654', '#c59a2e' ],
		'teal'     => [ '#0e6377', '#d9a441' ],
		'navy'     => [ '#1f3f77', '#d4a72c' ],
		'maroon'   => [ '#7a2436', '#c9983a' ],
		'purple'   => [ '#553a80', '#cfa23a' ],
		'charcoal' => [ '#374151', '#c59a2e' ],
	];

	/** Colour controls that older versions had and the look options replace. */
	private const REPLACED = [ 'container_bg_color', 'card_bg_color', 'heading_color', 'heading_text_color', 'text_color' ];

	public static function init(): void {
		add_filter( 'elementor/widget/render_content', [ __CLASS__, 'apply' ], 10, 2 );
	}

	/**
	 * Add the look options to the Style tab.
	 *
	 * @param \Elementor\Widget_Base $widget Widget being set up.
	 */
	public static function register( $widget ): void {
		$widget->start_controls_section(
			'section_look_colors',
			[
				'label' => __( 'Colors', 'masjidos' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);
		$widget->add_control(
			'look_set',
			[
				'label'       => __( 'Color set', 'masjidos' ),
				'type'        => Controls_Manager::CHOOSE,
				'label_block' => true,
				'toggle'      => true,
				'options'     => [
					'emerald'  => self::swatch( 'emerald', __( 'Emerald', 'masjidos' ) ),
					'teal'     => self::swatch( 'teal', __( 'Teal', 'masjidos' ) ),
					'navy'     => self::swatch( 'navy', __( 'Navy', 'masjidos' ) ),
					'maroon'   => self::swatch( 'maroon', __( 'Maroon', 'masjidos' ) ),
					'purple'   => self::swatch( 'purple', __( 'Purple', 'masjidos' ) ),
					'charcoal' => self::swatch( 'charcoal', __( 'Charcoal', 'masjidos' ) ),
				],
				'description' => __( 'Without a set the widget has the brand color from the MasjidOS settings.', 'masjidos' ),
				'render_type' => 'template',
				'classes'     => 'itmms-look-sets',
			]
		);
		foreach ( [
			'primary' => __( 'Main color', 'masjidos' ),
			'accent'  => __( 'Accent color', 'masjidos' ),
			'bg'      => __( 'Background', 'masjidos' ),
			'text'    => __( 'Text', 'masjidos' ),
			'heading' => __( 'Title', 'masjidos' ),
		] as $key => $label ) {
			$widget->add_control(
				'look_' . $key,
				[
					'label'       => $label,
					'type'        => Controls_Manager::COLOR,
					'alpha'       => false,
					'global'      => [ 'active' => false ],
					'render_type' => 'template',
				]
			);
		}
		$widget->end_controls_section();

		$widget->start_controls_section(
			'section_look_layout',
			[
				'label' => __( 'Size and spacing', 'masjidos' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);
		self::choice(
			$widget,
			'top',
			__( 'Top section', 'masjidos' ),
			[
				''       => __( 'Show', 'masjidos' ),
				'title'  => __( 'Hide the title', 'masjidos' ),
				'header' => __( 'Hide the whole top section', 'masjidos' ),
			]
		);
		self::choice(
			$widget,
			'font',
			__( 'Font', 'masjidos' ),
			[
				''     => __( 'MasjidOS font', 'masjidos' ),
				'site' => __( 'Same as my website', 'masjidos' ),
			]
		);
		self::choice(
			$widget,
			'shadow',
			__( 'Shadow', 'masjidos' ),
			[
				''       => __( 'Default', 'masjidos' ),
				'none'   => __( 'None', 'masjidos' ),
				'soft'   => __( 'Soft', 'masjidos' ),
				'medium' => __( 'Medium', 'masjidos' ),
				'strong' => __( 'Strong', 'masjidos' ),
			]
		);
		foreach ( [
			'zoom'         => [ __( 'Overall size (%)', 'masjidos' ), 80, 150 ],
			'titleSize'    => [ __( 'Title size (px)', 'masjidos' ), 14, 64 ],
			'width'        => [ __( 'Maximum width (px)', 'masjidos' ), 280, 1600 ],
			'marginTop'    => [ __( 'Space above (px)', 'masjidos' ), 0, 160 ],
			'marginBottom' => [ __( 'Space below (px)', 'masjidos' ), 0, 160 ],
		] as $key => $range ) {
			$widget->add_control(
				'look_' . $key,
				[
					'label'       => $range[0],
					'type'        => Controls_Manager::SLIDER,
					'range'       => [
						'px' => [
							'min' => $range[1],
							'max' => $range[2],
						],
					],
					'render_type' => 'template',
				]
			);
		}
		$widget->end_controls_section();
	}

	/**
	 * Show an older colour control only while it still holds a value.
	 *
	 * @param \Elementor\Widget_Base $widget Widget being set up.
	 */
	public static function hide_replaced( $widget ): void {
		foreach ( self::REPLACED as $id ) {
			if ( $widget->get_controls( $id ) ) {
				$widget->update_control( $id, [ 'condition' => [ $id . '!' => '' ] ] );
			}
		}
	}

	/**
	 * Put the look on a rendered MasjidOS or MasjidOS Pro widget.
	 *
	 * @param string                 $content Rendered widget.
	 * @param \Elementor\Widget_Base $widget  Widget.
	 * @return string
	 */
	public static function apply( $content, $widget ) {
		if ( 0 !== strpos( (string) $widget->get_name(), 'masjidos_' ) ) {
			return $content;
		}
		$look = self::look( (array) $widget->get_settings_for_display() );
		return $look ? ITMMS_Block_Look::apply( (string) $content, $look ) : $content;
	}

	/**
	 * The `look` value of a block from widget settings.
	 *
	 * @param array<string,mixed> $settings Widget settings.
	 * @return array<string,mixed>
	 */
	public static function look( array $settings ): array {
		$look = [];
		$set  = self::SETS[ (string) ( $settings['look_set'] ?? '' ) ] ?? null;
		if ( $set ) {
			$look = [
				'primary' => $set[0],
				'accent'  => $set[1],
			];
		}
		foreach ( $settings as $key => $value ) {
			if ( 0 !== strpos( (string) $key, 'look_' ) || 'look_set' === $key ) {
				continue;
			}
			$value = is_array( $value ) ? ( $value['size'] ?? '' ) : $value;
			if ( '' !== $value && null !== $value ) {
				$look[ substr( $key, 5 ) ] = $value;
			}
		}
		return $look;
	}

	/**
	 * Widget settings from the `look` value of a block.
	 *
	 * @param array<string,mixed> $look Look.
	 * @return array<string,mixed>
	 */
	public static function settings( array $look ): array {
		$settings = [];
		foreach ( $look as $key => $value ) {
			$settings[ 'look_' . $key ] = is_int( $value ) ? [ 'unit' => 'px', 'size' => $value ] : $value;
		}
		return $settings;
	}

	/**
	 * @return array{title:string,icon:string}
	 */
	private static function swatch( string $id, string $title ): array {
		return [
			'title' => $title,
			'icon'  => 'itmms-swatch itmms-swatch--' . $id,
		];
	}

	/**
	 * @param \Elementor\Widget_Base $widget  Widget being set up.
	 * @param array<string,string>   $options Options.
	 */
	private static function choice( $widget, string $key, string $label, array $options ): void {
		$widget->add_control(
			'look_' . $key,
			[
				'label'       => $label,
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => $options,
				'render_type' => 'template',
			]
		);
	}
}
