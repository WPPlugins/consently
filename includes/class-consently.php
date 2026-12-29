<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Consently {

	private $api;
	private $admin;
	private $public;
	private $consent_api;
	private $cache_compat;
	private $scanner;
	private $diagnostics;
	private $site_health;
	private $multisite;

	public function __construct() {
		$this->load_dependencies();
	}

	private function load_dependencies() {
		require_once CONSENTLY_PLUGIN_DIR . 'includes/class-consently-api.php';
		require_once CONSENTLY_PLUGIN_DIR . 'includes/class-consently-admin.php';
		require_once CONSENTLY_PLUGIN_DIR . 'includes/class-consently-public.php';
		require_once CONSENTLY_PLUGIN_DIR . 'includes/class-consently-consent-api.php';
		require_once CONSENTLY_PLUGIN_DIR . 'includes/class-consently-cache-compat.php';
		require_once CONSENTLY_PLUGIN_DIR . 'includes/class-consently-scanner.php';
		require_once CONSENTLY_PLUGIN_DIR . 'includes/class-consently-diagnostics.php';
		require_once CONSENTLY_PLUGIN_DIR . 'includes/class-consently-site-health.php';

		if ( is_multisite() ) {
			require_once CONSENTLY_PLUGIN_DIR . 'includes/class-consently-multisite.php';
		}
	}

	public function run() {
		add_action( 'plugins_loaded', array( $this, 'init' ) );
	}

	public function init() {
		$this->api = new Consently_Api();

		// Cookie scanner (created before admin so admin can use it).
		$this->scanner = new Consently_Scanner( $this->api );
		$this->scanner->register_hooks();

		// Admin.
		$this->admin = new Consently_Admin( $this->api, $this->scanner );
		$this->admin->register_hooks();

		// Twice-daily refetch of the site config, so the stored Consent Mode defaults
		// follow changes made in the Consently dashboard.
		add_action( Consently_Api::REFRESH_HOOK, array( $this->api, 'refresh_site_config' ) );
		add_action( 'init', array( 'Consently_Api', 'sync_refresh_schedule' ) );

		// Frontend.
		$this->public = new Consently_Public();
		$this->public->register_hooks();

		// WP Consent API bridge.
		if ( get_option( 'consently_wp_consent_api', '1' ) === '1' ) {
			$this->consent_api = new Consently_Consent_Api();
			$this->consent_api->register_hooks();
		}

		// Cache plugin compatibility.
		$this->cache_compat = new Consently_Cache_Compat();
		$this->cache_compat->register_hooks();

		// Diagnostics.
		$this->diagnostics = new Consently_Diagnostics();

		// Site Health integration.
		$this->site_health = new Consently_Site_Health();
		$this->site_health->register_hooks();

		// Multisite.
		if ( is_multisite() ) {
			$this->multisite = new Consently_Multisite();
			$this->multisite->register_hooks();
		}

		// Plugin change detection for auto-scan.
		add_action( 'activated_plugin', array( $this, 'on_plugin_change' ) );
		add_action( 'deactivated_plugin', array( $this, 'on_plugin_change' ) );

		// Admin bar cookie count.
		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_cookie_count' ), 100 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_bar_styles' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_admin_bar_styles' ) );
	}

	/**
	 * Suggest re-scan when plugins are activated/deactivated.
	 */
	public function on_plugin_change() {
		if ( get_option( 'consently_connection_status' ) !== 'connected' ) {
			return;
		}

		// Auto-scan if enabled; otherwise show a notice suggesting a manual scan.
		if ( get_option( 'consently_auto_scan' ) === '1' ) {
			$site_id = get_option( 'consently_site_id', '' );
			if ( empty( $site_id ) ) {
				return;
			}

			$result = $this->api->trigger_scan( $site_id, array( home_url( '/' ) ) );

			if ( $result['success'] ) {
				$data    = $result['data'];
				$scan_id = '';

				if ( isset( $data['_id'] ) ) {
					$scan_id = $data['_id'];
				} elseif ( isset( $data['scan']['_id'] ) ) {
					$scan_id = $data['scan']['_id'];
				}

				if ( ! empty( $scan_id ) ) {
					update_option( 'consently_active_scan', array(
						'scan_id'    => $scan_id,
						'started_at' => time(),
					) );
				}

				set_transient( 'consently_autoscan_notice', '1', DAY_IN_SECONDS );
			}
		} else {
			set_transient( 'consently_rescan_notice', '1', DAY_IN_SECONDS );
		}
	}

	/**
	 * Add cookie count to the WordPress admin bar.
	 *
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 */
	public function add_admin_bar_cookie_count( $wp_admin_bar ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( get_option( 'consently_admin_bar_count', '0' ) !== '1' ) {
			return;
		}

		if ( get_option( 'consently_connection_status', 'disconnected' ) !== 'connected' ) {
			return;
		}

		$history = get_option( 'consently_scan_history', array() );
		if ( empty( $history ) || ! is_array( $history ) ) {
			return;
		}

		$latest = end( $history );
		$count  = isset( $latest['item_count'] ) ? (int) $latest['item_count'] : 0;

		$wp_admin_bar->add_node( array(
			'id'    => 'consently-cookie-count',
			'title' => sprintf(
				'<span class="ab-icon dashicons dashicons-shield"></span><span class="ab-label">%s</span>',
				/* translators: %d: number of cookies detected */
				sprintf( __( 'Cookies: %d', 'consently' ), $count )
			),
			'href'  => admin_url( 'admin.php?page=consently&tab=scanner' ),
			'meta'  => array(
				'title' => __( 'Consently - Detected cookie count from last scan', 'consently' ),
			),
		) );
	}

	/**
	 * Enqueue the inline style for the admin bar cookie count icon.
	 *
	 * Registers a virtual (src-less) style handle so the small icon rule can be
	 * attached via wp_add_inline_style() instead of being echoed directly.
	 */
	public function enqueue_admin_bar_styles() {
		if ( ! is_admin_bar_showing() ) {
			return;
		}
		if ( get_option( 'consently_admin_bar_count', '0' ) !== '1' ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$handle = 'consently-admin-bar';
		wp_register_style( $handle, false, array(), CONSENTLY_VERSION );
		wp_enqueue_style( $handle );
		wp_add_inline_style( $handle, '#wpadminbar #wp-admin-bar-consently-cookie-count .ab-icon:before { content: "\f332"; top: 2px; }' );
	}
}
