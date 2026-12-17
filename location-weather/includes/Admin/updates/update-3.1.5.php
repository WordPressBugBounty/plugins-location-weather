<?php
/**
 * Updater file.
 *
 * @link       https://shapedplugin.com
 *
 * @package    Location_Weather
 * @subpackage Location_Weather/Admin/updates
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Update DB version.
 */
update_option( 'location_weather_db_version', '3.1.5' );
update_option( 'location_weather_version', '3.1.5' );

/**
 * Stop autoloading the per-page shortcode maps (sp_lw_page_id*) and the premade wishlist.
 * They are read only on the pages that need them, so loading them on every request only
 * grows the autoloaded options. Multisite stores the maps as network options, which are
 * not autoloaded.
 */
global $wpdb;
$splw_option_names = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name = %s",
		$wpdb->esc_like( 'sp_lw_page_id' ) . '%',
		'location_weather_premade_wishlist'
	)
);

if ( ! empty( $splw_option_names ) ) {
	if ( function_exists( 'wp_set_option_autoload_values' ) ) {
		wp_set_option_autoload_values( array_fill_keys( $splw_option_names, false ) );
	} else {
		foreach ( array_chunk( $splw_option_names, 500 ) as $splw_chunk ) {
			$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"UPDATE {$wpdb->options} SET autoload = 'no' WHERE option_name IN (" . implode( ',', array_fill( 0, count( $splw_chunk ), '%s' ) ) . ')', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$splw_chunk
				)
			);
		}
		wp_cache_delete( 'alloptions', 'options' );
	}
}
