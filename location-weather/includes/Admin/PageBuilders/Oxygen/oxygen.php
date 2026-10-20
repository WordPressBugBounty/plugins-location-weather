<?php
/**
 * Oxygen Builder - Location Weather Element
 *
 * @package Location_Weather
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Location Weather Oxygen Builder Element.
 */
class SPLocationWeatherOxygen extends OxyEl {

	/**
	 * Element name.
	 *
	 * @return string
	 */
	public function name() {
		return __( 'Location Weather', 'location-weather' );
	}

	/**
	 * Element slug.
	 *
	 * @return string
	 */
	public function slug() {
		return 'sp-location-weather';
	}

	/**
	 * Element icon.
	 *
	 * @return string
	 */
	public function icon() {
		return LOCATION_WEATHER_URL . '/includes/Admin/PageBuilders/Oxygen/icon.svg';
	}

	/**
	 * Button priority.
	 *
	 * @return int
	 */
	public function button_priority() {
		return 9;
	}

	/**
	 * Element tag.
	 *
	 * @return string
	 */
	public function tag() {
		return 'div';
	}

	/**
	 * Enable full CSS.
	 *
	 * @return bool
	 */
	public function enableFullCSS() {
		return true;
	}

	/**
	 * After init hook.
	 *
	 * @return void
	 */
	public function afterInit() {
		// Enqueue scripts for page builder.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_page_builder_scripts' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_page_builder_scripts' ) );
	}

	/**
	 * Check if currently in Oxygen builder editor.
	 *
	 * @return bool
	 */
	private function is_oxygen_builder_editor() {
		// Check if Oxygen builder is active via function.
		if ( function_exists( 'ct_get_current_screen' ) && ct_get_current_screen() === 'oxy_settings_iframe' ) {
			return true;
		}

		// Check for Oxygen builder via URL parameter.
		if ( isset( $_GET['oxygen_iframe'] ) ) {
			return true;
		}

		// Check if we're in an Oxygen AJAX request.
		if ( isset( $_GET['action'] ) && strpos( sanitize_key( $_GET['action'] ), 'oxy_render_oxy' ) !== false ) {
			return true;
		}

		return false;
	}

	/**
	 * Enqueue scripts and styles for Oxygen builder.
	 *
	 * @return void
	 */
	public function enqueue_page_builder_scripts() {
		// Only load in Oxygen builder editor.
		if ( ! $this->is_oxygen_builder_editor() ) {
			return;
		}

		$suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

		// Enqueue main scripts.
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

		// Enqueue swiper.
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

		// Enqueue block scripts using spl-weather-block-script handler.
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

		// Add inline script to reinitialize after builder updates.
		wp_add_inline_script(
			'spl-weather-block-script',
			'jQuery(document).ready(function($) {
				// Re-initialize when Oxygen builder updates elements
				$(document).on("oxygen-ajax-element-loaded", function() {
					setTimeout(function() {
						if (typeof window.initializeSplWeatherBlocks === "function") {
							window.initializeSplWeatherBlocks();
						}
					}, 500);
				});
			});'
		);

		// Enqueue main styles for Oxygen builder.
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

	/**
	 * Render element output.
	 *
	 * @param array  $options   Element options.
	 * @param array  $defaults  Default values.
	 * @param string $content   Inner content.
	 * @return void
	 */
	public function render( $options, $defaults, $content ) {
		$template_id = isset( $options['template_id'] ) ? absint( $options['template_id'] ) : 0;

		$is_ajax_render = isset( $_GET['action'] ) && strpos( sanitize_key( $_GET['action'] ), 'oxy_render_oxy' ) !== false;

		if ( $template_id ) {
			// Get template post.
			$template_post = get_post( $template_id );
			if ( ! $template_post || 'publish' !== $template_post->post_status ) {
				echo '<div style="
					text-align: center;
					padding: 20px;
					border: 2px dashed #ccc;
					color: #999;
					font-size: 14px;
				">
					' . esc_html__( 'Template not found or not published.', 'location-weather' ) . '
				</div>';
				return;
			}

			$template_content = $template_post->post_content;
			if ( empty( $template_content ) ) {
				echo '<div style="
					text-align: center;
					padding: 20px;
					border: 2px dashed #ccc;
					color: #999;
					font-size: 14px;
				">
					' . esc_html__( 'Template content is empty.', 'location-weather' ) . '
				</div>';
				return;
			}

			// Enqueue CSS for template rendering in builder.
			if ( $is_ajax_render ) {
				$upload_dir = wp_upload_dir();
				$css_file   = trailingslashit( $upload_dir['basedir'] ) . 'spl-weather-css/spl-weather-' . $template_id . '.css';

				// Try CSS file first - read and output as inline style.
				if ( file_exists( $css_file ) ) {
					$css_content = file_get_contents( $css_file );
					if ( ! empty( $css_content ) ) {
						echo '<style id="splw-oxygen-dynamic-css-' . esc_attr( $template_id ) . '">' . $css_content . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
				}

				// Fallback: inline CSS from post meta (always include).
				$dynamic_css = get_post_meta( $template_id, '_spl_weather_css', true );
				if ( ! empty( $dynamic_css ) ) {
					echo '<style id="splw-oxygen-dynamic-css-fallback-' . esc_attr( $template_id ) . '">' . $dynamic_css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}

				// Enqueue Google Fonts.
				$font_lists = get_post_meta( $template_id, '_spl_weather_fonts', true );
				if ( ! empty( $font_lists ) && is_array( $font_lists ) ) {
					$font_lists = array_unique( $font_lists );
					foreach ( $font_lists as $font ) {
						if ( ! empty( $font ) ) {
							echo '<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=' . esc_attr( $font ) . '">'; // phpcs:ignore
						}
					}
				}
			}

			// Always wrap with builder-specific class.
			echo '<div class="splw-oxygen-weather-wrapper" data-builder-template-id="' . esc_attr( $template_id ) . '">';
			echo do_shortcode( '[location_weather id="' . $template_id . '"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</div>';

		} elseif ( $is_ajax_render ) {
			// Show placeholder if no template selected.
			echo '<div style="
				text-align: center;
				padding: 20px;
				border: 2px dashed #ccc;
				color: #999;
				font-size: 14px;
			">
				' . esc_html__( 'Please Select a Saved Template', 'location-weather' ) . '
			</div>';
		}
	}

	/**
	 * Element controls.
	 *
	 * @return void
	 */
	public function controls() {
		// Get template list.
		$template_list = $this->splw_get_template_list();

		$this->addOptionControl(
			array(
				'type'    => 'dropdown',
				'name'    => esc_html__( 'Saved Template', 'location-weather' ),
				'slug'    => 'template_id',
				'default' => '',
			)
		)->setValue( $template_list )->rebuildElementOnChange();
	}

	/**
	 * Retrieve all published Location Weather templates.
	 *
	 * @return array Template list.
	 */
	private function splw_get_template_list() {
		$list = array(
			'' => esc_html__( 'Select Template', 'location-weather' ),
		);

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
		}

		return $list;
	}
}

// Register the element.
new SPLocationWeatherOxygen();
