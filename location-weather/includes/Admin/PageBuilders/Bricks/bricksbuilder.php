<?php
/**
 * Bricks Builder - Location Weather Element
 *
 * @package Location_Weather
 * @since 3.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Location Weather Bricks Builder Element.
 */
class SP_LW_Bricks_Weather_Element extends \Bricks\Element {

	/**
	 * Element properties.
	 *
	 * @var string
	 */
	public $category = 'basic';

	/**
	 * Element name.
	 *
	 * @var string
	 */
	public $name = 'splw-bricks-weather';

	/**
	 * Element icon.
	 *
	 * @var string
	 */
	public $icon = 'ti-cloud';

	/**
	 * CSS selector.
	 *
	 * @var string
	 */
	public $css_selector = '.splw-bricks-weather-wrapper';

	/**
	 * Get element label.
	 *
	 * @return string
	 */
	public function get_label() {
		return esc_html__( 'Location Weather', 'location-weather' );
	}

	/**
	 * Enqueue scripts for Bricks builder.
	 *
	 * @return void
	 */
	public function enqueue_scripts() {
		// Only load in Bricks builder editor.
		if ( ! $this->is_bricks_builder() ) {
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

		// Add inline script for Bricks builder change events.
		wp_add_inline_script(
			'spl-weather-block-script',
			'jQuery(document).ready(function($) {
				// Re-initialize scripts when Bricks builder updates elements
				function reinitSplwScripts() {
					if (typeof window.initializeSplWeatherBlocks === "function") {
						window.initializeSplWeatherBlocks();
					}
				}

				// Listen for Bricks elements ready event
				$(document).on("bricksElementsReady", function() {
					reinitSplwScripts();
				});

				// Listen for Bricks setup frontend event
				$(document).on("bricks/setup_frontend", function() {
					reinitSplwScripts();
				});

				// Listen for page render events
				$(document).on("bricks/pages/render", function() {
					reinitSplwScripts();
				});

				// Listen for element after render event
				$(document).on("bricks/element/after_render", function() {
					reinitSplwScripts();
				});

				// Listen for Bricks AJAX render
				$(document).on("bricksAjaxRender", function() {
					reinitSplwScripts();
				});

				// Also observe DOM changes as fallback
				var observer = new MutationObserver(function(mutations) {
					mutations.forEach(function(mutation) {
						if (mutation.addedNodes.length) {
							for (var i = 0; i < mutation.addedNodes.length; i++) {
								var node = mutation.addedNodes[i];
								if (node.nodeType === 1) {
									if ($(node).hasClass("splw-bricks-weather-wrapper") || $(node).find(".splw-bricks-weather-wrapper").length) {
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

		// Enqueue fontello CSS for Bricks builder icon.
		wp_enqueue_style(
			'splw-fontello',
			LOCATION_WEATHER_URL . '/assets/css/fontello.css',
			array(),
			LOCATION_WEATHER_VERSION,
			'all'
		);
	}

	/**
	 * Set controls for the element.
	 *
	 * @return void
	 */
	public function set_controls() {
		$this->controls['template_id'] = array(
			'type'        => 'select',
			'label'       => esc_html__( 'Saved Templates', 'location-weather' ),
			'options'     => $this->get_templates_list(),
			'clearable'   => false,
			'default'     => '0',
			'pasteStyles' => true,
			'inline'      => true,
		);

		$this->controls['separator'] = array(
			'type' => 'separator',
		);

		$this->controls['help'] = array(
			'type'    => 'info',
			'content' => 'Please Select a Saved Template',
		);
	}

	/**
	 * Get saved templates list.
	 *
	 * @since 3.1.0
	 *
	 * @return array Templates list.
	 */
	private function get_templates_list() {
		$templates = array(
			'0' => __( '- Select Template -', 'location-weather' ),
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

	/**
	 * Check if currently rendering in Bricks Builder.
	 *
	 * @return bool
	 */
	private function is_bricks_builder() {
		// Check if Bricks builder is active via URL parameter or function.
		if ( isset( $_GET['bricks'] ) ) {
			return true;
		}

		// Check if Bricks builder functions exist.
		if ( function_exists( 'bricks_is_builder_main' ) && bricks_is_builder_main() ) {
			return true;
		}

		if ( function_exists( 'bricks_is_builder_call' ) && bricks_is_builder_call() ) {
			return true;
		}

		return false;
	}

	/**
	 * Render the element output on the frontend.
	 *
	 * Called by Bricks Builder when rendering the element
	 * on the page — both in the editor and on the frontend.
	 *
	 * @return void
	 */
	public function render() {

		// Get the selected template ID from element settings.
		$template_id = isset( $this->settings['template_id'] ) ? (int) $this->settings['template_id'] : 0;

		// Show a placeholder if no template has been selected.
		if ( empty( $template_id ) ) {
			echo '<div style="
				text-align: center;
				padding: 20px;
				border: 2px dashed #ccc;
				color: #999;
				font-size: 14px;
			">' . esc_html__( 'Please Select a Saved Template', 'location-weather' ) . '</div>';
			return;
		}

		// Get template post.
		$template_post = get_post( $template_id );
		if ( ! $template_post || 'publish' !== $template_post->post_status ) {
			echo '<div style="
				text-align: center;
				padding: 20px;
				border: 2px dashed #ccc;
				color: #999;
				font-size: 14px;
			">' . esc_html__( 'Saved template not found or not published.', 'location-weather' ) . '</div>';
			return;
		}

		$content = $template_post->post_content;
		if ( empty( $content ) ) {
			echo '<div style="
				text-align: center;
				padding: 20px;
				border: 2px dashed #ccc;
				color: #999;
				font-size: 14px;
			">' . esc_html__( 'Saved template content is empty.', 'location-weather' ) . '</div>';
			return;
		}

		$output = '';

		// Generate dynamic CSS for this template if in builder.
		if ( $this->is_bricks_builder() ) {
			$output .= $this->enqueue_template_dynamic_css( $template_id );
		}

		// Execute the Location Weather shortcode.
		$shortcode_output = do_shortcode( '[location_weather id="' . absint( $template_id ) . '"]' );

		// Output the wrapping element tag (Bricks handles root attributes).
		echo '<div ' . $this->render_attributes( '_root' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes are properly escaped in render_attributes method.
		echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS output is already escaped.

		// Output the shortcode content.
		echo '<div class="splw-bricks-weather-wrapper" data-builder-template-id="' . esc_attr( $template_id ) . '">';
		echo $shortcode_output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shortcode output may contain HTML and is expected to be rendered as-is.
		echo '</div>';

		echo '</div>';
	}

	/**
	 * Generate dynamic CSS for template in Bricks builder.
	 *
	 * This method outputs the CSS and fonts for the selected template
	 * when rendering in the Bricks Builder editor.
	 *
	 * @since 3.1.0
	 *
	 * @param int $template_id Template post ID.
	 *
	 * @return string CSS and font links.
	 */
	private function enqueue_template_dynamic_css( $template_id ) {
		// Prevent duplicate CSS generation for the same template in current request.
		static $generated_templates = array();
		if ( isset( $generated_templates[ $template_id ] ) ) {
			return '';
		}

		// Mark this template as processed.
		$generated_templates[ $template_id ] = true;

		$output = '';

		$upload_dir = wp_upload_dir();
		$css_file   = trailingslashit( $upload_dir['basedir'] ) . 'spl-weather-css/spl-weather-' . $template_id . '.css';
		$css_url    = trailingslashit( $upload_dir['baseurl'] ) . 'spl-weather-css/spl-weather-' . $template_id . '.css';

		if ( file_exists( $css_file ) ) {
			$version = get_post_meta( $template_id, '_splw_css_version', true );
			$version = ! empty( $version ) ? $version : LOCATION_WEATHER_VERSION;
			$output .= '<link rel="stylesheet" id="splw-css-' . esc_attr( $template_id ) . '" href="' . esc_url( $css_url . '?v=' . $version ) . '" media="all">'; // phpcs:ignore
		} else {
			// Fallback: CSS from post meta.
			$css = get_post_meta( $template_id, '_spl_weather_css', true );
			if ( ! empty( $css ) ) {
				$output .= '<style id="splw-builder-dynamic-css-' . esc_attr( $template_id ) . '">' . $css . '</style>';
			}
		}

		// Load Google Fonts.
		$fonts = get_post_meta( $template_id, '_spl_weather_fonts', true );
		if ( ! empty( $fonts ) && is_array( $fonts ) ) {
			$fonts = array_unique( $fonts );
			foreach ( $fonts as $font ) {
				if ( ! empty( $font ) ) {
					$output .= '<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=' . esc_attr( $font ) . '">'; // phpcs:ignore
				}
			}
		}

		return $output;
	}
}
