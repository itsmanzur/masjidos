<?php
/**
 * Elementor integration orchestrator for MasjidOS.
 *
 * @package MasjidOS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class ITMMS_Elementor
 */
final class ITMMS_Elementor {

	/** @var self|null Singleton instance. */
	private static ?self $instance = null;

	/**
	 * Get singleton instance.
	 */
	public static function get_instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {}

	/**
	 * Initialize Elementor hooks.
	 */
	public function init(): void {
		require_once ITMMS_PLUGIN_DIR . 'includes/elementor/class-itmms-elementor-look.php';
		require_once ITMMS_PLUGIN_DIR . 'includes/elementor/class-itmms-elementor-templates.php';
		ITMMS_Elementor_Look::init();
		ITMMS_Elementor_Templates::init();

		add_action( 'elementor/elements/categories_registered', [ $this, 'register_category' ] );
		add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );
		add_action( 'elementor/editor/after_enqueue_scripts', [ $this, 'enqueue_editor_assets' ] );
		add_action( 'elementor/preview/enqueue_styles', [ $this, 'enqueue_preview_assets' ] );
	}

	/**
	 * Buttons in a widget's settings that open the editor for its module data.
	 *
	 * @param \Elementor\Widget_Base          $widget  Widget being set up.
	 * @param array<string,array<string,mixed>> $modules Condition of the button by module id.
	 */
	public static function add_data_buttons( $widget, array $modules ): void {
		foreach ( $modules as $id => $condition ) {
			if ( ! ITMMS_Editor_Data::can_edit( $id ) ) {
				continue;
			}
			$widget->add_control(
				'itmms_edit_' . $id,
				[
					'type'        => \Elementor\Controls_Manager::BUTTON,
					'label'       => __( 'Information of this widget', 'masjidos' ),
					'show_label'  => false,
					'text'        => __( 'Edit information', 'masjidos' ),
					'button_type' => 'default',
					'event'       => 'itmms:edit:' . $id,
					'classes'     => 'itmms-edit-data',
					'condition'   => $condition,
				]
			);
		}
	}

	/**
	 * Register MasjidOS category in Elementor.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elements manager instance.
	 */
	public function register_category( $elements_manager ): void {
		$elements_manager->add_category(
			'masjidos',
			[
				'title' => __( 'MasjidOS', 'masjidos' ),
				'icon'  => 'eicon-apps',
			]
		);
	}

	/**
	 * Register MasjidOS widgets.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Widgets manager instance.
	 */
	public function register_widgets( $widgets_manager ): void {
		require_once ITMMS_PLUGIN_DIR . 'includes/elementor/class-itmms-elementor-widget-base.php';
		require_once ITMMS_PLUGIN_DIR . 'includes/elementor/widgets/class-itmms-elementor-prayer-times.php';
		require_once ITMMS_PLUGIN_DIR . 'includes/elementor/widgets/class-itmms-elementor-monthly-timetable.php';
		require_once ITMMS_PLUGIN_DIR . 'includes/elementor/widgets/class-itmms-elementor-jumuah.php';
		require_once ITMMS_PLUGIN_DIR . 'includes/elementor/widgets/class-itmms-elementor-announcements.php';
		require_once ITMMS_PLUGIN_DIR . 'includes/elementor/widgets/class-itmms-elementor-events.php';
		require_once ITMMS_PLUGIN_DIR . 'includes/elementor/widgets/class-itmms-elementor-islamic-calendar.php';
		require_once ITMMS_PLUGIN_DIR . 'includes/elementor/widgets/class-itmms-elementor-minbar.php';
		require_once ITMMS_PLUGIN_DIR . 'includes/elementor/widgets/class-itmms-elementor-ask-imam.php';
		require_once ITMMS_PLUGIN_DIR . 'includes/elementor/widgets/class-itmms-elementor-education.php';
		require_once ITMMS_PLUGIN_DIR . 'includes/elementor/widgets/class-itmms-elementor-custom-duas.php';

		$widgets_manager->register( new ITMMS_Elementor_Prayer_Times() );
		$widgets_manager->register( new ITMMS_Elementor_Monthly_Timetable() );
		$widgets_manager->register( new ITMMS_Elementor_Jumuah() );
		$widgets_manager->register( new ITMMS_Elementor_Announcements() );
		$widgets_manager->register( new ITMMS_Elementor_Events() );
		$widgets_manager->register( new ITMMS_Elementor_Islamic_Calendar() );
		$widgets_manager->register( new ITMMS_Elementor_Minbar() );
		$widgets_manager->register( new ITMMS_Elementor_Ask_Imam() );
		$widgets_manager->register( new ITMMS_Elementor_Education() );
		$widgets_manager->register( new ITMMS_Elementor_Custom_Duas() );
	}

	/**
	 * Load the template library and the data editor in the Elementor editor.
	 */
	public function enqueue_editor_assets(): void {
		ITMMS_Public::get_instance()->register_data_editor();
		wp_enqueue_style( 'itmms-block-data' );
		wp_enqueue_style( 'itmms-elementor-editor', ITMMS_PLUGIN_URL . 'admin/assets/css/elementor-editor.css', [ 'wp-components' ], ITMMS_VERSION );
		wp_enqueue_script(
			'itmms-elementor-editor',
			ITMMS_PLUGIN_URL . 'admin/assets/js/elementor-editor.js',
			[ 'jquery', 'itmms-block-data', 'wp-components', 'wp-element', 'wp-i18n', 'wp-url' ],
			ITMMS_VERSION,
			true
		);
		// The data editor needs it too, to know that it is not in the block editor.
		wp_localize_script(
			'itmms-block-data',
			'itmmsElementor',
			[
				'modules'       => array_keys( array_filter( ITMMS_Editor_Data::permissions() ) ),
				'previewUrl'    => ITMMS_Elementor_Templates::preview_url(),
				'hasContainers' => ITMMS_Elementor_Templates::is_supported(),
				'featuresUrl'   => admin_url( 'admin.php?page=elementor-settings#tab-experiments' ),
			]
		);
		ITMMS_Templates::enqueue_library_assets( [ 'itmms-elementor-editor' ], 'elementor_header_footer' );

		/**
		 * Fires after the MasjidOS scripts were added to the Elementor editor.
		 */
		do_action( 'masjidos_elementor_editor_assets' );
	}

	/**
	 * Load the public styles inside the preview, for widgets added after the page was loaded.
	 */
	public function enqueue_preview_assets(): void {
		wp_enqueue_style( 'itmms-fonts', ITMMS_PLUGIN_URL . 'public/assets/css/tv-fonts.css', [], ITMMS_VERSION );
		wp_enqueue_style( 'itmms-public', ITMMS_PLUGIN_URL . 'public/assets/css/public.css', [ 'itmms-fonts' ], ITMMS_VERSION );
		wp_enqueue_script( 'itmms-public', ITMMS_PLUGIN_URL . 'public/assets/js/public.js', [], ITMMS_VERSION, true );
		wp_enqueue_style( 'itmms-elementor-editor', ITMMS_PLUGIN_URL . 'admin/assets/css/elementor-editor.css', [], ITMMS_VERSION );
		ITMMS_Block_Look::enqueue_style();
		ITMMS_Block_Look::enqueue_brand_color();
		ITMMS_Templates::enqueue_style();
	}
}
