<?php
/**
 * Beaver Builder - Location Weather Module Frontend Template
 *
 * This file is automatically loaded by Beaver Builder when
 * rendering the module output on the frontend.
 *
 * The $module, $id, and $settings variables are available
 * automatically by Beaver Builder's rendering engine.
 *
 * @package Location_Weather
 *
 * @var SP_LW_Beaver_Weather_Module $module   The module instance.
 * @var string                       $id       The module's unique node ID.
 * @var object                       $settings The module's saved settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Cannot access directly.
}

/**
 * Generate dynamic CSS for template in Beaver builder.
 *
 * This method outputs the CSS and fonts for the selected template
 * when rendering in the Beaver Builder editor.
 *
 * @since 3.1.0
 *
 * @param int $template_id Template post ID.
 *
 * @return string CSS and font links.
 */
if ( ! function_exists( 'splw_beaver_get_template_dynamic_css' ) ) {
	/**
	 * Generate dynamic CSS for template in Beaver builder.
	 *
	 * This method outputs the CSS and fonts for the selected template
	 * when rendering in the Beaver Builder editor.
	 *
	 * @since 3.1.0
	 *
	 * @param int $template_id Template post ID.
	 *
	 * @return string CSS and font links.
	 */
	function splw_beaver_get_template_dynamic_css( $template_id ) {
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
				$output .= '<style id="splw-builder-dynamic-css-' . esc_attr( $template_id ) . '">' . $css . '</style>'; // phpcs:ignore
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

// Get the selected template ID from module settings.
$template_id = isset( $settings->template_id ) ? (int) $settings->template_id : 0;

// Show a placeholder if no template has been selected.
if ( empty( $template_id ) ) : ?>
	<div style="
		text-align: center;
		padding: 20px;
		border: 2px dashed #ccc;
		color: #999;
		font-size: 14px;
	">
		<?php esc_html_e( 'Please Select a Saved Template', 'location-weather' ); ?>
	</div>
<?php else : ?>
	<?php
	// Generate dynamic CSS for this template if in builder.
	if ( FLBuilderModel::is_builder_active() ) {
		echo splw_beaver_get_template_dynamic_css( $template_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS output is already escaped.
	}
	?>
	<div class="splw-beaver-weather-wrapper" data-builder-template-id="<?php echo esc_attr( $template_id ); ?>">
		<?php
		// Execute the Location Weather shortcode and output the result.
		echo do_shortcode( '[location_weather id="' . absint( $template_id ) . '"]' );
		?>
	</div>
	<?php
endif;
