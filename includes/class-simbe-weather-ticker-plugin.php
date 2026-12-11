<?php
/**
 * Plugin bootstrap.
 *
 * @package SimbeWeatherTicker
 * @license GPL-2.0-or-later GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Simbe_Weather_Ticker_Plugin {

	/**
	 * Singleton.
	 *
	 * @var Simbe_Weather_Ticker_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Singleton accessor.
	 *
	 * @return Simbe_Weather_Ticker_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Wiring.
	 */
	private function __construct() {
		$render = Simbe_Weather_Ticker_Render::instance();

		add_action( 'init', array( $render, 'register_assets' ), 4 );
		add_action( 'init', array( $render, 'register' ), 5 );
		add_action( 'init', array( 'Simbe_Weather_Ticker_Blocks', 'register' ), 5 );
		add_action( 'wp_enqueue_scripts', array( $render, 'maybe_enqueue' ), 20 );

		if ( is_admin() ) {
			new Simbe_Weather_Ticker_Admin();
		}
	}
}