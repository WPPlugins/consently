<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Consently_Api {

	/**
	 * WP-Cron hook that refetches the site config twice a day.
	 */
	const REFRESH_HOOK = 'consently_refresh_site_config';

	private $base_url;
	private $api_key;

	public function __construct() {
		$this->base_url = rtrim( CONSENTLY_API_URL, '/' );
		$this->api_key  = get_option( 'consently_api_key', '' );
	}

	/**
	 * Set the API key at runtime.
	 *
	 * Needed when the key is saved to the DB after this object was constructed
	 * (e.g., during the initial connect flow).
	 *
	 * @param string $api_key API key.
	 */
	public function set_api_key( $api_key ) {
		$this->api_key = $api_key;
	}

	/**
	 * Make an API request.
	 *
	 * @param string $method   HTTP method.
	 * @param string $endpoint Full API path (e.g. /api/wp/connect).
	 * @param array  $body     Request body.
	 * @param bool   $auth     Whether to include auth header.
	 * @return array
	 */
	private function request( $method, $endpoint, $body = null, $auth = true ) {
		$url = $this->base_url . $endpoint;

		$args = array(
			'method'  => $method,
			'timeout' => 30,
			'headers' => array(
				'Content-Type' => 'application/json',
				'Accept'       => 'application/json',
			),
		);

		if ( $auth && ! empty( $this->api_key ) ) {
			$args['headers']['X-API-Key'] = $this->api_key;
		}

		if ( null !== $body && in_array( $method, array( 'POST', 'PUT', 'PATCH', 'DELETE' ), true ) ) {
			$args['body'] = wp_json_encode( $body );
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'error'   => $response->get_error_message(),
			);
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$data        = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $status_code >= 200 && $status_code < 300 ) {
			return array(
				'success' => true,
				'data'    => isset( $data['data'] ) ? $data['data'] : $data,
			);
		}

		return array(
			'success' => false,
			'error'   => isset( $data['message'] ) ? $data['message'] : __( 'API request failed', 'consently' ),
			'code'    => $status_code,
		);
	}

	/**
	 * Connect WordPress site to Consently.
	 *
	 * @return array
	 */
	public function connect() {
		return $this->request( 'POST', '/wp/connect', array(
			'site_url'       => home_url(),
			'site_name'      => get_bloginfo( 'name' ),
			'wp_version'     => get_bloginfo( 'version' ),
			'plugin_version' => CONSENTLY_VERSION,
		) );
	}

	/**
	 * Register the site's current domain(s) with Consently as alias domains.
	 *
	 * The site is registered at connect time under whatever home_url() was then. On
	 * hosts like Pantheon or Wasmer that is the provider's subdomain, so attaching a
	 * custom domain later leaves Consently unaware of it: the banner still renders
	 * (it is served by banner ID) but accepting or rejecting consent returns 404,
	 * because the origin matches no known domain. Pushing home_url() here registers
	 * it as an alias. The original hosting domain keeps working.
	 *
	 * @param string $site_id Site ID.
	 * @param array  $domains Domains to register.
	 * @return array
	 */
	public function sync_domains( $site_id, $domains ) {
		return $this->request( 'POST', '/wp/domains', array(
			'site_id' => $site_id,
			'domains' => array_values( $domains ),
		) );
	}

	/**
	 * Get site configuration (banner, blocking rules, etc.).
	 *
	 * @param string $site_id Site ID.
	 * @return array
	 */
	public function get_site_config( $site_id ) {
		$cached = get_transient( 'consently_site_config_cache' );
		if ( false !== $cached ) {
			return array(
				'success' => true,
				'data'    => $cached,
			);
		}

		$result = $this->request( 'GET', '/wp/site-config/' . rawurlencode( $site_id ) );

		if ( $result['success'] ) {
			set_transient( 'consently_site_config_cache', $result['data'], HOUR_IN_SECONDS );
			// The front end prints these and must not call the API itself.
			Consently_Public::store_gcm_defaults( $result['data'] );
		}

		return $result;
	}

	/**
	 * Refetch the site config, run by WP-Cron twice a day.
	 *
	 * Otherwise the stored Consent Mode defaults change only when an admin action
	 * fetches the config, so a change made in the Consently dashboard (a law added,
	 * say) could go unprinted for weeks. A failed fetch keeps the stored defaults.
	 */
	public function refresh_site_config() {
		$site_id = get_option( 'consently_site_id', '' );
		if ( ! self::is_connected() || empty( $site_id ) ) {
			return;
		}

		delete_transient( 'consently_site_config_cache' );
		$this->get_site_config( $site_id );
	}

	/**
	 * Keep the twice-daily refresh scheduled exactly while the site is connected.
	 *
	 * Runs on every load as well as on connect, activation and disconnect, because
	 * updating the plugin runs no activation hook: a site already connected when it
	 * updates is scheduled on its next page load.
	 */
	public static function sync_refresh_schedule() {
		$scheduled = wp_next_scheduled( self::REFRESH_HOOK );

		if ( self::is_connected() && ! $scheduled ) {
			wp_schedule_event( time(), 'twicedaily', self::REFRESH_HOOK );
		} elseif ( ! self::is_connected() && $scheduled ) {
			wp_clear_scheduled_hook( self::REFRESH_HOOK );
		}
	}

	/**
	 * Stop the twice-daily refresh.
	 */
	public static function unschedule_refresh() {
		wp_clear_scheduled_hook( self::REFRESH_HOOK );
	}

	/**
	 * Whether this site is connected to Consently.
	 *
	 * @return bool
	 */
	private static function is_connected() {
		return get_option( 'consently_connection_status' ) === 'connected' && '' !== get_option( 'consently_api_key', '' );
	}

	/**
	 * Get the privacy laws and region groups Consently supports, with their names.
	 *
	 * Public and the same for every site, so it is fetched without the API key and
	 * cached for a day. Only the settings screen reads it.
	 *
	 * @return array
	 */
	public function get_jurisdictions() {
		$cached = get_transient( 'consently_jurisdictions_cache' );
		if ( false !== $cached ) {
			return array(
				'success' => true,
				'data'    => $cached,
			);
		}

		$result = $this->request( 'GET', '/v1/jurisdictions', null, false );

		if ( $result['success'] && is_array( $result['data'] ) ) {
			set_transient( 'consently_jurisdictions_cache', $result['data'], DAY_IN_SECONDS );
		}

		return $result;
	}

	/**
	 * Trigger a cookie scan via v1 API.
	 *
	 * @param string $website_id Website ID.
	 * @param array  $urls       URLs to scan.
	 * @return array
	 */
	public function trigger_scan( $website_id, $urls ) {
		return $this->request( 'POST', '/v1/scans', array(
			'websiteId' => $website_id,
			'urls'      => $urls,
		) );
	}

	/**
	 * Get scan report via v1 API.
	 *
	 * @param string $scan_id Scan ID.
	 * @return array
	 */
	public function get_scan( $scan_id ) {
		return $this->request( 'GET', '/v1/scans/' . rawurlencode( $scan_id ) );
	}

	/**
	 * Get scan status via v1 API.
	 *
	 * Returns only the status-related fields from the scan to keep
	 * the polling response lightweight.
	 *
	 * @param string $scan_id Scan ID.
	 * @return array
	 */
	public function get_scan_status( $scan_id ) {
		$result = $this->get_scan( $scan_id );

		if ( ! $result['success'] ) {
			return $result;
		}

		$data = $result['data'];

		return array(
			'success' => true,
			'data'    => array(
				'status'         => isset( $data['status'] ) ? $data['status'] : '',
				'subJobTracking' => isset( $data['subJobTracking'] ) ? $data['subJobTracking'] : array(),
			),
		);
	}

	/**
	 * Get full scan results via v1 API.
	 *
	 * @param string $scan_id Scan ID.
	 * @return array
	 */
	public function get_scan_results( $scan_id ) {
		return $this->get_scan( $scan_id );
	}

	/**
	 * Add a cookie to the Consently cookie manager via v1 API.
	 *
	 * @param string $site_id     Site/Website ID.
	 * @param array  $cookie_data Cookie data.
	 * @return array
	 */
	public function add_cookie( $site_id, $cookie_data ) {
		return $this->request( 'POST', '/v1/websites/' . rawurlencode( $site_id ) . '/cookies', $cookie_data );
	}

	/**
	 * Get existing cookies from the Consently cookie manager via v1 API.
	 *
	 * @param string $site_id Site/Website ID.
	 * @return array
	 */
	public function get_cookies( $site_id ) {
		return $this->request( 'GET', '/v1/websites/' . rawurlencode( $site_id ) . '/cookies' );
	}

	/**
	 * Discard the cached site configuration so the next read refetches it.
	 *
	 * Callers that exist to surface dashboard changes (the "Sync Now" button, the
	 * scan-results merge) must go through this rather than the transient key
	 * directly, so the cache stays owned by the class that writes it.
	 */
	public function flush_site_config() {
		delete_transient( 'consently_site_config_cache' );
	}

	/**
	 * Clear all cached data.
	 */
	public function clear_cache() {
		delete_transient( 'consently_site_config_cache' );
		delete_transient( 'consently_version_cache' );
		delete_transient( 'consently_jurisdictions_cache' );
	}
}
