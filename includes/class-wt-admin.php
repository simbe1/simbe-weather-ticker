<?php
/**
 * Settings screen, town management and admin assets.
 *
 * @package SimbeWeatherTicker
 * @license GPL-2.0-or-later GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Simbe_Weather_Ticker_Admin {

	const GROUP       = 'simbe_weather_ticker_settings_group';
	const CAPABILITY  = 'manage_options';
	const AJAX_ACTION = 'simbe_weather_ticker_search_towns';

	/**
	 * Hook suffix of the settings page.
	 *
	 * @var string
	 */
	private $hook = '';

	/**
	 * Hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( $this, 'ajax_search_towns' ) );
		add_action( 'admin_post_simbe_weather_ticker_refresh', array( $this, 'handle_refresh' ) );
		add_filter( 'pre_update_option_' . Simbe_Weather_Ticker_Settings::OPTION, array( $this, 'trace_save' ), 10, 2 );
		add_action( 'update_option_' . Simbe_Weather_Ticker_Settings::OPTION, array( $this, 'confirm_save' ), 10, 2 );
	}

	/**
	 * Records what the server received before the option is written.
	 *
	 * @param mixed $value Incoming value.
	 * @param mixed $old   Previous value.
	 * @return mixed
	 */
	public function trace_save( $value, $old ) {
		$is_array = is_array( $value );
		$towns    = $is_array && isset( $value['towns'] ) ? $value['towns'] : array();
		$labels   = array();

		if ( is_array( $towns ) ) {
			foreach ( $towns as $town ) {
				if ( is_array( $town ) ) {
					$labels[] = ( isset( $town['label'] ) ? $town['label'] : '' ) . '/'
						. ( isset( $town['lat'] ) ? $town['lat'] : '' ) . ','
						. ( isset( $town['lon'] ) ? $town['lon'] : '' );
				}
			}
		}

		Simbe_Weather_Ticker_Settings::log(
			'received',
			array(
				'posted_keys'  => $is_array ? array_keys( $value ) : array( '(not an array)' ),
				'towns_count'  => is_array( $towns ) ? count( $towns ) : 0,
				'towns'        => $labels,
				'old_towns'    => is_array( $old ) && isset( $old['towns'] ) ? count( (array) $old['towns'] ) : 0,
				'from_options' => isset( $_POST['option_page'] ) && Simbe_Weather_Ticker_Admin::GROUP === $_POST['option_page'], // phpcs:ignore WordPress.Security.NonceVerification.Missing
				'post_bytes'   => strlen( (string) file_get_contents( 'php://input' ) ),
			)
		);

		return $value;
	}

	/**
	 * Records the value that ended up in the database.
	 *
	 * @param mixed $old    Previous value.
	 * @param mixed $value  Stored value.
	 * @return void
	 */
	public function confirm_save( $old, $value ) {
		$towns = is_array( $value ) && isset( $value['towns'] ) ? (array) $value['towns'] : array();

		Simbe_Weather_Ticker_Settings::log(
			'stored',
			array(
				'towns_count' => count( $towns ),
				'labels'      => array_map(
					function ( $town ) {
						return is_array( $town ) && isset( $town['label'] ) ? $town['label'] : '';
					},
					$towns
				),
			)
		);
	}

	/**
	 * Adds the settings page.
	 *
	 * @return void
	 */
	public function menu() {
		$this->hook = add_options_page(
			__( 'Simbe Weather Ticker', 'simbe-weather-ticker' ),
			__( 'Simbe Weather Ticker', 'simbe-weather-ticker' ),
			self::CAPABILITY,
			SIMBE_WEATHER_TICKER_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Registers the option.
	 *
	 * @return void
	 */
	public function register() {
		register_setting(
			self::GROUP,
			Simbe_Weather_Ticker_Settings::OPTION,
			array(
				'type'              => 'array',
				'description'       => __( 'Simbe Weather Ticker settings.', 'simbe-weather-ticker' ),
				'sanitize_callback' => array( 'Simbe_Weather_Ticker_Settings', 'sanitize' ),
				'default'           => Simbe_Weather_Ticker_Settings::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Loads the admin assets on our screen only.
	 *
	 * @param string $hook Current screen hook.
	 * @return void
	 */
	public function assets( $hook ) {
		if ( $this->hook !== $hook ) {
			return;
		}

		wp_enqueue_style( 'simbe-weather-ticker-admin', SIMBE_WEATHER_TICKER_URL . 'assets/css/wt-admin.css', array(), SIMBE_WEATHER_TICKER_VERSION );

		wp_enqueue_script( 'simbe-weather-ticker-admin', SIMBE_WEATHER_TICKER_URL . 'assets/js/wt-admin.js', array(), SIMBE_WEATHER_TICKER_VERSION, true );

		wp_localize_script(
			'simbe-weather-ticker-admin',
			'simbeWeatherTicker',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'action'  => self::AJAX_ACTION,
				'option'  => Simbe_Weather_Ticker_Settings::OPTION,
				'nonce'   => wp_create_nonce( self::AJAX_ACTION ),
				'strings' => array(
					'searching' => __( 'Searching…', 'simbe-weather-ticker' ),
					'noResults' => __( 'No matching town found.', 'simbe-weather-ticker' ),
					'error'     => __( 'Search failed. Check the connection and try again.', 'simbe-weather-ticker' ),
					'added'     => __( 'Town added.', 'simbe-weather-ticker' ),
					'needCoords' => __( 'Latitude and longitude are required.', 'simbe-weather-ticker' ),
					'copied'    => __( 'Copied', 'simbe-weather-ticker' ),
				),
			)
		);
	}

	/**
	 * Geocoding search.
	 *
	 * @return void
	 */
	public function ajax_search_towns() {
		check_ajax_referer( self::AJAX_ACTION, 'nonce' );

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do that.', 'simbe-weather-ticker' ) ), 403 );
		}

		$query = isset( $_POST['query'] ) ? sanitize_text_field( wp_unslash( $_POST['query'] ) ) : '';
		$query = trim( $query );

		if ( strlen( $query ) < 2 ) {
			wp_send_json_success( array( 'results' => array() ) );
		}

		$url = add_query_arg(
			array(
				'name'     => $query,
				'count'    => 8,
				'language' => 'en',
				'format'   => 'json',
			),
			'https://geocoding-api.open-meteo.com/v1/search'
		);

		$response = wp_remote_get( $url, array( 'timeout' => 10 ) );

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ), 200 );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $body ) || empty( $body['results'] ) || ! is_array( $body['results'] ) ) {
			wp_send_json_success( array( 'results' => array() ) );
		}

		$results = array();

		foreach ( $body['results'] as $row ) {
			if ( ! isset( $row['latitude'], $row['longitude'], $row['name'] ) ) {
				continue;
			}

			$parts = array();

			foreach ( array( 'admin1', 'country' ) as $key ) {
				if ( ! empty( $row[ $key ] ) ) {
					$parts[] = $row[ $key ];
				}
			}

			$results[] = array(
				'id'    => isset( $row['id'] ) ? sanitize_text_field( $row['id'] ) : '',
				'label' => sanitize_text_field( $row['name'] ),
				'place' => sanitize_text_field( implode( ', ', $parts ) ),
				'lat'   => (float) $row['latitude'],
				'lon'   => (float) $row['longitude'],
			);
		}

		wp_send_json_success( array( 'results' => $results ) );
	}

	/**
	 * Clears the cached forecasts.
	 *
	 * @return void
	 */
	public function handle_refresh() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'simbe-weather-ticker' ), 403 );
		}

		check_admin_referer( 'simbe_weather_ticker_refresh' );

		$keys = get_option( Simbe_Weather_Ticker_Weather::KEY_OPTION, array() );

		if ( is_array( $keys ) ) {
			foreach ( $keys as $key ) {
				delete_transient( $key );
			}
		}

		delete_option( Simbe_Weather_Ticker_Weather::KEY_OPTION );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'          => SIMBE_WEATHER_TICKER_SLUG,
					'simbe_weather_ticker_refreshed' => 1,
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Screen markup.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$settings = Simbe_Weather_Ticker_Settings::get();
		$towns    = $settings['towns'];
		$refreshed = isset( $_GET['simbe_weather_ticker_refreshed'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap simbe-weather-wrap">
			<h1><?php esc_html_e( 'Simbe Weather Ticker', 'simbe-weather-ticker' ); ?></h1>

			<?php if ( $refreshed ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Weather cache cleared. The next page load will fetch fresh data.', 'simbe-weather-ticker' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( empty( $towns ) ) : ?>
				<div class="notice notice-warning">
					<p><?php esc_html_e( 'No towns yet. Search for a town below and press Add.', 'simbe-weather-ticker' ); ?></p>
				</div>
			<?php endif; ?>

			<form method="post" action="options.php" id="simbe-weather-form">
				<?php settings_fields( self::GROUP ); ?>
				<input type="hidden" name="<?php echo esc_attr( Simbe_Weather_Ticker_Settings::OPTION ); ?>[<?php echo esc_attr( Simbe_Weather_Ticker_Settings::FORM_MARKER ); ?>]" value="1" />

				<h2 class="simbe-weather-h2"><?php esc_html_e( 'Towns shown in the ticker and table', 'simbe-weather-ticker' ); ?></h2>

				<div class="simbe-weather-search">
					<label class="screen-reader-text" for="simbe-weather-search"><?php esc_html_e( 'Search for a town', 'simbe-weather-ticker' ); ?></label>
					<input type="search" id="simbe-weather-search" class="regular-text" autocomplete="off"
						placeholder="<?php esc_attr_e( 'Search for a town…', 'simbe-weather-ticker' ); ?>" />
					<span class="simbe-weather-search__status" id="simbe-weather-search-status" role="status"></span>
					<ul class="simbe-weather-search__results" id="simbe-weather-search-results" hidden></ul>
				</div>

				<table class="widefat striped simbe-weather-towns">
					<thead>
						<tr>
							<th class="simbe-weather-col-order"><span class="screen-reader-text"><?php esc_html_e( 'Order', 'simbe-weather-ticker' ); ?></span></th>
							<th><?php esc_html_e( 'Town', 'simbe-weather-ticker' ); ?></th>
							<th><?php esc_html_e( 'Location', 'simbe-weather-ticker' ); ?></th>
							<th><?php esc_html_e( 'Latitude', 'simbe-weather-ticker' ); ?></th>
							<th><?php esc_html_e( 'Longitude', 'simbe-weather-ticker' ); ?></th>
							<th><?php esc_html_e( 'Action', 'simbe-weather-ticker' ); ?></th>
						</tr>
					</thead>
					<tbody id="simbe-weather-towns-body">
						<?php foreach ( $towns as $index => $town ) : ?>
							<?php $this->render_row( (int) $index, $town ); ?>
						<?php endforeach; ?>
					</tbody>
				</table>

				<p class="simbe-weather-towns__actions">
					<button type="button" class="button" id="simbe-weather-add-manual"><?php esc_html_e( 'Add town manually', 'simbe-weather-ticker' ); ?></button>
				</p>

				<h2 class="simbe-weather-h2"><?php esc_html_e( 'Ticker defaults', 'simbe-weather-ticker' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="simbe-weather-duration"><?php esc_html_e( 'Speed', 'simbe-weather-ticker' ); ?></label></th>
						<td>
							<input type="number" id="simbe-weather-duration" name="<?php echo esc_attr( Simbe_Weather_Ticker_Settings::OPTION ); ?>[duration]"
								min="5" max="300" step="1" class="small-text" value="<?php echo esc_attr( $settings['duration'] ); ?>" />
							<span><?php esc_html_e( 'seconds for one full loop (lower is faster)', 'simbe-weather-ticker' ); ?></span>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Pause on hover', 'simbe-weather-ticker' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( Simbe_Weather_Ticker_Settings::OPTION ); ?>[pause_hover]" value="1"
									<?php checked( 1, (int) $settings['pause_hover'] ); ?> />
								<?php esc_html_e( 'Stop scrolling when the pointer is over the ticker', 'simbe-weather-ticker' ); ?>
							</label>
						</td>
					</tr>
				</table>

				<h2 class="simbe-weather-h2"><?php esc_html_e( 'Table defaults', 'simbe-weather-ticker' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Columns', 'simbe-weather-ticker' ); ?></th>
						<td>
							<?php
							$columns = array(
								'icon'      => __( 'Icon', 'simbe-weather-ticker' ),
								'condition' => __( 'Condition', 'simbe-weather-ticker' ),
								'feels'     => __( 'Feels like', 'simbe-weather-ticker' ),
								'humidity'  => __( 'Humidity', 'simbe-weather-ticker' ),
								'wind'      => __( 'Wind', 'simbe-weather-ticker' ),
							);
							?>
							<?php foreach ( $columns as $key => $label ) : ?>
								<label class="simbe-weather-checkbox">
									<input type="checkbox" name="<?php echo esc_attr( Simbe_Weather_Ticker_Settings::OPTION ); ?>[table_columns][]"
										value="<?php echo esc_attr( $key ); ?>"
										<?php checked( in_array( $key, $settings['table_columns'], true ) ); ?> />
									<?php echo esc_html( $label ); ?>
								</label>
							<?php endforeach; ?>
							<p class="description"><?php esc_html_e( 'The town name and temperature are always shown.', 'simbe-weather-ticker' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="simbe-weather-table-limit"><?php esc_html_e( 'Row limit', 'simbe-weather-ticker' ); ?></label></th>
						<td>
							<input type="number" id="simbe-weather-table-limit" name="<?php echo esc_attr( Simbe_Weather_Ticker_Settings::OPTION ); ?>[table_limit]"
								min="0" max="200" step="1" class="small-text" value="<?php echo esc_attr( $settings['table_limit'] ); ?>" />
							<span><?php esc_html_e( '0 means all towns', 'simbe-weather-ticker' ); ?></span>
						</td>
					</tr>
				</table>

				<h2 class="simbe-weather-h2"><?php esc_html_e( 'General', 'simbe-weather-ticker' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Units', 'simbe-weather-ticker' ); ?></th>
						<td>
							<?php
							$units = array(
								'celsius'    => __( 'Celsius (°C)', 'simbe-weather-ticker' ),
								'fahrenheit' => __( 'Fahrenheit (°F)', 'simbe-weather-ticker' ),
							);
							?>
							<?php foreach ( $units as $key => $label ) : ?>
								<label class="simbe-weather-checkbox">
									<input type="radio" name="<?php echo esc_attr( Simbe_Weather_Ticker_Settings::OPTION ); ?>[units]"
										value="<?php echo esc_attr( $key ); ?>" <?php checked( $settings['units'], $key ); ?> />
									<?php echo esc_html( $label ); ?>
								</label>
							<?php endforeach; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="simbe-weather-ttl"><?php esc_html_e( 'Cache lifetime', 'simbe-weather-ticker' ); ?></label></th>
						<td>
							<input type="number" id="simbe-weather-ttl" name="<?php echo esc_attr( Simbe_Weather_Ticker_Settings::OPTION ); ?>[ttl]"
								min="5" max="720" step="5" class="small-text" value="<?php echo esc_attr( $settings['ttl'] ); ?>" />
							<span><?php esc_html_e( 'minutes', 'simbe-weather-ticker' ); ?></span>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Data source', 'simbe-weather-ticker' ); ?></th>
						<td>
							<p class="description">
								<?php
								printf(
									/* translators: %s: link to the data provider. */
									esc_html__( 'Current conditions by %s. No API key required, requests are cached on this server.', 'simbe-weather-ticker' ),
									'<a href="https://open-meteo.com/" target="_blank" rel="noopener noreferrer">Open-Meteo</a>'
								);
								?>
							</p>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Save changes', 'simbe-weather-ticker' ) ); ?>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="simbe-weather-refresh-form">
				<?php wp_nonce_field( 'simbe_weather_ticker_refresh' ); ?>
				<input type="hidden" name="action" value="simbe_weather_ticker_refresh" />
				<button type="submit" class="button"><?php esc_html_e( 'Clear weather cache', 'simbe-weather-ticker' ); ?></button>
				<span class="description">
					<?php
					$last = Simbe_Weather_Ticker_Weather::instance()->last_updated( $settings['units'] );
					if ( $last ) {
						printf(
							/* translators: %s: human readable time difference. */
							esc_html__( 'Data cached %s ago.', 'simbe-weather-ticker' ),
							esc_html( human_time_diff( $last, time() ) )
						);
					} else {
						esc_html_e( 'No data cached yet.', 'simbe-weather-ticker' );
					}
					?>
				</span>
			</form>

			<div class="simbe-weather-help">
				<h2><?php esc_html_e( 'Displaying the weather', 'simbe-weather-ticker' ); ?></h2>
				<p><?php esc_html_e( 'Insert a shortcode anywhere, or use the Weather Ticker and Weather Table blocks in the editor.', 'simbe-weather-ticker' ); ?></p>

				<?php
				$examples = array(
					__( 'All configured towns, scrolling', 'simbe-weather-ticker' )   => '[simbe_weather_ticker]',
					__( 'Two specific towns', 'simbe-weather-ticker' )                => '[simbe_weather_ticker towns="london,paris"]',
					__( 'Faster and lighter', 'simbe-weather-ticker' )                => '[simbe_weather_ticker theme="light" duration="25" condition="yes"]',
					__( 'Table for all towns', 'simbe-weather-ticker' )               => '[simbe_weather_table]',
					__( 'Table with chosen columns, warmest first', 'simbe-weather-ticker' ) => '[simbe_weather_table columns="icon,condition,wind" orderby="temp" order="desc" limit="10"]',
				);
				?>
				<table class="widefat striped simbe-weather-shortcodes">
					<tbody>
						<?php foreach ( $examples as $label => $code ) : ?>
							<tr>
								<td class="simbe-weather-shortcodes__label"><?php echo esc_html( $label ); ?></td>
								<td><code><?php echo esc_html( $code ); ?></code></td>
								<td>
									<button type="button" class="button button-small simbe-weather-copy" data-copy="<?php echo esc_attr( $code ); ?>">
										<?php esc_html_e( 'Copy', 'simbe-weather-ticker' ); ?>
									</button>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<?php $this->render_diagnostics(); ?>
		</div>
		<?php
	}

	/**
	 * Shows what the server received on the last save attempts.
	 *
	 * @return void
	 */
	private function render_diagnostics() {
		$log   = Simbe_Weather_Ticker_Settings::diagnostics();
		$raw   = get_option( Simbe_Weather_Ticker_Settings::OPTION, null );
		$lines = array();

		$lines[] = sprintf( 'Plugin version: %s', defined( 'SIMBE_WEATHER_TICKER_VERSION' ) ? SIMBE_WEATHER_TICKER_VERSION : '?' );
		$lines[] = sprintf( 'Plugin folder: %s', basename( dirname( SIMBE_WEATHER_TICKER_FILE ) ) );
		$lines[] = sprintf( 'PHP: %s', PHP_VERSION );
		$lines[] = sprintf( 'WordPress: %s', isset( $GLOBALS['wp_version'] ) ? $GLOBALS['wp_version'] : '?' );
		$lines[] = sprintf( 'Option stored as: %s', is_array( $raw ) ? 'array' : ( null === $raw ? 'missing' : gettype( $raw ) ) );
		$lines[] = sprintf( 'Towns in the database: %d', is_array( $raw ) && isset( $raw['towns'] ) ? count( (array) $raw['towns'] ) : 0 );

		foreach ( array_slice( $log, 0, 8 ) as $entry ) {
			$lines[] = sprintf(
				'%s  %s  %s',
				date_i18n( 'Y-m-d H:i:s', $entry['time'] ),
				$entry['event'],
				wp_json_encode( $entry['data'] )
			);
		}

		$text = implode( "\n", $lines );
		?>
		<div class="simbe-weather-help simbe-weather-diagnostics">
			<h2><?php esc_html_e( 'Save diagnostics', 'simbe-weather-ticker' ); ?></h2>
			<p><?php esc_html_e( 'Every save attempt is recorded here. Copy this into a bug report if towns are not being stored.', 'simbe-weather-ticker' ); ?></p>
			<textarea class="simbe-weather-diagnostics__log" rows="9" readonly onclick="this.select()"><?php echo esc_textarea( $text ); ?></textarea>
		</div>
		<?php
	}

	/**
	 * Renders a single town row.
	 *
	 * @param int   $index Row index.
	 * @param array $town  Town data.
	 * @return void
	 */
	private function render_row( $index, $town ) {
		$name = Simbe_Weather_Ticker_Settings::OPTION . '[towns][' . (int) $index . ']';
		?>
		<tr class="simbe-weather-town-row">
			<td class="simbe-weather-col-order">
				<input type="hidden" class="simbe-weather-id" name="<?php echo esc_attr( $name ); ?>[id]" value="<?php echo esc_attr( $town['id'] ); ?>" />
				<button type="button" class="button-link simbe-weather-move-up" title="<?php esc_attr_e( 'Move up', 'simbe-weather-ticker' ); ?>">&uarr;</button>
				<button type="button" class="button-link simbe-weather-move-down" title="<?php esc_attr_e( 'Move down', 'simbe-weather-ticker' ); ?>">&darr;</button>
			</td>
			<td>
				<input type="text" class="regular-text simbe-weather-label" name="<?php echo esc_attr( $name ); ?>[label]"
					value="<?php echo esc_attr( $town['label'] ); ?>" placeholder="<?php esc_attr_e( 'Town', 'simbe-weather-ticker' ); ?>" />
			</td>
			<td>
				<input type="text" class="regular-text simbe-weather-place" name="<?php echo esc_attr( $name ); ?>[place]"
					value="<?php echo esc_attr( $town['place'] ); ?>" placeholder="<?php esc_attr_e( 'Region, country', 'simbe-weather-ticker' ); ?>" />
			</td>
			<td>
				<input type="text" class="small-text simbe-weather-lat" name="<?php echo esc_attr( $name ); ?>[lat]"
					value="<?php echo esc_attr( $town['lat'] ); ?>" placeholder="0.0000" />
			</td>
			<td>
				<input type="text" class="small-text simbe-weather-lon" name="<?php echo esc_attr( $name ); ?>[lon]"
					value="<?php echo esc_attr( $town['lon'] ); ?>" placeholder="0.0000" />
			</td>
			<td>
				<button type="button" class="button-link-delete simbe-weather-remove"><?php esc_html_e( 'Remove', 'simbe-weather-ticker' ); ?></button>
			</td>
		</tr>
		<?php
	}
}