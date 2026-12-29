<?php
/**
 * Admin settings page and AJAX handlers for the Consently plugin.
 *
 * @package Consently
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Consently_Admin {

	/**
	 * API client instance.
	 *
	 * @var Consently_Api
	 */
	private $api;

	/**
	 * Scanner instance.
	 *
	 * @var Consently_Scanner|null
	 */
	private $scanner;

	/**
	 * Constructor.
	 *
	 * @param Consently_Api          $api     API client instance.
	 * @param Consently_Scanner|null $scanner Scanner instance.
	 */
	public function __construct( Consently_Api $api, Consently_Scanner $scanner = null ) {
		$this->api     = $api;
		$this->scanner = $scanner;
	}

	/**
	 * Register all hooks for the admin area.
	 */
	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_init', array( $this, 'maybe_sync_site_domain' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( $this, 'show_admin_notices' ) );

		// AJAX handlers.
		add_action( 'wp_ajax_consently_connect', array( $this, 'ajax_connect' ) );
		add_action( 'wp_ajax_consently_disconnect', array( $this, 'ajax_disconnect' ) );
		add_action( 'wp_ajax_consently_save_settings', array( $this, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_consently_sync_config', array( $this, 'ajax_sync_config' ) );
		add_action( 'wp_ajax_consently_trigger_scan', array( $this, 'ajax_trigger_scan' ) );
		add_action( 'wp_ajax_consently_scan_status', array( $this, 'ajax_scan_status' ) );
		add_action( 'wp_ajax_consently_scan_results', array( $this, 'ajax_scan_results' ) );
		add_action( 'wp_ajax_consently_clear_cache', array( $this, 'ajax_clear_cache' ) );
		add_action( 'wp_ajax_consently_dismiss_notice', array( $this, 'ajax_dismiss_notice' ) );
		add_action( 'wp_ajax_consently_clear_active_scan', array( $this, 'ajax_clear_active_scan' ) );
		add_action( 'wp_ajax_consently_add_cookie', array( $this, 'ajax_add_cookie' ) );

		// Plugin action links.
		add_filter( 'plugin_action_links_' . CONSENTLY_PLUGIN_BASENAME, array( $this, 'add_settings_link' ) );
	}

	/**
	 * Add admin menu page.
	 */
	public function add_admin_menu() {
		add_menu_page(
			__( 'Consently', 'consently' ),
			__( 'Consently', 'consently' ),
			'manage_options',
			'consently',
			array( $this, 'render_settings_page' ),
			'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCA4MDAgODAwIiBmaWxsPSJibGFjayI+PGcgdHJhbnNmb3JtPSJ0cmFuc2xhdGUoMCw4MDApIHNjYWxlKDAuMSwtMC4xKSI+PHBhdGggZD0iTTQwMTUgNzQzMyBjLTMyMCAtMTcgLTY5NyAtOTUgLTEwMTIgLTIwOSAtOTUxIC0zNDUgLTE2ODkgLTExMDYgLTIwMjYgLTIwOTAgLTM3NiAtMTA5OCAtMTk4IC0yMjczIDQ4MiAtMzE3OCA1MjQgLTY5NyAxMzIwIC0xMTg4IDIxNTggLTEzMzEgMzQ4IC01OSA3NTggLTYxIDExMDEgLTQgOTMzIDE1NCAxNzUyIDY4OCAyMjc2IDE0ODMgMTIwIDE4MSAxODAgMjg3IDIwNiAzNjcgMjggODEgMjEgMTE4IC0zMCAxNjcgLTQwIDM5IC02MzAgMzY5IC03MjAgNDAzIC02MCAyMyAtMTA4IDI0IC0xMzcgNCAtMTIgLTggLTU0IC02OSAtOTUgLTEzNiAtMTU1IC0yNTcgLTM5NiAtNTM2IC02MDMgLTY5OSAtMzQyIC0yNzAgLTczOSAtNDM4IC0xMTY4IC00OTUgLTEzNiAtMTcgLTQzMSAtMjAgLTU1NyAtNSAtNDI0IDUxIC04MDEgMjA0IC0xMTQ1IDQ2MyAtMTA4IDgyIC0zMTUgMjkxIC00MDIgNDA3IC0yMjIgMjk3IC0zNTYgNjEwIC00MjcgOTk1IC0xNDUgNzgxIDgwIDE1MTkgNjMwIDIwNjkgMTkyIDE5MiAzODkgMzMzIDYzOSA0NTcgMzMyIDE2NCA2NTkgMjQwIDEwMjYgMjQwIDQ5MyAwIDkxOCAtMTQ2IDEzMzcgLTQ2MCA3MCAtNTMgMTUxIC0xMTggMTgwIC0xNDYgNDUgLTQ1IDUyIC01NiA1MiAtOTEgMCAtNTggLTM3IC0xMDggLTI2NSAtMzU5IC01MSAtNTUgLTI2NCAtMjkzIC00NzUgLTUzMCAtNjMzIC03MDkgLTgwMiAtODk0IC04MzAgLTkwNCAtNjMgLTIyIC0xMzUgMjkgLTQxNCAyOTYgLTU1NyA1MzMgLTU3OSA1NTEgLTY1OSA1NjAgLTYxIDcgLTg4IC05IC0yMzMgLTE0NSAtMTM5IC0xMjggLTIxMCAtMjE1IC0yMjAgLTI2NyAtMTQgLTc3IDUxIC0xODUgMjI4IC0zNzYgMTI1IC0xMzUgOTQwIC05MTkgMTAwOCAtOTcwIDEyOCAtOTcgMjAwIC05MyAzMDggMTkgMzIgMzIgMzA0IDM4MyA2MDUgNzgwIDgyOCAxMDkyIDE0OTUgMTk2MSAxNjk5IDIyMTQgMTQzIDE3OCAxODggMjQ2IDE4OCAyODcgMCA3MyAtMTAzIDE5MSAtMzMwIDM4MCAtMjMxIDE5MyAtNDE1IDMxMyAtNjcwIDQ0MCAtNTM5IDI2OCAtMTEzMiAzOTQgLTE3MDUgMzY0eiIvPjwvZz48L3N2Zz4K',
			80
		);
	}

	/**
	 * Register plugin settings.
	 */
	public function register_settings() {
		// Note: consently_api_key, consently_banner_id, and consently_site_id
		// are managed exclusively by the AJAX connect/disconnect handlers.
		// They must NOT be registered here to avoid being reset when the
		// settings form is saved.

		register_setting( 'consently_settings', 'consently_test_mode', array(
			'type'              => 'string',
			'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
			'default'           => '0',
		) );

		register_setting( 'consently_settings', 'consently_skip_admins', array(
			'type'              => 'string',
			'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
			'default'           => '0',
		) );

		register_setting( 'consently_settings', 'consently_auto_scan', array(
			'type'              => 'string',
			'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
			'default'           => '0',
		) );

		register_setting( 'consently_settings', 'consently_admin_bar_count', array(
			'type'              => 'string',
			'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
			'default'           => '0',
		) );

		register_setting( 'consently_settings', 'consently_gcm_enabled', array(
			'type'              => 'string',
			'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
			'default'           => '1',
		) );

		register_setting( 'consently_settings', 'consently_wp_consent_api', array(
			'type'              => 'string',
			'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
			'default'           => '1',
		) );
	}

	/**
	 * Sanitize checkbox value.
	 *
	 * @param mixed $value The value to sanitize.
	 * @return string '1' or '0'.
	 */
	public function sanitize_checkbox( $value ) {
		return '1' === $value ? '1' : '0';
	}

	/**
	 * Enqueue admin CSS and JavaScript assets.
	 *
	 * @param string $hook The current admin page hook suffix.
	 */
	public function enqueue_assets( $hook ) {
		if ( 'toplevel_page_consently' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'consently-admin',
			CONSENTLY_PLUGIN_URL . 'admin/css/consently-admin.css',
			array(),
			CONSENTLY_VERSION
		);

		wp_enqueue_script(
			'consently-admin',
			CONSENTLY_PLUGIN_URL . 'admin/js/consently-admin.js',
			array( 'jquery' ),
			CONSENTLY_VERSION,
			true
		);

		wp_localize_script( 'consently-admin', 'consentlyAdmin', array(
			'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
			'nonce'            => wp_create_nonce( 'consently_admin_nonce' ),
			'siteId'           => get_option( 'consently_site_id', '' ),
			'bannerId'         => get_option( 'consently_banner_id', '' ),
			'connectionStatus' => get_option( 'consently_connection_status', 'disconnected' ),
			'dashboardUrl'     => CONSENTLY_DASHBOARD_URL,
			'activeScan'       => get_option( 'consently_active_scan', null ),
			'frameworks'       => self::framework_labels(),
			'strings'          => array(
				'connecting'       => __( 'Connecting...', 'consently' ),
				'connected'        => __( 'Connected successfully!', 'consently' ),
				'disconnecting'    => __( 'Disconnecting...', 'consently' ),
				'disconnected'     => __( 'Disconnected successfully.', 'consently' ),
				'failed'           => __( 'Connection failed', 'consently' ),
				'saving'           => __( 'Saving...', 'consently' ),
				'saved'            => __( 'Settings saved!', 'consently' ),
				'saveFailed'       => __( 'Failed to save settings.', 'consently' ),
				'syncing'          => __( 'Syncing configuration...', 'consently' ),
				'synced'           => __( 'Configuration synced!', 'consently' ),
				'syncFailed'       => __( 'Failed to sync configuration.', 'consently' ),
				'scanning'         => __( 'Scanning...', 'consently' ),
				'scanComplete'     => __( 'Scan complete!', 'consently' ),
				'scanFailed'       => __( 'Scan failed.', 'consently' ),
				'loading'          => __( 'Loading...', 'consently' ),
				'cacheCleared'     => __( 'Cache cleared!', 'consently' ),
				'cacheClearFailed' => __( 'Failed to clear cache.', 'consently' ),
				'unauthorized'     => __( 'Unauthorized', 'consently' ),
				'error'            => __( 'An error occurred. Please try again.', 'consently' ),
				'confirmDisconnect' => __( 'Are you sure you want to disconnect? This will remove your API key and site configuration.', 'consently' ),
				'noticeDismissed'  => __( 'Notice dismissed.', 'consently' ),
				'notAvailable'     => __( 'Not available', 'consently' ),
				'noLaws'           => __( 'None selected', 'consently' ),
				'allVisitors'      => __( 'All visitors (no restriction)', 'consently' ),
			),
		) );
	}

	/**
	 * Render the settings page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'consently' ) );
		}

		include CONSENTLY_PLUGIN_DIR . 'admin/partials/consently-admin-display.php';
	}

	/**
	 * Show admin notices.
	 */
	public function show_admin_notices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Only show Consently notices on Consently admin screens, so they do
		// not appear globally on every WordPress admin page.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || false === strpos( $screen->id, 'consently' ) ) {
			return;
		}

		$dismissed = get_option( 'consently_dismissed_notices', array() );

		// Auto-scan started notice.
		$autoscan_notice = get_transient( 'consently_autoscan_notice' );
		if ( $autoscan_notice && ! in_array( 'autoscan_started', $dismissed, true ) ) {
			?>
			<div class="notice notice-info is-dismissible consently-notice" data-notice-id="autoscan_started">
				<p>
					<strong><?php esc_html_e( 'Consently:', 'consently' ); ?></strong>
					<?php esc_html_e( 'A plugin change was detected. An automatic cookie scan has been started.', 'consently' ); ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=consently&tab=scanner' ) ); ?>">
						<?php esc_html_e( 'View scan progress', 'consently' ); ?>
					</a>
				</p>
			</div>
			<?php
		}

		// Re-scan suggestion notice.
		$rescan_notice = get_transient( 'consently_rescan_notice' );
		if ( $rescan_notice && ! in_array( 'rescan_suggestion', $dismissed, true ) ) {
			?>
			<div class="notice notice-info is-dismissible consently-notice" data-notice-id="rescan_suggestion">
				<p>
					<strong><?php esc_html_e( 'Consently:', 'consently' ); ?></strong>
					<?php esc_html_e( 'A plugin was recently activated or deactivated. We recommend running a new cookie scan to ensure your consent banner is up to date.', 'consently' ); ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=consently' ) ); ?>">
						<?php esc_html_e( 'Go to Consently Settings', 'consently' ); ?>
					</a>
				</p>
			</div>
			<?php
		}

		// Domain registration failed notice. Not dismissible: until the address is
		// registered, visitors on it cannot record consent.
		$failed_domain = get_transient( 'consently_domain_sync_failed' );
		if ( $failed_domain ) {
			?>
			<div class="notice notice-error consently-notice">
				<p>
					<strong><?php esc_html_e( 'Consently:', 'consently' ); ?></strong>
					<?php
					printf(
						/* translators: %s: the site address that could not be registered */
						esc_html__( 'Your site address (%s) could not be registered with Consently. Until it is, visitors on this address will not be able to accept or reject consent. Use "Sync Now" to try again.', 'consently' ),
						'<code>' . esc_html( $failed_domain ) . '</code>'
					);
					?>
				</p>
			</div>
			<?php
		}

		// WP Consent API not installed notice.
		$wp_consent_api_enabled = get_option( 'consently_wp_consent_api', '0' );
		if ( '1' === $wp_consent_api_enabled && ! function_exists( 'wp_set_consent' ) && ! in_array( 'wp_consent_api_missing', $dismissed, true ) ) {
			?>
			<div class="notice notice-warning is-dismissible consently-notice" data-notice-id="wp_consent_api_missing">
				<p>
					<strong><?php esc_html_e( 'Consently:', 'consently' ); ?></strong>
					<?php
					printf(
						/* translators: %s: WP Consent API plugin link */
						esc_html__( 'The WP Consent API integration is enabled, but the %s plugin is not installed. Please install and activate it for full compatibility.', 'consently' ),
						'<a href="' . esc_url( admin_url( 'plugin-install.php?s=WP+Consent+API&tab=search&type=term' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'WP Consent API', 'consently' ) . '</a>'
					);
					?>
				</p>
			</div>
			<?php
		}
	}

	/**
	 * Add settings link to plugin action links.
	 *
	 * @param array $links Existing plugin action links.
	 * @return array Modified plugin action links.
	 */
	public function add_settings_link( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=consently' ) ) . '">'
			. esc_html__( 'Settings', 'consently' ) . '</a>';

		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * AJAX handler: Connect site to Consently.
	 */
	public function ajax_connect() {
		check_ajax_referer( 'consently_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'consently' ) ) );
		}

		$api_key = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';

		if ( empty( $api_key ) ) {
			wp_send_json_error( array( 'message' => __( 'API key is required.', 'consently' ) ) );
		}

		// Set the key in memory for this request only — don't persist yet.
		$this->api->set_api_key( $api_key );

		$result = $this->api->connect();

		if ( $result['success'] ) {
			$data = $result['data'];

			// Connection succeeded — now persist the API key and connection data.
			update_option( 'consently_api_key', $api_key );

			if ( isset( $data['site_id'] ) ) {
				update_option( 'consently_site_id', sanitize_text_field( $data['site_id'] ) );
			}
			if ( isset( $data['banner_id'] ) ) {
				update_option( 'consently_banner_id', sanitize_text_field( $data['banner_id'] ) );
			}
			if ( isset( $data['account_email'] ) ) {
				update_option( 'consently_account_email', sanitize_email( $data['account_email'] ) );
			}
			if ( isset( $data['plan_tier'] ) ) {
				update_option( 'consently_plan_tier', sanitize_text_field( $data['plan_tier'] ) );
			}

			update_option( 'consently_connection_status', 'connected' );

			// The site was just created under this address, so it is the one that
			// accepts consent. maybe_sync_site_domain() compares against this set to
			// detect a custom domain attached later.
			$this->store_known_domains( $this->normalize_domain_list( array( home_url() ) ) );

			// Clear config cache so fresh data is fetched, then read it once so the
			// front end prints this site's Consent Mode defaults from the first page.
			$this->api->clear_cache();
			if ( isset( $data['site_id'] ) ) {
				$this->api->get_site_config( sanitize_text_field( $data['site_id'] ) );
			}
			Consently_Api::sync_refresh_schedule();

			wp_send_json_success( $data );
		} else {
			$error_message = isset( $result['error'] ) ? $result['error'] : __( 'Connection failed.', 'consently' );
			wp_send_json_error( array( 'message' => $error_message ) );
		}
	}

	/**
	 * AJAX handler: Disconnect site from Consently.
	 */
	public function ajax_disconnect() {
		check_ajax_referer( 'consently_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'consently' ) ) );
		}

		// Clear connection data but keep scan_history.
		delete_option( 'consently_api_key' );
		delete_option( 'consently_site_id' );
		delete_option( 'consently_banner_id' );
		delete_option( 'consently_account_email' );
		delete_option( 'consently_plan_tier' );
		delete_option( 'consently_known_domains' );
		delete_option( Consently_Public::GCM_DEFAULTS_OPTION );

		update_option( 'consently_connection_status', 'disconnected' );
		Consently_Api::unschedule_refresh();

		// Clear config cache.
		$this->api->clear_cache();
		delete_transient( 'consently_domain_sync_failed' );

		wp_send_json_success( array( 'message' => __( 'Disconnected successfully.', 'consently' ) ) );
	}

	/**
	 * AJAX handler: Save local settings.
	 */
	public function ajax_save_settings() {
		check_ajax_referer( 'consently_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'consently' ) ) );
		}

		$settings = array(
			'consently_test_mode'        => isset( $_POST['test_mode'] ) ? $this->sanitize_checkbox( sanitize_text_field( wp_unslash( $_POST['test_mode'] ) ) ) : '0',
			'consently_skip_admins'      => isset( $_POST['skip_admins'] ) ? $this->sanitize_checkbox( sanitize_text_field( wp_unslash( $_POST['skip_admins'] ) ) ) : '0',
			'consently_auto_scan'        => isset( $_POST['auto_scan'] ) ? $this->sanitize_checkbox( sanitize_text_field( wp_unslash( $_POST['auto_scan'] ) ) ) : '0',
			'consently_admin_bar_count'  => isset( $_POST['admin_bar_count'] ) ? $this->sanitize_checkbox( sanitize_text_field( wp_unslash( $_POST['admin_bar_count'] ) ) ) : '0',
			'consently_gcm_enabled'      => isset( $_POST['gcm_enabled'] ) ? $this->sanitize_checkbox( sanitize_text_field( wp_unslash( $_POST['gcm_enabled'] ) ) ) : '0',
			'consently_wp_consent_api'   => isset( $_POST['wp_consent_api'] ) ? $this->sanitize_checkbox( sanitize_text_field( wp_unslash( $_POST['wp_consent_api'] ) ) ) : '0',
		);

		foreach ( $settings as $key => $value ) {
			update_option( $key, $value );
		}

		wp_send_json_success( array( 'message' => __( 'Settings saved.', 'consently' ) ) );
	}

	/**
	 * Register the current site address with Consently if it has changed.
	 *
	 * The site is registered with Consently under the address it had when the API key
	 * was entered. If the address changes afterwards — typically when a custom domain
	 * is pointed at a site that was created on a hosting provider's subdomain — the
	 * banner keeps rendering but consent submissions are rejected, because Consently
	 * does not know the new domain. Detect that drift and register the new address.
	 *
	 * Runs at most one API call per address change, not per page load.
	 */
	public function maybe_sync_site_domain() {
		// admin-ajax.php also fires admin_init; the AJAX handlers that care about the
		// address register it themselves, so skip to avoid a duplicate call.
		if ( wp_doing_ajax() ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( get_option( 'consently_connection_status', 'disconnected' ) !== 'connected' ) {
			return;
		}

		$site_id = get_option( 'consently_site_id', '' );
		if ( empty( $site_id ) ) {
			return;
		}

		$current = home_url();

		// Already registered — nothing to do. Comparing against the whole set rather
		// than a single last-used address matters when home_url() resolves differently
		// per hostname, which would otherwise re-sync on every switch between them.
		if ( in_array( $this->normalize_domain( $current ), $this->get_known_domains(), true ) ) {
			return;
		}

		// Do not retry the same failing address on every admin page load. "Sync Now"
		// always retries explicitly.
		if ( get_transient( 'consently_domain_sync_failed' ) === $current ) {
			return;
		}

		// Only the configured address is registered automatically. The address being
		// browsed is registered on an explicit "Sync Now", never as a side effect of
		// opening an admin page.
		$result = $this->sync_site_domains( $site_id, array( $current ) );

		if ( ! $result['success'] ) {
			set_transient( 'consently_domain_sync_failed', $current, DAY_IN_SECONDS );
		}
	}

	/**
	 * Normalize an address the way the Consently API does, so local comparisons
	 * against the registered set agree with the server.
	 *
	 * Forces https, drops "www.", default ports, query, fragment and trailing slash.
	 * If this ever diverges from the server the cost is a redundant API call, not a
	 * wrong result — the server remains authoritative.
	 *
	 * @param string $url Address to normalize.
	 * @return string Normalized address, or '' if unusable.
	 */
	private function normalize_domain( $url ) {
		$url = strtolower( trim( (string) $url ) );

		if ( '' === $url ) {
			return '';
		}

		if ( ! preg_match( '#^https?://#', $url ) ) {
			$url = 'https://' . $url;
		}

		$parts = wp_parse_url( $url );
		if ( empty( $parts['host'] ) ) {
			return '';
		}

		$result = 'https://' . preg_replace( '#^www\.#', '', $parts['host'] );

		if ( ! empty( $parts['port'] ) && ! in_array( (int) $parts['port'], array( 80, 443 ), true ) ) {
			$result .= ':' . (int) $parts['port'];
		}

		$path = isset( $parts['path'] ) ? rtrim( $parts['path'], '/' ) : '';
		if ( '' !== $path ) {
			$result .= $path;
		}

		return $result;
	}

	/**
	 * Normalize a list of addresses, dropping blanks and duplicates.
	 *
	 * @param array $domains Addresses.
	 * @return array Normalized, unique, re-indexed.
	 */
	private function normalize_domain_list( $domains ) {
		if ( ! is_array( $domains ) ) {
			return array();
		}

		$normalized = array_map( array( $this, 'normalize_domain' ), $domains );

		return array_values( array_unique( array_filter( $normalized ) ) );
	}

	/**
	 * The address this admin page is being served on, normalized.
	 *
	 * Used to tell the administrator which address they are looking at. It is not
	 * necessarily home_url(): a custom domain mapped at the host does not rewrite
	 * the WordPress address by itself.
	 *
	 * @return string Normalized address, or '' if unavailable.
	 */
	private function get_browsed_domain() {
		$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';

		return '' !== $host ? $this->normalize_domain( 'https://' . $host ) : '';
	}

	/**
	 * Whether the browsed address is one we are willing to register.
	 *
	 * The host header is supplied by the client, and Consently registers a domain
	 * to the first site that claims it, with no ownership check — so an address
	 * claimed by accident is not merely noise, it locks the rightful owner out.
	 * Only register addresses that could plausibly be a real public site: reject
	 * IP addresses, single-label hosts, and development-only TLDs.
	 *
	 * @param string $domain Normalized address.
	 * @return bool
	 */
	private function is_registrable_domain( $domain ) {
		if ( '' === $domain ) {
			return false;
		}

		$host = wp_parse_url( $domain, PHP_URL_HOST );
		if ( empty( $host ) ) {
			return false;
		}

		// Bare IPv4/IPv6 addresses are never a site's public domain.
		if ( filter_var( trim( $host, '[]' ), FILTER_VALIDATE_IP ) ) {
			return false;
		}

		// Single-label hosts ("localhost", "wordpress") cannot be public.
		if ( false === strpos( $host, '.' ) ) {
			return false;
		}

		$parts = explode( '.', $host );
		$tld   = strtolower( (string) end( $parts ) );

		return ! in_array( $tld, array( 'local', 'test', 'internal', 'invalid', 'localhost', 'example' ), true );
	}

	/**
	 * Addresses currently known to accept consent for this site.
	 *
	 * @return array Normalized addresses.
	 */
	private function get_known_domains() {
		$stored = get_option( 'consently_known_domains', array() );

		return isset( $stored['domains'] ) && is_array( $stored['domains'] ) ? $stored['domains'] : array();
	}

	/**
	 * Persist the known address set so the settings screen can render it without
	 * an API call, and record when it was last confirmed.
	 *
	 * @param array $domains Normalized addresses.
	 */
	private function store_known_domains( $domains ) {
		update_option( 'consently_known_domains', array(
			'domains'    => $domains,
			'checked_at' => time(),
		) );
	}

	/**
	 * Register an address with Consently and refresh the stored address set.
	 *
	 * The registration response lists alias domains only — the site's primary
	 * address is not among them — so the primary is read from the site config
	 * (transient-cached, so usually without a request) to keep the stored set
	 * complete. Shared by the automatic check and the "Sync Now" button.
	 *
	 * @param string $site_id Site ID.
	 * @param array  $domains Addresses to register.
	 * @return array {
	 *     @type bool   $success    Whether the call succeeded.
	 *     @type string $error      Error message when it did not.
	 *     @type array  $registered Addresses newly added by this call.
	 *     @type array  $known      Every address that now accepts consent.
	 * }
	 */
	private function sync_site_domains( $site_id, $domains ) {
		$out = array(
			'success'    => false,
			'error'      => '',
			'registered' => array(),
			'known'      => $this->get_known_domains(),
		);

		$result = $this->api->sync_domains( $site_id, $domains );

		if ( empty( $result['success'] ) ) {
			$out['error'] = isset( $result['error'] ) ? $result['error'] : __( 'Could not register the site address.', 'consently' );
			return $out;
		}

		$data    = isset( $result['data'] ) && is_array( $result['data'] ) ? $result['data'] : array();
		$aliases = isset( $data['aliases'] ) && is_array( $data['aliases'] ) ? $data['aliases'] : array();

		$primary = '';
		$config  = $this->api->get_site_config( $site_id );
		if ( ! empty( $config['success'] ) && ! empty( $config['data']['site_url'] ) ) {
			$primary = $config['data']['site_url'];
		}

		// Derive the set from what the API reports, never from what was sent: a domain
		// already claimed by another website is skipped silently, and assuming it
		// registered would clear the warning while consent still failed there.
		$known = array_merge( '' !== $primary ? array( $primary ) : array(), $aliases );

		$out['success']    = true;
		$out['registered'] = $this->normalize_domain_list( isset( $data['registered'] ) ? $data['registered'] : array() );
		$out['known']      = $this->normalize_domain_list( $known );

		$this->store_known_domains( $out['known'] );
		delete_transient( 'consently_domain_sync_failed' );

		return $out;
	}

	/**
	 * AJAX handler: Sync site configuration from Consently API.
	 *
	 * Pushes the current site address before pulling configuration, so that clicking
	 * "Sync Now" also registers a newly attached custom domain.
	 */
	public function ajax_sync_config() {
		check_ajax_referer( 'consently_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'consently' ) ) );
		}

		$site_id = get_option( 'consently_site_id', '' );

		if ( empty( $site_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Site is not connected. Please connect first.', 'consently' ) ) );
		}

		// "Sync Now" exists to pull configuration that changed in the dashboard, so it
		// cannot be answered from the hour-long cache — without this the button replays
		// whatever was cached and appears to do nothing. Dropping the cache here rather
		// than forcing the fetch further down also keeps it to one request: the
		// sync_site_domains() call below refills the cache, and the read after it hits
		// that same fresh payload.
		$this->api->flush_site_config();

		$current = home_url();
		$to_sync = array( $current );

		// Register the address the administrator is actually on as well. Where a
		// custom domain is mapped at the host, home_url() can still report the old
		// provider address, and registering only that would leave consent broken on
		// the domain visitors use — with no way to fix it from here.
		$browsed = $this->get_browsed_domain();
		if ( $this->is_registrable_domain( $browsed ) && $this->normalize_domain( $current ) !== $browsed ) {
			$to_sync[] = $browsed;
		}

		$domain_result = $this->sync_site_domains( $site_id, $to_sync );

		if ( ! $domain_result['success'] ) {
			set_transient( 'consently_domain_sync_failed', $current, DAY_IN_SECONDS );
		}

		$result = $this->api->get_site_config( $site_id );

		if ( $result['success'] ) {
			$payload            = is_array( $result['data'] ) ? $result['data'] : array();
			$payload['domains'] = $this->get_domains_view( $domain_result );
			$payload['names']   = $this->get_remote_config_names( $payload );
			wp_send_json_success( $payload );
		} else {
			$error_message = isset( $result['error'] ) ? $result['error'] : __( 'Failed to sync configuration.', 'consently' );
			wp_send_json_error( array( 'message' => $error_message ) );
		}
	}

	/**
	 * Names for the privacy laws and geo-targeting regions in a site configuration.
	 *
	 * The site configuration holds IDs (za-popia, EU). The names come from Consently's
	 * public list of laws and regions, so the plugin keeps no list of its own. An ID
	 * the list doesn't name, or every ID when the list can't be fetched, is shown as is.
	 *
	 * @param array $config Site configuration from the API.
	 * @return array {
	 *     @type array|null $laws Law names, or null when the API sent no laws.
	 *     @type array      $geo  Region names the banner is shown in; empty for everyone.
	 * }
	 */
	public function get_remote_config_names( $config ) {
		$catalogue = $this->api->get_jurisdictions();
		$data      = ! empty( $catalogue['success'] ) && is_array( $catalogue['data'] ) ? $catalogue['data'] : array();

		$law_names = array();
		if ( isset( $data['jurisdictions'] ) && is_array( $data['jurisdictions'] ) ) {
			foreach ( $data['jurisdictions'] as $law ) {
				if ( isset( $law['id'], $law['name'] ) ) {
					$law_names[ $law['id'] ] = $law['name'];
				}
			}
		}

		$geo_names = array();
		if ( isset( $data['regionGroups']['geo'] ) && is_array( $data['regionGroups']['geo'] ) ) {
			foreach ( $data['regionGroups']['geo'] as $group ) {
				if ( isset( $group['id'], $group['name'] ) ) {
					$geo_names[ $group['id'] ] = $group['name'];
				}
			}
		}

		$name_of = function ( $names ) {
			return function ( $id ) use ( $names ) {
				$id = (string) $id;
				return isset( $names[ $id ] ) ? $names[ $id ] : $id;
			};
		};

		$laws = null;
		if ( isset( $config['jurisdictions'] ) && is_array( $config['jurisdictions'] ) ) {
			$laws = array_map( $name_of( $law_names ), $config['jurisdictions'] );
		}

		$geo = isset( $config['allowed_regions'] ) && is_array( $config['allowed_regions'] )
			? array_map( $name_of( $geo_names ), $config['allowed_regions'] )
			: array();

		return array(
			'laws' => $laws,
			'geo'  => $geo,
		);
	}

	/**
	 * Human labels for the dashboard's Compliance Framework selector.
	 *
	 * The API reports the selector's raw value (basic|gcm|tcf|tcf_gcm); these are
	 * the wordings the dashboard shows for each, so the two screens can be read
	 * side by side.
	 *
	 * @return array
	 */
	public static function framework_labels() {
		return array(
			'basic'   => __( 'Basic (Non-TCF)', 'consently' ),
			'gcm'     => __( 'Google Consent Mode (without TCF)', 'consently' ),
			'tcf'     => __( 'IAB TCF 2.3 (without Google Consent Mode)', 'consently' ),
			'tcf_gcm' => __( 'IAB TCF 2.3 + Google Consent Mode', 'consently' ),
		);
	}

	/**
	 * Label one framework value, falling back to the raw value.
	 *
	 * A site whose account has not yet been moved to the current API still reports
	 * the older keys, so an unrecognised value is shown as-is rather than hidden.
	 *
	 * @param string $framework Framework key from the API.
	 * @return string
	 */
	public static function framework_label( $framework ) {
		$labels = self::framework_labels();

		return isset( $labels[ $framework ] ) ? $labels[ $framework ] : strtoupper( $framework );
	}

	/**
	 * Build the view model for the registered-domains panel.
	 *
	 * Used both when rendering the settings screen (from stored state, no request)
	 * and when replying to "Sync Now" (from the fresh result).
	 *
	 * @param array|null $sync_result Result of sync_site_domains(), when one just ran.
	 * @return array
	 */
	public function get_domains_view( $sync_result = null ) {
		$stored     = get_option( 'consently_known_domains', array() );
		$checked_at = isset( $stored['checked_at'] ) ? (int) $stored['checked_at'] : 0;

		$known = is_array( $sync_result ) ? $sync_result['known'] : $this->get_known_domains();

		$current = $this->get_browsed_domain();

		return array(
			'known'              => $known,
			'registered'         => is_array( $sync_result ) ? $sync_result['registered'] : array(),
			'error'              => is_array( $sync_result ) ? $sync_result['error'] : '',
			'current'            => $current,
			'current_registered' => ( '' !== $current && in_array( $current, $known, true ) ),
			'can_register'       => $this->is_registrable_domain( $current ),
			'checked_at'         => $checked_at,
			/* translators: %s: human-readable time difference, e.g. "5 mins" */
			'checked_ago'        => $checked_at ? sprintf( __( 'Last checked %s ago', 'consently' ), human_time_diff( $checked_at, time() ) ) : '',
		);
	}

	/**
	 * AJAX handler: Trigger a cookie scan.
	 *
	 * Phase 1: Runs local WordPress analysis instantly.
	 * Phase 2: Triggers remote headless browser scan via API.
	 */
	public function ajax_trigger_scan() {
		check_ajax_referer( 'consently_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'consently' ) ) );
		}

		$site_id = get_option( 'consently_site_id', '' );

		if ( empty( $site_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Site is not connected. Please connect first.', 'consently' ) ) );
		}

		// Phase 1: Local analysis (instant).
		$local_findings = array();
		if ( $this->scanner ) {
			$local_findings = $this->scanner->run_local_analysis();
		}

		// Store local findings in transient for merge when results arrive.
		set_transient( 'consently_local_findings', $local_findings, HOUR_IN_SECONDS );

		// Phase 2: Trigger remote scan.
		$urls = array();
		if ( isset( $_POST['urls'] ) && is_array( $_POST['urls'] ) ) {
			$urls = array_filter( array_map( 'esc_url_raw', wp_unslash( $_POST['urls'] ) ) );
		}

		if ( empty( $urls ) ) {
			$urls = array( home_url( '/' ) );
		}

		$result = $this->api->trigger_scan( $site_id, $urls );

		if ( $result['success'] ) {
			$data    = $result['data'];
			$scan_id = '';

			// The API may wrap the scan in a 'scan' key or return directly.
			if ( isset( $data['_id'] ) ) {
				$scan_id = $data['_id'];
			} elseif ( isset( $data['scan']['_id'] ) ) {
				$scan_id = $data['scan']['_id'];
			}

			// Persist active scan so it survives page navigation.
			update_option( 'consently_active_scan', array(
				'scan_id'    => $scan_id,
				'started_at' => time(),
			) );

			wp_send_json_success( array(
				'scan_id'        => $scan_id,
				'status'         => isset( $data['status'] ) ? $data['status'] : ( isset( $data['scan']['status'] ) ? $data['scan']['status'] : 'QUEUED' ),
				'local_findings' => $local_findings,
			) );
		} else {
			$error_message = isset( $result['error'] ) ? $result['error'] : __( 'Failed to trigger scan.', 'consently' );
			wp_send_json_error( array( 'message' => $error_message ) );
		}
	}

	/**
	 * AJAX handler: Get scan status.
	 *
	 * Returns lightweight status + subJobTracking for progress calculation.
	 */
	public function ajax_scan_status() {
		check_ajax_referer( 'consently_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'consently' ) ) );
		}

		$scan_id = isset( $_POST['job_id'] ) ? sanitize_text_field( wp_unslash( $_POST['job_id'] ) ) : '';

		if ( empty( $scan_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Scan ID is required.', 'consently' ) ) );
		}

		$result = $this->api->get_scan_status( $scan_id );

		if ( $result['success'] ) {
			wp_send_json_success( $result['data'] );
		} else {
			$error_message = isset( $result['error'] ) ? $result['error'] : __( 'Failed to get scan status.', 'consently' );
			wp_send_json_error( array( 'message' => $error_message ) );
		}
	}

	/**
	 * AJAX handler: Get scan results.
	 *
	 * Fetches remote scan results, merges with local findings, classifies
	 * plugin findings into "needs attention" vs "no action needed" by checking
	 * against blocking rules, flags new cookies, and saves scan history.
	 */
	public function ajax_scan_results() {
		check_ajax_referer( 'consently_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'consently' ) ) );
		}

		$scan_id = isset( $_POST['job_id'] ) ? sanitize_text_field( wp_unslash( $_POST['job_id'] ) ) : '';

		if ( empty( $scan_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Scan ID is required.', 'consently' ) ) );
		}

		$result = $this->api->get_scan_results( $scan_id );

		if ( ! $result['success'] ) {
			$error_message = isset( $result['error'] ) ? $result['error'] : __( 'Failed to get scan results.', 'consently' );
			wp_send_json_error( array( 'message' => $error_message ) );
			return;
		}

		$remote_data    = $result['data'];
		$remote_cookies = isset( $remote_data['cookies'] ) ? $remote_data['cookies'] : array();

		// Get stored local findings from the trigger phase.
		$local_findings = get_transient( 'consently_local_findings' );
		if ( ! is_array( $local_findings ) ) {
			$local_findings = array();
		}

		// Merge remote cookies with local findings.
		$merged = $remote_cookies;
		if ( $this->scanner ) {
			$merged = $this->scanner->merge_results( $local_findings, $remote_cookies );
		}

		// Get blocking rules from site config to classify findings.
		// Clear cached config so blocking rules reflect latest dashboard changes.
		$blocking_rules = array();
		$site_id        = get_option( 'consently_site_id', '' );
		if ( ! empty( $site_id ) ) {
			$this->api->flush_site_config();
			$config_result = $this->api->get_site_config( $site_id );
			if ( $config_result['success'] && isset( $config_result['data'] ) ) {
				$config_data    = $config_result['data'];
				$blocking_rules = isset( $config_data['blockingRules'] ) ? $config_data['blockingRules'] : array();
				if ( empty( $blocking_rules ) ) {
					$blocking_rules = isset( $config_data['blocking_rules'] ) ? $config_data['blocking_rules'] : array();
				}
			}
		}

		// Classify local findings into "needs attention" vs "no action needed".
		$needs_attention = array();
		$no_action       = array();

		foreach ( $local_findings as $finding ) {
			$is_covered = $this->is_finding_covered_by_blocking_rules( $finding, $blocking_rules );

			if ( $is_covered ) {
				$finding['recommended_action'] = __( 'Already managed by Consently blocking rules.', 'consently' );
				$no_action[] = $finding;
			} else {
				$finding['recommended_action'] = $this->get_recommended_action( $finding );
				$needs_attention[] = $finding;
			}
		}

		// Flag new cookies since previous scan.
		$previous_cookies = get_option( 'consently_previous_scan_cookies', array() );
		if ( ! is_array( $previous_cookies ) ) {
			$previous_cookies = array();
		}

		foreach ( $merged as &$cookie ) {
			$cookie_name      = isset( $cookie['name'] ) ? $cookie['name'] : '';
			$cookie['is_new'] = ! empty( $cookie_name ) && ! empty( $previous_cookies ) && ! in_array( $cookie_name, $previous_cookies, true );
		}
		unset( $cookie );

		// Only update previous-scan baseline and clear active scan state for the
		// currently running scan, not when re-viewing historical results.
		$active_scan   = get_option( 'consently_active_scan', null );
		$is_active_scan = $active_scan && isset( $active_scan['scan_id'] ) && $active_scan['scan_id'] === $scan_id;

		if ( $is_active_scan ) {
			// Store current cookie names for next comparison.
			$current_cookie_names = array();
			foreach ( $merged as $c ) {
				if ( ! empty( $c['name'] ) ) {
					$current_cookie_names[] = $c['name'];
				}
			}
			update_option( 'consently_previous_scan_cookies', array_unique( $current_cookie_names ) );
		}

		// Save to scan history (keep last 5).
		$history = get_option( 'consently_scan_history', array() );
		if ( ! is_array( $history ) ) {
			$history = array();
		}

		$storage_items    = isset( $remote_data['storage'] ) ? $remote_data['storage'] : array();
		$scripts_items    = isset( $remote_data['thirdPartyScripts'] ) ? $remote_data['thirdPartyScripts'] : array();
		$pixels_items     = isset( $remote_data['trackingPixels'] ) ? $remote_data['trackingPixels'] : array();
		$trackers_items   = isset( $remote_data['trackers'] ) ? $remote_data['trackers'] : array();
		$iframes_items    = isset( $remote_data['iframes'] ) ? $remote_data['iframes'] : array();
		$tag_mgr_items    = isset( $remote_data['tagManagers'] ) ? $remote_data['tagManagers'] : array();

		$total_items = count( $merged ) + count( $storage_items ) + count( $scripts_items )
			+ count( $pixels_items ) + count( $trackers_items ) + count( $iframes_items ) + count( $tag_mgr_items );

		// Add new entry or update item_count for existing entry.
		$already_recorded = false;
		foreach ( $history as $idx => $entry ) {
			if ( isset( $entry['scan_id'] ) && $entry['scan_id'] === $scan_id ) {
				$already_recorded            = true;
				$history[ $idx ]['item_count'] = $total_items;
				break;
			}
		}

		if ( ! $already_recorded ) {
			$history[] = array(
				'date'       => current_time( 'mysql' ),
				'status'     => isset( $remote_data['status'] ) ? $remote_data['status'] : 'COMPLETED',
				'item_count' => $total_items,
				'scan_id'    => $scan_id,
			);

			$history = array_slice( $history, -5 );
		}

		update_option( 'consently_scan_history', $history );

		// Clear active scan and scan notices only for the current scan.
		if ( $is_active_scan ) {
			delete_option( 'consently_active_scan' );
			delete_transient( 'consently_rescan_notice' );
			delete_transient( 'consently_autoscan_notice' );
		}

		wp_send_json_success( array(
			'cookies'               => $merged,
			'storage'               => isset( $remote_data['storage'] ) ? $remote_data['storage'] : array(),
			'tracking_pixels'       => isset( $remote_data['trackingPixels'] ) ? $remote_data['trackingPixels'] : array(),
			'third_party_scripts'   => isset( $remote_data['thirdPartyScripts'] ) ? $remote_data['thirdPartyScripts'] : array(),
			'tag_managers'          => isset( $remote_data['tagManagers'] ) ? $remote_data['tagManagers'] : array(),
			'iframes'               => isset( $remote_data['iframes'] ) ? $remote_data['iframes'] : array(),
			'trackers'              => isset( $remote_data['trackers'] ) ? $remote_data['trackers'] : array(),
			'scripts_before_consently' => isset( $remote_data['scriptsBeforeConsently'] ) ? $remote_data['scriptsBeforeConsently'] : array(),
			'consently_position'    => array(
				'found'        => isset( $remote_data['consentlyFound'] ) ? $remote_data['consentlyFound'] : false,
				'position'     => isset( $remote_data['consentlyPosition'] ) ? $remote_data['consentlyPosition'] : -1,
				'loaded_first' => isset( $remote_data['consentlyLoadedFirst'] ) ? $remote_data['consentlyLoadedFirst'] : false,
			),
			'findings'              => array(
				'needs_attention' => $needs_attention,
				'no_action'       => $no_action,
			),
			'scan_metadata'         => array(
				'status'        => isset( $remote_data['status'] ) ? $remote_data['status'] : '',
				'scan_duration' => isset( $remote_data['scanDuration'] ) ? $remote_data['scanDuration'] : 0,
				'total_cookies' => count( $merged ),
				'warnings'      => isset( $remote_data['warnings'] ) ? $remote_data['warnings'] : array(),
				'skipped_urls'  => isset( $remote_data['skippedUrls'] ) ? $remote_data['skippedUrls'] : array(),
			),
			'existing_cookies'      => $this->get_existing_cookie_names( $site_id ),
		) );
	}

	/**
	 * Get existing cookies from the Consently cookie manager.
	 *
	 * Returns a map of lowercase cookie name to cookie data (name + category)
	 * so the UI can display up-to-date categories from the manager.
	 *
	 * @param string $site_id Site ID.
	 * @return array Associative array of lowercase name => { name, category }.
	 */
	private function get_existing_cookie_names( $site_id ) {
		$result = $this->api->get_cookies( $site_id );

		if ( ! $result['success'] ) {
			return array();
		}

		$data    = $result['data'];
		$cookies = isset( $data['cookies'] ) ? $data['cookies'] : $data;
		$map     = array();

		if ( is_array( $cookies ) ) {
			foreach ( $cookies as $cookie ) {
				if ( isset( $cookie['name'] ) ) {
					$name         = strtolower( $cookie['name'] );
					$map[ $name ] = array(
						'name'     => $cookie['name'],
						'category' => isset( $cookie['category'] ) ? $cookie['category'] : 'UNCLASSIFIED',
					);
				}
			}
		}

		return $map;
	}

	/**
	 * Check if a finding is covered by existing blocking rules.
	 *
	 * @param array $finding        Local finding.
	 * @param array $blocking_rules Blocking rules from site config.
	 * @return bool
	 */
	private function is_finding_covered_by_blocking_rules( $finding, $blocking_rules ) {
		if ( empty( $blocking_rules ) || ! is_array( $blocking_rules ) ) {
			return false;
		}

		$finding_name = strtolower( isset( $finding['name'] ) ? $finding['name'] : '' );
		$finding_slug = strtolower( isset( $finding['plugin_slug'] ) ? $finding['plugin_slug'] : '' );

		// Flatten blocking rules to a searchable string.
		$rules_json = strtolower( wp_json_encode( $blocking_rules ) );

		// Check if the finding's service name or plugin slug appears in blocking rules.
		if ( ! empty( $finding_name ) && strpos( $rules_json, $finding_name ) !== false ) {
			return true;
		}

		if ( ! empty( $finding_slug ) && strpos( $rules_json, $finding_slug ) !== false ) {
			return true;
		}

		return false;
	}

	/**
	 * Generate a specific recommended action for a finding.
	 *
	 * @param array $finding Local finding.
	 * @return string Recommended action text.
	 */
	private function get_recommended_action( $finding ) {
		$name     = isset( $finding['name'] ) ? $finding['name'] : '';
		$category = isset( $finding['category'] ) ? $finding['category'] : '';

		if ( 'essential' === $category ) {
			return sprintf(
				/* translators: %s: service name */
				__( '%s is essential and does not need blocking.', 'consently' ),
				$name
			);
		}

		return sprintf(
			/* translators: %s: service name */
			__( 'Add %s to your Consently blocking rules to manage consent for this tracker.', 'consently' ),
			$name
		);
	}

	/**
	 * AJAX handler: Clear plugin cache.
	 */
	public function ajax_clear_cache() {
		check_ajax_referer( 'consently_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'consently' ) ) );
		}

		$this->api->clear_cache();

		wp_send_json_success( array( 'message' => __( 'Cache cleared successfully.', 'consently' ) ) );
	}

	/**
	 * AJAX handler: Dismiss an admin notice.
	 */
	public function ajax_dismiss_notice() {
		check_ajax_referer( 'consently_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'consently' ) ) );
		}

		$notice_id = isset( $_POST['notice_id'] ) ? sanitize_text_field( wp_unslash( $_POST['notice_id'] ) ) : '';

		if ( empty( $notice_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Notice ID is required.', 'consently' ) ) );
		}

		$dismissed = get_option( 'consently_dismissed_notices', array() );

		if ( ! is_array( $dismissed ) ) {
			$dismissed = array();
		}

		if ( ! in_array( $notice_id, $dismissed, true ) ) {
			$dismissed[] = $notice_id;
			update_option( 'consently_dismissed_notices', $dismissed );
		}

		wp_send_json_success( array( 'message' => __( 'Notice dismissed.', 'consently' ) ) );
	}

	/**
	 * AJAX handler: Clear active scan state.
	 */
	public function ajax_clear_active_scan() {
		check_ajax_referer( 'consently_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'consently' ) ) );
		}

		delete_option( 'consently_active_scan' );
		wp_send_json_success();
	}

	/**
	 * AJAX handler: Add a cookie to the Consently cookie manager.
	 */
	public function ajax_add_cookie() {
		check_ajax_referer( 'consently_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'consently' ) ) );
		}

		$site_id = get_option( 'consently_site_id', '' );
		if ( empty( $site_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Site is not connected.', 'consently' ) ) );
		}

		$cookie_data = array(
			'name'           => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
			'category'       => strtoupper( isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : 'UNCLASSIFIED' ),
			'creationSource' => 'SCAN',
		);

		if ( empty( $cookie_data['name'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Cookie name is required.', 'consently' ) ) );
		}

		// Optional fields.
		$optional_fields = array( 'domain', 'storageType', 'vendor', 'description', 'expiration' );
		foreach ( $optional_fields as $field ) {
			if ( isset( $_POST[ $field ] ) && '' !== $_POST[ $field ] ) {
				$cookie_data[ $field ] = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
			}
		}

		if ( isset( $_POST['isThirdParty'] ) ) {
			$cookie_data['isThirdParty'] = (bool) $_POST['isThirdParty'];
		}

		$result = $this->api->add_cookie( $site_id, $cookie_data );

		if ( $result['success'] ) {
			wp_send_json_success( $result['data'] );
		} else {
			$error = isset( $result['error'] ) ? $result['error'] : __( 'Failed to add cookie.', 'consently' );
			wp_send_json_error( array( 'message' => $error ) );
		}
	}
}
