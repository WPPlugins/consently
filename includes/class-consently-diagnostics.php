<?php
/**
 * Diagnostics collector.
 *
 * Gathers system, plugin, and environment diagnostic data for
 * troubleshooting and support purposes.
 *
 * @package Consently
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Consently_Diagnostics {

	/**
	 * Collect all diagnostics data.
	 *
	 * @return array Associative array of diagnostic key-value pairs.
	 */
	public function get_diagnostics() {
		$diagnostics = array(
			'php_version'            => phpversion(),
			'wp_version'             => get_bloginfo( 'version' ),
			'plugin_version'         => CONSENTLY_VERSION,
			'connection_status'      => get_option( 'consently_connection_status', 'disconnected' ),
			'cdn_reachable'          => $this->check_cdn_reachable(),
			'wp_consent_api_status'  => $this->check_wp_consent_api(),
			'cache_plugin'           => $this->get_cache_plugin_status(),
			'wp_cron_enabled'        => $this->check_wp_cron(),
			'ssl_enabled'            => $this->check_ssl(),
			'multisite'              => is_multisite(),
			'active_plugins_count'   => $this->get_active_plugins_count(),
		);

		return $diagnostics;
	}

	/**
	 * Check if the Consently CDN is reachable via HTTP HEAD request.
	 *
	 * The CDN is only contacted once the site is connected (the user has
	 * entered an API key and connected, i.e. opted in to the service). Before
	 * that, no request is made.
	 *
	 * @return string Localized reachability status.
	 */
	private function check_cdn_reachable() {
		if ( get_option( 'consently_connection_status', 'disconnected' ) !== 'connected' ) {
			return __( 'Not checked (connect Consently to enable)', 'consently' );
		}

		$url = CONSENTLY_CDN_URL . '/consently.js';

		$response = wp_remote_head(
			$url,
			array(
				'timeout'   => 10,
				'sslverify' => true,
			)
		);

		if ( is_wp_error( $response ) ) {
			return __( 'No', 'consently' );
		}

		$status_code = wp_remote_retrieve_response_code( $response );

		return ( $status_code >= 200 && $status_code < 400 ) ? __( 'Yes', 'consently' ) : __( 'No', 'consently' );
	}

	/**
	 * Check the WP Consent API plugin status.
	 *
	 * @return string 'active', 'installed', or 'not_installed'.
	 */
	private function check_wp_consent_api() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugin_file = 'wp-consent-api/wp-consent-api.php';

		if ( is_plugin_active( $plugin_file ) ) {
			return 'active';
		}

		$all_plugins = get_plugins();
		if ( isset( $all_plugins[ $plugin_file ] ) ) {
			return 'installed';
		}

		return 'not_installed';
	}

	/**
	 * Get cache plugin compatibility status.
	 *
	 * @return array Cache plugin status from Consently_Cache_Compat.
	 */
	private function get_cache_plugin_status() {
		if ( class_exists( 'Consently_Cache_Compat' ) ) {
			$cache_compat = new Consently_Cache_Compat();
			return $cache_compat->get_status();
		}

		return array(
			'detected_plugin'   => null,
			'exclusions_active' => false,
		);
	}

	/**
	 * Check if WP Cron is enabled.
	 *
	 * @return bool True if WP Cron is enabled (not disabled).
	 */
	private function check_wp_cron() {
		return ! ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON );
	}

	/**
	 * Check if SSL is enabled.
	 *
	 * @return bool True if both is_ssl() returns true and site_url uses https.
	 */
	private function check_ssl() {
		$site_url_https = strpos( site_url(), 'https://' ) === 0;
		return is_ssl() && $site_url_https;
	}

	/**
	 * Get the count of active plugins.
	 *
	 * @return int Number of active plugins.
	 */
	private function get_active_plugins_count() {
		$active_plugins = get_option( 'active_plugins', array() );
		return count( $active_plugins );
	}

	/**
	 * Format all diagnostics as plain text for copy-to-clipboard.
	 *
	 * @return string Plain text formatted diagnostics.
	 */
	public function format_as_text() {
		$diagnostics = $this->get_diagnostics();
		$lines       = array();

		$lines[] = '=== Consently Diagnostics ===';
		$lines[] = '';
		$lines[] = sprintf( '%-28s %s', __( 'PHP Version:', 'consently' ), $diagnostics['php_version'] );
		$lines[] = sprintf( '%-28s %s', __( 'WordPress Version:', 'consently' ), $diagnostics['wp_version'] );
		$lines[] = sprintf( '%-28s %s', __( 'Plugin Version:', 'consently' ), $diagnostics['plugin_version'] );
		$lines[] = '';
		$lines[] = '--- ' . __( 'Connection', 'consently' ) . ' ---';
		$lines[] = sprintf( '%-28s %s', __( 'Connection Status:', 'consently' ), $diagnostics['connection_status'] );
		$lines[] = sprintf( '%-28s %s', __( 'CDN Reachable:', 'consently' ), $diagnostics['cdn_reachable'] );
		$lines[] = sprintf( '%-28s %s', __( 'SSL Enabled:', 'consently' ), $diagnostics['ssl_enabled'] ? __( 'Yes', 'consently' ) : __( 'No', 'consently' ) );
		$lines[] = '';
		$lines[] = '--- ' . __( 'Environment', 'consently' ) . ' ---';
		$lines[] = sprintf( '%-28s %s', __( 'WP Consent API:', 'consently' ), $diagnostics['wp_consent_api_status'] );
		$lines[] = sprintf( '%-28s %s', __( 'WP Cron Enabled:', 'consently' ), $diagnostics['wp_cron_enabled'] ? __( 'Yes', 'consently' ) : __( 'No', 'consently' ) );
		$lines[] = sprintf( '%-28s %s', __( 'Multisite:', 'consently' ), $diagnostics['multisite'] ? __( 'Yes', 'consently' ) : __( 'No', 'consently' ) );
		$lines[] = sprintf( '%-28s %d', __( 'Active Plugins:', 'consently' ), $diagnostics['active_plugins_count'] );

		$cache_status = $diagnostics['cache_plugin'];
		$cache_plugin = isset( $cache_status['detected_plugin'] ) ? $cache_status['detected_plugin'] : __( 'None', 'consently' );
		$cache_excl   = isset( $cache_status['exclusions_active'] ) && $cache_status['exclusions_active'] ? __( 'Yes', 'consently' ) : __( 'No', 'consently' );

		$lines[] = sprintf( '%-28s %s', __( 'Cache Plugin:', 'consently' ), $cache_plugin ? $cache_plugin : __( 'None', 'consently' ) );
		$lines[] = sprintf( '%-28s %s', __( 'Cache Exclusions Active:', 'consently' ), $cache_excl );
		$lines[] = '';
		$lines[] = sprintf(
			/* translators: %s: date and time the diagnostics report was generated */
			__( 'Generated: %s', 'consently' ),
			current_time( 'Y-m-d H:i:s' )
		);

		return implode( "\n", $lines );
	}
}
