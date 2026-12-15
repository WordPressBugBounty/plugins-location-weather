<?php
/**
 * Functions file
 *
 * @package Location_Weather.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Plugin dashboard access capability.
 *
 * @return string
 */
function location_weather_dashboard_capability() {
	return apply_filters( 'location_weather_access_capability', 'manage_options' );
}

/**
 * Verifies the current user has the required capability for admin AJAX actions.
 * Sends a 403 JSON error and halts execution if the check fails.
 */
function location_weather_verify_capability() {
	if ( ! current_user_can( location_weather_dashboard_capability() ) ) {
		wp_send_json_error( __( 'Unauthorized access.', 'location-weather' ), 403 );
	}
}

if ( ! function_exists( 'splw_get_renderable_saved_template' ) ) {
	/**
	 * Returns a saved weather template that may be rendered for the current visitor.
	 *
	 * The [location_weather id] shortcode and the page-builder modules take the id from
	 * content a contributor can write, so the id must point to a published, not
	 * password-protected spl_weather_template post. Any other post (a password-protected
	 * page, a private post of another type) would otherwise be printed in full.
	 *
	 * @since 3.1.4
	 *
	 * @param int|string $template_id Saved template post ID.
	 * @return WP_Post|null The template post, or null when it must not be rendered.
	 */
	function splw_get_renderable_saved_template( $template_id ) {
		$template_id = is_numeric( $template_id ) ? absint( $template_id ) : 0;
		$template    = $template_id ? get_post( $template_id ) : null;

		if ( ! $template
			|| 'spl_weather_template' !== $template->post_type
			|| 'publish' !== $template->post_status
			|| post_password_required( $template )
		) {
			return null;
		}

		return $template;
	}
}
