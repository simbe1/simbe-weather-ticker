<?php
/**
 * Removes all plugin data on uninstall.
 *
 * @package SimbeWeatherTicker
 * @license GPL-2.0-or-later GPLv2 or later
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

( function () {
	$cache_keys = get_option( 'simbe_weather_ticker_cache_keys', array() );

	if ( is_array( $cache_keys ) ) {
		foreach ( $cache_keys as $cache_key ) {
			if ( is_string( $cache_key ) ) {
				delete_transient( $cache_key );
			}
		}
	}

	delete_option( 'simbe_weather_ticker_cache_keys' );
	delete_option( 'simbe_weather_ticker_settings' );
	delete_option( 'simbe_weather_ticker_diagnostics' );

	if ( is_multisite() ) {
		delete_site_option( 'simbe_weather_ticker_settings' );
		delete_site_option( 'simbe_weather_ticker_cache_keys' );
		delete_site_option( 'simbe_weather_ticker_diagnostics' );
	}
} )();