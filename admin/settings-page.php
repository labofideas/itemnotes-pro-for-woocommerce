<?php
namespace ItemNotes_Pro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Settings_Page {
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	public static function register_menu(): void {
		add_submenu_page(
			'woocommerce',
			__( 'ItemNotes Pro', 'itemnotes-pro' ),
			__( 'ItemNotes Pro', 'itemnotes-pro' ),
			'manage_woocommerce',
			'itemnotes-pro',
			array( __CLASS__, 'render_page' )
		);
	}

	public static function register_settings(): void {
		register_setting( 'itemnotes_pro_settings_group', 'itemnotes_pro_settings', array( __CLASS__, 'sanitize' ) );
	}

	public static function sanitize( array $input ): array {
		$input['enabled']            = ! empty( $input['enabled'] ) ? 'yes' : 'no';
		$input['show_in_cart']       = ! empty( $input['show_in_cart'] ) ? 'yes' : 'no';
		$input['show_in_checkout']   = ! empty( $input['show_in_checkout'] ) ? 'yes' : 'no';
		$input['show_in_my_account'] = ! empty( $input['show_in_my_account'] ) ? 'yes' : 'no';
		$input['show_in_emails']     = ! empty( $input['show_in_emails'] ) ? 'yes' : 'no';
		$input['max_file_size_mb']   = max( 1, (int) ( $input['max_file_size_mb'] ?? 5 ) );
		$input['allowed_file_types'] = sanitize_text_field( $input['allowed_file_types'] ?? '' );
		$input['layout_style']       = sanitize_text_field( $input['layout_style'] ?? 'boxed' );
		$input['label_alignment']    = sanitize_text_field( $input['label_alignment'] ?? 'top' );
		$input['custom_css']         = wp_strip_all_tags( $input['custom_css'] ?? '' );
		return $input;
	}

	public static function render_page(): void {
		Order_Handler::maybe_handle_export_download();

		$tab = ! empty( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		if ( ! in_array( $tab, array( 'general', 'export', 'analytics' ), true ) ) {
			$tab = 'general';
		}

		$settings = wp_parse_args(
			get_option( 'itemnotes_pro_settings', array() ),
			array(
				'enabled'            => 'yes',
				'max_file_size_mb'   => 5,
				'allowed_file_types' => 'jpg,jpeg,png,pdf,svg,ai,eps,doc,docx,txt',
				'show_in_cart'       => 'yes',
				'show_in_checkout'   => 'yes',
				'show_in_my_account' => 'yes',
				'show_in_emails'     => 'yes',
				'layout_style'       => 'boxed',
				'label_alignment'    => 'top',
				'custom_css'         => '',
			)
		);
		$active_locations = 0;
		foreach ( array( 'show_in_cart', 'show_in_checkout', 'show_in_my_account', 'show_in_emails' ) as $loc_key ) {
			if ( 'yes' === ( $settings[ $loc_key ] ?? 'no' ) ) {
				++$active_locations;
			}
		}
		?>
		<div class="wrap inp-saas-page">
			<header class="inp-saas-hero">
				<div>
					<span class="inp-kicker"><?php esc_html_e( 'Premium Add-on', 'itemnotes-pro' ); ?></span>
					<h1><?php esc_html_e( 'ItemNotes Pro', 'itemnotes-pro' ); ?></h1>
					<p><?php esc_html_e( 'Configure product instructions, uploads, exports, and analytics from one unified control center.', 'itemnotes-pro' ); ?></p>
				</div>
				<div class="inp-hero-metrics">
					<div class="inp-metric-card">
						<span><?php esc_html_e( 'Plugin Status', 'itemnotes-pro' ); ?></span>
						<strong><?php echo 'yes' === ( $settings['enabled'] ?? 'yes' ) ? esc_html__( 'Enabled', 'itemnotes-pro' ) : esc_html__( 'Disabled', 'itemnotes-pro' ); ?></strong>
					</div>
					<div class="inp-metric-card">
						<span><?php esc_html_e( 'Live Locations', 'itemnotes-pro' ); ?></span>
						<strong><?php echo esc_html( (string) $active_locations ); ?>/4</strong>
					</div>
					<div class="inp-metric-card">
						<span><?php esc_html_e( 'Max Upload', 'itemnotes-pro' ); ?></span>
						<strong><?php echo esc_html( (string) $settings['max_file_size_mb'] ); ?>MB</strong>
					</div>
				</div>
			</header>

			<nav class="inp-tab-nav">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=itemnotes-pro&tab=general' ) ); ?>" class="inp-tab <?php echo 'general' === $tab ? 'is-active' : ''; ?>"><?php esc_html_e( 'General', 'itemnotes-pro' ); ?></a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=itemnotes-pro&tab=export' ) ); ?>" class="inp-tab <?php echo 'export' === $tab ? 'is-active' : ''; ?>"><?php esc_html_e( 'Export', 'itemnotes-pro' ); ?></a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=itemnotes-pro&tab=analytics' ) ); ?>" class="inp-tab <?php echo 'analytics' === $tab ? 'is-active' : ''; ?>"><?php esc_html_e( 'Analytics', 'itemnotes-pro' ); ?></a>
			</nav>

			<section class="inp-saas-surface">
			<?php if ( 'export' === $tab ) : ?>
				<?php Order_Handler::render_export_panel(); ?>
			<?php elseif ( 'analytics' === $tab ) : ?>
				<?php Order_Handler::render_analytics_panel(); ?>
			<?php else : ?>
				<form method="post" action="options.php">
					<?php settings_fields( 'itemnotes_pro_settings_group' ); ?>
					<table class="form-table inp-settings-grid" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Enable Globally', 'itemnotes-pro' ); ?></th>
							<td><label><input type="checkbox" name="itemnotes_pro_settings[enabled]" value="1" <?php checked( 'yes', $settings['enabled'] ); ?> /> <?php esc_html_e( 'Enable plugin output', 'itemnotes-pro' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'File Size Limit (MB)', 'itemnotes-pro' ); ?></th>
							<td><input type="number" min="1" max="100" name="itemnotes_pro_settings[max_file_size_mb]" value="<?php echo esc_attr( (string) $settings['max_file_size_mb'] ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Allowed File Types', 'itemnotes-pro' ); ?></th>
							<td><input type="text" class="regular-text" name="itemnotes_pro_settings[allowed_file_types]" value="<?php echo esc_attr( $settings['allowed_file_types'] ); ?>" />
							<p class="description">jpg,jpeg,png,pdf,svg,ai,eps...</p></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Display Locations', 'itemnotes-pro' ); ?></th>
							<td>
								<label><input type="checkbox" name="itemnotes_pro_settings[show_in_cart]" value="1" <?php checked( 'yes', $settings['show_in_cart'] ); ?> /> <?php esc_html_e( 'Cart', 'itemnotes-pro' ); ?></label><br />
								<label><input type="checkbox" name="itemnotes_pro_settings[show_in_checkout]" value="1" <?php checked( 'yes', $settings['show_in_checkout'] ); ?> /> <?php esc_html_e( 'Checkout', 'itemnotes-pro' ); ?></label><br />
								<label><input type="checkbox" name="itemnotes_pro_settings[show_in_my_account]" value="1" <?php checked( 'yes', $settings['show_in_my_account'] ); ?> /> <?php esc_html_e( 'My Account', 'itemnotes-pro' ); ?></label><br />
								<label><input type="checkbox" name="itemnotes_pro_settings[show_in_emails]" value="1" <?php checked( 'yes', $settings['show_in_emails'] ); ?> /> <?php esc_html_e( 'Emails', 'itemnotes-pro' ); ?></label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Layout Style', 'itemnotes-pro' ); ?></th>
							<td>
								<select name="itemnotes_pro_settings[layout_style]">
									<option value="boxed" <?php selected( 'boxed', $settings['layout_style'] ); ?>><?php esc_html_e( 'Boxed', 'itemnotes-pro' ); ?></option>
									<option value="compact" <?php selected( 'compact', $settings['layout_style'] ); ?>><?php esc_html_e( 'Compact', 'itemnotes-pro' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Label Alignment', 'itemnotes-pro' ); ?></th>
							<td>
								<select name="itemnotes_pro_settings[label_alignment]">
									<option value="top" <?php selected( 'top', $settings['label_alignment'] ); ?>><?php esc_html_e( 'Top', 'itemnotes-pro' ); ?></option>
									<option value="left" <?php selected( 'left', $settings['label_alignment'] ); ?>><?php esc_html_e( 'Left', 'itemnotes-pro' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Custom CSS', 'itemnotes-pro' ); ?></th>
							<td><textarea name="itemnotes_pro_settings[custom_css]" rows="6" class="large-text code"><?php echo esc_textarea( $settings['custom_css'] ); ?></textarea></td>
						</tr>
					</table>
					<?php submit_button(); ?>
				</form>
			<?php endif; ?>
			</section>
		</div>
		<?php
	}
}
