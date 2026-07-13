<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Consently_Public {

	/**
	 * Script handle for the Consently banner.
	 *
	 * @var string
	 */
	const SCRIPT_HANDLE = 'consently-banner';

	public function register_hooks() {
		if ( is_admin() ) {
			return;
		}

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ), 1 );
		add_filter( 'script_loader_tag', array( $this, 'filter_script_tag' ), 10, 2 );
	}

	/**
	 * Enqueue the Consently banner script in the correct order.
	 *
	 * The banner script is enqueued in the document <head>. The Google Consent
	 * Mode v2 defaults are attached as a "before" inline script and the WP
	 * Consent API bridge as an "after" inline script, so WordPress emits them
	 * as one contiguous block in this guaranteed order:
	 *
	 * 1. Google Consent Mode v2 defaults (deny-all before any Google tag)
	 * 2. Consently CDN script (the banner)
	 * 3. WP Consent API bridge (translates consent events)
	 */
	public function enqueue_scripts() {
		$banner_id = get_option( 'consently_banner_id', '' );

		if ( empty( $banner_id ) ) {
			return;
		}

		// Skip for admins if setting is enabled.
		if ( get_option( 'consently_skip_admins' ) === '1' && current_user_can( 'manage_options' ) ) {
			return;
		}

		$banner_id = sanitize_text_field( $banner_id );
		$test_mode = get_option( 'consently_test_mode', '0' ) === '1';

		// Register and enqueue the Consently banner script from the CDN.
		// The version is the plugin version, used purely as a cache-bust token
		// (consently.js is an evergreen CDN asset with its own versioning).
		// $in_footer is false so the script prints in <head>, ahead of trackers.
		wp_register_script(
			self::SCRIPT_HANDLE,
			CONSENTLY_CDN_URL . '/consently.js',
			array(),
			CONSENTLY_VERSION,
			false
		);
		wp_enqueue_script( self::SCRIPT_HANDLE );

		// Stash the banner attributes for the script_loader_tag filter.
		wp_script_add_data( self::SCRIPT_HANDLE, 'consently_banner_id', $banner_id );
		wp_script_add_data( self::SCRIPT_HANDLE, 'consently_test_mode', $test_mode );

		// 1. Google Consent Mode v2 defaults - emitted before the banner script.
		if ( get_option( 'consently_gcm_enabled', '1' ) === '1' ) {
			wp_add_inline_script( self::SCRIPT_HANDLE, $this->get_gcm_defaults_js(), 'before' );
		}

		// 3. WP Consent API bridge - emitted after the banner script.
		if ( get_option( 'consently_wp_consent_api', '1' ) === '1' ) {
			wp_add_inline_script( self::SCRIPT_HANDLE, $this->get_consent_bridge_js(), 'after' );
		}
	}

	/**
	 * Add Consently data attributes to the enqueued banner script tag.
	 *
	 * @param string $tag    The full <script> HTML tag.
	 * @param string $handle The script handle being filtered.
	 * @return string Modified tag for the Consently handle, untouched otherwise.
	 */
	public function filter_script_tag( $tag, $handle ) {
		if ( self::SCRIPT_HANDLE !== $handle ) {
			return $tag;
		}

		$banner_id = wp_scripts()->get_data( self::SCRIPT_HANDLE, 'consently_banner_id' );
		$test_mode = wp_scripts()->get_data( self::SCRIPT_HANDLE, 'consently_test_mode' );

		if ( empty( $banner_id ) ) {
			return $tag;
		}

		$attrs = ' data-bannerid="' . esc_attr( $banner_id ) . '"';
		if ( $test_mode ) {
			$attrs .= ' data-testmode="true"';
		}

		// $tag holds the "before" inline script, the src tag and the "after" inline
		// script concatenated together, so match on src to land the attributes on
		// the consently.js tag rather than on the inline script that precedes it.
		return preg_replace( '#(<script\b[^>]*\bsrc=[^>]*?)(\s*/?>)#i', '$1' . $attrs . '$2', $tag, 1 );
	}

	/**
	 * Build the Google Consent Mode v2 default settings script.
	 *
	 * Must appear before any Google tag (analytics, ads, etc.).
	 *
	 * @return string JavaScript body (no <script> wrapper).
	 */
	private function get_gcm_defaults_js() {
		return <<<'JS'
/* Consently: Google Consent Mode v2 Defaults */
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('consent', 'default', {
	'ad_storage': 'denied',
	'ad_user_data': 'denied',
	'ad_personalization': 'denied',
	'analytics_storage': 'denied',
	'functionality_storage': 'denied',
	'personalization_storage': 'denied',
	'security_storage': 'granted',
	'wait_for_update': 500
});
gtag('set', 'ads_data_redaction', true);
gtag('set', 'url_passthrough', true);
JS;
	}

	/**
	 * Build the WP Consent API bridge script.
	 *
	 * Translates Consently consent events into WP Consent API calls.
	 *
	 * @return string JavaScript body (no <script> wrapper).
	 */
	private function get_consent_bridge_js() {
		return <<<'JS'
/* Consently: WP Consent API Bridge */
(function() {
	var categoryMap = {
		'analytics': 'statistics',
		'advertising': 'marketing',
		'performance': 'statistics',
		'social': 'marketing',
		'essential': 'functional',
		'unclassified': 'functional'
	};

	function updateWpConsent(detail) {
		if (typeof wp_set_consent !== 'function') return;

		var categories = (detail && detail.cookie && detail.cookie.categories) || {};

		Object.keys(categoryMap).forEach(function(consentlyCategory) {
			var wpCategory = categoryMap[consentlyCategory];
			var granted = categories[consentlyCategory] === true ||
				(Array.isArray(categories) && categories.indexOf(consentlyCategory) !== -1);
			wp_set_consent(wpCategory, granted ? 'allow' : 'deny');
		});
	}

	window.addEventListener('cc:onFirstConsent', function(e) { updateWpConsent(e.detail); });
	window.addEventListener('cc:onConsent', function(e) { updateWpConsent(e.detail); });
	window.addEventListener('cc:onChange', function(e) { updateWpConsent(e.detail); });
})();
JS;
	}
}
