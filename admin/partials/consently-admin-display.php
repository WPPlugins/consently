<?php
/**
 * Admin settings page template for the Consently plugin.
 *
 * Tabbed interface: Dashboard, Cookie Scanner, Settings, Diagnostics.
 *
 * @package Consently
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// This template is included from Consently_Admin::render_settings_page(), so the
// variables below are function-scoped, not global. The prefix sniff cannot detect
// the include context, so it is disabled for this template file.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$api_key           = get_option( 'consently_api_key', '' );
$site_id           = get_option( 'consently_site_id', '' );
$banner_id         = get_option( 'consently_banner_id', '' );
$account_email     = get_option( 'consently_account_email', '' );
$plan_tier         = get_option( 'consently_plan_tier', '' );
$connection_status = get_option( 'consently_connection_status', 'disconnected' );
$is_connected      = ( 'connected' === $connection_status );
$masked_key        = ! empty( $api_key ) ? str_repeat( '*', max( 0, strlen( $api_key ) - 4 ) ) . substr( $api_key, -4 ) : '';
?>

<div class="wrap consently-wrap">
	<h1>
		<img src="<?php echo esc_url( plugin_dir_url( dirname( __FILE__ ) ) . 'assets/icon.png' ); ?>" alt="" style="width: 28px; height: 28px; margin-right: 8px; vertical-align: middle;">
		<?php esc_html_e( 'Consently', 'consently' ); ?>
	</h1>

	<!-- Tab Navigation -->
	<nav class="nav-tab-wrapper">
		<a href="#tab-dashboard" class="nav-tab nav-tab-active" data-tab="dashboard">
			<?php esc_html_e( 'Dashboard', 'consently' ); ?>
		</a>
		<a href="#tab-scanner" class="nav-tab" data-tab="scanner">
			<?php esc_html_e( 'Cookie Scanner', 'consently' ); ?>
		</a>
		<a href="#tab-settings" class="nav-tab" data-tab="settings">
			<?php esc_html_e( 'Settings', 'consently' ); ?>
		</a>
		<a href="#tab-diagnostics" class="nav-tab" data-tab="diagnostics">
			<?php esc_html_e( 'Diagnostics', 'consently' ); ?>
		</a>
	</nav>

	<!-- ===================== Tab: Dashboard ===================== -->
	<div id="consently-tab-dashboard" class="consently-tab-content active">

		<!-- Connect Form (visible when disconnected, or when Re-enter Key is clicked) -->
		<div class="consently-connect-form-wrapper" <?php echo $is_connected ? 'style="display: none;"' : ''; ?>>
			<div class="postbox">
				<h2 class="hndle"><span><?php esc_html_e( 'Welcome to Consently', 'consently' ); ?></span></h2>
				<div class="inside">
				<p>
					<?php esc_html_e( 'Connect your Consently account to manage cookie consent, script blocking, and privacy compliance directly from WordPress.', 'consently' ); ?>
				</p>

				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="consently-api-key-input"><?php esc_html_e( 'API Key', 'consently' ); ?></label>
						</th>
						<td>
							<input type="password"
								id="consently-api-key-input"
								class="regular-text"
								autocomplete="off"
								placeholder="<?php esc_attr_e( 'Enter your API key', 'consently' ); ?>"
							/>
							<p class="description">
								<?php
								printf(
									/* translators: %s: link to Consently dashboard */
									esc_html__( 'You can find your API key in the %s.', 'consently' ),
									'<a href="' . esc_url( CONSENTLY_DASHBOARD_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Consently Dashboard', 'consently' ) . '</a>'
								);
								?>
							</p>
						</td>
					</tr>
				</table>

				<p>
					<button type="button" id="consently-connect-btn" class="button button-primary">
						<?php esc_html_e( 'Connect', 'consently' ); ?>
					</button>
					<?php if ( $is_connected ) : ?>
						<button type="button" id="consently-cancel-reenter-btn" class="button button-secondary">
							<?php esc_html_e( 'Cancel', 'consently' ); ?>
						</button>
					<?php endif; ?>
					<span id="consently-connect-status"></span>
				</p>
				<div id="consently-connect-error" class="notice notice-error inline" style="display: none;"><p></p></div>
			</div></div>
		</div>

		<!-- Connected State (visible when connected) -->
		<div class="consently-connected-state" <?php echo ! $is_connected ? 'style="display: none;"' : ''; ?>>
			<!-- Connection Status Card -->
			<div class="postbox">
				<h2 class="hndle"><span><?php esc_html_e( 'Account Status', 'consently' ); ?></span></h2>
				<div class="inside">

				<div class="notice notice-success inline">
					<p><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Connected', 'consently' ); ?></p>
				</div>

				<table class="form-table">
					<?php if ( ! empty( $account_email ) ) : ?>
						<tr>
							<th scope="row"><?php esc_html_e( 'Account Email', 'consently' ); ?></th>
							<td><?php echo esc_html( $account_email ); ?></td>
						</tr>
					<?php endif; ?>
					<?php if ( ! empty( $plan_tier ) ) : ?>
						<tr>
							<th scope="row"><?php esc_html_e( 'Plan', 'consently' ); ?></th>
							<td><?php echo esc_html( ucfirst( $plan_tier ) ); ?></td>
						</tr>
					<?php endif; ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'API Key', 'consently' ); ?></th>
						<td><code><?php echo esc_html( $masked_key ); ?></code></td>
					</tr>
					<?php if ( ! empty( $banner_id ) ) : ?>
						<tr>
							<th scope="row"><?php esc_html_e( 'Banner ID', 'consently' ); ?></th>
							<td><code><?php echo esc_html( $banner_id ); ?></code></td>
						</tr>
					<?php endif; ?>
				</table>
			</div></div>

			<!-- Dashboard Links -->
			<div class="postbox">
				<h2 class="hndle"><span><?php esc_html_e( 'Quick Links', 'consently' ); ?></span></h2>
				<div class="inside">
				<p>
					<a href="<?php echo esc_url( CONSENTLY_DASHBOARD_URL . '/sites/' . $site_id . '/dashboard' ); ?>" class="button button-secondary" target="_blank" rel="noopener">
						<?php esc_html_e( 'Open Dashboard', 'consently' ); ?>
					</a>
					<a href="<?php echo esc_url( CONSENTLY_DASHBOARD_URL . '/sites/' . $site_id . '/consent-log' ); ?>" class="button button-secondary" target="_blank" rel="noopener">
						<?php esc_html_e( 'Consent Logs', 'consently' ); ?>
					</a>
					<a href="<?php echo esc_url( CONSENTLY_DASHBOARD_URL . '/sites/' . $site_id . '/banner' ); ?>" class="button button-secondary" target="_blank" rel="noopener">
						<?php esc_html_e( 'Banner Settings', 'consently' ); ?>
					</a>
				</p>
			</div></div>

			<!-- Disconnect / Re-enter Key -->
			<div class="postbox">
				<h2 class="hndle"><span><?php esc_html_e( 'Account Actions', 'consently' ); ?></span></h2>
				<div class="inside">
				<p>
					<button type="button" id="consently-reenter-key-btn" class="button button-secondary">
						<?php esc_html_e( 'Re-enter API Key', 'consently' ); ?>
					</button>
					<button type="button" id="consently-disconnect-btn" class="button button-secondary" style="color: #a00;">
						<?php esc_html_e( 'Disconnect', 'consently' ); ?>
					</button>
					<span id="consently-disconnect-status"></span>
				</p>
			</div></div>
		</div>

	</div><!-- #consently-tab-dashboard -->

	<!-- ===================== Tab: Cookie Scanner ===================== -->
	<div id="consently-tab-scanner" class="consently-tab-content">

		<?php if ( ! $is_connected ) : ?>

			<div class="postbox">
				<div class="inside">
				<p><?php esc_html_e( 'Connect your account to use the cookie scanner.', 'consently' ); ?></p>
			</div></div>

		<?php else : ?>

			<div class="postbox">
				<h2 class="hndle"><span><?php esc_html_e( 'Cookie Scanner', 'consently' ); ?></span></h2>
				<div class="inside">
				<p>
					<?php esc_html_e( 'Scan your site to detect cookies and third-party scripts. Results will be used to keep your consent banner accurate.', 'consently' ); ?>
				</p>
				<p>
					<button type="button" id="consently-run-scan" class="button button-primary">
						<?php esc_html_e( 'Run Scan', 'consently' ); ?>
					</button>
				</p>
			</div></div>

			<!-- Scan Progress (hidden by default, shown by JS) -->
			<div id="consently-scan-progress" class="postbox" style="display: none;">
				<h2 class="hndle"><span><?php esc_html_e( 'Scan Progress', 'consently' ); ?></span></h2>
				<div class="inside">
				<div class="consently-progress-bar-wrapper" style="background: #f0f0f1; border-radius: 4px; height: 20px; overflow: hidden; margin-bottom: 12px;">
					<div id="consently-progress-bar" class="consently-progress-bar-fill" style="background: #2271b1; height: 100%; width: 0; transition: width 0.3s ease;"></div>
				</div>
				<p id="consently-scan-status-text"><?php esc_html_e( 'Initializing scan...', 'consently' ); ?></p>
			</div></div>

			<!-- Scan Results (hidden by default, populated by JS) -->
			<div id="consently-scan-results" style="display: none;">

				<!-- Consently Banner Position -->
				<div id="consently-banner-position" class="postbox" style="display: none;">
					<h2 class="hndle"><span><?php esc_html_e( 'Banner Position', 'consently' ); ?></span></h2>
					<div class="inside" id="consently-banner-position-content"></div>
				</div>

				<!-- Scan Summary -->
				<div id="consently-scan-summary" class="postbox" style="display: none;">
					<h2 class="hndle"><span><?php esc_html_e( 'Scan Summary', 'consently' ); ?></span></h2>
					<div class="inside" id="consently-scan-summary-content"></div>
				</div>

				<!-- Cookies -->
				<div class="postbox">
					<h2 class="hndle"><span>
						<?php esc_html_e( 'Cookies', 'consently' ); ?> <span id="consently-cookie-count" class="consently-count-badge"></span>
						<a href="<?php echo esc_url( CONSENTLY_DASHBOARD_URL . '/sites/' . $site_id . '/cookie-manager' ); ?>" class="button button-secondary" target="_blank" rel="noopener" style="float: right; margin-top: -4px;">
							<?php esc_html_e( 'Manage Cookies in Dashboard', 'consently' ); ?>
						</a>
					</span></h2>
					<div class="inside">
					<div id="consently-cookie-table-wrapper">
						<table class="widefat striped" id="consently-cookie-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Name', 'consently' ); ?></th>
									<th><?php esc_html_e( 'Domain', 'consently' ); ?></th>
									<th><?php esc_html_e( 'Category', 'consently' ); ?></th>
									<th><?php esc_html_e( 'Source', 'consently' ); ?></th>
									<th><?php esc_html_e( 'WP Plugin', 'consently' ); ?></th>
									<th><?php esc_html_e( 'Action', 'consently' ); ?></th>
								</tr>
							</thead>
							<tbody></tbody>
						</table>
					</div>
				</div></div>

				<!-- Storage (localStorage / sessionStorage) -->
				<div id="consently-storage-section" class="postbox" style="display: none;">
					<h2 class="hndle"><span><?php esc_html_e( 'Storage', 'consently' ); ?> <span id="consently-storage-count" class="consently-count-badge"></span></span></h2>
					<div class="inside">
					<table class="widefat striped" id="consently-storage-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Type', 'consently' ); ?></th>
								<th><?php esc_html_e( 'Key', 'consently' ); ?></th>
								<th><?php esc_html_e( 'Origin', 'consently' ); ?></th>
								<th><?php esc_html_e( 'Category', 'consently' ); ?></th>
								<th><?php esc_html_e( 'Vendor', 'consently' ); ?></th>
								<th><?php esc_html_e( 'Action', 'consently' ); ?></th>
							</tr>
						</thead>
						<tbody></tbody>
					</table>
				</div></div>

				<!-- Third-Party Scripts -->
				<div id="consently-scripts-section" class="postbox" style="display: none;">
					<h2 class="hndle"><span><?php esc_html_e( 'Third-Party Scripts', 'consently' ); ?> <span id="consently-scripts-count" class="consently-count-badge"></span></span></h2>
					<div class="inside">
					<table class="widefat striped" id="consently-scripts-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Domain', 'consently' ); ?></th>
								<th><?php esc_html_e( 'URL', 'consently' ); ?></th>
								<th><?php esc_html_e( 'Category', 'consently' ); ?></th>
								<th><?php esc_html_e( 'Vendor', 'consently' ); ?></th>
							</tr>
						</thead>
						<tbody></tbody>
					</table>
				</div></div>

				<!-- Tracking Pixels -->
				<div id="consently-pixels-section" class="postbox" style="display: none;">
					<h2 class="hndle"><span><?php esc_html_e( 'Tracking Pixels', 'consently' ); ?> <span id="consently-pixels-count" class="consently-count-badge"></span></span></h2>
					<div class="inside">
					<table class="widefat striped" id="consently-pixels-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Domain', 'consently' ); ?></th>
								<th><?php esc_html_e( 'Type', 'consently' ); ?></th>
								<th><?php esc_html_e( 'Category', 'consently' ); ?></th>
								<th><?php esc_html_e( 'Vendor', 'consently' ); ?></th>
							</tr>
						</thead>
						<tbody></tbody>
					</table>
				</div></div>

				<!-- Tag Managers -->
				<div id="consently-tagmanagers-section" class="postbox" style="display: none;">
					<h2 class="hndle"><span><?php esc_html_e( 'Tag Managers', 'consently' ); ?></span></h2>
					<div class="inside">
					<table class="widefat striped" id="consently-tagmanagers-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Name', 'consently' ); ?></th>
								<th><?php esc_html_e( 'Container ID', 'consently' ); ?></th>
								<th><?php esc_html_e( 'URL', 'consently' ); ?></th>
							</tr>
						</thead>
						<tbody></tbody>
					</table>
				</div></div>

				<!-- Iframes -->
				<div id="consently-iframes-section" class="postbox" style="display: none;">
					<h2 class="hndle"><span><?php esc_html_e( 'Iframes', 'consently' ); ?> <span id="consently-iframes-count" class="consently-count-badge"></span></span></h2>
					<div class="inside">
					<table class="widefat striped" id="consently-iframes-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Source', 'consently' ); ?></th>
								<th><?php esc_html_e( 'Origin', 'consently' ); ?></th>
								<th><?php esc_html_e( 'Category', 'consently' ); ?></th>
								<th><?php esc_html_e( 'Vendor', 'consently' ); ?></th>
							</tr>
						</thead>
						<tbody></tbody>
					</table>
				</div></div>

				<!-- Trackers -->
				<div id="consently-trackers-section" class="postbox" style="display: none;">
					<h2 class="hndle"><span><?php esc_html_e( 'Trackers', 'consently' ); ?> <span id="consently-trackers-count" class="consently-count-badge"></span></span></h2>
					<div class="inside">
					<table class="widefat striped" id="consently-trackers-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Domain', 'consently' ); ?></th>
								<th><?php esc_html_e( 'Type', 'consently' ); ?></th>
								<th><?php esc_html_e( 'Category', 'consently' ); ?></th>
								<th><?php esc_html_e( 'Vendor', 'consently' ); ?></th>
							</tr>
						</thead>
						<tbody></tbody>
					</table>
				</div></div>

				<!-- Plugin Findings -->
				<div id="consently-plugin-findings" class="postbox" style="display: none;">
					<h2 class="hndle"><span><?php esc_html_e( 'Plugin Findings', 'consently' ); ?></span></h2>
					<div class="inside">

					<div id="consently-needs-attention">
						<h4 style="color: #d63638;"><?php esc_html_e( 'Needs Attention', 'consently' ); ?></h4>
						<ul id="consently-needs-attention-list"></ul>
					</div>

					<div id="consently-no-action">
						<h4 style="color: #00a32a;"><?php esc_html_e( 'No Action Needed', 'consently' ); ?></h4>
						<ul id="consently-no-action-list"></ul>
					</div>
				</div></div>

				<!-- Warnings -->
				<div id="consently-warnings-section" class="postbox" style="display: none;">
					<h2 class="hndle"><span><?php esc_html_e( 'Warnings', 'consently' ); ?></span></h2>
					<div class="inside">
					<ul id="consently-warnings-list"></ul>
				</div></div>

			</div>

			<!-- Scan History -->
			<div class="postbox">
				<h2 class="hndle"><span><?php esc_html_e( 'Scan History', 'consently' ); ?></span></h2>
				<div class="inside">
				<?php
				$scan_history = get_option( 'consently_scan_history', array() );
				$scan_history = array_slice( (array) $scan_history, -5 );
				$scan_history = array_reverse( $scan_history );
				?>
				<?php if ( ! empty( $scan_history ) ) : ?>
					<table class="widefat striped" id="consently-scan-history-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Date', 'consently' ); ?></th>
								<th><?php esc_html_e( 'Status', 'consently' ); ?></th>
								<th><?php esc_html_e( 'Items Found', 'consently' ); ?></th>
								<th></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $scan_history as $scan ) : ?>
								<tr>
									<td><?php echo esc_html( isset( $scan['date'] ) ? $scan['date'] : '' ); ?></td>
									<td><?php echo esc_html( isset( $scan['status'] ) ? $scan['status'] : '' ); ?></td>
									<td><?php echo esc_html( isset( $scan['item_count'] ) ? (int) $scan['item_count'] : ( isset( $scan['cookie_count'] ) ? (int) $scan['cookie_count'] : 0 ) ); ?></td>
									<td>
										<?php if ( ! empty( $scan['scan_id'] ) ) : ?>
											<a href="#" class="consently-view-scan" data-scan-id="<?php echo esc_attr( $scan['scan_id'] ); ?>">
												<?php esc_html_e( 'View Results', 'consently' ); ?>
											</a>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php else : ?>
					<p><?php esc_html_e( 'No scans have been run yet.', 'consently' ); ?></p>
				<?php endif; ?>
			</div></div>

		<?php endif; ?>

	</div><!-- #consently-tab-scanner -->

	<!-- ===================== Tab: Settings ===================== -->
	<div id="consently-tab-settings" class="consently-tab-content">

		<form method="post" id="consently-settings-form">

			<div class="postbox">
				<h2 class="hndle"><span><?php esc_html_e( 'Local Settings', 'consently' ); ?></span></h2>
				<div class="inside">

				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'Test Mode', 'consently' ); ?></th>
						<td>
							<label for="consently_test_mode">
								<input type="checkbox"
									id="consently_test_mode"
									name="consently_test_mode"
									value="1"
									<?php checked( get_option( 'consently_test_mode', '0' ), '1' ); ?>
								/>
								<?php esc_html_e( 'Enable test mode (banner loads but does not write to real consent logs)', 'consently' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Skip Banner for Admins', 'consently' ); ?></th>
						<td>
							<label for="consently_skip_admins">
								<input type="checkbox"
									id="consently_skip_admins"
									name="consently_skip_admins"
									value="1"
									<?php checked( get_option( 'consently_skip_admins', '0' ), '1' ); ?>
								/>
								<?php esc_html_e( 'Do not show the consent banner to logged-in administrators', 'consently' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Auto-Scan on Plugin Changes', 'consently' ); ?></th>
						<td>
							<label for="consently_auto_scan">
								<input type="checkbox"
									id="consently_auto_scan"
									name="consently_auto_scan"
									value="1"
									<?php checked( get_option( 'consently_auto_scan', '0' ), '1' ); ?>
								/>
								<?php esc_html_e( 'Automatically trigger a cookie scan when plugins are activated or deactivated', 'consently' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Admin Bar Cookie Count', 'consently' ); ?></th>
						<td>
							<label for="consently_admin_bar_count">
								<input type="checkbox"
									id="consently_admin_bar_count"
									name="consently_admin_bar_count"
									value="1"
									<?php checked( get_option( 'consently_admin_bar_count', '0' ), '1' ); ?>
								/>
								<?php esc_html_e( 'Show detected cookie count in the WordPress admin bar', 'consently' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Google Consent Mode v2', 'consently' ); ?></th>
						<td>
							<label for="consently_gcm_enabled">
								<input type="checkbox"
									id="consently_gcm_enabled"
									name="consently_gcm_enabled"
									value="1"
									<?php checked( get_option( 'consently_gcm_enabled', '1' ), '1' ); ?>
								/>
								<?php esc_html_e( 'Enable Google Consent Mode v2 integration', 'consently' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'Sends consent signals to Google services (Analytics, Ads, Tag Manager).', 'consently' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'WP Consent API', 'consently' ); ?></th>
						<td>
							<label for="consently_wp_consent_api">
								<input type="checkbox"
									id="consently_wp_consent_api"
									name="consently_wp_consent_api"
									value="1"
									<?php checked( get_option( 'consently_wp_consent_api', '1' ), '1' ); ?>
								/>
								<?php esc_html_e( 'Enable WP Consent API integration', 'consently' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'Allows other WordPress plugins to check consent status via the WP Consent API standard.', 'consently' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<p class="submit">
					<button type="submit" id="consently-save-settings" class="button button-primary">
						<?php esc_html_e( 'Save Settings', 'consently' ); ?>
					</button>
					<span id="consently-save-status"></span>
				</p>
			</div></div>
		</form>

		<?php if ( $is_connected ) : ?>

			<?php
			// Auto-load remote config from cache or API.
			$remote_config = null;
			if ( ! empty( $site_id ) ) {
				$cached = get_transient( 'consently_site_config_cache' );
				if ( false !== $cached ) {
					$remote_config = $cached;
				} else {
					$api           = new Consently_Api();
					$config_result = $api->get_site_config( $site_id );
					if ( $config_result['success'] ) {
						$remote_config = $config_result['data'];
					}
				}
			}

			$rc_framework = '';
			$rc_blocking  = '';
			$rc_names     = array(
				'laws' => null,
				'geo'  => array(),
			);

			if ( $remote_config ) {
				$rc_framework = isset( $remote_config['compliance_framework'] ) ? $remote_config['compliance_framework'] : '';
				$rc_blocking  = isset( $remote_config['blocking_rules'] ) ? $remote_config['blocking_rules'] : array();
				$rc_names     = $this->get_remote_config_names( $remote_config );
			}
			?>

			<div class="postbox">
				<h2 class="hndle"><span>
					<?php esc_html_e( 'Remote Configuration', 'consently' ); ?>
					<small style="font-weight: normal; color: #757575;">(<?php esc_html_e( 'read-only', 'consently' ); ?>)</small>
				</span></h2>
				<div class="inside">
				<p>
					<button type="button" id="consently-sync-config" class="button">
						<?php esc_html_e( 'Sync Now', 'consently' ); ?>
					</button>
					<span id="consently-sync-status"></span>
				</p>
				<div id="consently-remote-config">
					<table class="form-table">
						<tr>
							<th scope="row"><?php esc_html_e( 'Banner ID', 'consently' ); ?></th>
							<td id="consently-remote-banner-id">
								<?php echo ! empty( $banner_id ) ? '<code>' . esc_html( $banner_id ) . '</code>' : '<em>' . esc_html__( 'Not set', 'consently' ) . '</em>'; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Registered Domains', 'consently' ); ?></th>
							<td id="consently-remote-domains">
								<?php
								$domains_view = $this->get_domains_view();

								if ( empty( $domains_view['known'] ) ) {
									echo '<em>' . esc_html__( 'Not checked yet. Click "Sync Now" to register this address.', 'consently' ) . '</em>';
								} else {
									echo '<ul style="margin:0;">';
									foreach ( $domains_view['known'] as $domain ) {
										echo '<li><code>' . esc_html( $domain ) . '</code>';
										if ( $domain === $domains_view['current'] ) {
											echo ' <span style="color:#646970;">' . esc_html__( '— you are here', 'consently' ) . '</span>';
										}
										echo '</li>';
									}
									echo '</ul>';

									echo '<p class="description">' . esc_html__( 'Visitors can record consent on these addresses.', 'consently' );
									if ( ! empty( $domains_view['checked_ago'] ) ) {
										echo ' ' . esc_html( $domains_view['checked_ago'] ) . '.';
									}
									echo '</p>';
								}

								if ( ! empty( $domains_view['current'] ) && ! $domains_view['current_registered'] ) {
									echo '<p class="description" style="color:#b32d2e;"><strong>';
									printf(
										/* translators: %s: the address the admin is currently being viewed on */
										esc_html__( 'You are viewing this page on %s, which is not registered.', 'consently' ),
										'<code>' . esc_html( $domains_view['current'] ) . '</code>'
									);
									echo '</strong><br>';
									echo $domains_view['can_register']
										? esc_html__( 'Consent cannot be recorded there yet. Click "Sync Now" to register it.', 'consently' )
										: esc_html__( 'Consent cannot be recorded there. This address is not a public domain, so it cannot be registered.', 'consently' );
									echo '</p>';
								}
								?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Compliance Framework', 'consently' ); ?></th>
							<td id="consently-remote-framework">
								<?php if ( ! empty( $rc_framework ) ) : ?>
									<?php echo esc_html( Consently_Admin::framework_label( $rc_framework ) ); ?>
								<?php else : ?>
									<em><?php esc_html_e( 'Not available', 'consently' ); ?></em>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Privacy Laws', 'consently' ); ?></th>
							<td id="consently-remote-laws">
								<?php if ( null === $rc_names['laws'] ) : ?>
									<em><?php esc_html_e( 'Not available', 'consently' ); ?></em>
								<?php elseif ( empty( $rc_names['laws'] ) ) : ?>
									<em><?php esc_html_e( 'None selected', 'consently' ); ?></em>
								<?php else : ?>
									<?php echo esc_html( implode( ', ', $rc_names['laws'] ) ); ?>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Geo-Targeting', 'consently' ); ?></th>
							<td id="consently-remote-regions">
								<?php if ( ! empty( $rc_names['geo'] ) ) : ?>
									<?php echo esc_html( implode( ', ', $rc_names['geo'] ) ); ?>
								<?php else : ?>
									<em><?php esc_html_e( 'All visitors (no restriction)', 'consently' ); ?></em>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Blocking Rules', 'consently' ); ?></th>
							<td id="consently-remote-blocking-rules">
								<?php
								if ( ! empty( $rc_blocking ) && is_array( $rc_blocking ) ) {
									$script_count = isset( $rc_blocking['scripts'] ) ? count( $rc_blocking['scripts'] ) : 0;
									$embed_count  = isset( $rc_blocking['embeds'] ) ? count( $rc_blocking['embeds'] ) : 0;
									$iframe_count = isset( $rc_blocking['iframes'] ) ? count( $rc_blocking['iframes'] ) : 0;
									$total        = $script_count + $embed_count + $iframe_count;

									if ( $total > 0 ) {
										printf(
											/* translators: %1$d: scripts, %2$d: embeds, %3$d: iframes */
											esc_html__( '%1$d scripts, %2$d embeds, %3$d iframes blocked', 'consently' ),
											absint( $script_count ),
											absint( $embed_count ),
											absint( $iframe_count )
										);
									} else {
										echo '<em>' . esc_html__( 'No blocking rules configured', 'consently' ) . '</em>';
									}
								} else {
									echo '<em>' . esc_html__( 'No blocking rules configured', 'consently' ) . '</em>';
								}
								?>
							</td>
						</tr>
					</table>
				</div>
			</div></div>

		<?php endif; ?>

	</div><!-- #consently-tab-settings -->

	<!-- ===================== Tab: Diagnostics ===================== -->
	<div id="consently-tab-diagnostics" class="consently-tab-content">

		<div class="postbox">
			<h2 class="hndle"><span><?php esc_html_e( 'System Diagnostics', 'consently' ); ?></span></h2>
			<div class="inside">
			<p>
				<button type="button" id="consently-copy-diagnostics" class="button">
					<?php esc_html_e( 'Copy to Clipboard', 'consently' ); ?>
				</button>
				<span id="consently-copy-status"></span>
			</p>

			<?php
			$diagnostics = array();

			if ( class_exists( 'Consently_Diagnostics' ) ) {
				$diagnostics_instance = new Consently_Diagnostics();
				$diagnostics          = $diagnostics_instance->get_diagnostics();
			}

			$cache_plugin_name = '';
			if ( ! empty( $diagnostics['cache_plugin'] ) && is_array( $diagnostics['cache_plugin'] ) ) {
				$cache_plugin_name = isset( $diagnostics['cache_plugin']['detected_plugin'] ) ? $diagnostics['cache_plugin']['detected_plugin'] : '';
			}
			?>

			<table class="widefat striped" id="consently-diagnostics-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Check', 'consently' ); ?></th>
						<th><?php esc_html_e( 'Value', 'consently' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><?php esc_html_e( 'PHP Version', 'consently' ); ?></td>
						<td><?php echo esc_html( isset( $diagnostics['php_version'] ) ? $diagnostics['php_version'] : __( 'Unknown', 'consently' ) ); ?></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'WordPress Version', 'consently' ); ?></td>
						<td><?php echo esc_html( isset( $diagnostics['wp_version'] ) ? $diagnostics['wp_version'] : __( 'Unknown', 'consently' ) ); ?></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Plugin Version', 'consently' ); ?></td>
						<td><?php echo esc_html( isset( $diagnostics['plugin_version'] ) ? $diagnostics['plugin_version'] : __( 'Unknown', 'consently' ) ); ?></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Connection Status', 'consently' ); ?></td>
						<td>
							<?php
							$diag_conn_status = isset( $diagnostics['connection_status'] ) ? $diagnostics['connection_status'] : $connection_status;
							echo esc_html( ucfirst( $diag_conn_status ) );
							?>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'CDN Reachable', 'consently' ); ?></td>
						<td>
							<?php
							if ( isset( $diagnostics['cdn_reachable'] ) ) {
								echo esc_html( $diagnostics['cdn_reachable'] );
							} else {
								echo esc_html__( 'Unknown', 'consently' );
							}
							?>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'SSL Enabled', 'consently' ); ?></td>
						<td>
							<?php
							if ( isset( $diagnostics['ssl_enabled'] ) ) {
								echo $diagnostics['ssl_enabled'] ? esc_html__( 'Yes', 'consently' ) : esc_html__( 'No', 'consently' );
							} else {
								echo esc_html__( 'Unknown', 'consently' );
							}
							?>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'WP Consent API', 'consently' ); ?></td>
						<td>
							<?php
							$wp_consent_status = isset( $diagnostics['wp_consent_api_status'] ) ? $diagnostics['wp_consent_api_status'] : __( 'Unknown', 'consently' );
							echo esc_html( ucfirst( str_replace( '_', ' ', $wp_consent_status ) ) );
							?>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Cache Plugin', 'consently' ); ?></td>
						<td><?php echo esc_html( ! empty( $cache_plugin_name ) ? $cache_plugin_name : __( 'None detected', 'consently' ) ); ?></td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'WP Cron', 'consently' ); ?></td>
						<td>
							<?php
							if ( isset( $diagnostics['wp_cron_enabled'] ) ) {
								echo $diagnostics['wp_cron_enabled'] ? esc_html__( 'Enabled', 'consently' ) : esc_html__( 'Disabled', 'consently' );
							} else {
								echo esc_html__( 'Unknown', 'consently' );
							}
							?>
						</td>
					</tr>
					<tr>
						<td><?php esc_html_e( 'Multisite', 'consently' ); ?></td>
						<td>
							<?php
							if ( isset( $diagnostics['multisite'] ) ) {
								echo $diagnostics['multisite'] ? esc_html__( 'Yes', 'consently' ) : esc_html__( 'No', 'consently' );
							} else {
								echo esc_html__( 'Unknown', 'consently' );
							}
							?>
						</td>
					</tr>
				</tbody>
			</table>

			<?php if ( class_exists( 'Consently_Diagnostics' ) ) : ?>
				<textarea id="consently-diagnostics-text" class="large-text code" rows="4" readonly style="display: none;"><?php
					echo esc_textarea( $diagnostics_instance->format_as_text() );
				?></textarea>
			<?php endif; ?>
		</div></div>

	</div><!-- #consently-tab-diagnostics -->

</div><!-- .consently-wrap -->
