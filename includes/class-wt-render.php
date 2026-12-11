<?php
/**
 * Shortcodes and front end rendering.
 *
 * @package SimbeWeatherTicker
 * @license GPL-2.0-or-later GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Simbe_Weather_Ticker_Render {

	const HANDLE = 'simbe-weather-ticker';
	const SCRIPT = 'wt-ticker-js';

	/**
	 * Singleton.
	 *
	 * @var Simbe_Weather_Ticker_Render|null
	 */
	private static $instance = null;

	/**
	 * Whether the stylesheet was queued during this request.
	 *
	 * @var bool
	 */
	private $queued = false;

	/**
	 * Singleton accessor.
	 *
	 * @return Simbe_Weather_Ticker_Render
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_shortcode( 'simbe_weather_ticker', array( $this, 'shortcode_ticker' ) );
		add_shortcode( 'simbe_weather_table', array( $this, 'shortcode_table' ) );
	}

	/**
	 * Registers the front end assets.
	 *
	 * @return void
	 */
	public function register_assets() {
		wp_register_style(
			self::HANDLE,
			SIMBE_WEATHER_TICKER_URL . 'assets/css/wt-ticker.css',
			array(),
			SIMBE_WEATHER_TICKER_VERSION
		);

		wp_register_script(
			self::SCRIPT,
			SIMBE_WEATHER_TICKER_URL . 'assets/js/wt-ticker.js',
			array(),
			SIMBE_WEATHER_TICKER_VERSION,
			true
		);
	}

	/**
	 * Enqueues the stylesheet when the current post uses one of the shortcodes.
	 *
	 * @return void
	 */
	public function maybe_enqueue() {
		if ( is_singular() ) {
			$post = get_post();

			if ( $post && ( has_shortcode( $post->post_content, 'simbe_weather_ticker' )
				|| has_shortcode( $post->post_content, 'simbe_weather_table' )
				|| has_block( 'simbe-weather-ticker/ticker', $post )
				|| has_block( 'simbe-weather-ticker/table', $post ) ) ) {
				$this->enqueue();
			}
		}
	}

	/**
	 * Enqueues the stylesheet.
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( $this->queued || ! wp_style_is( self::HANDLE, 'registered' ) ) {
			return;
		}

		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::SCRIPT );
		$this->queued = true;
	}

	/**
	 * [simbe_weather_ticker] callback.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function shortcode_ticker( $atts ) {
		$atts = shortcode_atts(
			array(
				'towns'     => '',
				'units'     => '',
				'duration'  => 0,
				'pause'     => '',
				'theme'     => 'dark',
				'separator' => '',
				'condition' => '',
				'icon_size' => 28,
				'class'     => '',
			),
			is_array( $atts ) ? $atts : array(),
			'simbe_weather_ticker'
		);

		return $this->render_ticker( $atts );
	}

	/**
	 * [simbe_weather_table] callback.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function shortcode_table( $atts ) {
		$atts = shortcode_atts(
			array(
				'towns'   => '',
				'units'   => '',
				'columns' => '',
				'limit'   => 0,
				'orderby' => '',
				'order'   => '',
				'caption' => '',
				'theme'   => 'light',
				'class'   => '',
			),
			is_array( $atts ) ? $atts : array(),
			'simbe_weather_table'
		);

		return $this->render_table( $atts );
	}

	/**
	 * Renders the scrolling ticker.
	 *
	 * @param array $atts Normalized attributes.
	 * @return string
	 */
	public function render_ticker( $atts ) {
		$settings = Simbe_Weather_Ticker_Settings::get();
		$units    = '' !== $atts['units'] ? Simbe_Weather_Ticker_Settings::sanitize_units( $atts['units'] ) : $settings['units'];
		$duration = (int) $atts['duration'] > 0 ? (int) $atts['duration'] : (int) $settings['duration'];
		$duration = max( 5, min( 300, $duration ) );

		$pause    = $this->to_bool( $atts['pause'], (bool) $settings['pause_hover'] );
		$theme    = $this->theme( $atts['theme'], 'dark' );
		$sep      = ( null === $atts['separator'] ) ? '' : (string) $atts['separator'];
		$icon     = max( 12, min( 96, absint( $atts['icon_size'] ) ) );
		$cond     = $this->to_bool( $atts['condition'], false );
		$towns    = $this->resolve_towns( $atts['towns'] );

		if ( empty( $towns ) ) {
			return $this->empty_notice();
		}

		$this->enqueue();

		$data     = Simbe_Weather_Ticker_Weather::instance()->get_forecasts( $towns, $units );
		$rows     = array();

		foreach ( $towns as $town ) {
			$id = $town['id'];

			if ( ! isset( $data[ $id ] ) ) {
				continue;
			}

			$rows[] = array(
				'town'      => $town,
				'weather'   => $data[ $id ],
			);
		}

		if ( empty( $rows ) ) {
			return $this->error_notice();
		}

		$list = '<ul class="simbe-weather-ticker__list" role="list">' . $this->ticker_items( $rows, $units, $sep, $icon, $cond ) . '</ul>';

		$classes = array( 'simbe-weather-ticker', 'simbe-weather-ticker--' . $theme );
		if ( ! $pause ) {
			$classes[] = 'simbe-weather-ticker--no-pause';
		}
		if ( $atts['class'] ) {
			$classes[] = sanitize_html_class( $atts['class'] );
		}

		$html  = '<div class="' . esc_attr( implode( ' ', array_filter( $classes ) ) ) . '"';
		$html .= ' style="--simbe-weather-duration:' . (int) $duration . 's"';
		$html .= ' data-simbe-weather-duration="' . (int) $duration . '">';
		$html .= '<div class="simbe-weather-ticker__track">' . $list;
		$html .= '<ul class="simbe-weather-ticker__list simbe-weather-ticker__list--clone" aria-hidden="true" role="presentation">'
			. $this->ticker_items( $rows, $units, $sep, $icon, $cond ) . '</ul>';
		$html .= '</div>';
		$html .= $this->attribution();

		return apply_filters( 'simbe_weather_ticker_html', $html, $rows, $atts );
	}

	/**
	 * Returns the required Open-Meteo credit line.
	 *
	 * @return string
	 */
	private function attribution() {
		return '<p class="simbe-weather-credit">' . sprintf(
			/* translators: %s: link to the Open-Meteo website. */
			esc_html__( 'Weather data by %s', 'simbe-weather-ticker' ),
			'<a href="https://open-meteo.com/" rel="nofollow noopener" target="_blank">Open-Meteo</a>'
		) . '</p>';
	}

	/**
	 * Renders one list of ticker items.
	 *
	 * @param array  $rows   Merged rows.
	 * @param string $units  Unit system.
	 * @param string $sep    Separator text.
	 * @param int    $icon   Icon size.
	 * @param bool   $cond   Whether to show the condition label.
	 * @return string
	 */
	private function ticker_items( $rows, $units, $sep, $icon, $cond ) {
		$out = '';

		foreach ( $rows as $row ) {
			$weather = $row['weather'];
			$town    = $row['town'];

			$out .= '<li class="simbe-weather-ticker__item">';
			$out .= '<span class="simbe-weather-ticker__icon">' . Simbe_Weather_Ticker_Icons::svg( $weather['code'], $icon, '', $this->is_day( $weather ) ) . '</span>';
			$out .= '<span class="simbe-weather-ticker__town">' . esc_html( $town['label'] ) . '</span>';
			$out .= '<span class="simbe-weather-ticker__temp">' . Simbe_Weather_Ticker_Weather::format_temperature( $weather['temp'], $units ) . '</span>';

			if ( $cond ) {
				$out .= '<span class="simbe-weather-ticker__condition">' . esc_html( Simbe_Weather_Ticker_Icons::label( $weather['code'] ) ) . '</span>';
			}

			$out .= $this->separator_html( $sep );
			$out .= '</li>';
		}

		return $out;
	}

	/**
	 * Separator markup, falling back to a bullet.
	 *
	 * @param string $sep Separator text.
	 * @return string
	 */
	private function separator_html( $sep ) {
		$sep = ( null === $sep ) ? '' : trim( (string) $sep );

		if ( '' === $sep ) {
			$sep = '&bull;';
		}

		return '<span class="simbe-weather-ticker__sep" aria-hidden="true">' . wp_kses_post( $sep ) . '</span>';
	}

	/**
	 * Renders the weather table.
	 *
	 * @param array $atts Normalized attributes.
	 * @return string
	 */
	public function render_table( $atts ) {
		$settings = Simbe_Weather_Ticker_Settings::get();
		$units    = '' !== $atts['units'] ? Simbe_Weather_Ticker_Settings::sanitize_units( $atts['units'] ) : $settings['units'];
		$limit    = (int) $atts['limit'] > 0 ? (int) $atts['limit'] : (int) $settings['table_limit'];
		$theme    = $this->theme( $atts['theme'], 'light' );
		$icon     = 34;

		$columns = $this->resolve_columns( $atts['columns'], $settings['table_columns'] );
		$towns   = $this->resolve_towns( $atts['towns'] );

		if ( empty( $towns ) ) {
			return $this->empty_notice();
		}

		$this->enqueue();

		$data  = Simbe_Weather_Ticker_Weather::instance()->get_forecasts( $towns, $units );
		$rows  = array();

		foreach ( $towns as $town ) {
			$id = $town['id'];

			if ( ! isset( $data[ $id ] ) ) {
				continue;
			}

			$rows[] = array(
				'town'    => $town,
				'weather' => $data[ $id ],
			);
		}

		if ( empty( $rows ) ) {
			return $this->error_notice();
		}

		$rows = $this->sort_rows( $rows, $atts['orderby'], $atts['order'] );

		if ( $limit > 0 ) {
			$rows = array_slice( $rows, 0, $limit );
		}

		$labels  = $this->column_labels();
		$caption = ( null === $atts['caption'] ) ? '' : (string) $atts['caption'];

		$html = '<div class="simbe-weather-table-wrap simbe-weather-table-wrap--' . esc_attr( $theme ) . '">';
		$html .= '<table class="simbe-weather-table">';

		if ( '' !== trim( $caption ) ) {
			$html .= '<caption class="simbe-weather-table__caption">' . esc_html( $caption ) . '</caption>';
		} else {
			$html .= '<caption class="screen-reader-text">' . esc_html__( 'Current weather', 'simbe-weather-ticker' ) . '</caption>';
		}

		$html .= '<thead><tr>';
		$html .= '<th scope="col" class="simbe-weather-table__cell simbe-weather-table__cell--town">' . esc_html__( 'Town', 'simbe-weather-ticker' ) . '</th>';
		$html .= '<th scope="col" class="simbe-weather-table__cell simbe-weather-table__cell--temp">' . esc_html__( 'Temperature', 'simbe-weather-ticker' ) . '</th>';

		foreach ( $columns as $column ) {
			$html .= '<th scope="col" class="simbe-weather-table__cell simbe-weather-table__cell--' . esc_attr( $column ) . '">'
				. esc_html( $labels[ $column ] ) . '</th>';
		}

		$html .= '</tr></thead><tbody>';

		foreach ( $rows as $row ) {
			$html .= '<tr>';
			$html .= $this->town_cell( $row );
			$html .= '<td class="simbe-weather-table__cell simbe-weather-table__cell--temp" data-label="' . esc_attr__( 'Temperature', 'simbe-weather-ticker' ) . '">'
				. Simbe_Weather_Ticker_Weather::format_temperature( $row['weather']['temp'], $units ) . '</td>';

			foreach ( $columns as $column ) {
				$html .= '<td class="simbe-weather-table__cell simbe-weather-table__cell--' . esc_attr( $column ) . '" data-label="' . esc_attr( $labels[ $column ] ) . '">'
					. $this->cell_value( $column, $row, $units, $icon ) . '</td>';
			}

			$html .= '</tr>';
		}

		$html .= '</tbody></table></div>';
		$html .= $this->attribution();

		return apply_filters( 'simbe_weather_table_html', $html, $rows, $atts );
	}

	/**
	 * Town cell with a subtle place sub line.
	 *
	 * @param array $row Row data.
	 * @return string
	 */
	private function town_cell( $row ) {
		$town   = $row['town'];
		$output = '<th scope="row" class="simbe-weather-table__cell simbe-weather-table__cell--town" data-label="' . esc_attr__( 'Town', 'simbe-weather-ticker' ) . '">';
		$output .= '<span class="simbe-weather-table__town">' . esc_html( $town['label'] ) . '</span>';

		if ( ! empty( $town['place'] ) ) {
			$output .= '<span class="simbe-weather-table__place">' . esc_html( $town['place'] ) . '</span>';
		}

		$output .= '</th>';

		return $output;
	}

	/**
	 * Value for an optional column.
	 *
	 * @param string $column Column key.
	 * @param array  $row    Row data.
	 * @param string $units  Unit system.
	 * @param int    $icon   Icon size.
	 * @return string
	 */
	private function cell_value( $column, $row, $units, $icon ) {
		$weather = $row['weather'];

		switch ( $column ) {
			case 'icon':
				return Simbe_Weather_Ticker_Icons::svg( $weather['code'], $icon, '', $this->is_day( $weather ) );

			case 'condition':
				return '<span class="simbe-weather-table__condition">' . esc_html( Simbe_Weather_Ticker_Icons::label( $weather['code'] ) ) . '</span>';

			case 'feels':
				return Simbe_Weather_Ticker_Weather::format_temperature( $weather['feels'], $units );

			case 'humidity':
				return null === $weather['humidity'] ? '&mdash;' : number_format_i18n( round( (float) $weather['humidity'] ) ) . '%';

			case 'wind':
				return Simbe_Weather_Ticker_Weather::format_wind( $weather['wind'], $units );
		}

		return '';
	}

	/**
	 * Whether a reading is a daytime one.
	 *
	 * @param array $weather Reading data.
	 * @return bool
	 */
	private function is_day( $weather ) {
		return ! array_key_exists( 'is_day', $weather ) || (bool) $weather['is_day'];
	}

	/**
	 * Sorts rows.
	 *
	 * @param array  $rows   Rows.
	 * @param string $orderby Sort key.
	 * @param string $order  asc|desc.
	 * @return array
	 */
	private function sort_rows( $rows, $orderby, $order ) {
		$orderby = is_string( $orderby ) ? strtolower( trim( $orderby ) ) : '';
		$desc    = ( 'desc' === strtolower( (string) $order ) );

		if ( in_array( $orderby, array( 'town', 'temp', 'feels', 'humidity', 'wind', 'code' ), true ) ) {
			usort(
				$rows,
				function ( $a, $b ) use ( $orderby ) {
					if ( 'town' === $orderby ) {
						return strcasecmp( $a['town']['label'], $b['town']['label'] );
					}

					$left  = isset( $a['weather'][ $orderby ] ) ? (float) $a['weather'][ $orderby ] : 0.0;
					$right = isset( $b['weather'][ $orderby ] ) ? (float) $b['weather'][ $orderby ] : 0.0;

					if ( $left === $right ) {
						return 0;
					}

					return ( $left < $right ) ? -1 : 1;
				}
			);
		}

		if ( $desc ) {
			$rows = array_reverse( $rows );
		}

		return $rows;
	}

	/**
	 * Builds the column list.
	 *
	 * @param string|array $columns   Requested columns.
	 * @param array        $available Default columns from settings.
	 * @return array
	 */
	private function resolve_columns( $columns, $available ) {
		$order = array( 'icon', 'condition', 'feels', 'humidity', 'wind' );

		if ( is_string( $columns ) ) {
			$columns = ( '' === trim( $columns ) ) ? array() : preg_split( '/[,\s]+/', strtolower( $columns ) );
		}

		if ( ! is_array( $columns ) || empty( $columns ) ) {
			$columns = (array) $available;
		}

		$columns = array_map( 'strval', $columns );
		$columns = array_values( array_intersect( $order, $columns ) );

		return empty( $columns ) ? array() : $columns;
	}

	/**
	 * Column labels.
	 *
	 * @return array
	 */
	private function column_labels() {
		return array(
			'icon'      => __( 'Icon', 'simbe-weather-ticker' ),
			'condition' => __( 'Condition', 'simbe-weather-ticker' ),
			'feels'     => __( 'Feels like', 'simbe-weather-ticker' ),
			'humidity'  => __( 'Humidity', 'simbe-weather-ticker' ),
			'wind'      => __( 'Wind', 'simbe-weather-ticker' ),
		);
	}
	/**
	 * Filters the town list by a comma separated id or label list.
	 *
	 * @param string $list Comma separated list.
	 * @return array
	 */
	private function resolve_towns( $list ) {
		$towns = Simbe_Weather_Ticker_Settings::value( 'towns', array() );
		$towns = is_array( $towns ) ? $towns : array();

		if ( ! is_string( $list ) ) {
			return $towns;
		}

		$list = trim( $list );
		if ( '' === $list ) {
			return $towns;
		}

		$wanted = array_filter( array_map( 'trim', explode( ',', strtolower( $list ) ) ) );
		if ( empty( $wanted ) ) {
			return $towns;
		}

		$matched = array();

		foreach ( $towns as $town ) {
			$id    = isset( $town['id'] ) ? strtolower( $town['id'] ) : '';
			$label = isset( $town['label'] ) ? strtolower( $town['label'] ) : '';

			foreach ( $wanted as $needle ) {
				if ( '' !== $id && ( $id === $needle || sanitize_title( $label ) === $needle ) ) {
					$matched[] = $town;
					break;
				}
			}
		}

		return $matched;
	}

	/**
	 * Sanitizes the theme name.
	 *
	 * @param string $theme    Raw theme.
	 * @param string $fallback Default theme.
	 * @return string
	 */
	private function theme( $theme, $fallback ) {
		$theme = is_string( $theme ) ? strtolower( trim( $theme ) ) : '';

		return in_array( $theme, array( 'dark', 'light', 'plain' ), true ) ? $theme : $fallback;
	}

	/**
	 * Loose boolean for shortcode attributes.
	 *
	 * @param mixed $value    Raw value.
	 * @param bool  $fallback Default.
	 * @return bool
	 */
	private function to_bool( $value, $fallback = false ) {
		if ( null === $value || '' === $value ) {
			return (bool) $fallback;
		}

		if ( is_bool( $value ) ) {
			return $value;
		}

		$value = strtolower( trim( (string) $value ) );

		return ! in_array( $value, array( 'no', 'false', '0', 'off' ), true );
	}

	/**
	 * Output when no towns are configured.
	 *
	 * @return string
	 */
	private function empty_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return '';
		}

		return '<p class="simbe-weather-notice">' . esc_html__(
			'Simbe Weather Ticker: no towns yet. Add them under Settings → Simbe Weather Ticker.',
			'simbe-weather-ticker'
		) . '</p>';
	}

	/**
	 * Output when the weather service could not be reached.
	 *
	 * @return string
	 */
	private function error_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return '<p class="simbe-weather-notice">' . esc_html__( 'Weather data is temporarily unavailable.', 'simbe-weather-ticker' ) . '</p>';
		}

		$message = __( 'Simbe Weather Ticker: weather data is temporarily unavailable.', 'simbe-weather-ticker' );
		$error   = Simbe_Weather_Ticker_Weather::instance()->last_error();

		if ( '' !== $error ) {
			$message .= ' (' . $error . ')';
		}

		return '<p class="simbe-weather-notice">' . esc_html( $message ) . '</p>';
	}
}