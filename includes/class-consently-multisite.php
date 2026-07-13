<?php
/**
 * Multisite support handler.
 *
 * Manages network-wide settings, per-site configuration, and new site
 * activation for WordPress multisite installations.
 *
 * @package Consently
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Consently_Multisite {

	/**
	 * Network admin page hook suffix.
	 *
	 * @var string
	 */
	private $page_hook;

	/**
	 * Register hooks.
	 */
	public function register_hooks() {
		add_action( 'network_admin_menu', array( $this, 'add_network_admin_page' ) );
		add_action( 'wpmu_new_blog', array( $this, 'on_new_site' ), 10, 1 );
	}

	/**
	 * Add Consently settings page under Settings in the network admin.
	 */
	public function add_network_admin_page() {
		if ( ! is_super_admin() ) {
			return;
		}

		$this->page_hook = add_submenu_page(
			'settings.php',
			__( 'Consently Network Settings', 'consently' ),
			__( 'Consently Network', 'consently' ),
			'manage_network_options',
			'consently-network',
			array( $this, 'render_network_page' )
		);
	}

	/**
	 * Render the network admin settings page.
	 */
	public function render_network_page() {
		if ( ! is_super_admin() ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'consently' ) );
		}

		// Handle form submission.
		if (
			isset( $_POST['consently_network_save'] ) &&
			check_admin_referer( 'consently_network_settings', 'consently_network_nonce' )
		) {
			$api_key = isset( $_POST['consently_network_api_key'] )
				? sanitize_text_field( wp_unslash( $_POST['consently_network_api_key'] ) )
				: '';

			update_site_option( 'consently_network_api_key', $api_key );

			echo '<div class="notice notice-success is-dismissible"><p>'
				. esc_html__( 'Network settings saved.', 'consently' )
				. '</p></div>';
		}

		$network_api_key = get_site_option( 'consently_network_api_key', '' );

		// On large networks, skip the unbounded per-site enumeration below -
		// switching to every blog can time out the page.
		$is_large_network = wp_is_large_network();
		$sites            = $is_large_network ? array() : get_sites( array( 'number' => 0 ) );
		?>
		<div class="wrap">
			<h1>
				<span class="dashicons dashicons-shield" style="font-size: 28px; margin-right: 8px;"></span>
				<?php esc_html_e( 'Consently Network Settings', 'consently' ); ?>
			</h1>

			<form method="post" action="">
				<?php wp_nonce_field( 'consently_network_settings', 'consently_network_nonce' ); ?>

				<h2><?php esc_html_e( 'Network-Wide API Key', 'consently' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Set a default API key for all sites in the network. Individual sites can override this with their own key.', 'consently' ); ?>
				</p>

				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="consently_network_api_key"><?php esc_html_e( 'API Key', 'consently' ); ?></label>
						</th>
						<td>
							<input type="password"
								id="consently_network_api_key"
								name="consently_network_api_key"
								value="<?php echo esc_attr( $network_api_key ); ?>"
								class="regular-text"
								autocomplete="off"
							/>
							<p class="description">
								<?php
								printf(
									/* translators: %s: dashboard URL */
									esc_html__( 'Get your API key from the %s.', 'consently' ),
									'<a href="' . esc_url( CONSENTLY_DASHBOARD_URL ) . '" target="_blank" rel="noopener">'
									. esc_html__( 'Consently Dashboard', 'consently' ) . '</a>'
								);
								?>
							</p>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Save Network Settings', 'consently' ), 'primary', 'consently_network_save' ); ?>
			</form>

			<h2><?php esc_html_e( 'Sites Overview', 'consently' ); ?></h2>
			<?php if ( $is_large_network ) : ?>
				<p class="description">
					<?php esc_html_e( 'This is a large network, so the per-site overview is not displayed to avoid timeouts. Visit each site\'s Consently settings page directly to review its connection status.', 'consently' ); ?>
				</p>
			<?php else : ?>
			<p class="description">
				<?php esc_html_e( 'Connection status and banner configuration for each site in the network.', 'consently' ); ?>
			</p>

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Site URL', 'consently' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Connection Status', 'consently' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Banner ID', 'consently' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $sites ) ) : ?>
						<tr>
							<td colspan="4"><?php esc_html_e( 'No sites found.', 'consently' ); ?></td>
						</tr>
					<?php else : ?>
						<?php foreach ( $sites as $site ) : ?>
							<?php
							switch_to_blog( $site->blog_id );

							$site_url   = home_url();
							$conn_status = get_option( 'consently_connection_status', 'disconnected' );
							$banner_id   = get_option( 'consently_banner_id', '' );

							restore_current_blog();

							$status_label = '';
							$status_class = '';
							switch ( $conn_status ) {
								case 'connected':
									$status_label = __( 'Connected', 'consently' );
									$status_class = 'dashicons-yes-alt';
									break;
								default:
									$status_label = __( 'Disconnected', 'consently' );
									$status_class = 'dashicons-dismiss';
									break;
							}
							?>
							<tr>
								<td>
									<a href="<?php echo esc_url( get_admin_url( $site->blog_id, 'admin.php?page=consently' ) ); ?>">
										<?php echo esc_html( $site_url ); ?>
									</a>
								</td>
								<td>
									<span class="dashicons <?php echo esc_attr( $status_class ); ?>"></span>
									<?php echo esc_html( $status_label ); ?>
								</td>
								<td>
									<?php
									if ( ! empty( $banner_id ) ) {
										echo '<code>' . esc_html( $banner_id ) . '</code>';
									} else {
										echo '<em>' . esc_html__( 'Not configured', 'consently' ) . '</em>';
									}
									?>
								</td>
								</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Run activation routine for newly created sites.
	 *
	 * @param int $blog_id The ID of the new site.
	 */
	public function on_new_site( $blog_id ) {
		switch_to_blog( $blog_id );

		if ( function_exists( 'consently_activate' ) ) {
			consently_activate();
		}

		// If a network API key is set, apply it to the new site.
		$network_key = get_site_option( 'consently_network_api_key', '' );
		if ( ! empty( $network_key ) ) {
			update_option( 'consently_api_key', $network_key );
		}

		restore_current_blog();
	}

	/**
	 * Get the effective API key for the current site.
	 *
	 * Returns the subsite-specific key if set, otherwise falls back
	 * to the network-wide key.
	 *
	 * @return string The API key to use.
	 */
	public static function get_api_key() {
		$subsite_key = get_option( 'consently_api_key', '' );

		if ( ! empty( $subsite_key ) ) {
			return $subsite_key;
		}

		if ( is_multisite() ) {
			$network_key = get_site_option( 'consently_network_api_key', '' );
			if ( ! empty( $network_key ) ) {
				return $network_key;
			}
		}

		return '';
	}
}
