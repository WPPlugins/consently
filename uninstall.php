<?php
/**
 * Consently uninstall handler.
 *
 * Removes all plugin data when the plugin is deleted (not just deactivated).
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete all Consently options for a single site.
 */
function consently_delete_site_options() {
	$options = array(
		'consently_api_key',
		'consently_site_id',
		'consently_banner_id',
		'consently_account_email',
		'consently_plan_tier',
		'consently_connection_status',
		'consently_known_domains',
		'consently_test_mode',
		'consently_skip_admins',
		'consently_auto_scan',
		'consently_admin_bar_count',
		'consently_gcm_enabled',
		'consently_wp_consent_api',
		'consently_scan_history',
		'consently_dismissed_notices',
		'consently_active_scan',
		'consently_previous_scan_cookies',
		'consently_gcm_defaults',
	);

	foreach ( $options as $option ) {
		delete_option( $option );
	}

	// Delete transients.
	delete_transient( 'consently_site_config_cache' );
	delete_transient( 'consently_version_cache' );
	delete_transient( 'consently_jurisdictions_cache' );
	delete_transient( 'consently_cache_compat_status' );
	delete_transient( 'consently_rescan_notice' );
	delete_transient( 'consently_autoscan_notice' );
	delete_transient( 'consently_domain_sync_failed' );

	// Twice-daily site config refresh (Consently_Api::REFRESH_HOOK).
	wp_clear_scheduled_hook( 'consently_refresh_site_config' );
}

// Handle multisite.
if ( is_multisite() ) {
	// Delete network-wide option.
	delete_site_option( 'consently_network_api_key' );

	// Delete options for each site.
	$consently_sites = get_sites( array( 'number' => 0 ) );
	foreach ( $consently_sites as $consently_site ) {
		switch_to_blog( $consently_site->blog_id );
		consently_delete_site_options();
		restore_current_blog();
	}
} else {
	consently_delete_site_options();
}
