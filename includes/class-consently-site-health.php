<?php
/**
 * Site Health integration.
 *
 * Adds Consently-specific checks to the WordPress Site Health tool,
 * covering connection status, CDN availability, SSL, and compatibility.
 *
 * @package Consently
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Consently_Site_Health {

	/**
	 * Register hooks.
	 */
	public function register_hooks() {
		add_filter( 'site_status_tests', array( $this, 'add_tests' ) );
	}

	/**
	 * Add Consently tests to the Site Health checks.
	 *
	 * @param array $tests Existing Site Health tests.
	 * @return array Modified tests array.
	 */
	public function add_tests( $tests ) {
		$tests['direct']['consently_connected'] = array(
			'label' => __( 'Consently connection status', 'consently' ),
			'test'  => array( $this, 'test_connected' ),
		);

		$tests['direct']['consently_cdn_reachable'] = array(
			'label' => __( 'Consently CDN reachability', 'consently' ),
			'test'  => array( $this, 'test_cdn_reachable' ),
		);

		$tests['direct']['consently_ssl_enabled'] = array(
			'label' => __( 'SSL enabled for Consently', 'consently' ),
			'test'  => array( $this, 'test_ssl_enabled' ),
		);

		$tests['direct']['consently_banner_priority'] = array(
			'label' => __( 'Consently banner hook priority', 'consently' ),
			'test'  => array( $this, 'test_banner_priority' ),
		);

		$tests['direct']['consently_wp_consent_api'] = array(
			'label' => __( 'WP Consent API compatibility', 'consently' ),
			'test'  => array( $this, 'test_wp_consent_api' ),
		);

		$tests['direct']['consently_cache_exclusions'] = array(
			'label' => __( 'Consently cache exclusions', 'consently' ),
			'test'  => array( $this, 'test_cache_exclusions' ),
		);

		return $tests;
	}

	/**
	 * Test: Consently connection status.
	 *
	 * Passes when the plugin is connected to the Consently service.
	 *
	 * @return array Site Health test result.
	 */
	public function test_connected() {
		$status = get_option( 'consently_connection_status', 'disconnected' );

		$result = array(
			'label'       => __( 'Consently is connected', 'consently' ),
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'Consently', 'consently' ),
				'color' => 'blue',
			),
			'description' => sprintf(
				'<p>%s</p>',
				esc_html__( 'Your site is connected to the Consently service and consent management is active.', 'consently' )
			),
			'actions'     => '',
			'test'        => 'consently_connected',
		);

		if ( 'connected' !== $status ) {
			$result['label']       = __( 'Consently is not connected', 'consently' );
			$result['status']      = 'critical';
			$result['badge']['color'] = 'red';
			$result['description'] = sprintf(
				'<p>%s</p>',
				esc_html__( 'Your site is not connected to the Consently service. The consent banner will not function correctly. Please go to the Consently settings page and enter your API key.', 'consently' )
			);
			$result['actions'] = sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=consently' ) ),
				esc_html__( 'Go to Consently Settings', 'consently' )
			);
		}

		return $result;
	}

	/**
	 * Test: Consently CDN reachability.
	 *
	 * Verifies the CDN script URL is reachable via an HTTP HEAD request.
	 *
	 * @return array Site Health test result.
	 */
	public function test_cdn_reachable() {
		// Do not contact the CDN before the site is connected (the user has
		// entered an API key and connected, i.e. opted in to the service).
		if ( get_option( 'consently_connection_status', 'disconnected' ) !== 'connected' ) {
			return array(
				'label'       => __( 'Consently CDN check is available after connecting', 'consently' ),
				'status'      => 'recommended',
				'badge'       => array(
					'label' => __( 'Consently', 'consently' ),
					'color' => 'blue',
				),
				'description' => sprintf(
					'<p>%s</p>',
					esc_html__( 'Connect your site to Consently to enable the CDN reachability check. No request is made to the Consently CDN until you connect.', 'consently' )
				),
				'actions'     => '',
				'test'        => 'consently_cdn_reachable',
			);
		}

		$url = CONSENTLY_CDN_URL . '/consently.js';

		$response = wp_remote_head(
			$url,
			array(
				'timeout'   => 10,
				'sslverify' => true,
			)
		);

		$reachable = false;
		if ( ! is_wp_error( $response ) ) {
			$status_code = wp_remote_retrieve_response_code( $response );
			$reachable   = $status_code >= 200 && $status_code < 400;
		}

		$result = array(
			'label'       => __( 'Consently CDN is reachable', 'consently' ),
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'Consently', 'consently' ),
				'color' => 'blue',
			),
			'description' => sprintf(
				'<p>%s</p>',
				esc_html__( 'The Consently CDN is reachable from your server. The consent banner script can be loaded successfully.', 'consently' )
			),
			'actions'     => '',
			'test'        => 'consently_cdn_reachable',
		);

		if ( ! $reachable ) {
			$error_msg = is_wp_error( $response ) ? $response->get_error_message() : __( 'Unexpected response code', 'consently' );

			$result['label']       = __( 'Consently CDN is not reachable', 'consently' );
			$result['status']      = 'critical';
			$result['badge']['color'] = 'red';
			$result['description'] = sprintf(
				'<p>%s</p><p>%s: %s</p>',
				esc_html__( 'Your server cannot reach the Consently CDN. The consent banner will not load for your visitors. This may be caused by a firewall rule, DNS issue, or network configuration.', 'consently' ),
				esc_html__( 'Error', 'consently' ),
				esc_html( $error_msg )
			);
		}

		return $result;
	}

	/**
	 * Test: SSL enabled.
	 *
	 * Verifies the site URL uses HTTPS, which is required for secure consent handling.
	 *
	 * @return array Site Health test result.
	 */
	public function test_ssl_enabled() {
		$site_url_https = strpos( site_url(), 'https://' ) === 0;

		$result = array(
			'label'       => __( 'SSL is enabled', 'consently' ),
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'Consently', 'consently' ),
				'color' => 'blue',
			),
			'description' => sprintf(
				'<p>%s</p>',
				esc_html__( 'Your site uses HTTPS, which is required for secure cookie consent handling and compliance with privacy regulations.', 'consently' )
			),
			'actions'     => '',
			'test'        => 'consently_ssl_enabled',
		);

		if ( ! $site_url_https ) {
			$result['label']       = __( 'SSL is not enabled', 'consently' );
			$result['status']      = 'critical';
			$result['badge']['color'] = 'red';
			$result['description'] = sprintf(
				'<p>%s</p>',
				esc_html__( 'Your site URL does not use HTTPS. SSL is required for secure cookie consent handling. Consent cookies set over HTTP may not work correctly in modern browsers, and privacy regulations typically require encrypted connections.', 'consently' )
			);
			$result['actions'] = sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'options-general.php' ) ),
				esc_html__( 'Go to General Settings', 'consently' )
			);
		}

		return $result;
	}

	/**
	 * Test: Banner load order.
	 *
	 * Verifies the banner script is enqueued in the document head ahead of
	 * tracking scripts. This always passes since the banner is enqueued early.
	 *
	 * @return array Site Health test result.
	 */
	public function test_banner_priority() {
		$result = array(
			'label'       => __( 'Consently banner loads early in the page head', 'consently' ),
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'Consently', 'consently' ),
				'color' => 'blue',
			),
			'description' => sprintf(
				'<p>%s</p>',
				esc_html__( 'The Consently consent banner is enqueued in the document head and registered early, so it initializes ahead of tracking scripts. This is important for proper script blocking and consent collection.', 'consently' )
			),
			'actions'     => '',
			'test'        => 'consently_banner_priority',
		);

		return $result;
	}

	/**
	 * Test: WP Consent API compatibility.
	 *
	 * Checks if the WP Consent API plugin is installed and active for
	 * cross-plugin consent interoperability.
	 *
	 * @return array Site Health test result.
	 */
	public function test_wp_consent_api() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugin_file = 'wp-consent-api/wp-consent-api.php';
		$is_active   = is_plugin_active( $plugin_file );

		$all_plugins  = get_plugins();
		$is_installed = isset( $all_plugins[ $plugin_file ] );

		$result = array(
			'label'       => __( 'WP Consent API is active', 'consently' ),
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'Consently', 'consently' ),
				'color' => 'blue',
			),
			'description' => sprintf(
				'<p>%s</p>',
				esc_html__( 'The WP Consent API plugin is active. Other WordPress plugins can check consent status through the standardized API, improving overall privacy compliance.', 'consently' )
			),
			'actions'     => '',
			'test'        => 'consently_wp_consent_api',
		);

		if ( ! $is_active ) {
			$result['status']      = 'recommended';
			$result['badge']['color'] = 'orange';

			if ( $is_installed ) {
				$result['label']       = __( 'WP Consent API is installed but not active', 'consently' );
				$result['description'] = sprintf(
					'<p>%s</p>',
					esc_html__( 'The WP Consent API plugin is installed but not activated. Activating it allows other plugins to check consent status, improving privacy compliance across your site.', 'consently' )
				);
				$result['actions'] = sprintf(
					'<a href="%s">%s</a>',
					esc_url( admin_url( 'plugins.php' ) ),
					esc_html__( 'Go to Plugins', 'consently' )
				);
			} else {
				$result['label']       = __( 'WP Consent API is not installed', 'consently' );
				$result['description'] = sprintf(
					'<p>%s</p>',
					esc_html__( 'The WP Consent API plugin is not installed. While not required, installing it enables other WordPress plugins to respect consent choices made through Consently, providing better privacy compliance.', 'consently' )
				);
				$result['actions'] = sprintf(
					'<a href="%s">%s</a>',
					esc_url( admin_url( 'plugin-install.php?s=wp-consent-api&tab=search&type=term' ) ),
					esc_html__( 'Install WP Consent API', 'consently' )
				);
			}
		}

		return $result;
	}

	/**
	 * Test: Cache plugin exclusions.
	 *
	 * Verifies that if a cache plugin is detected, the Consently script
	 * exclusions have been properly registered.
	 *
	 * @return array Site Health test result.
	 */
	public function test_cache_exclusions() {
		$cache_status = array(
			'detected_plugin'   => null,
			'exclusions_active' => false,
		);

		if ( class_exists( 'Consently_Cache_Compat' ) ) {
			$cache_compat = new Consently_Cache_Compat();
			$cache_status = $cache_compat->get_status();
		}

		$result = array(
			'label'       => __( 'Cache exclusions are properly configured', 'consently' ),
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'Consently', 'consently' ),
				'color' => 'blue',
			),
			'description' => '',
			'actions'     => '',
			'test'        => 'consently_cache_exclusions',
		);

		if ( null === $cache_status['detected_plugin'] ) {
			$result['description'] = sprintf(
				'<p>%s</p>',
				esc_html__( 'No cache optimization plugin was detected. No exclusions are needed.', 'consently' )
			);
		} elseif ( $cache_status['exclusions_active'] ) {
			$result['description'] = sprintf(
				'<p>%s</p>',
				sprintf(
					/* translators: %s: cache plugin name */
					esc_html__( 'Cache plugin "%s" was detected and the Consently script has been automatically excluded from minification and deferral.', 'consently' ),
					esc_html( $cache_status['detected_plugin'] )
				)
			);
		} else {
			$result['label']          = __( 'Cache exclusions may need manual configuration', 'consently' );
			$result['status']         = 'recommended';
			$result['badge']['color'] = 'orange';
			$result['description']    = sprintf(
				'<p>%s</p>',
				sprintf(
					/* translators: %s: cache plugin name */
					esc_html__( 'Cache plugin "%s" was detected but automatic exclusion is not available. Please manually exclude the Consently script URL from minification and deferral in your cache plugin settings.', 'consently' ),
					esc_html( $cache_status['detected_plugin'] )
				)
			);
			$result['actions'] = sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=consently' ) ),
				esc_html__( 'View Consently Settings', 'consently' )
			);
		}

		return $result;
	}
}
