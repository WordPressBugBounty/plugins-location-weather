<?php
/**
 * Bricks Builder - Location Weather Element Init
 *
 * @package Location_Weather
 * @since 3.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register Location Weather element with Bricks Builder.
 *
 * @return void
 */
function splw_bricks_builder_register() {
	// Check if Bricks Builder is active.
	if ( defined( 'BRICKS_VERSION' ) ) {
		// Check if integration is enabled in dashboard settings.
		$options = get_option( 'splw_integrations_options', array() );
		$bricks_enabled = true;

		// Find the bricks integration setting.
		if ( ! empty( $options ) ) {
			foreach ( $options as $option ) {
				if ( isset( $option['id'] ) && 'bricks' === $option['id'] ) {
					$bricks_enabled = isset( $option['enabled'] ) ? (bool) $option['enabled'] : true;
					break;
				}
			}
		}

		if ( $bricks_enabled ) {
			// Register the element.
			\Bricks\Elements::register_element( LOCATION_WEATHER_PATH . '/includes/Admin/PageBuilders/Bricks/bricksbuilder.php' );
		}
	}
}
add_action( 'init', 'splw_bricks_builder_register', 11 );
