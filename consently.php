<?php
/**
 * Plugin Name:       Consently - Cookie Consent & Compliance
 * Description:       GDPR, CCPA, POPIA & TCF v2.3 compliant cookie consent banner powered by Consently. Manage cookie consent, script blocking, and privacy compliance from your Consently dashboard.
 * Version:           1.0.14
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author:            Consently
 * Author URI:        https://consently.net
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       consently
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CONSENTLY_VERSION', '1.0.14' );
define( 'CONSENTLY_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CONSENTLY_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CONSENTLY_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'CONSENTLY_PLUGIN_FILE', __FILE__ );
define( 'CONSENTLY_API_URL', 'https://api.consently.net/api' );
define( 'CONSENTLY_CDN_URL', 'https://app.consently.net' );
define( 'CONSENTLY_DASHBOARD_URL', 'https://app.consently.net' );

require_once CONSENTLY_PLUGIN_DIR . 'includes/class-consently.php';

/**
 * Plugin activation.
 */
function consently_activate() {
	add_option( 'consently_api_key', '' );
	add_option( 'consently_site_id', '' );
	add_option( 'consently_banner_id', '' );
	add_option( 'consently_account_email', '' );
	add_option( 'consently_plan_tier', '' );
	add_option( 'consently_connection_status', 'disconnected' );
	add_option( 'consently_test_mode', '0' );
	add_option( 'consently_skip_admins', '0' );
	add_option( 'consently_auto_scan', '0' );
	add_option( 'consently_admin_bar_count', '0' );
	add_option( 'consently_gcm_enabled', '1' );
	add_option( 'consently_wp_consent_api', '1' );
	add_option( 'consently_scan_history', array() );
	add_option( 'consently_dismissed_notices', array() );

	// A site reactivated with its connection kept starts refreshing again.
	Consently_Api::sync_refresh_schedule();
}

/**
 * Plugin deactivation.
 */
function consently_deactivate() {
	delete_transient( 'consently_site_config_cache' );
	delete_transient( 'consently_version_cache' );
	delete_transient( 'consently_jurisdictions_cache' );
	Consently_Api::unschedule_refresh();
}

register_activation_hook( __FILE__, 'consently_on_activate' );
register_deactivation_hook( __FILE__, 'consently_on_deactivate' );

/**
 * Handle plugin activation for both single-site and multisite.
 *
 * @param bool $network_wide Whether the plugin is being activated network-wide.
 */
function consently_on_activate( $network_wide = false ) {
	if ( is_multisite() && $network_wide ) {
		$sites = get_sites( array( 'number' => 0 ) );
		foreach ( $sites as $site ) {
			switch_to_blog( $site->blog_id );
			consently_activate();
			restore_current_blog();
		}
	} else {
		consently_activate();
	}
}

/**
 * Handle plugin deactivation for both single-site and multisite.
 *
 * Each site has its own WP-Cron schedule, so a network-wide deactivation clears
 * every site's refresh event, as activation sets up every site.
 *
 * @param bool $network_wide Whether the plugin is being deactivated network-wide.
 */
function consently_on_deactivate( $network_wide = false ) {
	if ( is_multisite() && $network_wide ) {
		$sites = get_sites( array( 'number' => 0 ) );
		foreach ( $sites as $site ) {
			switch_to_blog( $site->blog_id );
			consently_deactivate();
			restore_current_blog();
		}
	} else {
		consently_deactivate();
	}
}

$consently = new Consently();
$consently->run();
