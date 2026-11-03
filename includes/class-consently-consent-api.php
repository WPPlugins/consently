<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Consently_Consent_Api {

	/**
	 * Category mapping: Consently -> WP Consent API.
	 *
	 * @var array
	 */
	private static $category_map = array(
		'analytics'   => 'statistics',
		'marketing'   => 'marketing',
		'advertising' => 'marketing',
		'functional'  => 'functional',
		'performance' => 'statistics',
		'social'      => 'marketing',
		'essential'   => 'functional',
	);

	public function register_hooks() {
		// Register as WP Consent API provider.
		add_filter( 'wp_consent_api_registered_' . CONSENTLY_PLUGIN_BASENAME, '__return_true' );

		// Declare consent type (optin = deny by default, GDPR-style).
		add_filter( 'wp_get_consent_type', array( $this, 'set_consent_type' ) );

		// Tell WP Consent API which JS event signals CMP readiness.
		add_filter( 'wp_consent_api_waitfor_consent_hook', array( $this, 'set_waitfor_consent_hook' ) );

		// Set consent state in PHP before page renders if visitor has existing consent.
		add_action( 'template_redirect', array( $this, 'set_php_consent' ) );
	}

	/**
	 * Set the consent type for WP Consent API.
	 *
	 * @param string $type Current consent type.
	 * @return string Consent type.
	 */
	public function set_consent_type( $type ) {
		return 'optin';
	}

	/**
	 * Tell WP Consent API which JS event to wait for.
	 *
	 * @param string $hook Current waitfor hook.
	 * @return string JavaScript event name.
	 */
	public function set_waitfor_consent_hook( $hook ) {
		return 'cc:onConsent';
	}

	/**
	 * Set consent state in PHP if the visitor has already consented.
	 * This ensures plugins querying consent in PHP get the correct state
	 * even before JavaScript runs.
	 */
	public function set_php_consent() {
		if ( ! function_exists( 'wp_set_consent' ) ) {
			return;
		}

		// Check for Consently consent cookie.
		// The cookie name follows the pattern: cc_cookie
		$cookie_name = 'cc_cookie';

		if ( ! isset( $_COOKIE[ $cookie_name ] ) ) {
			return;
		}

		// The cookie holds a JSON document; it is sanitized field-by-field
		// after decoding (see the categories normalization below).
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$consent_data = json_decode( wp_unslash( $_COOKIE[ $cookie_name ] ), true );

		if ( ! is_array( $consent_data ) || ! isset( $consent_data['categories'] ) || ! is_array( $consent_data['categories'] ) ) {
			return;
		}

		// Normalize and sanitize the category data from the cookie. It may be a
		// list of granted category slugs, or a map of category slug => bool.
		$categories = array();
		foreach ( $consent_data['categories'] as $key => $value ) {
			if ( is_int( $key ) ) {
				// List form: the value is a category slug.
				$categories[] = sanitize_key( $value );
			} else {
				// Map form: the key is a category slug, the value a boolean.
				$categories[ sanitize_key( $key ) ] = (bool) $value;
			}
		}

		// Several Consently categories share one WP Consent API category; the WP
		// category is granted when ANY of them is. Resolve every category first,
		// so a later denied category cannot overwrite an earlier grant.
		$wp_consent = array();
		foreach ( self::$category_map as $consently_cat => $wp_cat ) {
			if ( 'essential' === $consently_cat ) {
				continue; // Always allowed, no signal needed.
			}

			// Categories could be a list of granted category names
			// or an associative array of category => bool.
			if ( isset( $categories[ $consently_cat ] ) ) {
				$granted = (bool) $categories[ $consently_cat ];
			} else {
				$granted = in_array( $consently_cat, $categories, true );
			}

			$wp_consent[ $wp_cat ] = ! empty( $wp_consent[ $wp_cat ] ) || $granted;
		}

		foreach ( $wp_consent as $wp_cat => $granted ) {
			wp_set_consent( $wp_cat, $granted ? 'allow' : 'deny' );
		}
	}

}
