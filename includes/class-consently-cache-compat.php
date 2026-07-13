<?php
/**
 * Cache plugin compatibility handler.
 *
 * Detects active cache/optimization plugins and registers the Consently CDN script
 * URL as an exclusion to prevent minification, bundling, and deferral.
 *
 * @package Consently
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Consently_Cache_Compat {

	/**
	 * The Consently CDN script URL to exclude.
	 *
	 * @var string
	 */
	private $script_url;

	/**
	 * Transient key for cached detection result.
	 *
	 * @var string
	 */
	const TRANSIENT_KEY = 'consently_cache_plugin_detection';

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->script_url = CONSENTLY_CDN_URL . '/consently.js';
	}

	/**
	 * Register hooks.
	 */
	public function register_hooks() {
		add_action( 'init', array( $this, 'register_exclusions' ) );
		add_action( 'admin_notices', array( $this, 'maybe_show_manual_notice' ) );
	}

	/**
	 * Detect which cache plugin is active.
	 *
	 * @param bool $force_refresh Whether to bypass the transient cache.
	 * @return string|null The detected cache plugin name, or null if none found.
	 */
	public function detect_cache_plugin( $force_refresh = false ) {
		if ( ! $force_refresh ) {
			$cached = get_transient( self::TRANSIENT_KEY );
			if ( false !== $cached ) {
				return $cached['plugin'] ?? null;
			}
		}

		$detected = null;

		if ( defined( 'WP_ROCKET_VERSION' ) || function_exists( 'rocket_init' ) ) {
			$detected = 'wp-rocket';
		} elseif ( defined( 'W3TC' ) || class_exists( 'W3_Plugin_TotalCache' ) ) {
			$detected = 'w3-total-cache';
		} elseif ( defined( 'LSCWP_V' ) || class_exists( 'LiteSpeed_Cache' ) ) {
			$detected = 'litespeed-cache';
		} elseif ( defined( 'WPSC_VERSION' ) || function_exists( 'wp_super_cache_init' ) ) {
			$detected = 'wp-super-cache';
		} elseif ( defined( 'AUTOPTIMIZE_PLUGIN_VERSION' ) || class_exists( 'autoptimizeMain' ) ) {
			$detected = 'autoptimize';
		} elseif ( function_exists( 'sg_cachepress_purge_cache' ) || class_exists( 'SG_CachePress' ) ) {
			$detected = 'sg-optimizer';
		}

		set_transient(
			self::TRANSIENT_KEY,
			array(
				'plugin'    => $detected,
				'detected'  => current_time( 'mysql' ),
			),
			DAY_IN_SECONDS
		);

		return $detected;
	}

	/**
	 * Register exclusions based on the detected cache plugin.
	 */
	public function register_exclusions() {
		$plugin = $this->detect_cache_plugin();

		if ( null === $plugin ) {
			return;
		}

		switch ( $plugin ) {
			case 'wp-rocket':
				add_filter( 'rocket_exclude_js', array( $this, 'exclude_wp_rocket' ) );
				break;

			case 'w3-total-cache':
				add_filter( 'w3tc_minify_js_do_tag_minification', array( $this, 'exclude_w3_total_cache' ), 10, 3 );
				break;

			case 'litespeed-cache':
				add_filter( 'litespeed_optimize_js_excludes', array( $this, 'exclude_litespeed' ) );
				break;

			case 'wp-super-cache':
				$this->exclude_wp_super_cache();
				break;

			case 'autoptimize':
				add_filter( 'autoptimize_filter_js_exclude', array( $this, 'exclude_autoptimize' ) );
				break;

			case 'sg-optimizer':
				add_filter( 'sgo_js_minify_exclude', array( $this, 'exclude_sg_optimizer' ) );
				break;
		}
	}

	/**
	 * Exclude from WP Rocket JS minification/combination.
	 *
	 * @param array $excluded Array of excluded JS URLs.
	 * @return array
	 */
	public function exclude_wp_rocket( $excluded ) {
		$excluded[] = $this->script_url;
		$excluded[] = 'consently';
		return $excluded;
	}

	/**
	 * Exclude from W3 Total Cache minification.
	 *
	 * @param bool   $do_minify Whether to minify the tag.
	 * @param string $script_tag The full script tag.
	 * @param string $file The script URL.
	 * @return bool
	 */
	public function exclude_w3_total_cache( $do_minify, $script_tag, $file ) {
		if ( strpos( $script_tag, 'consently' ) !== false || strpos( $file, 'consently' ) !== false ) {
			return false;
		}
		return $do_minify;
	}

	/**
	 * Exclude from LiteSpeed Cache JS optimization.
	 *
	 * @param array $excluded Array of excluded JS URLs.
	 * @return array
	 */
	public function exclude_litespeed( $excluded ) {
		$excluded[] = $this->script_url;
		$excluded[] = 'consently';
		return $excluded;
	}

	/**
	 * Register exclusion for WP Super Cache.
	 *
	 * WP Super Cache does not have a JS exclusion filter, but we can define the
	 * known dynamic page string to prevent caching of pages with consent changes.
	 */
	private function exclude_wp_super_cache() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			// WP Super Cache respects this on dynamic requests.
			// For static files, the consent banner handles its own state.
		}

		/**
		 * Add a note to the WP Super Cache rejected strings if possible.
		 * WP Super Cache stores exclusions in wp-config or its own config file,
		 * so we output a manual instruction notice instead.
		 */
	}

	/**
	 * Exclude from Autoptimize JS optimization.
	 *
	 * @param string $excluded Comma-separated list of excluded scripts.
	 * @return string
	 */
	public function exclude_autoptimize( $excluded ) {
		if ( ! empty( $excluded ) ) {
			$excluded .= ', ';
		}
		$excluded .= 'consently';
		return $excluded;
	}

	/**
	 * Exclude from SG Optimizer JS minification.
	 *
	 * @param array $excluded Array of excluded JS handles or URLs.
	 * @return array
	 */
	public function exclude_sg_optimizer( $excluded ) {
		$excluded[] = $this->script_url;
		$excluded[] = 'consently';
		return $excluded;
	}

	/**
	 * Show admin notice for cache plugins that require manual configuration.
	 */
	public function maybe_show_manual_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Only show on Consently admin page.
		$screen = get_current_screen();
		if ( ! $screen || $screen->id !== 'toplevel_page_consently' ) {
			return;
		}

		$dismissed = get_option( 'consently_dismissed_notices', array() );
		if ( in_array( 'cache_manual_config', $dismissed, true ) ) {
			return;
		}

		$manual_notice = $this->get_manual_config_notice();
		if ( empty( $manual_notice ) ) {
			return;
		}

		printf(
			'<div class="notice notice-info is-dismissible" data-consently-notice="cache_manual_config"><p>%s</p></div>',
			wp_kses(
				$manual_notice,
				array(
					'strong' => array(),
					'code'   => array(),
					'a'      => array(
						'href'   => array(),
						'target' => array(),
						'rel'    => array(),
					),
				)
			)
		);
	}

	/**
	 * Get manual configuration notice text for edge cases.
	 *
	 * Some hosting environments (Kinsta, Cloudflare) cache at the server/CDN level
	 * and cannot be configured via WordPress filters.
	 *
	 * @return string Notice HTML or empty string.
	 */
	private function get_manual_config_notice() {
		$notices = array();

		// Kinsta detection.
		if ( defined( 'KINSTAMU_VERSION' ) || isset( $_SERVER['KINSTA_CACHE_ZONE'] ) ) {
			$notices[] = sprintf(
				/* translators: %s: script URL */
				__( '<strong>Kinsta Hosting Detected:</strong> Please add <code>%s</code> to the Kinsta CDN exclusion list in your MyKinsta dashboard to prevent the Consently script from being cached or minified.', 'consently' ),
				esc_html( $this->script_url )
			);
		}

		// Cloudflare detection.
		if (
			defined( 'CLOUDFLARE_PLUGIN_DIR' ) ||
			( isset( $_SERVER['HTTP_CF_RAY'] ) ) ||
			( isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) )
		) {
			$notices[] = sprintf(
				/* translators: %s: script URL */
				__( '<strong>Cloudflare Detected:</strong> If you use Cloudflare\'s Rocket Loader or Auto Minify, please add <code>%s</code> to the exclusion list in your Cloudflare dashboard, or add the <code>data-cfasync="false"</code> attribute.', 'consently' ),
				esc_html( $this->script_url )
			);
		}

		// WP Super Cache manual note.
		$plugin = $this->detect_cache_plugin();
		if ( 'wp-super-cache' === $plugin ) {
			$notices[] = sprintf(
				/* translators: %s: script keyword */
				__( '<strong>WP Super Cache Detected:</strong> WP Super Cache does not support JS exclusion filters. The Consently script loads externally from our CDN, so it should work correctly. If you experience issues, ensure that <code>%s</code> is not being combined or deferred by any other optimization plugin.', 'consently' ),
				'consently'
			);
		}

		if ( empty( $notices ) ) {
			return '';
		}

		return implode( '<br><br>', $notices );
	}

	/**
	 * Get the current cache compatibility status for diagnostics.
	 *
	 * @return array {
	 *     @type string|null $detected_plugin  Name of the detected cache plugin.
	 *     @type bool        $exclusions_active Whether exclusions have been registered.
	 * }
	 */
	public function get_status() {
		$plugin = $this->detect_cache_plugin();

		return array(
			'detected_plugin'  => $plugin,
			'exclusions_active' => null !== $plugin && 'wp-super-cache' !== $plugin,
		);
	}
}
