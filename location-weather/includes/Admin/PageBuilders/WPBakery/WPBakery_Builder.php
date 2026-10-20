<?php
/**
 * WPBakery Integration
 *
 * @package     Location_Weather
 * @subpackage  Location_Weather/Admin/PageBuilders
 * @since       3.2.0
 */

namespace ShapedPlugin\Weather\Admin\PageBuilders\WPBakery;

use ShapedPlugin\Weather\Admin\PageBuilders\Base\Base_Page_Builder;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Register Location Weather element with WPBakery.
 *
 * @since 3.1.0
 * @return void
 */
function splw_wpbakery_register_element() {

	// Check if WPBakery is active.
	if ( ! defined( 'WPB_VC_VERSION' ) ) {
		return;
	}

	// Check if integration is enabled.
	$settings         = get_option( 'splw_page_builder_settings', array() );
	$wpbakery_enabled = isset( $settings['wpbakery_enabled'] ) ? (bool) $settings['wpbakery_enabled'] : true;

	if ( ! $wpbakery_enabled ) {
		return;
	}

	vc_map(
		array(
			// ── Basic Info ────────────────────────────────────────────────
			'name'        => esc_html__( 'Location Weather', 'location-weather' ),
			'base'        => 'vc_location_weather',
			'description' => esc_html__( 'Display location weather from saved template', 'location-weather' ),
			'category'    => esc_html__( 'Location Weather', 'location-weather' ),
			'icon'        => 'splw-bricks-icon',

			// ── Fields (Params) ───────────────────────────────────────────
			'params'      => array(

				// Select field to choose a template.
				array(
					'type'        => 'dropdown',
					'heading'     => esc_html__( 'Saved Template', 'location-weather' ),
					'param_name'  => 'template_id',
					'value'       => splw_wpbakery_get_template_list(),
					'std'         => 'none',
					'description' => esc_html__( 'Select a saved template to display', 'location-weather' ),
					'save_always' => true,
				),

			),
		)
	);
}

// Register the element after WPBakery has fully loaded.
add_action( 'vc_before_init', 'ShapedPlugin\Weather\Admin\PageBuilders\WPBakery\splw_wpbakery_register_element' );

/**
 * Enqueue scripts for WPBakery frontend.
 *
 * @since 3.1.0
 * @return void
 */
function splw_wpbakery_enqueue_scripts() {
	// Only enqueue if we're on the frontend.
	if ( is_admin() ) {
		return;
	}

	// Only enqueue on singular pages that actually contain the element.
	// Prevents loading plugin scripts site-wide on WPBakery sites.
	$is_singular = is_singular();
	$post        = $is_singular ? get_post() : null;
	$has_element = $post instanceof WP_Post
		&& ( has_shortcode( $post->post_content, 'vc_location_weather' )
			|| has_shortcode( $post->post_content, 'location_weather' ) );

	// Fall back to enqueuing during WPBakery frontend editing/AJAX renders,
	// where the shortcode may not be present in post_content.
	$is_builder_context = isset( $_GET['vc_editable'] ) || isset( $_GET['vc_preview'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only context detection.

	if ( ! $has_element && ! $is_builder_context ) {
		return;
	}

	$suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

	// Enqueue main scripts.
	wp_enqueue_script(
		'splw-scripts',
		LOCATION_WEATHER_ASSETS . '/js/lw-scripts' . $suffix . '.js',
		array( 'jquery' ),
		LOCATION_WEATHER_VERSION,
		true
	);

	// Enqueue swiper.
	wp_enqueue_script(
		'splw-swiper-scripts',
		LOCATION_WEATHER_ASSETS . '/js/swiper' . $suffix . '.js',
		array( 'jquery' ),
		LOCATION_WEATHER_VERSION,
		true
	);

	// Enqueue blocks builder script.
	wp_enqueue_script(
		'splw-blocks-builder-script',
		LOCATION_WEATHER_URL . '/includes/Blocks/assets/js/script' . $suffix . '.js',
		array( 'jquery' ),
		LOCATION_WEATHER_VERSION,
		true
	);

	// Add inline script to reinitialize after WPBakery frontend editor updates.
	wp_add_inline_script(
		'splw-blocks-builder-script',
		'jQuery(document).ready(function($) {
			// Re-initialize scripts when WPBakery updates content
			function reinitLocationWeatherScripts() {
				if (typeof window.locationInit === "function") {
					window.locationInit();
				}
			}

			// Listen for various WPBakery events
			$(document).on("vc_js_reload", reinitLocationWeatherScripts);
			$(document).on("vc_frontend_default_editor_loaded", reinitLocationWeatherScripts);
			$(document).on("vc_frontend_render", reinitLocationWeatherScripts);

			// Also observe DOM changes as fallback - watch for .splw-wpbakery-weather-wrapper
			var observer = new MutationObserver(function(mutations) {
				mutations.forEach(function(mutation) {
					if (mutation.addedNodes.length) {
						for (var i = 0; i < mutation.addedNodes.length; i++) {
							var node = mutation.addedNodes[i];
							if (node.nodeType === 1) {
								if ($(node).hasClass("splw-wpbakery-weather-wrapper") || $(node).find(".splw-wpbakery-weather-wrapper").length) {
									reinitLocationWeatherScripts();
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
}

add_action( 'wp_enqueue_scripts', 'ShapedPlugin\Weather\Admin\PageBuilders\WPBakery\splw_wpbakery_enqueue_scripts' );

/**
 * Enqueue styles for WPBakery admin editor.
 *
 * @since 3.1.0
 * @return void
 */
function splw_wpbakery_admin_enqueue_styles() {
	// Check if WPBakery is active.
	if ( ! defined( 'WPB_VC_VERSION' ) ) {
		return;
	}

	$screen = get_current_screen();
	if ( ! $screen ) {
		return;
	}

	// Only enqueue on post edit screens.
	if ( 'post' !== $screen->base ) {
		return;
	}

	// Enqueue fontello icons and other required styles.
	wp_enqueue_style( 'splw-fontello' );
	wp_enqueue_style( 'splw-styles' );
	wp_enqueue_style( 'splw-swiper-styles' );
}

add_action( 'admin_enqueue_scripts', 'ShapedPlugin\Weather\Admin\PageBuilders\WPBakery\splw_wpbakery_admin_enqueue_styles' );

/**
 * Retrieve all published Location Weather templates for the dropdown.
 *
 * WPBakery dropdown options format: array( 'Label' => 'value' )
 *
 * @since 3.1.0
 * @return array Template list.
 */
function splw_wpbakery_get_template_list() {
	$list = array( 'none' => esc_html__( '- Select Template -', 'location-weather' ) );

	$query = new \WP_Query(
		array(
			'post_type'      => 'spl_weather_template',
			'post_status'    => 'publish',
			'posts_per_page' => 10000,
		)
	);

	if ( $query->have_posts() ) {
		foreach ( $query->posts as $post ) {
			$title             = ! empty( $post->post_title ) ? $post->post_title : '#' . $post->ID;
			$list[ $post->ID ] = $title;
		}

		// Sort by ID descending so the latest template appears first.
		krsort( $list );
	}

	// WPBakery format: label => ID (flip from Helper's ID => label).
	$template_list = array();
	foreach ( $list as $id => $title ) {
		$template_list[ $title ] = $id;
	}
	return $template_list;
}

/**
 * Shortcode handler for [vc_location_weather].
 *
 * This function is called when WPBakery renders the element
 * on the frontend. It executes the Location Weather shortcode
 * with the selected template ID.
 *
 * @since 3.1.0
 * @param array  $atts    Shortcode attributes.
 * @param string $content Inner content (not used).
 * @return string HTML output.
 */
function splw_wpbakery_render_element( $atts, $content = null ) {

	// Extract and sanitize shortcode attributes.
	$atts = shortcode_atts(
		array(
			'template_id' => '',
		),
		$atts,
		'vc_location_weather'
	);

	$template_id = (int) $atts['template_id'];

	// Show a placeholder if no template has been selected.
	if ( empty( $template_id ) ) {
		return '<div style="
			text-align: center;
			padding: 20px;
			border: 2px dashed #ccc;
			color: #999;
			font-size: 14px;
		">
			' . esc_html__( 'Please Select a Saved Template', 'location-weather' ) . '
		</div>';
	}

	// Check if template exists and is published.
	$template_post = get_post( $template_id );
	if ( ! $template_post || 'publish' !== $template_post->post_status ) {
		return '<div style="
			text-align: center;
			padding: 20px;
			border: 2px dashed #ccc;
			color: #999;
			font-size: 14px;
		">
			' . esc_html__( 'Template not found or not published', 'location-weather' ) . '
		</div>';
	}

	// Check if template content is empty.
	if ( empty( $template_post->post_content ) ) {
		return '<div style="
			text-align: center;
			padding: 20px;
			border: 2px dashed #ccc;
			color: #999;
			font-size: 14px;
		">
			' . esc_html__( 'Template content is empty', 'location-weather' ) . '
		</div>';
	}

	// Check if in WPBakery editor mode for CSS enqueuing.
	$is_editor = splw_wpbakery_is_builder_editor();

	// Capture dynamic CSS output for editor.
	$css_output = '';
	if ( $is_editor ) {
		ob_start();
		splw_wpbakery_enqueue_dynamic_css( $template_id );
		$css_output = ob_get_clean();
	}

	// Execute the shortcode and return the rendered output.
	$output = do_shortcode( '[location_weather id="' . $template_id . '"]' );

	return $css_output . '<div class="splw-wpbakery-weather-wrapper" data-builderTemplateId="' . esc_attr( $template_id ) . '">' . $output . '</div>';
}

// Register the shortcode handler for the WPBakery element.
add_shortcode( 'vc_location_weather', 'ShapedPlugin\Weather\Admin\PageBuilders\WPBakery\splw_wpbakery_render_element' );

/**
 * Check if the current request is for WPBakery Builder editor.
 *
 * @since 3.1.0
 * @return bool True if in WPBakery builder context.
 */
function splw_wpbakery_is_builder_editor() {
	// Check WPBakery Frontend Editor.
	if ( isset( $_GET['vc_editable'] ) ) {
		return true;
	}

	// Check WPBakery via function.
	if ( function_exists( 'vc_is_inline' ) && vc_is_inline() ) {
		return true;
	}

	// Check WPBakery preview mode.
	if ( isset( $_GET['vc_preview'] ) ) {
		return true;
	}

	return false;
}

/**
 * Enqueue dynamic CSS for template in WPBakery editor.
 *
 * @since 3.1.0
 * @param int $template_id Template post ID.
 * @return void
 */
function splw_wpbakery_enqueue_dynamic_css( $template_id ) {
	// Prevent duplicate CSS generation.
	static $generated_templates = array();
	if ( isset( $generated_templates[ $template_id ] ) ) {
		return;
	}
	$generated_templates[ $template_id ] = true;

	$upload_dir = wp_upload_dir();
	$css_file   = trailingslashit( $upload_dir['basedir'] ) . 'spl-weather-css/spl-weather-' . $template_id . '.css';
	$css_url    = trailingslashit( $upload_dir['baseurl'] ) . 'spl-weather-css/spl-weather-' . $template_id . '.css';

	if ( file_exists( $css_file ) ) {
		$sp_rand = get_post_meta( $template_id, '_sp_splw_unique_version', true );
		$sp_rand = ! empty( $sp_rand ) ? $sp_rand : LOCATION_WEATHER_VERSION;
		echo '<link rel="stylesheet" id="splw-css-' . esc_attr( $template_id ) . '" href="' . esc_url( $css_url . '?v=' . $sp_rand ) . '" media="all">'; // phpcs:ignore

		$font_lists = get_post_meta( $template_id, '_spl_weather_fonts', true );
	} else {
		// Fallback: CSS from post meta.
		$css = get_post_meta( $template_id, '_spl_weather_css', true );
		if ( ! empty( $css ) ) {
			echo '<style id="splw-wpbakery-dynamic-css-' . esc_attr( $template_id ) . '">' . $css . '</style>'; // phpcs:ignore
		}
		$font_lists = get_post_meta( $template_id, '_spl_weather_fonts', true );
	}

	// Echo Google Fonts directly.
	if ( ! empty( $font_lists ) && is_array( $font_lists ) ) {
		$font_lists = array_unique( $font_lists );
		foreach ( $font_lists as $font ) {
			if ( ! empty( $font ) ) {
				echo '<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=' . esc_attr( $font ) . '">'; // phpcs:ignore
			}
		}
	}
}

/**
 * WPBakery Builder class for initialization.
 *
 * @since 3.1.0
 */
class WPBakery_Builder {

	/**
	 * Initialize the integration.
	 *
	 * @since 3.1.0
	 *
	 * @return void
	 */
	public static function init() {
		// Functions are hooked directly in this file.
	}
}
