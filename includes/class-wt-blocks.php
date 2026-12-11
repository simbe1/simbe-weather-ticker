<?php
/**
 * Dynamic block registration.
 *
 * @package SimbeWeatherTicker
 * @license GPL-2.0-or-later GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Simbe_Weather_Ticker_Blocks {

	/**
	 * Registers both blocks.
	 *
	 * @return void
	 */
	public static function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'simbe-weather-ticker-blocks',
			SIMBE_WEATHER_TICKER_URL . 'assets/js/wt-blocks.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n', 'wp-api-fetch', 'wp-data' ),
			SIMBE_WEATHER_TICKER_VERSION,
			true
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'simbe-weather-ticker-blocks', 'simbe-weather-ticker', SIMBE_WEATHER_TICKER_PATH . 'languages' );
		}

		register_block_type(
			'simbe-weather-ticker/ticker',
			array(
				'api_version'     => 2,
				'editor_script'   => 'simbe-weather-ticker-blocks',
				'style'           => Simbe_Weather_Ticker_Render::HANDLE,
				'render_callback' => array( 'Simbe_Weather_Ticker_Blocks', 'render_block_ticker' ),
				'attributes'      => array(
					'towns'     => array(
						'type'    => 'string',
						'default' => '',
					),
					'units'     => array(
						'type'    => 'string',
						'default' => '',
					),
					'theme'     => array(
						'type'    => 'string',
						'default' => 'dark',
					),
					'duration'  => array(
						'type'    => 'number',
						'default' => 0,
					),
					'pause'     => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'condition' => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'separator' => array(
						'type'    => 'string',
						'default' => '',
					),
					'iconSize'  => array(
						'type'    => 'number',
						'default' => 28,
					),
				),
			)
		);

		register_block_type(
			'simbe-weather-ticker/table',
			array(
				'api_version'     => 2,
				'editor_script'   => 'simbe-weather-ticker-blocks',
				'style'           => Simbe_Weather_Ticker_Render::HANDLE,
				'render_callback' => array( 'Simbe_Weather_Ticker_Blocks', 'render_block_table' ),
				'attributes'      => array(
					'towns'   => array(
						'type'    => 'string',
						'default' => '',
					),
					'units'   => array(
						'type'    => 'string',
						'default' => '',
					),
					'theme'   => array(
						'type'    => 'string',
						'default' => 'light',
					),
					'columns' => array(
						'type'    => 'array',
						'default' => array(),
					),
					'limit'   => array(
						'type'    => 'number',
						'default' => 0,
					),
					'orderBy' => array(
						'type'    => 'string',
						'default' => '',
					),
					'order'   => array(
						'type'    => 'string',
						'default' => 'asc',
					),
					'caption' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/**
	 * Renders the ticker block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_block_ticker( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();

		return Simbe_Weather_Ticker_Render::instance()->render_ticker(
			array(
				'towns'     => isset( $attributes['towns'] ) ? (string) $attributes['towns'] : '',
				'units'     => isset( $attributes['units'] ) ? (string) $attributes['units'] : '',
				'theme'     => isset( $attributes['theme'] ) ? (string) $attributes['theme'] : 'dark',
				'duration'  => isset( $attributes['duration'] ) ? (int) $attributes['duration'] : 0,
				'pause'     => ! isset( $attributes['pause'] ) || (bool) $attributes['pause'],
				'condition' => ! empty( $attributes['condition'] ),
				'separator' => isset( $attributes['separator'] ) ? (string) $attributes['separator'] : '',
				'icon_size' => isset( $attributes['iconSize'] ) ? (int) $attributes['iconSize'] : 28,
				'class'     => '',
			)
		);
	}

	/**
	 * Renders the table block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_block_table( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();

		return Simbe_Weather_Ticker_Render::instance()->render_table(
			array(
				'towns'   => isset( $attributes['towns'] ) ? (string) $attributes['towns'] : '',
				'units'   => isset( $attributes['units'] ) ? (string) $attributes['units'] : '',
				'theme'   => isset( $attributes['theme'] ) ? (string) $attributes['theme'] : 'light',
				'columns' => isset( $attributes['columns'] ) ? (array) $attributes['columns'] : array(),
				'limit'   => isset( $attributes['limit'] ) ? (int) $attributes['limit'] : 0,
				'orderby' => isset( $attributes['orderBy'] ) ? (string) $attributes['orderBy'] : '',
				'order'   => isset( $attributes['order'] ) ? (string) $attributes['order'] : 'asc',
				'caption' => isset( $attributes['caption'] ) ? (string) $attributes['caption'] : '',
				'class'   => '',
			)
		);
	}
}