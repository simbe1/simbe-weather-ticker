<?php
/**
 * Weather condition icons and labels (WMO weather codes).
 *
 * @package SimbeWeatherTicker
 * @license GPL-2.0-or-later GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Simbe_Weather_Ticker_Icons {

	/**
	 * Maps a WMO weather code to an icon key.
	 *
	 * @param int $code WMO weather code.
	 * @return string
	 */
	public static function key( $code ) {
		$code = (int) $code;

		$map = array(
			0         => 'clear',
			1         => 'partly',
			2         => 'partly',
			3         => 'cloud',
			45        => 'fog',
			48        => 'fog',
			51        => 'drizzle',
			53        => 'drizzle',
			55        => 'drizzle',
			56        => 'drizzle',
			57        => 'drizzle',
			61        => 'rain',
			63        => 'rain',
			65        => 'rain',
			66        => 'rain',
			67        => 'rain',
			71        => 'snow',
			73        => 'snow',
			75        => 'snow',
			77        => 'snow',
			80        => 'rain',
			81        => 'rain',
			82        => 'rain',
			85        => 'snow',
			86        => 'snow',
			95        => 'thunder',
			96        => 'thunder',
			99        => 'thunder',
		);

		return isset( $map[ $code ] ) ? $map[ $code ] : 'cloud';
	}

	/**
	 * Human readable condition label.
	 *
	 * @param int $code WMO weather code.
	 * @return string
	 */
	public static function label( $code ) {
		$code = (int) $code;

		$map = array(
			0  => __( 'Clear sky', 'simbe-weather-ticker' ),
			1  => __( 'Mainly clear', 'simbe-weather-ticker' ),
			2  => __( 'Partly cloudy', 'simbe-weather-ticker' ),
			3  => __( 'Overcast', 'simbe-weather-ticker' ),
			45 => __( 'Fog', 'simbe-weather-ticker' ),
			48 => __( 'Freezing fog', 'simbe-weather-ticker' ),
			51 => __( 'Light drizzle', 'simbe-weather-ticker' ),
			53 => __( 'Drizzle', 'simbe-weather-ticker' ),
			55 => __( 'Heavy drizzle', 'simbe-weather-ticker' ),
			56 => __( 'Freezing drizzle', 'simbe-weather-ticker' ),
			57 => __( 'Heavy freezing drizzle', 'simbe-weather-ticker' ),
			61 => __( 'Light rain', 'simbe-weather-ticker' ),
			63 => __( 'Rain', 'simbe-weather-ticker' ),
			65 => __( 'Heavy rain', 'simbe-weather-ticker' ),
			66 => __( 'Freezing rain', 'simbe-weather-ticker' ),
			67 => __( 'Heavy freezing rain', 'simbe-weather-ticker' ),
			71 => __( 'Light snow', 'simbe-weather-ticker' ),
			73 => __( 'Snow', 'simbe-weather-ticker' ),
			75 => __( 'Heavy snow', 'simbe-weather-ticker' ),
			77 => __( 'Snow grains', 'simbe-weather-ticker' ),
			80 => __( 'Light showers', 'simbe-weather-ticker' ),
			81 => __( 'Showers', 'simbe-weather-ticker' ),
			82 => __( 'Violent showers', 'simbe-weather-ticker' ),
			85 => __( 'Light snow showers', 'simbe-weather-ticker' ),
			86 => __( 'Snow showers', 'simbe-weather-ticker' ),
			95 => __( 'Thunderstorm', 'simbe-weather-ticker' ),
			96 => __( 'Thunderstorm with hail', 'simbe-weather-ticker' ),
			99 => __( 'Thunderstorm with heavy hail', 'simbe-weather-ticker' ),
		);

		return isset( $map[ $code ] ) ? $map[ $code ] : __( 'Unknown', 'simbe-weather-ticker' );
	}

	/**
	 * Builds the inline SVG for a weather code.
	 *
	 * @param int    $code   WMO weather code.
	 * @param int    $size   Pixel size.
	 * @param string $class  Extra CSS class.
	 * @param bool   $is_day Whether the reading is daytime.
	 * @return string
	 */
	public static function svg( $code, $size = 28, $class = '', $is_day = true ) {
		$key  = self::key( $code );
		$size = max( 12, (int) $size );
		$svg  = self::shape( $key, self::is_night( $code, $is_day ) );

		if ( '' === $svg ) {
			return '';
		}

		$classes = trim( 'simbe-weather-icon simbe-weather-icon--' . $key . ' ' . $class );

		return sprintf(
			'<svg class="%1$s" width="%2$d" height="%2$d" viewBox="0 0 64 64" role="img" aria-hidden="true" focusable="false">%3$s</svg>',
			esc_attr( $classes ),
			$size,
			$svg
		);
	}

	/**
	 * Whether the night variant should be used.
	 *
	 * @param int  $code   WMO weather code.
	 * @param bool $is_day Whether the reading is daytime.
	 * @return bool
	 */
	public static function is_night( $code, $is_day = true ) {
		$code = (int) $code;

		if ( $is_day ) {
			return false;
		}

		return in_array( $code, array( 0, 1 ), true );
	}

	/**
	 * Raw SVG markup per icon key.
	 *
	 * @param string $key    Icon key.
	 * @param bool   $night  Whether to render the night variant.
	 * @return string
	 */
	private static function shape( $key, $night = false ) {
		$cloud     = '<g fill="#C9D6E5"><circle cx="42" cy="32" r="11"/><circle cx="26" cy="36" r="9"/><rect x="15" y="33" width="35" height="15" rx="7.5"/></g>';
		$cloud_dim = '<rect x="15" y="41" width="35" height="7" rx="3.5" fill="#AFC0D3"/>';
		$sun       = '<g fill="none" stroke="#FFC53D" stroke-width="3.6" stroke-linecap="round"><path d="M32 7v7M32 50v7M7 32h7M50 32h7M41.9 22.1l4.9-4.9M41.9 41.9l4.9 4.9M22.1 41.9l-4.9 4.9M22.1 22.1l-4.9-4.9"/></g><circle cx="32" cy="32" r="11" fill="#FFC53D"/>';
		$moon      = '<g transform="translate(6 0) scale(.72)"><path d="M22 4a13 13 0 1 0 6 23 10 10 0 0 1-6-23Z" fill="#DCE4F5"/></g>';

		switch ( $key ) {
			case 'clear':
				return $night ? $moon : $sun;

			case 'partly':
				$body = $night
					? $moon
					: '<g transform="translate(-8 -8) scale(.62)">' . $sun . '</g>';

				return $body . $cloud . $cloud_dim;

			case 'cloud':
				return $cloud . $cloud_dim;

			case 'fog':
				return $cloud . $cloud_dim
					. '<g stroke="#8FA6BE" stroke-width="3.4" stroke-linecap="round"><path d="M15 53h30M21 58.5h24"/></g>';

			case 'drizzle':
				return $cloud . $cloud_dim
					. '<g stroke="#5AA9E6" stroke-width="3.2" stroke-linecap="round"><path d="M24 52.5v4M32.5 52.5v4M41 52.5v4"/></g>';

			case 'rain':
				return $cloud . $cloud_dim
					. '<g stroke="#4A90D9" stroke-width="3.4" stroke-linecap="round"><path d="M23 51.5l-2.5 7M31 51.5l-2.5 7M39 51.5l-2.5 7M47 51.5l-2.5 7"/></g>';

			case 'snow':
				return $cloud . $cloud_dim
					. '<g stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round">'
					. '<path d="M24 50v6M21.4 51.5l5.2 3M26.6 51.5l-5.2 3"/>'
					. '<path d="M40 50v6M37.4 51.5l5.2 3M42.6 51.5l-5.2 3"/>'
					. '<path d="M32 54v6M29.4 55.5l5.2 3M34.6 55.5l-5.2 3"/>'
					. '</g>'
					. '<g stroke="#BEE3FA" stroke-width="2.2" stroke-linecap="round"><path d="M47 52.5v5M44.6 53.8l4.8 2.8M49.4 53.8l-4.8 2.8"/></g>';

			case 'thunder':
				return $cloud . $cloud_dim
					. '<path d="M33 48L25 57h5.5L27.5 63 38 53.5H32L36 48Z" fill="#FFC53D"/>';
		}

		return $cloud;
	}
}