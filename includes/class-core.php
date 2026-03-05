<?php
namespace ItemNotes_Pro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Core {
	private static ?Core $instance = null;

	public static function instance(): Core {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public static function activate(): void {
		$defaults = array(
			'enabled'                 => 'yes',
			'max_file_size_mb'        => 5,
			'allowed_file_types'      => 'jpg,jpeg,png,pdf,svg,ai,eps,doc,docx,txt',
			'show_in_cart'            => 'yes',
			'show_in_checkout'        => 'yes',
			'show_in_my_account'      => 'yes',
			'show_in_emails'          => 'yes',
			'layout_style'            => 'boxed',
			'label_alignment'         => 'top',
			'custom_css'              => '',
		);
		update_option( 'itemnotes_pro_settings', wp_parse_args( get_option( 'itemnotes_pro_settings', array() ), $defaults ) );
	}

	public function boot(): void {
		require_once ITEMNOTES_PRO_PATH . 'admin/settings-page.php';
		require_once ITEMNOTES_PRO_PATH . 'admin/product-tab.php';
		require_once ITEMNOTES_PRO_PATH . 'public/render-fields.php';
		require_once ITEMNOTES_PRO_PATH . 'public/ajax-handler.php';

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_public_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

		Settings_Page::init();
		Product_Tab::init();
		Render_Fields::init();
		Ajax_Handler::init();
		Order_Handler::init();
		Upload_Handler::init();
	}

	public function load_textdomain(): void {
		load_plugin_textdomain( 'itemnotes-pro', false, dirname( plugin_basename( ITEMNOTES_PRO_FILE ) ) . '/languages' );
	}

	public function enqueue_public_assets(): void {
		wp_enqueue_style( 'itemnotes-pro-public', ITEMNOTES_PRO_URL . 'assets/css/public.css', array(), ITEMNOTES_PRO_VERSION );
		wp_enqueue_script( 'itemnotes-pro-public', ITEMNOTES_PRO_URL . 'assets/js/public.js', array( 'jquery' ), ITEMNOTES_PRO_VERSION, true );
		wp_localize_script(
			'itemnotes-pro-public',
			'itemnotesPro',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'itemnotes_pro_nonce' ),
			)
		);

		$settings = get_option( 'itemnotes_pro_settings', array() );
		if ( ! empty( $settings['custom_css'] ) ) {
			wp_add_inline_style( 'itemnotes-pro-public', wp_strip_all_tags( $settings['custom_css'] ) );
		}
	}

	public function enqueue_admin_assets( string $hook ): void {
		if ( false === strpos( $hook, 'woocommerce' ) && false === strpos( $hook, 'product' ) ) {
			return;
		}

		wp_enqueue_style( 'itemnotes-pro-admin', ITEMNOTES_PRO_URL . 'assets/css/admin.css', array(), ITEMNOTES_PRO_VERSION );
		wp_enqueue_script( 'jquery-ui-sortable' );
		wp_enqueue_script( 'itemnotes-pro-admin', ITEMNOTES_PRO_URL . 'assets/js/admin.js', array( 'jquery', 'jquery-ui-sortable' ), ITEMNOTES_PRO_VERSION, true );
	}
}
