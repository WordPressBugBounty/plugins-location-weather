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

/**
 * Whether the current visitor may see a weather template (location_weather post) rendered.
 *
 * Visitors only see templates they could see on the site: published and not password
 * protected. Users who manage the templates still get drafts and private ones, for previews.
 * Trashed templates are never rendered.
 *
 * @since 3.1.5
 *
 * @param int $template_id Weather template (shortcode) ID.
 * @return bool
 */
function location_weather_can_view_template( $template_id ) {
	$template_id = absint( $template_id );
	if ( ! $template_id || 'location_weather' !== get_post_type( $template_id ) ) {
		return false;
	}
	$status = get_post_status( $template_id );
	if ( 'trash' === $status ) {
		return false;
	}
	if ( 'publish' === $status && ! post_password_required( $template_id ) ) {
		return true;
	}
	// The post type maps edit_post to this capability. Checking it directly also works on the
	// front end, where the post type is not registered and edit_post would trigger a notice.
	return current_user_can( location_weather_dashboard_capability() );
}

/**
 * Deletes every cached weather API response (OpenWeatherMap and WeatherAPI).
 *
 * Manage_API::splw_set_transient() stores them as site transients on multisite.
 */
function location_weather_delete_weather_cache() {
	global $wpdb;

	$transient = is_multisite() ? '_site_transient_' : '_transient_';

	foreach ( array( 'sp_open_weather_', 'sp_weather_api_' ) as $cache_key ) {
		foreach ( array( $transient, $transient . 'timeout_' ) as $prefix ) {
			$like = $wpdb->esc_like( $prefix . $cache_key ) . '%';

			// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Transients can't be deleted by prefix through the API.
			if ( is_multisite() ) {
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s", $like ) );
			} else {
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $like ) );
			}
			// phpcs:enable
		}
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
