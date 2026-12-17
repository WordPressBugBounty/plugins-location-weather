<?php
/**
 * Weather Block Template Renderer Class.
 *
 * This template displays all weather layout for a specific location.
 *
 * @package    Location_Weather
 * @subpackage Blocks
 * @since      3.2.0
 * @version    3.2.0
 */

namespace ShapedPlugin\Weather\Blocks\Includes;

use ShapedPlugin\Weather\License;
use ShapedPlugin\Weather\Frontend\Helper;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}

/**
 * Templates class for weather blocks.
 */
class Render_Blocks_Templates {
	/**
	 * Block template folders a block may render from.
	 *
	 * The blockName attribute comes from the request (block-renderer REST
	 * route, saved post content), so it must never reach a file path unless
	 * it is one of these folder names.
	 *
	 * @var string[]
	 */
	const BLOCK_TEMPLATES = array(
		'vertical',
		'horizontal',
		'grid',
		'tabs',
		'table',
		'accordion',
		'combined',
		'aqi-minimal',
		'owm-map',
		'windy-map',
	);

	/**
	 * Returns the block name when it is a known block template folder.
	 *
	 * @since 3.1.3
	 *
	 * @param mixed $block_name Block name from block attributes.
	 * @return string The block name, or an empty string when it is not allowed.
	 */
	public static function sanitize_block_name( $block_name ) {
		if ( ! is_string( $block_name ) ) {
			return '';
		}
		return in_array( $block_name, self::BLOCK_TEMPLATES, true ) ? $block_name : '';
	}

	/**
	 * Returns a block uniqueId that is safe to use as an HTML id and inside a CSS selector.
	 *
	 * The editor only ever generates ids such as "spl-weather-tabs-1a2b3c", but the
	 * attribute is stored in post content, so a contributor can set any value. Templates
	 * build Swiper navigation selectors from it ('#' . $unique_id . ' .nav'), and Swiper
	 * parses selector strings as HTML, so anything beyond letters, digits, '-' and '_'
	 * is removed here.
	 *
	 * @since 3.1.4
	 *
	 * @param mixed $unique_id Block uniqueId attribute.
	 * @return string Sanitized id, or a generated one when nothing usable remains.
	 */
	public static function sanitize_unique_id( $unique_id ) {
		$unique_id = is_string( $unique_id ) ? preg_replace( '/[^A-Za-z0-9_-]/', '', $unique_id ) : '';
		return '' !== $unique_id ? $unique_id : wp_unique_id( 'spl-weather-block-' );
	}

	/**
	 * Gets the icon folder name based on the type.
	 *
	 * @param string $weather_icon The icon set type.
	 * @param string $icon_type The folder name for the icon set.
	 * @return string $weather_image_url.
	 */
	public function forecast_icon_url( $weather_icon, $icon_type ) {
		$folder_names      = array(
			'forecast_icon_set_one'   => 'weather-icons',
			'forecast_icon_set_two'   => 'weather-static-icons',
			'forecast_icon_set_three' => 'light-line',
			'forecast_icon_set_four'  => 'fill-icon',
			'forecast_icon_set_five'  => 'weather-glassmorphism',
			'forecast_icon_set_six'   => 'animated-line',
			'forecast_icon_set_seven' => 'animated',
			'forecast_icon_set_eight' => 'medium-line',
		);
		$folder_name       = $folder_names[ $icon_type ] ?? 'weather-icons';
		$weather_image_url = LOCATION_WEATHER_URL . '/assets/images/icons/' . $folder_name . '/' . $weather_icon . '.svg';
		return $weather_image_url;
	}

	/**
	 * Block template renderer.
	 *
	 * @since 3.1.0
	 *
	 * @param string  $template Template name to render.
	 * @param boolean $is_main_template check the template is main template.
	 * @return string Template path if found, empty string otherwise.
	 */
	public function block_template_renderer( $template, $is_main_template = false ) {
		$main_url          = LOCATION_WEATHER_TEMPLATE_PATH . '/Blocks/Includes/templates/';
		$template_folder   = $is_main_template ? '' : 'template-parts/';
		$selected_template = $main_url . $template_folder . $template;

		if ( ! is_string( $template ) || '' === $template || false !== strpos( $template, '..' ) || false !== strpos( $template, "\0" ) ) {
			return '';
		}

		// The resolved file must stay inside the templates folder.
		$base_dir = realpath( $main_url );
		$real     = realpath( $selected_template );
		if ( false === $base_dir || false === $real || ! is_file( $real ) ) {
			return '';
		}
		// Normalize separators so the containment check also holds on Windows.
		$base_dir = trailingslashit( wp_normalize_path( $base_dir ) );
		if ( 0 !== strpos( wp_normalize_path( $real ), $base_dir ) ) {
			return '';
		}
		return $real;
	}


	/**
	 * Renders the weather block template.
	 *
	 * @since 3.1.0
	 * @param array  $attributes {
	 *      Block attributes.
	 *
	 *     @type string $blockName Block name.
	 *     @type string $uniqueId  Unique identifier.
	 *     @type string $align     Block alignment.
	 *     @type string $$content  Inner blocks.
	 * }
	 * @param string $content is block markup.
	 * @return string Block content.
	 */
	public function render_weather_block_template( $attributes, $content ) {
		$block_name = self::sanitize_block_name( $attributes['blockName'] ?? '' );
		if ( '' === $block_name ) {
			return '';
		}
		$template             = $attributes['template'];
		$unique_id            = self::sanitize_unique_id( $attributes['uniqueId'] ?? '' );
		$align                = $attributes['align'];
		$custom_class         = $attributes['customClassName'] ?? '';
		$location_auto_detect = false;

		// Included templates read the attribute directly as well.
		$attributes['uniqueId'] = $unique_id;
		// include api data file.
		include LOCATION_WEATHER_TEMPLATE_PATH . 'Blocks/Includes/weather-api-data.php';

		// weather based image .
		$wrapper_image = '';
		$error_message = $error_message ?? false;

		// $weather_based_image     = '';
		// $bg_img_supported_blocks = array( 'vertical', 'horizontal', 'grid', 'accordion', 'combined' );
		// if ( in_array( $block_name, $bg_img_supported_blocks, true ) ) {
		// $bg_color_type       = $attributes['bgColorType'];
		// $bg_image_type       = $attributes['imageType'];
		// $weather_based_image = 'image' === $bg_color_type && 'weather-based' === $bg_image_type
		// ? ' weather-status-' . $weather_data['icon'] : '';
		// $wrapper_image       = in_array( $block_name, array( 'vertical', 'horizontal' ), true ) ? $weather_based_image : '';
		// }

		if ( $error_message ) {
			$api_error_message = sprintf(
				'<div id="%s" class="%s">%s</div>',
				esc_attr( $unique_id ),
				esc_attr( 'spl-weather-' . $block_name . '-card sp-location-weather-block-wrapper spl-weather-api-error align' . $align ),
				wp_kses_post( $error_message ) // Some messages come from the weather API's response.
			);
			return $api_error_message;
		}
		ob_start();
		if ( $block_name ) {
			?>
		<div id="<?php echo esc_attr( $unique_id ); ?>" class="spl-weather-<?php echo esc_attr( $block_name . '-card sp-location-weather-block-wrapper align' . $align . $wrapper_image ); ?> <?php echo esc_attr( $custom_class ); ?>">
			<?php
			require self::block_template_renderer( 'preloader.php' );
			?>
			<?php
			$block_template_file = self::block_template_renderer( $block_name . '/render.php', true );
			if ( $block_template_file ) {
				require $block_template_file;
			}
			?>
		</div>
			<?php
		}
		return ob_get_clean();
	}
}
