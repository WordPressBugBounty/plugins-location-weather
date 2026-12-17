<?php
/**
 * Old widget of Location Weather.
 *
 * @package Location_Weather
 */

namespace ShapedPlugin\Weather\Admin;

use ShapedPlugin\Weather\Frontend\Manage_API;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * The location weather widget handler class.
 */
class sp_location_weather_widget_content extends \WP_Widget {

	/**
	 * The Constructor of the class.
	 */
	public function __construct() {
		parent::__construct(
			'sp_location_weather_widget_content',
			__( 'Old - Location Weather', 'location-weather' ),
			array(
				'description' => __( 'Please use new widget! We don\'t recommend to use this old widget.', 'location-weather' ),
			)
		);
	}

	/**
	 * Front-end display of widget
	 *
	 * @param array $args widget argument.
	 * @param array $instance widget instance value.
	 * @return void
	 */
	public function widget( $args, $instance ) {
		$before_widget = isset( $args['before_widget'] ) ? $args['before_widget'] : '';
		$after_widget  = isset( $args['after_widget'] ) ? $args['after_widget'] : '';
		$before_title  = isset( $args['before_title'] ) ? $args['before_title'] : '';
		$after_title   = isset( $args['after_title'] ) ? $args['after_title'] : '';

		$title   = apply_filters( 'widget_title', $instance['title'] ?? '' );
		$city    = trim( (string) ( $instance['location_weather_city'] ?? '' ) );
		$country = trim( (string) ( $instance['location_weather_country'] ?? '' ) );

		echo wp_kses_post( $before_widget );
		if ( $title ) {
			echo wp_kses_post( $before_title . $title . $after_title );
		}

		// The weather is fetched on the server, so the API key never reaches the page source.
		$weather = $this->get_weather( $city, $country );
		if ( is_object( $weather ) ) {
			wp_enqueue_style( 'splw-old-styles' );
			$icon = ! empty( $weather->weather->icon ) ? 'https://openweathermap.org/img/w/' . rawurlencode( $weather->weather->icon ) . '.png' : '';
			?>
			<div class="sp-location-weather-widget">
				<div id="<?php echo esc_attr( wp_unique_id( 'location-weather-widget-' ) ); ?>">
					<?php if ( $icon ) : ?>
					<div class="sp-location-weather-image"><img class="weather-image" src="<?php echo esc_url( $icon ); ?>" alt="<?php esc_attr_e( 'Weather Icon', 'location-weather' ); ?>"/></div>
					<?php endif; ?>
					<span class="weather-type"><?php echo esc_html( $weather->weather->description ); ?></span>
					<span class="weather-temp"><?php echo esc_html( round( (float) $weather->temperature->now->value ) . '°C' ); ?></span>
					<span class="weather-date"><?php echo esc_html( $weather->last_update instanceof \DateTimeInterface ? wp_date( 'j M, Y', $weather->last_update->getTimestamp() ) : '' ); ?></span>
					<span class="weather-region"><?php echo esc_html( trim( $weather->city->name . ', ' . $weather->city->country, ', ' ) ); ?></span>
				</div>
			</div><!--/#widget-->
			<?php
		} elseif ( is_string( $weather ) && current_user_can( 'manage_options' ) ) {
			// Only site administrators see why the widget is empty; visitors see nothing, as before.
			echo '<div class="sp-location-weather-widget"><p>' . esc_html( $weather ) . '</p></div>';
		}

		echo wp_kses_post( $after_widget );
	}

	/**
	 * Fetch the current weather for the widget's location on the server.
	 *
	 * @param string $city    City name.
	 * @param string $country Country code or name.
	 * @return object|string CurrentWeather object, or an error message for administrators.
	 */
	private function get_weather( $city, $country ) {
		if ( '' === $city ) {
			return __( 'Location Weather: please enter a city for this widget.', 'location-weather' );
		}

		$settings = get_option( 'location_weather_settings', array() );
		$api_key  = is_array( $settings ) && ! empty( $settings['open-api-key'] ) ? $settings['open-api-key'] : '';
		if ( '' === $api_key ) {
			return __( 'Location Weather: please add your OpenWeather API key in the plugin settings.', 'location-weather' );
		}

		$query = '' !== $country ? $city . ',' . $country : $city;
		// Cached per location in the same transients as the shortcodes, so the cache purge clears it too.
		$weather = Manage_API::get_weather( $query, 'metric', 'en', $api_key, '_old_widget_' . md5( strtolower( $query ) ) );
		if ( is_object( $weather ) && is_object( $weather->city ) ) {
			return $weather;
		}

		return is_array( $weather ) && ! empty( $weather['message'] )
			? wp_strip_all_tags( $weather['message'] )
			: __( 'Location Weather: the weather could not be loaded.', 'location-weather' );
	}

	/**
	 * Update form display of widget
	 *
	 * @param array $new_instance Update value.
	 * @param array $old_instance Old value.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		$instance                             = $old_instance;
		$instance['title']                    = sanitize_text_field( $new_instance['title'] ?? '' );
		$instance['location_weather_city']    = sanitize_text_field( $new_instance['location_weather_city'] ?? '' );
		$instance['location_weather_country'] = sanitize_text_field( $new_instance['location_weather_country'] ?? '' );

		return $instance;
	}

	/**
	 * Form display of widget
	 *
	 * @param array $instance Value.
	 */
	public function form( $instance ) {
		$defaults = array(
			'title'                    => '',
			'location_weather_city'    => 'London',
			'location_weather_country' => 'UK',
		);
		$instance = wp_parse_args( (array) $instance, $defaults );
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title', 'location-weather' ); ?></label>
			<input id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>"
				value="<?php echo esc_attr( $instance['title'] ); ?>" class="widefat"/>
		</p>
		<p>
			<label
					for="<?php echo esc_attr( $this->get_field_id( 'location_weather_city' ) ); ?>"><?php esc_html_e( 'City', 'location-weather' ); ?></label>
			<input id="<?php echo esc_attr( $this->get_field_id( 'location_weather_city' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'location_weather_city' ) ); ?>"
				value="<?php echo esc_attr( $instance['location_weather_city'] ); ?>" style="width:100%;"/>
		</p>
		<p>
			<label
					for="<?php echo esc_attr( $this->get_field_id( 'location_weather_country' ) ); ?>"><?php esc_html_e( 'Country', 'location-weather' ); ?></label>
			<input id="<?php echo esc_attr( $this->get_field_id( 'location_weather_country' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'location_weather_country' ) ); ?>"
				value="<?php echo esc_attr( $instance['location_weather_country'] ); ?>" style="width:100%;"/>
		</p>

		<?php
	}
}
