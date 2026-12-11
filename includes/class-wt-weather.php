<?php
/**
 * Open-Meteo data layer with per town transient caching.
 *
 * @package SimbeWeatherTicker
 * @license GPL-2.0-or-later GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Simbe_Weather_Ticker_Weather {

	const ENDPOINT   = 'https://api.open-meteo.com/v1/forecast';
	const KEY_OPTION = 'simbe_weather_ticker_cache_keys';

	/**
	 * Singleton.
	 *
	 * @var Simbe_Weather_Ticker_Weather|null
	 */
	private static $instance = null;

	/**
	 * Last error message.
	 *
	 * @var string
	 */
	private $last_error = '';

	/**
	 * Singleton accessor.
	 *
	 * @return Simbe_Weather_Ticker_Weather
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Returns the last transport error, if any.
	 *
	 * @return string
	 */
	public function last_error() {
		return $this->last_error;
	}

	/**
	 * Current conditions for every given town.
	 *
	 * @param array  $towns Sanitized town list.
	 * @param string $units celsius|fahrenheit.
	 * @return array Keyed by town id.
	 */
	public function get_forecasts( $towns, $units = 'celsius' ) {
		$towns = is_array( $towns ) ? $towns : array();
		if ( empty( $towns ) ) {
			return array();
		}

		$units = Simbe_Weather_Ticker_Settings::sanitize_units( $units );
		$ttl   = (int) Simbe_Weather_Ticker_Settings::value( 'ttl', 30 ) * MINUTE_IN_SECONDS;

		$out      = array();
		$missing  = array();
		$keys     = array();
		$forecast = array();

		foreach ( $towns as $town ) {
			$id  = isset( $town['id'] ) ? $town['id'] : '';
			$key = $this->cache_key( $town, $units );

			$cached = get_transient( $key );
			if ( is_array( $cached ) && isset( $cached['temp'] ) ) {
				$forecast[ $id ] = $cached;
			} else {
				$missing[]           = $town;
				$keys[ $id ]         = $key;
				$forecast[ $id ]     = null;
			}
		}

		if ( ! empty( $missing ) ) {
			$fetched = $this->request( $missing, $units );

			foreach ( $fetched as $id => $data ) {
				set_transient( $keys[ $id ], $data, $ttl );
				$forecast[ $id ] = $data;
				$this->track_key( $keys[ $id ] );
			}
		}

		foreach ( $towns as $town ) {
			$id = isset( $town['id'] ) ? $town['id'] : '';
			if ( isset( $forecast[ $id ] ) && is_array( $forecast[ $id ] ) ) {
				$out[ $id ] = $forecast[ $id ];
			}
		}

		return $out;
	}

	/**
	 * Timestamp of the freshest cached reading.
	 *
	 * @param string $units Unit system.
	 * @return int
	 */
	public function last_updated( $units = 'celsius' ) {
		$towns = Simbe_Weather_Ticker_Settings::value( 'towns', array() );
		$latest = 0;

		if ( ! is_array( $towns ) ) {
			return 0;
		}

		foreach ( $towns as $town ) {
			if ( ! is_array( $town ) ) {
				continue;
			}

			$cached = get_transient( $this->cache_key( $town, $units ) );

			if ( is_array( $cached ) && ! empty( $cached['fetched'] ) ) {
				$latest = max( $latest, (int) $cached['fetched'] );
			}
		}

		return $latest;
	}

	/**
	 * Performs a single batched API request.
	 *
	 * @param array  $towns Towns to fetch.
	 * @param string $units celsius|fahrenheit.
	 * @return array
	 */
	private function request( $towns, $units ) {
		$this->last_error = '';

		$latitudes  = array();
		$longitudes = array();
		$order      = array();

		foreach ( $towns as $town ) {
			$latitudes[]  = (float) $town['lat'];
			$longitudes[] = (float) $town['lon'];
			$order[]      = isset( $town['id'] ) ? $town['id'] : '';
		}

		$args = array(
			'latitude'         => implode( ',', $latitudes ),
			'longitude'        => implode( ',', $longitudes ),
			'current'          => 'temperature_2m,apparent_temperature,relative_humidity_2m,weather_code,wind_speed_10m,is_day',
			'timezone'         => 'auto',
			'forecast_days'    => 1,
			'wind_speed_unit'  => ( 'fahrenheit' === $units ) ? 'mph' : 'kmh',
			'temperature_unit' => $units,
		);

		/**
		 * Filters the Open-Meteo request arguments.
		 *
		 * @param array  $args  Query arguments.
		 * @param array  $towns Requested towns.
		 * @param string $units Unit system.
		 */
		$args = apply_filters( 'simbe_weather_ticker_forecast_query_args', $args, $towns, $units );

		$url = add_query_arg( $args, self::ENDPOINT );

		/**
		 * Filters the final forecast URL.
		 *
		 * @param string $url  Forecast URL.
		 * @param array  $towns Requested towns.
		 */
		$url = apply_filters( 'simbe_weather_ticker_forecast_request_url', $url, $towns );

		$response = wp_remote_get(
			$url,
			array(
				'timeout'    => 10,
				'user-agent' => 'WeatherTicker/' . SIMBE_WEATHER_TICKER_VERSION . '; ' . home_url( '/' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			$this->last_error = $response->get_error_message();

			return array();
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code || ! is_array( $body ) ) {
			$this->last_error = sprintf(
				/* translators: %d: HTTP status code returned by the weather service. */
				__( 'Weather service responded with status %d.', 'simbe-weather-ticker' ),
				$code
			);

			return array();
		}

		$rows = ( isset( $body[0] ) && is_array( $body[0] ) && isset( $body[0]['current'] ) ) ? $body : array( $body );
		$out  = array();
		$used = array();

		foreach ( $rows as $row ) {
			if ( ! isset( $row['current'] ) || ! is_array( $row['current'] ) ) {
				continue;
			}

			$index = $this->closest_town( $row, $towns, $used );
			if ( null === $index ) {
				continue;
			}

			$used[ $index ] = true;

			$current = $row['current'];
			$temp    = isset( $current['temperature_2m'] ) ? (float) $current['temperature_2m'] : null;

			if ( null === $temp ) {
				continue;
			}

			$out[ $order[ $index ] ] = array(
				'temp'     => $temp,
				'feels'    => isset( $current['apparent_temperature'] ) ? (float) $current['apparent_temperature'] : null,
				'humidity' => isset( $current['relative_humidity_2m'] ) ? (float) $current['relative_humidity_2m'] : null,
				'wind'     => isset( $current['wind_speed_10m'] ) ? (float) $current['wind_speed_10m'] : null,
				'code'     => isset( $current['weather_code'] ) ? (int) $current['weather_code'] : 0,
				'is_day'   => ! isset( $current['is_day'] ) || (int) $current['is_day'] > 0,
				'fetched'  => time(),
			);
		}

		if ( empty( $out ) ) {
			$this->last_error = __( 'Weather service returned no usable data.', 'simbe-weather-ticker' );
		}

		return $out;
	}

	/**
	 * Finds which requested town a response row belongs to.
	 *
	 * Towns already matched by an earlier row are skipped, because the
	 * weather service can snap two nearby towns to the same coordinates.
	 *
	 * @param array $row   Response row.
	 * @param array $towns Requested towns.
	 * @param array $used  Town indexes already matched, as keys.
	 * @return int|null
	 */
	private function closest_town( $row, $towns, $used = array() ) {
		if ( ! isset( $row['latitude'], $row['longitude'] ) ) {
			return null;
		}

		$lat   = (float) $row['latitude'];
		$lon   = (float) $row['longitude'];
		$best  = null;
		$short = 2500.0;

		foreach ( $towns as $index => $town ) {
			if ( isset( $used[ $index ] ) ) {
				continue;
			}

			$dlat = $lat - (float) $town['lat'];
			$dlon = $lon - (float) $town['lon'];
			$d    = ( $dlat * $dlat ) + ( $dlon * $dlon );

			if ( $d < $short ) {
				$short = $d;
				$best  = $index;
			}
		}

		return $best;
	}

	/**
	 * Builds a transient key for a town.
	 *
	 * @param array  $town  Town row.
	 * @param string $units Unit system.
	 * @return string
	 */
	private function cache_key( $town, $units ) {
		$seed = implode(
			'|',
			array(
				isset( $town['id'] ) ? $town['id'] : '',
				isset( $town['lat'] ) ? (float) $town['lat'] : 0,
				isset( $town['lon'] ) ? (float) $town['lon'] : 0,
				$units,
			)
		);

		return 'simbe_weather_ticker_w_' . md5( $seed );
	}

	/**
	 * Remembers a cache key so uninstall can clean it up.
	 *
	 * @param string $key Transient key.
	 * @return void
	 */
	private function track_key( $key ) {
		$keys = get_option( self::KEY_OPTION, array() );
		$keys = is_array( $keys ) ? $keys : array();

		if ( in_array( $key, $keys, true ) ) {
			return;
		}

		$keys[] = $key;

		if ( count( $keys ) > 500 ) {
			$keys = array_slice( $keys, -500 );
		}

		update_option( self::KEY_OPTION, $keys, false );
	}

	/**
	 * Formats a temperature for display.
	 *
	 * @param float|null $value Temperature.
	 * @param string     $units Unit system.
	 * @param bool       $with_symbol Append the unit letter.
	 * @return string
	 */
	public static function format_temperature( $value, $units = 'celsius', $with_symbol = true ) {
		if ( null === $value || '' === $value || ! is_numeric( $value ) ) {
			return '&mdash;';
		}

		$out = number_format_i18n( round( (float) $value ) );

		if ( $with_symbol ) {
			$out .= '°' . ( 'fahrenheit' === Simbe_Weather_Ticker_Settings::sanitize_units( $units ) ? 'F' : 'C' );
		}

		return $out;
	}

	/**
	 * Formats a wind speed for display.
	 *
	 * @param float|null $value Speed.
	 * @param string     $units Unit system.
	 * @return string
	 */
	public static function format_wind( $value, $units = 'celsius' ) {
		if ( null === $value || ! is_numeric( $value ) ) {
			return '&mdash;';
		}

		$unit = ( 'fahrenheit' === Simbe_Weather_Ticker_Settings::sanitize_units( $units ) ) ? 'mph' : 'km/h';

		return number_format_i18n( round( (float) $value ) ) . ' ' . $unit;
	}
}