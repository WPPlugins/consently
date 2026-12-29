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

	/**
	 * Option holding the Google Consent Mode defaults from the site configuration.
	 *
	 * @var string
	 */
	const GCM_DEFAULTS_OPTION = 'consently_gcm_defaults';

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
	 * 1. Google Consent Mode v2 defaults (before any Google tag)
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
		$defaults = self::get_gcm_defaults();
		$commands = array( self::gcm_consent_state( $defaults['default'] ) );

		if ( null !== $defaults['override'] ) {
			$commands[] = self::gcm_consent_state( $defaults['override']['state'], $defaults['override']['regions'] );
		}

		$js  = "/* Consently: Google Consent Mode v2 Defaults */\n";
		$js .= "window.dataLayer = window.dataLayer || [];\n";
		$js .= "function gtag(){dataLayer.push(arguments);}\n";
		foreach ( $commands as $command ) {
			$js .= "gtag('consent', 'default', " . wp_json_encode( $command ) . ");\n";
		}
		$js .= "gtag('set', 'ads_data_redaction', true);\n";
		$js .= "gtag('set', 'url_passthrough', true);";

		return $js;
	}

	/**
	 * One gtag('consent', 'default') argument: every consent type in one state.
	 *
	 * @param string $state   'granted' or 'denied'.
	 * @param array  $regions ISO 3166 codes the command is limited to, or none for everyone.
	 * @return array
	 */
	private static function gcm_consent_state( $state, $regions = array() ) {
		$command = array(
			'ad_storage'              => $state,
			'ad_user_data'            => $state,
			'ad_personalization'      => $state,
			'analytics_storage'       => $state,
			'functionality_storage'   => $state,
			'personalization_storage' => $state,
			'security_storage'        => 'granted',
		);

		// Google tags wait for the banner's update only where consent starts denied.
		if ( 'denied' === $state ) {
			$command['wait_for_update'] = 500;
		}

		if ( ! empty( $regions ) ) {
			$command['region'] = array_values( $regions );
		}

		return $command;
	}

	/**
	 * The Consent Mode defaults to print: those stored from the site configuration,
	 * or denied everywhere until the site configuration has been read.
	 *
	 * @return array { default: string, override: array|null }
	 */
	public static function get_gcm_defaults() {
		$stored = self::sanitize_gcm_defaults( get_option( self::GCM_DEFAULTS_OPTION, null ) );

		return null !== $stored ? $stored : array(
			'default'  => 'denied',
			'override' => null,
		);
	}

	/**
	 * Store the Consent Mode defaults from a site configuration response.
	 *
	 * The API works them out from the banner's privacy laws and Consent Mode settings,
	 * so they match what consently.js sends each visitor: for example, granted in the
	 * US where the opt-out banner shows, and denied in South Africa under POPIA. They
	 * are kept in an option because the front end makes no API calls. A response
	 * without them (an older API, or no banner) removes the stored ones, so the
	 * front end goes back to denied everywhere.
	 *
	 * @param array $config Site configuration from the API.
	 */
	public static function store_gcm_defaults( $config ) {
		$defaults = is_array( $config ) && isset( $config['consent_mode_defaults'] )
			? self::sanitize_gcm_defaults( $config['consent_mode_defaults'] )
			: null;

		if ( null === $defaults ) {
			delete_option( self::GCM_DEFAULTS_OPTION );
			return;
		}

		update_option( self::GCM_DEFAULTS_OPTION, $defaults );
	}

	/**
	 * Check the shape of stored or received Consent Mode defaults.
	 *
	 * @param mixed $raw Defaults as the API sends them.
	 * @return array|null The defaults, or null when they are missing or malformed.
	 */
	public static function sanitize_gcm_defaults( $raw ) {
		$states = array( 'granted', 'denied' );

		if ( ! is_array( $raw ) || ! isset( $raw['default'] ) || ! in_array( $raw['default'], $states, true ) ) {
			return null;
		}

		$override = null;
		if ( isset( $raw['override'] ) && is_array( $raw['override'] ) ) {
			$state   = isset( $raw['override']['state'] ) ? $raw['override']['state'] : '';
			$regions = isset( $raw['override']['regions'] ) && is_array( $raw['override']['regions'] )
				? $raw['override']['regions']
				: array();

			if ( ! in_array( $state, $states, true ) ) {
				return null;
			}

			foreach ( $regions as $region ) {
				if ( ! is_string( $region ) || ! preg_match( '/^[A-Z]{2}(-[A-Z0-9]{1,3})?$/', $region ) ) {
					return null;
				}
			}

			if ( ! empty( $regions ) ) {
				$override = array(
					'state'   => $state,
					'regions' => array_values( $regions ),
				);
			}
		}

		return array(
			'default'  => $raw['default'],
			'override' => $override,
		);
	}

	/**
	 * Build the WP Consent API bridge script.
	 *
	 * Translates Consently consent events into WP Consent API calls.
	 *
	 * Besides writing the consent categories, the bridge also defines the
	 * consent type (window.wp_consent_type) and dispatches
	 * `wp_consent_type_defined`. Because we register a waitfor hook, consumers
	 * such as Google Site Kit skip reading stored consent on DOMContentLoaded
	 * and wait for that event instead. Without it, a returning visitor's saved
	 * consent never reaches them: wp_set_consent() writes the same cookie values
	 * again, so WP Consent API sends no change event either.
	 *
	 * @return string JavaScript body (no <script> wrapper).
	 */
	private function get_consent_bridge_js() {
		return <<<'JS'
/* Consently: WP Consent API Bridge */
(function() {
	// Several Consently categories share one WP Consent API category. The WP
	// category is granted when ANY of its Consently categories is granted.
	var categoryMap = {
		'analytics': 'statistics',
		'advertising': 'marketing',
		'performance': 'statistics',
		'social': 'marketing',
		'essential': 'functional',
		'unclassified': 'functional'
	};
	var typeDefined = false;

	function isGranted(categories, name) {
		return Array.isArray(categories) ? categories.indexOf(name) !== -1 : categories[name] === true;
	}

	function updateWpConsent(detail) {
		var categories = (detail && detail.cookie && detail.cookie.categories) || {};

		window.wp_consent_type = 'optin';

		if (typeof wp_set_consent === 'function') {
			var wpConsent = {};
			Object.keys(categoryMap).forEach(function(consentlyCategory) {
				var wpCategory = categoryMap[consentlyCategory];
				wpConsent[wpCategory] = wpConsent[wpCategory] || isGranted(categories, consentlyCategory);
			});
			Object.keys(wpConsent).forEach(function(wpCategory) {
				wp_set_consent(wpCategory, wpConsent[wpCategory] ? 'allow' : 'deny');
			});
		}

		// Once per page load, after the cookies are written, so listeners read
		// the restored state.
		if (!typeDefined) {
			typeDefined = true;
			document.dispatchEvent(new CustomEvent('wp_consent_type_defined'));
		}
	}

	// This script runs in <head>, but WP Consent API and its consumers load in
	// the footer. Hold back an early consent event until they exist.
	function handle(e) {
		var detail = e.detail;
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', function() { updateWpConsent(detail); });
		} else {
			updateWpConsent(detail);
		}
	}

	window.addEventListener('cc:onFirstConsent', handle);
	window.addEventListener('cc:onConsent', handle);
	window.addEventListener('cc:onChange', handle);
})();
JS;
	}
}
