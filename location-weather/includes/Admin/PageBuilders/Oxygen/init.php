<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Load Location Weather Oxygen Builder integration.
 *
 * @return void
 */
function splw_oxygen_builder_init() {
	// Check if Oxygen Builder is active.
	if ( defined( 'CT_VERSION' ) || class_exists( 'OxyEl' ) ) {
		// Check if integration is enabled in settings.
		$settings        = get_option( 'splw_page_builder_settings', array() );
		$oxygen_enabled  = isset( $settings['oxygen_enabled'] ) ? (bool) $settings['oxygen_enabled'] : true;

		if ( $oxygen_enabled ) {
			// Load the integration file.
			require_once dirname( __FILE__ ) . '/oxygen.php';
		}
	}
}
add_action( 'init', 'splw_oxygen_builder_init', 11 );
