<?php
/**
 * Settings storage.
 *
 * @package SimbeWeatherTicker
 * @license GPL-2.0-or-later GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Simbe_Weather_Ticker_Settings {

	const OPTION       = 'simbe_weather_ticker_settings';
	const DIAGNOSTICS  = 'simbe_weather_ticker_diagnostics';
	const FORM_MARKER  = 'simbe_weather_ticker_form';
	const LOG_LIMIT    = 20;

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'towns'         => array(),
			'units'         => 'celsius',
			'duration'      => 40,
			'pause_hover'   => 1,
			'ttl'           => 30,
			'table_columns' => array( 'icon', 'condition', 'feels', 'humidity', 'wind' ),
			'table_limit'   => 0,
		);
	}

	/**
	 * Installs the option row on activation.
	 *
	 * @return void
	 */
	public static function install() {
		$current = get_option( self::OPTION );

		if ( ! is_array( $current ) ) {
			add_option( self::OPTION, self::defaults() );
		}
	}

	/**
	 * Returns the settings, merged over the defaults and sanitized.
	 *
	 * @return array
	 */
	public static function get() {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		return self::sanitize( wp_parse_args( $stored, self::defaults() ) );
	}

	/**
	 * Single setting reader.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback value.
	 * @return mixed
	 */
	public static function value( $key, $default = null ) {
		$settings = self::get();

		return array_key_exists( $key, $settings ) ? $settings[ $key ] : $default;
	}

	/**
	 * Sanitizes a raw settings array.
	 *
	 * @param array $raw Raw, untrusted input.
	 * @return array
	 */
	public static function sanitize( $raw ) {
		if ( ! is_array( $raw ) ) {
			$raw = array();
		}

		$defaults = self::defaults();
		$out      = array();

		if ( array_key_exists( 'towns', $raw ) || ! empty( $raw[ self::FORM_MARKER ] ) ) {
			$out['towns'] = self::sanitize_towns( isset( $raw['towns'] ) ? $raw['towns'] : array() );
		} else {
			// The towns table did not arrive with this submission. options.php
			// writes a null value whenever the option is missing from the POST
			// body, so keeping the stored list is far safer than losing it.
			$stored = get_option( self::OPTION, array() );
			$kept   = is_array( $stored ) ? self::sanitize_towns( isset( $stored['towns'] ) ? $stored['towns'] : array() ) : array();

			$out['towns'] = $kept;

			if ( ! empty( $kept ) ) {
				self::log(
					'kept-towns',
					array(
						'reason'    => 'submission contained no towns field',
						'preserved' => count( $kept ),
					)
				);
			}
		}

		$out['units']       = self::sanitize_units( isset( $raw['units'] ) ? $raw['units'] : $defaults['units'] );
		$out['duration']    = self::clamp( isset( $raw['duration'] ) ? $raw['duration'] : $defaults['duration'], 5, 300 );
		$out['ttl']         = self::clamp( isset( $raw['ttl'] ) ? $raw['ttl'] : $defaults['ttl'], 5, 720 );
		$out['table_limit'] = self::clamp( isset( $raw['table_limit'] ) ? $raw['table_limit'] : $defaults['table_limit'], 0, 200 );
		$out['pause_hover'] = empty( $raw['pause_hover'] ) ? 0 : 1;

		$available = array( 'icon', 'condition', 'feels', 'humidity', 'wind' );
		$columns   = isset( $raw['table_columns'] ) ? (array) $raw['table_columns'] : $defaults['table_columns'];
		$columns   = array_values( array_intersect( $available, array_map( 'strval', $columns ) ) );
		$out['table_columns'] = empty( $columns ) ? $defaults['table_columns'] : $columns;

		return $out;
	}

	/**
	 * Sanitizes the town list.
	 *
	 * @param array $towns Raw towns.
	 * @return array
	 */
	public static function sanitize_towns( $towns ) {
		if ( ! is_array( $towns ) ) {
			return array();
		}

		$clean = array();
		$seen  = array();

		foreach ( $towns as $town ) {
			if ( ! is_array( $town ) ) {
				continue;
			}

			$lat = isset( $town['lat'] ) ? (float) $town['lat'] : 0.0;
			$lon = isset( $town['lon'] ) ? (float) $town['lon'] : 0.0;

			if ( ! $lat && ! $lon ) {
				continue;
			}

			$lat = max( -90.0, min( 90.0, $lat ) );
			$lon = max( -180.0, min( 180.0, $lon ) );

			$label = isset( $town['label'] ) ? sanitize_text_field( $town['label'] ) : '';
			$place = isset( $town['place'] ) ? sanitize_text_field( $town['place'] ) : '';

			if ( '' === $label ) {
				$label = $place;
			}
			if ( '' === $label ) {
				continue;
			}

			$id = isset( $town['id'] ) ? sanitize_text_field( $town['id'] ) : '';
			if ( '' === $id ) {
				$id = self::make_id( $label, $lat, $lon );
			}

			$key = md5( $id . '|' . $lat . '|' . $lon );
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;

			$clean[] = array(
				'id'    => $id,
				'label' => $label,
				'place' => $place,
				'lat'   => $lat,
				'lon'  => $lon,
			);
		}

		return array_values( $clean );
	}

	/**
	 * Sanitizes the unit system.
	 *
	 * @param string $units Unit system.
	 * @return string
	 */
	public static function sanitize_units( $units ) {
		$units = is_string( $units ) ? strtolower( trim( $units ) ) : '';

		if ( in_array( $units, array( 'c', 'celsius', 'metric' ), true ) ) {
			return 'celsius';
		}
		if ( in_array( $units, array( 'f', 'fahrenheit', 'imperial' ), true ) ) {
			return 'fahrenheit';
		}

		return 'celsius';
	}

	/**
	 * Builds a stable identifier for a town.
	 *
	 * @param string $label Town label.
	 * @param float  $lat   Latitude.
	 * @param float  $lon   Longitude.
	 * @return string
	 */
	public static function make_id( $label, $lat, $lon ) {
		return sanitize_title( $label ) . '-' . substr( md5( $lat . ',' . $lon ), 0, 6 );
	}

	/**
	 * Records a save event so the settings screen can show what the server
	 * actually received.
	 *
	 * @param string $event Event name.
	 * @param array  $data  Event data.
	 * @return void
	 */
	public static function log( $event, array $data = array() ) {
		$log = get_option( self::DIAGNOSTICS, array() );

		if ( ! is_array( $log ) ) {
			$log = array();
		}

		array_unshift(
			$log,
			array(
				'time'  => time(),
				'event' => (string) $event,
				'data'  => $data,
			)
		);

		update_option( self::DIAGNOSTICS, array_slice( $log, 0, self::LOG_LIMIT ), false );
	}

	/**
	 * Returns the recorded save events.
	 *
	 * @return array
	 */
	public static function diagnostics() {
		$log = get_option( self::DIAGNOSTICS, array() );

		return is_array( $log ) ? $log : array();
	}

	/**
	 * Removes the stored data.
	 *
	 * @return void
	 */
	public static function delete() {
		delete_option( self::OPTION );
		delete_option( self::DIAGNOSTICS );
	}

	/**
	 * Clamps a numeric value between two bounds and casts it to int.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $min   Minimum.
	 * @param int   $max   Maximum.
	 * @return int
	 */
	private static function clamp( $value, $min, $max ) {
		$value = is_numeric( $value ) ? (int) $value : $min;

		return max( $min, min( $max, $value ) );
	}
}