<?php
/**
 * Cookie scanner for local WordPress analysis and remote scan integration.
 *
 * Performs local detection of tracking plugins, scripts, and configurations,
 * and merges results with remote scan data from the Consently API.
 *
 * @package Consently
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Consently_Scanner {

	/**
	 * API client instance.
	 *
	 * @var Consently_Api
	 */
	private $api;

	/**
	 * Tracker plugins data.
	 *
	 * @var array
	 */
	private $tracker_plugins = array();

	/**
	 * Tracker domains data.
	 *
	 * @var array
	 */
	private $tracker_domains = array();

	/**
	 * Constructor.
	 *
	 * @param Consently_Api $api API client instance.
	 */
	public function __construct( Consently_Api $api ) {
		$this->api = $api;
		$this->load_tracker_data();
	}

	/**
	 * Register hooks.
	 *
	 * Scanner is invoked via AJAX from admin, so no hooks are needed here.
	 */
	public function register_hooks() {
		// Intentionally empty. Scanning is triggered via AJAX handlers in the admin class.
	}

	/**
	 * Load tracker reference data from data files.
	 */
	private function load_tracker_data() {
		$plugins_file = CONSENTLY_PLUGIN_DIR . 'includes/data/tracker-plugins.php';
		$domains_file = CONSENTLY_PLUGIN_DIR . 'includes/data/tracker-domains.json';

		if ( file_exists( $plugins_file ) ) {
			$this->tracker_plugins = include $plugins_file;
		}

		// Tracker domains are bundled as a plain, local JSON data file. It is
		// reference data only: the scanner string-matches these domain keys
		// against scripts/cookies already present on the site being scanned.
		// The plugin never contacts, loads files from, or sends data to them.
		if ( file_exists( $domains_file ) ) {
			$decoded = wp_json_file_decode( $domains_file, array( 'associative' => true ) );
			if ( is_array( $decoded ) ) {
				$this->tracker_domains = $decoded;
			}
		}
	}

	/**
	 * Run a complete local analysis of the WordPress installation.
	 *
	 * Performs 8 detection methods to identify tracking scripts, cookies,
	 * and related configurations.
	 *
	 * @return array Array of findings, each with type, name, category, plugin_slug, detection_method, details.
	 */
	public function run_local_analysis() {
		$findings = array();

		$findings = array_merge( $findings, $this->detect_plugin_slugs() );
		$findings = array_merge( $findings, $this->detect_script_urls() );
		$findings = array_merge( $findings, $this->detect_plugin_headers() );
		$findings = array_merge( $findings, $this->detect_wp_options() );
		$findings = array_merge( $findings, $this->detect_admin_menu_slugs() );
		$findings = array_merge( $findings, $this->detect_cron_hooks() );
		$findings = array_merge( $findings, $this->detect_transient_keys() );
		$findings = array_merge( $findings, $this->detect_rest_routes() );
		$findings = array_merge( $findings, $this->detect_theme_scripts() );

		// Deduplicate findings by name.
		$unique = array();
		foreach ( $findings as $finding ) {
			$key = sanitize_key( $finding['name'] . '_' . $finding['detection_method'] );
			if ( ! isset( $unique[ $key ] ) ) {
				$unique[ $key ] = $finding;
			}
		}

		return array_values( $unique );
	}

	/**
	 * Detection method 1: Match active plugin slugs against tracker data.
	 *
	 * @return array
	 */
	private function detect_plugin_slugs() {
		$findings = array();
		$active_plugins = get_option( 'active_plugins', array() );

		foreach ( $active_plugins as $plugin_path ) {
			$slug = dirname( $plugin_path );
			if ( '.' === $slug ) {
				$slug = basename( $plugin_path, '.php' );
			}

			if ( isset( $this->tracker_plugins[ $slug ] ) ) {
				$tracker  = $this->tracker_plugins[ $slug ];
				$findings[] = array(
					'type'             => 'plugin',
					'name'             => $tracker['name'],
					'category'         => $tracker['category'],
					'plugin_slug'      => $slug,
					'detection_method' => 'plugin_slug',
					'details'          => sprintf(
						/* translators: %s: plugin slug */
						__( 'Active plugin matched: %s', 'consently' ),
						$slug
					),
				);
			}
		}

		return $findings;
	}

	/**
	 * Detection method 2: Check registered scripts for tracker domain URLs.
	 *
	 * @return array
	 */
	private function detect_script_urls() {
		$findings = array();
		global $wp_scripts;

		if ( ! ( $wp_scripts instanceof WP_Scripts ) ) {
			return $findings;
		}

		foreach ( $wp_scripts->registered as $handle => $script ) {
			if ( empty( $script->src ) ) {
				continue;
			}

			$src_lower = strtolower( $script->src );

			foreach ( $this->tracker_domains as $domain => $tracker ) {
				if ( strpos( $src_lower, strtolower( $domain ) ) !== false ) {
					$findings[] = array(
						'type'             => 'script',
						'name'             => $tracker['name'],
						'category'         => $tracker['category'],
						'plugin_slug'      => '',
						'detection_method' => 'script_url',
						'details'          => sprintf(
							/* translators: 1: script handle, 2: script URL */
							__( 'Script handle "%1$s" loads from tracker domain: %2$s', 'consently' ),
							$handle,
							$script->src
						),
					);
					break; // One match per script is enough.
				}
			}
		}

		return $findings;
	}

	/**
	 * Detection method 3: Read plugin file headers for tracking service mentions.
	 *
	 * @return array
	 */
	private function detect_plugin_headers() {
		$findings = array();
		$active_plugins = get_option( 'active_plugins', array() );

		$tracking_keywords = array(
			'analytics'    => 'analytics',
			'tracking'     => 'analytics',
			'pixel'        => 'advertising',
			'tag manager'  => 'analytics',
			'adwords'      => 'advertising',
			'adsense'      => 'advertising',
			'remarketing'  => 'advertising',
			'retargeting'  => 'advertising',
			'conversion'   => 'advertising',
			'facebook pixel' => 'advertising',
			'hotjar'       => 'analytics',
			'clarity'      => 'analytics',
			'matomo'       => 'analytics',
			'piwik'        => 'analytics',
		);

		foreach ( $active_plugins as $plugin_path ) {
			$plugin_file = WP_PLUGIN_DIR . '/' . $plugin_path;

			if ( ! file_exists( $plugin_file ) ) {
				continue;
			}

			$plugin_data = get_plugin_data( $plugin_file, false, false );

			$searchable = strtolower(
				$plugin_data['Name'] . ' ' .
				$plugin_data['Description'] . ' ' .
				$plugin_data['Author']
			);

			// Skip if already detected by slug.
			$slug = dirname( $plugin_path );
			if ( '.' === $slug ) {
				$slug = basename( $plugin_path, '.php' );
			}
			if ( isset( $this->tracker_plugins[ $slug ] ) ) {
				continue;
			}

			foreach ( $tracking_keywords as $keyword => $category ) {
				if ( strpos( $searchable, $keyword ) !== false ) {
					$findings[] = array(
						'type'             => 'plugin',
						'name'             => $plugin_data['Name'],
						'category'         => $category,
						'plugin_slug'      => $slug,
						'detection_method' => 'plugin_header',
						'details'          => sprintf(
							/* translators: 1: keyword, 2: plugin name */
							__( 'Plugin header contains tracking keyword "%1$s" in: %2$s', 'consently' ),
							$keyword,
							$plugin_data['Name']
						),
					);
					break; // One match per plugin is enough.
				}
			}
		}

		return $findings;
	}

	/**
	 * Detection method 4: Check wp_options for common tracking IDs.
	 *
	 * @return array
	 */
	private function detect_wp_options() {
		$findings = array();

		$option_patterns = array(
			array(
				'keys'     => array(
					'googlesitekit_analytics_settings',
					'monsterinsights_site_profile',
					'exactmetrics_site_profile',
					'wga_options',
					'analytify_profile',
					'gadash_options',
				),
				'name'     => 'Google Analytics',
				'category' => 'analytics',
			),
			array(
				'keys'     => array(
					'gtm4wp-options',
					'google_tag_manager_id',
				),
				'name'     => 'Google Tag Manager',
				'category' => 'analytics',
			),
			array(
				'keys'     => array(
					'facebook_config',
					'pixel_your_site',
					'pys_core',
					'fb_pixel_id',
					'official_facebook_pixel',
				),
				'name'     => 'Facebook/Meta Pixel',
				'category' => 'advertising',
			),
			array(
				'keys'     => array(
					'hotjar_site_id',
					'hotjar_settings',
				),
				'name'     => 'Hotjar',
				'category' => 'analytics',
			),
			array(
				'keys'     => array(
					'clarity_project_id',
					'microsoft_clarity',
				),
				'name'     => 'Microsoft Clarity',
				'category' => 'analytics',
			),
		);

		foreach ( $option_patterns as $pattern ) {
			foreach ( $pattern['keys'] as $option_key ) {
				$value = get_option( $option_key );
				if ( false !== $value && ! empty( $value ) ) {
					$findings[] = array(
						'type'             => 'option',
						'name'             => $pattern['name'],
						'category'         => $pattern['category'],
						'plugin_slug'      => '',
						'detection_method' => 'wp_option',
						'details'          => sprintf(
							/* translators: %s: option key */
							__( 'WordPress option found: %s', 'consently' ),
							$option_key
						),
					);
					break; // One match per pattern group is enough.
				}
			}
		}

		// Check for raw tracking IDs stored as option values.
		$id_patterns = array(
			array(
				'pattern'  => '/^(G|UA)-[A-Z0-9-]+$/i',
				'name'     => 'Google Analytics',
				'category' => 'analytics',
				'keys'     => array(
					'google_analytics_id',
					'ga_tracking_id',
					'ga_measurement_id',
					'wga_ga_id',
				),
			),
			array(
				'pattern'  => '/^GTM-[A-Z0-9]+$/i',
				'name'     => 'Google Tag Manager',
				'category' => 'analytics',
				'keys'     => array(
					'google_tag_manager_id',
					'gtm_id',
					'gtm_container_id',
				),
			),
			array(
				'pattern'  => '/^\d{10,20}$/',
				'name'     => 'Facebook Pixel',
				'category' => 'advertising',
				'keys'     => array(
					'fb_pixel_id',
					'facebook_pixel_id',
				),
			),
		);

		foreach ( $id_patterns as $id_pattern ) {
			foreach ( $id_pattern['keys'] as $key ) {
				$value = get_option( $key, '' );
				if ( ! empty( $value ) && is_string( $value ) && preg_match( $id_pattern['pattern'], $value ) ) {
					$findings[] = array(
						'type'             => 'tracking_id',
						'name'             => $id_pattern['name'],
						'category'         => $id_pattern['category'],
						'plugin_slug'      => '',
						'detection_method' => 'wp_option',
						'details'          => sprintf(
							/* translators: 1: tracking ID type, 2: option key */
							__( '%1$s tracking ID found in option: %2$s', 'consently' ),
							$id_pattern['name'],
							$key
						),
					);
					break;
				}
			}
		}

		return $findings;
	}

	/**
	 * Detection method 5: Check registered admin menu slugs.
	 *
	 * @return array
	 */
	private function detect_admin_menu_slugs() {
		$findings = array();
		global $menu, $submenu;

		if ( empty( $menu ) ) {
			return $findings;
		}

		$menu_keywords = array(
			'google-site-kit'    => array(
				'name'     => 'Google Site Kit',
				'category' => 'analytics',
			),
			'monsterinsights'    => array(
				'name'     => 'MonsterInsights',
				'category' => 'analytics',
			),
			'exactmetrics'       => array(
				'name'     => 'ExactMetrics',
				'category' => 'analytics',
			),
			'analytify'          => array(
				'name'     => 'Analytify',
				'category' => 'analytics',
			),
			'hubspot'            => array(
				'name'     => 'HubSpot',
				'category' => 'advertising',
			),
			'leadin'             => array(
				'name'     => 'HubSpot',
				'category' => 'advertising',
			),
			'facebook-pixel'     => array(
				'name'     => 'Facebook Pixel',
				'category' => 'advertising',
			),
			'pixelyoursite'      => array(
				'name'     => 'PixelYourSite',
				'category' => 'advertising',
			),
			'hotjar'             => array(
				'name'     => 'Hotjar',
				'category' => 'analytics',
			),
			'matomo'             => array(
				'name'     => 'Matomo',
				'category' => 'analytics',
			),
		);

		$all_slugs = array();

		foreach ( $menu as $menu_item ) {
			if ( ! empty( $menu_item[2] ) ) {
				$all_slugs[] = strtolower( $menu_item[2] );
			}
		}

		if ( is_array( $submenu ) ) {
			foreach ( $submenu as $parent_slug => $sub_items ) {
				$all_slugs[] = strtolower( $parent_slug );
				foreach ( $sub_items as $sub_item ) {
					if ( ! empty( $sub_item[2] ) ) {
						$all_slugs[] = strtolower( $sub_item[2] );
					}
				}
			}
		}

		$all_slugs = array_unique( $all_slugs );

		foreach ( $all_slugs as $slug ) {
			foreach ( $menu_keywords as $keyword => $tracker ) {
				if ( strpos( $slug, $keyword ) !== false ) {
					$findings[] = array(
						'type'             => 'menu',
						'name'             => $tracker['name'],
						'category'         => $tracker['category'],
						'plugin_slug'      => '',
						'detection_method' => 'admin_menu_slug',
						'details'          => sprintf(
							/* translators: %s: admin menu slug */
							__( 'Admin menu slug detected: %s', 'consently' ),
							$slug
						),
					);
					break;
				}
			}
		}

		return $findings;
	}

	/**
	 * Detection method 6: Check cron hooks for tracking-related schedules.
	 *
	 * @return array
	 */
	private function detect_cron_hooks() {
		$findings  = array();
		$cron_jobs = _get_cron_array();

		if ( empty( $cron_jobs ) || ! is_array( $cron_jobs ) ) {
			return $findings;
		}

		$cron_patterns = array(
			'googlesitekit' => array(
				'name'     => 'Google Site Kit',
				'category' => 'analytics',
			),
			'monsterinsights' => array(
				'name'     => 'MonsterInsights',
				'category' => 'analytics',
			),
			'exactmetrics' => array(
				'name'     => 'ExactMetrics',
				'category' => 'analytics',
			),
			'hubspot' => array(
				'name'     => 'HubSpot',
				'category' => 'advertising',
			),
			'matomo' => array(
				'name'     => 'Matomo',
				'category' => 'analytics',
			),
			'jetpack' => array(
				'name'     => 'Jetpack',
				'category' => 'analytics',
			),
			'pys_core' => array(
				'name'     => 'PixelYourSite',
				'category' => 'advertising',
			),
			'analytify' => array(
				'name'     => 'Analytify',
				'category' => 'analytics',
			),
		);

		$detected_cron = array();

		foreach ( $cron_jobs as $timestamp => $hooks ) {
			foreach ( $hooks as $hook_name => $events ) {
				$hook_lower = strtolower( $hook_name );
				foreach ( $cron_patterns as $pattern => $tracker ) {
					if ( strpos( $hook_lower, $pattern ) !== false && ! isset( $detected_cron[ $pattern ] ) ) {
						$detected_cron[ $pattern ] = true;
						$findings[] = array(
							'type'             => 'cron',
							'name'             => $tracker['name'],
							'category'         => $tracker['category'],
							'plugin_slug'      => '',
							'detection_method' => 'cron_hook',
							'details'          => sprintf(
								/* translators: %s: cron hook name */
								__( 'Cron hook detected: %s', 'consently' ),
								$hook_name
							),
						);
					}
				}
			}
		}

		return $findings;
	}

	/**
	 * Detection method 7: Query database for transients matching tracker prefixes.
	 *
	 * @return array
	 */
	private function detect_transient_keys() {
		$findings = array();
		global $wpdb;

		$transient_prefixes = array(
			'googlesitekit_' => array(
				'name'     => 'Google Site Kit',
				'category' => 'analytics',
			),
			'monsterinsights_' => array(
				'name'     => 'MonsterInsights',
				'category' => 'analytics',
			),
			'exactmetrics_' => array(
				'name'     => 'ExactMetrics',
				'category' => 'analytics',
			),
			'hubspot_' => array(
				'name'     => 'HubSpot',
				'category' => 'advertising',
			),
			'jetpack_' => array(
				'name'     => 'Jetpack',
				'category' => 'analytics',
			),
			'pys_' => array(
				'name'     => 'PixelYourSite',
				'category' => 'advertising',
			),
		);

		foreach ( $transient_prefixes as $prefix => $tracker ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$count = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s LIMIT 1",
					'_transient_' . $wpdb->esc_like( $prefix ) . '%'
				)
			);

			if ( $count > 0 ) {
				$findings[] = array(
					'type'             => 'transient',
					'name'             => $tracker['name'],
					'category'         => $tracker['category'],
					'plugin_slug'      => '',
					'detection_method' => 'transient_key',
					'details'          => sprintf(
						/* translators: 1: count, 2: transient prefix */
						__( 'Found %1$d transient(s) with prefix: %2$s', 'consently' ),
						$count,
						$prefix
					),
				);
			}
		}

		return $findings;
	}

	/**
	 * Detection method 8: Check registered REST routes for analytics endpoints.
	 *
	 * @return array
	 */
	private function detect_rest_routes() {
		$findings = array();

		$rest_server = rest_get_server();
		if ( null === $rest_server ) {
			return $findings;
		}

		$routes = $rest_server->get_routes();

		$route_patterns = array(
			'google-site-kit' => array(
				'name'     => 'Google Site Kit',
				'category' => 'analytics',
			),
			'monsterinsights' => array(
				'name'     => 'MonsterInsights',
				'category' => 'analytics',
			),
			'exactmetrics' => array(
				'name'     => 'ExactMetrics',
				'category' => 'analytics',
			),
			'jetpack' => array(
				'name'     => 'Jetpack',
				'category' => 'analytics',
			),
			'analytify' => array(
				'name'     => 'Analytify',
				'category' => 'analytics',
			),
			'hubspot' => array(
				'name'     => 'HubSpot',
				'category' => 'advertising',
			),
		);

		$detected_routes = array();

		foreach ( $routes as $route => $handlers ) {
			$route_lower = strtolower( $route );
			foreach ( $route_patterns as $pattern => $tracker ) {
				if ( strpos( $route_lower, $pattern ) !== false && ! isset( $detected_routes[ $pattern ] ) ) {
					$detected_routes[ $pattern ] = true;
					$findings[] = array(
						'type'             => 'rest_route',
						'name'             => $tracker['name'],
						'category'         => $tracker['category'],
						'plugin_slug'      => '',
						'detection_method' => 'rest_route',
						'details'          => sprintf(
							/* translators: %s: REST route */
							__( 'REST API route detected: %s', 'consently' ),
							$route
						),
					);
				}
			}
		}

		return $findings;
	}

	/**
	 * Detection method 9: Scan active theme files for hardcoded tracking scripts.
	 *
	 * Reads PHP files in the active theme and child theme directories looking
	 * for known tracker domain references.
	 *
	 * @return array
	 */
	private function detect_theme_scripts() {
		$findings  = array();
		$theme_dir = get_stylesheet_directory();
		$parent_dir = get_template_directory();

		$dirs = array( $theme_dir );
		if ( $theme_dir !== $parent_dir ) {
			$dirs[] = $parent_dir;
		}

		$detected = array();

		foreach ( $dirs as $dir ) {
			if ( ! is_dir( $dir ) ) {
				continue;
			}

			$files = $this->get_theme_php_files( $dir );

			global $wp_filesystem;
			if ( ! function_exists( 'WP_Filesystem' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}
			WP_Filesystem();

			foreach ( $files as $file ) {
				$contents = $wp_filesystem->get_contents( $file );
				if ( false === $contents ) {
					continue;
				}

				$contents_lower = strtolower( $contents );

				foreach ( $this->tracker_domains as $domain => $tracker ) {
					$domain_lower = strtolower( $domain );
					if ( strpos( $contents_lower, $domain_lower ) !== false && ! isset( $detected[ $domain_lower ] ) ) {
						$detected[ $domain_lower ] = true;
						$relative_path = str_replace( $dir, basename( $dir ), $file );
						$findings[] = array(
							'type'             => 'theme_script',
							'name'             => $tracker['name'],
							'category'         => $tracker['category'],
							'plugin_slug'      => '',
							'detection_method' => 'theme_file',
							'details'          => sprintf(
								/* translators: 1: tracker domain, 2: theme file path */
								__( 'Tracker domain "%1$s" found in theme file: %2$s', 'consently' ),
								$domain,
								$relative_path
							),
						);
					}
				}
			}
		}

		return $findings;
	}

	/**
	 * Get PHP files from a theme directory (max 2 levels deep).
	 *
	 * @param string $dir Directory path.
	 * @return array Array of file paths.
	 */
	private function get_theme_php_files( $dir ) {
		$files    = array();
		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $dir, RecursiveDirectoryIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::LEAVES_ONLY
		);
		$iterator->setMaxDepth( 2 );

		foreach ( $iterator as $file ) {
			if ( $file->isFile() && 'php' === strtolower( $file->getExtension() ) ) {
				$files[] = $file->getPathname();
			}
		}

		return $files;
	}

	/**
	 * Merge local findings with remote scan results.
	 *
	 * Remote results take priority as they contain richer metadata (expiry,
	 * category confidence, attribution). For each remote cookie, local findings
	 * are checked for a match on cookie name + domain. If matched, the WordPress
	 * context (which plugin, which detection method) is attached. Local-only
	 * findings are included separately, marked as not confirmed by the live scan.
	 *
	 * @param array $local_findings  Array of local analysis findings.
	 * @param array $remote_results  Array of remote scan cookie results.
	 * @return array Merged results array.
	 */
	public function merge_results( $local_findings, $remote_results ) {
		if ( empty( $remote_results ) && empty( $local_findings ) ) {
			return array();
		}

		// Build a lookup of local findings indexed by known cookie names.
		$cookie_to_finding = array();
		$domain_to_finding = array();

		foreach ( $local_findings as $finding ) {
			$slug = isset( $finding['plugin_slug'] ) ? $finding['plugin_slug'] : '';

			// Map known cookies from tracker-plugins data to this finding.
			if ( ! empty( $slug ) && isset( $this->tracker_plugins[ $slug ] ) ) {
				$known_cookies = isset( $this->tracker_plugins[ $slug ]['cookies'] ) ? $this->tracker_plugins[ $slug ]['cookies'] : array();
				foreach ( $known_cookies as $cookie_pattern ) {
					$cookie_to_finding[ strtolower( $cookie_pattern ) ] = $finding;
				}
			}

			// Also index by tracker domain names for domain-based matching.
			$name_lower = strtolower( $finding['name'] );
			$domain_to_finding[ $name_lower ] = $finding;
		}

		$matched_finding_keys = array();
		$merged = array();

		// Process remote results first (they take priority).
		if ( ! empty( $remote_results ) && is_array( $remote_results ) ) {
			foreach ( $remote_results as $remote_item ) {
				$item = $remote_item;
				$remote_cookie_name = isset( $remote_item['name'] ) ? strtolower( $remote_item['name'] ) : '';
				$remote_domain      = isset( $remote_item['domain'] ) ? strtolower( $remote_item['domain'] ) : '';

				$local_match = null;

				// Match 1: Exact cookie name match against known plugin cookies.
				if ( ! empty( $remote_cookie_name ) && isset( $cookie_to_finding[ $remote_cookie_name ] ) ) {
					$local_match = $cookie_to_finding[ $remote_cookie_name ];
				}

				// Match 2: Wildcard cookie name match (e.g., _ga_* matches _ga_XXXX).
				if ( null === $local_match && ! empty( $remote_cookie_name ) ) {
					foreach ( $cookie_to_finding as $pattern => $finding ) {
						if ( substr( $pattern, -1 ) === '*' ) {
							$prefix = substr( $pattern, 0, -1 );
							if ( strpos( $remote_cookie_name, $prefix ) === 0 ) {
								$local_match = $finding;
								break;
							}
						}
					}
				}

				// Match 3: Domain-based match (e.g., remote domain contains finding service name).
				if ( null === $local_match && ! empty( $remote_domain ) ) {
					foreach ( $domain_to_finding as $service_name => $finding ) {
						// Check if remote domain relates to the service.
						$service_parts = explode( ' ', $service_name );
						foreach ( $service_parts as $part ) {
							if ( strlen( $part ) >= 4 && strpos( $remote_domain, strtolower( $part ) ) !== false ) {
								$local_match = $finding;
								break 2;
							}
						}
					}
				}

				// Attach WordPress context if we have a local match.
				if ( null !== $local_match ) {
					$match_key = strtolower( sanitize_text_field( $local_match['name'] ) );
					$matched_finding_keys[ $match_key ] = true;
					$item['wp_context'] = array(
						'detection_method' => $local_match['detection_method'],
						'plugin_slug'      => $local_match['plugin_slug'],
						'details'          => $local_match['details'],
					);
				}

				$item['source'] = 'remote';
				$merged[] = $item;
			}
		}

		// Append local-only findings that were not matched to any remote cookie.
		foreach ( $local_findings as $finding ) {
			$key = strtolower( sanitize_text_field( $finding['name'] ) );
			if ( ! isset( $matched_finding_keys[ $key ] ) ) {
				$merged[] = array(
					'name'             => $finding['name'],
					'category'         => $finding['category'],
					'type'             => $finding['type'],
					'detection_method' => $finding['detection_method'],
					'plugin_slug'      => $finding['plugin_slug'],
					'details'          => $finding['details'],
					'source'           => 'local_only',
				);
			}
		}

		return $merged;
	}
}
