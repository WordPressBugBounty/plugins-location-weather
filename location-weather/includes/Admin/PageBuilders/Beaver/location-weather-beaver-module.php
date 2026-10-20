<?php
/**
 * Beaver Builder - Location Weather Module
 *
 * @package Location_Weather
 * @since 3.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Cannot access directly.
}

/**
 * Location Weather Beaver Builder Module.
 *
 * Registers a custom module in Beaver Builder with a
 * Select field to choose and render a Location Weather
 * saved template via shortcode.
 */
class SP_LW_Beaver_Weather_Module extends FLBuilderModule {

	/**
	 * Constructor - defines module properties.
	 */
	public function __construct() {
		parent::__construct(
			array(
				// Module name shown in the builder panel.
				'name'            => __( 'Location Weather', 'location-weather' ),

				// Short description shown on hover.
				'description'     => __( 'Display a Location Weather saved template.', 'location-weather' ),

				// Module category in the builder panel.
				'category'        => __( 'SP Plugins', 'location-weather' ),

				// Folder path to this module's files.
				// frontend.php must be inside this directory.
				'dir'             => plugin_dir_path( __FILE__ ),

				// URL path to this module's files.
				'url'             => plugin_dir_url( __FILE__ ),

				// Module icon (SVG).
				'icon'            => $this->get_module_icon(),

				// Editor export enabled.
				'editor_export'   => true,

				// Module is enabled by default.
				'enabled'         => true,

				// Partial refresh on setting change (no full reload).
				'partial_refresh' => true,
			)
		);

		// Enqueue scripts for page builder.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	/**
	 * Get module icon SVG.
	 *
	 * @since 3.1.0
	 *
	 * @return string SVG icon content.
	 */
	private function get_module_icon() {
		$icon_path = plugin_dir_path( __FILE__ ) . 'icon.svg';
		if ( file_exists( $icon_path ) ) {
			return file_get_contents( $icon_path );
		}
		return 'ti-cloud'; // Fallback icon.
	}

	/**
	 * Enqueue scripts for Beaver Builder.
	 *
	 * @return void
	 */
	public function enqueue_scripts() {
		// Only load in Beaver builder editor.
		if ( ! FLBuilderModel::is_builder_active() ) {
			return;
		}

		$suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

		// Register and enqueue main scripts.
		if ( ! wp_script_is( 'splw-scripts', 'registered' ) ) {
			wp_register_script(
				'splw-scripts',
				LOCATION_WEATHER_ASSETS . '/js/lw-scripts' . $suffix . '.js',
				array( 'jquery' ),
				LOCATION_WEATHER_VERSION,
				true
			);
		}
		wp_enqueue_script( 'splw-scripts' );

		// Register and enqueue swiper.
		if ( ! wp_script_is( 'splw-swiper-scripts', 'registered' ) ) {
			wp_register_script(
				'splw-swiper-scripts',
				LOCATION_WEATHER_ASSETS . '/js/swiper' . $suffix . '.js',
				array( 'jquery' ),
				LOCATION_WEATHER_VERSION,
				true
			);
		}
		wp_enqueue_script( 'splw-swiper-scripts' );

		// Register and enqueue block scripts.
		if ( ! wp_script_is( 'spl-weather-block-script', 'registered' ) ) {
			wp_register_script(
				'spl-weather-block-script',
				LOCATION_WEATHER_URL . '/includes/Blocks/assets/js/script' . $suffix . '.js',
				array(),
				LOCATION_WEATHER_VERSION,
				true
			);
		}
		wp_enqueue_script( 'spl-weather-block-script' );

		// Add inline script for Beaver builder change events.
		wp_add_inline_script(
			'spl-weather-block-script',
			'jQuery(document).ready(function($) {
				// Re-initialize scripts when Beaver builder updates elements
				function reinitSplwScripts() {
					setTimeout(function() {
						if (typeof window.initializeSplWeatherBlocks === "function") {
							window.initializeSplWeatherBlocks();
						}
					}, 500);
				}

				// Listen for Beaver builder module updates
				$(document).on("fl-builder-preview-render", function() {
					reinitSplwScripts();
				});

				// Listen for Beaver builder layout changes
				$(document).on("fl-builder-layout-rendered", function() {
					reinitSplwScripts();
				});

				// Also observe DOM changes as fallback
				var observer = new MutationObserver(function(mutations) {
					mutations.forEach(function(mutation) {
						if (mutation.addedNodes.length) {
							for (var i = 0; i < mutation.addedNodes.length; i++) {
								var node = mutation.addedNodes[i];
								if (node.nodeType === 1) {
									if ($(node).hasClass("splw-beaver-weather-wrapper") || $(node).find(".splw-beaver-weather-wrapper").length) {
										reinitSplwScripts();
										break;
									}
								}
							}
						}
					});
				});

				// Start observing the document for changes
				if (document.body) {
					observer.observe(document.body, { childList: true, subtree: true });
				}
			});'
		);

		// Register and enqueue main styles.
		if ( ! wp_style_is( 'splw_index_style', 'registered' ) ) {
			wp_register_style(
				'splw_index_style',
				LOCATION_WEATHER_URL . '/includes/Blocks/build/style-index.css',
				array(),
				LOCATION_WEATHER_VERSION,
				'all'
			);
		}
		wp_enqueue_style( 'splw_index_style' );
	}
}


/**
 * Initialize and register the Beaver Builder module.
 *
 * All registration must happen inside this function so that
 * FLBuilder is guaranteed to be available at call time.
 *
 * @return void
 */
function splw_beaver_init_module() {

	// Check if Beaver Builder is active.
	if ( ! class_exists( 'FLBuilder' ) ) {
		return;
	}

	// Check if integration is enabled in dashboard settings.
	$options = get_option( 'splw_integrations_options', array() );
	$beaver_enabled = true;

	// Find the beaver integration setting.
	if ( ! empty( $options ) ) {
		foreach ( $options as $option ) {
			if ( isset( $option['id'] ) && 'beaver' === $option['id'] ) {
				$beaver_enabled = isset( $option['enabled'] ) ? (bool) $option['enabled'] : true;
				break;
			}
		}
	}

	if ( ! $beaver_enabled ) {
		return;
	}

	// Get saved templates list.
	$templates = splw_beaver_get_templates_list();

	// Register the module class together with its settings fields.
	// FLBuilder::register_module() must receive both the class name
	// and the settings array — never call it without arguments.
	FLBuilder::register_module(
		'SP_LW_Beaver_Weather_Module',
		array(
			'general' => array(
				'title'    => __( 'General', 'location-weather' ),
				'sections' => array(
					'content' => array(
						'title'  => __( 'Location Weather', 'location-weather' ),
						'fields' => array(
							'template_id' => array(
								'type'    => 'select',
								'label'   => __( 'Saved Templates', 'location-weather' ),
								'default' => '',
								'options' => $templates,
								'help'    => __( 'Please Select a Saved Template', 'location-weather' ),
							),
						),
					),
				),
			),
		)
	);
}

// Use Beaver Builder's own hook to load modules at the right time.
add_action( 'init', 'splw_beaver_init_module' );

/**
 * Get saved templates list for Beaver Builder module.
 *
 * @since 3.1.0
 *
 * @return array Templates list.
 */
function splw_beaver_get_templates_list() {
	$templates = array(
		'' => __( '- Select Template -', 'location-weather' ),
	);

	$query = new WP_Query(
		array(
			'post_type'      => 'spl_weather_template',
			'post_status'    => 'publish',
			'posts_per_page' => 10000,
		)
	);

	if ( $query->have_posts() ) {
		foreach ( $query->posts as $post ) {
			$templates[ $post->ID ] = ! empty( $post->post_title )
				? $post->post_title
				: '#' . $post->ID;
		}
	}
	krsort( $templates );
	return $templates;
}
