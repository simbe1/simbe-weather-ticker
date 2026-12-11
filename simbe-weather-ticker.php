<?php
/**
 * Plugin Name:       Simbe Weather Ticker
 * Description:       Scrolling weather ticker and weather table for WordPress. Choose your towns in the admin, insert a shortcode (or block) and go. Powered by Open-Meteo, no API key needed.
 * Version:           1.2.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            simbe1
 * Author URI:        https://profiles.wordpress.org/simbe1/
 * Plugin URI:        https://wordpress.org/plugins/simbe-weather-ticker
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       simbe-weather-ticker
 *
 * @package SimbeWeatherTicker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SIMBE_WEATHER_TICKER_VERSION', '1.2.0' );
define( 'SIMBE_WEATHER_TICKER_FILE', __FILE__ );
define( 'SIMBE_WEATHER_TICKER_PATH', plugin_dir_path( __FILE__ ) );
define( 'SIMBE_WEATHER_TICKER_URL', plugin_dir_url( __FILE__ ) );
define( 'SIMBE_WEATHER_TICKER_SLUG', 'simbe-weather-ticker' );

require_once SIMBE_WEATHER_TICKER_PATH . 'includes/class-wt-settings.php';
require_once SIMBE_WEATHER_TICKER_PATH . 'includes/class-wt-icons.php';
require_once SIMBE_WEATHER_TICKER_PATH . 'includes/class-wt-weather.php';
require_once SIMBE_WEATHER_TICKER_PATH . 'includes/class-wt-render.php';
require_once SIMBE_WEATHER_TICKER_PATH . 'includes/class-wt-blocks.php';
require_once SIMBE_WEATHER_TICKER_PATH . 'includes/class-wt-admin.php';
require_once SIMBE_WEATHER_TICKER_PATH . 'includes/class-simbe-weather-ticker-plugin.php';

register_activation_hook( __FILE__, array( 'Simbe_Weather_Ticker_Settings', 'install' ) );

Simbe_Weather_Ticker_Plugin::instance();