<?php
/**
 * Classic Shortcode AJAX Handler.
 *
 * @package Location_Weather
 */

namespace ShapedPlugin\Weather\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Classic Shortcode AJAX Handler Class.
 */
class Classic_Shortcode_Ajax {

	/**
	 * Class constructor.
	 */
	public function __construct() {
		add_action( 'wp_ajax_splw_get_classic_shortcodes', array( $this, 'ajax_get_classic_shortcodes' ) );
		add_action( 'wp_ajax_splw_delete_classic_shortcode', array( $this, 'ajax_delete_classic_shortcode' ) );
		add_action( 'wp_ajax_splw_update_classic_status', array( $this, 'ajax_update_classic_status' ) );
		add_action( 'wp_ajax_splw_duplicate_classic_shortcode', array( $this, 'ajax_duplicate_classic_shortcode' ) );
	}

	/**
	 * AJAX handler to get classic shortcode posts.
	 *
	 * @return void
	 */
	public function ajax_get_classic_shortcodes() {
		// Check user capabilities.
		location_weather_verify_capability();

		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'splw_admin_settings_nonce' ) ) {
			wp_send_json_error( __( 'Invalid nonce.', 'location-weather' ) );
		}

		$search = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';

		$args = array(
			'post_type'      => 'location_weather',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		);

		if ( ! empty( $search ) ) {
			$args['s'] = $search;
		}

		$query = new \WP_Query( $args );
		$post_ids = $query->posts;

		$posts = array();
		foreach ( $post_ids as $post_id ) {
			$post = get_post( $post_id );
			if ( $post ) {
				$posts[] = array(
					'id'       => $post->ID,
					'title'    => array(
						'rendered' => get_the_title( $post->ID ),
						'raw'      => $post->post_title,
					),
					'modified' => $post->post_modified,
					'status'   => $post->post_status,
				);
			}
		}

		wp_send_json_success( array( 'posts' => $posts ) );
	}

	/**
	 * AJAX handler to delete a classic shortcode post.
	 *
	 * @return void
	 */
	public function ajax_delete_classic_shortcode() {
		// Check user capabilities.
		location_weather_verify_capability();

		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'splw_admin_settings_nonce' ) ) {
			wp_send_json_error( __( 'Invalid nonce.', 'location-weather' ) );
		}

		$post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;

		if ( ! $post_id ) {
			wp_send_json_error( array( 'message' => 'Invalid post ID' ) );
		}

		$post = get_post( $post_id );
		if ( ! $post || 'location_weather' !== $post->post_type ) {
			wp_send_json_error( array( 'message' => 'Post not found or invalid type' ) );
		}

		$result = wp_delete_post( $post_id, true ); // Force delete, bypass trash.

		if ( $result ) {
			wp_send_json_success( array( 'message' => 'Post deleted successfully' ) );
		} else {
			wp_send_json_error( array( 'message' => 'Failed to delete post' ) );
		}
	}

	/**
	 * AJAX handler to update classic shortcode post status.
	 *
	 * @return void
	 */
	public function ajax_update_classic_status() {
		// Check user capabilities.
		location_weather_verify_capability();

		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'splw_admin_settings_nonce' ) ) {
			wp_send_json_error( __( 'Invalid nonce.', 'location-weather' ) );
		}

		$post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
		$status = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : '';

		if ( ! $post_id || ! in_array( $status, array( 'publish', 'draft', 'pending', 'private' ), true ) ) {
			wp_send_json_error( array( 'message' => 'Invalid parameters' ) );
		}

		$post = get_post( $post_id );
		if ( ! $post || 'location_weather' !== $post->post_type ) {
			wp_send_json_error( array( 'message' => 'Post not found or invalid type' ) );
		}

		$result = wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => $status,
			)
		);

		if ( ! is_wp_error( $result ) ) {
			wp_send_json_success( array( 'message' => 'Status updated successfully' ) );
		} else {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
	}

	/**
	 * AJAX handler to duplicate a classic shortcode post.
	 *
	 * @return void
	 */
	public function ajax_duplicate_classic_shortcode() {
		// Check user capabilities.
		location_weather_verify_capability();

		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'splw_admin_settings_nonce' ) ) {
			wp_send_json_error( __( 'Invalid nonce.', 'location-weather' ) );
		}

		$post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;

		if ( ! $post_id ) {
			wp_send_json_error( array( 'message' => 'Invalid post ID' ) );
		}

		$post = get_post( $post_id );
		if ( ! $post || 'location_weather' !== $post->post_type ) {
			wp_send_json_error( array( 'message' => 'Post not found or invalid type' ) );
		}

		// Create duplicate.
		$new_post_id = wp_insert_post(
			array(
				'post_title'  => $post->post_title . ' (Copy)',
				'post_type'   => 'location_weather',
				'post_status' => 'draft',
			)
		);

		if ( is_wp_error( $new_post_id ) ) {
			wp_send_json_error( array( 'message' => $new_post_id->get_error_message() ) );
		}

		// Copy post meta.
		$post_meta = get_post_meta( $post_id );
		foreach ( $post_meta as $meta_key => $meta_values ) {
			foreach ( $meta_values as $meta_value ) {
				update_post_meta( $new_post_id, $meta_key, maybe_unserialize( $meta_value ) );
			}
		}

		wp_send_json_success(
			array(
				'message' => 'Post duplicated successfully',
				'post_id' => $new_post_id,
			)
		);
	}
}
