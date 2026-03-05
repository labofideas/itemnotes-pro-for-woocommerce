<?php
namespace ItemNotes_Pro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Ajax_Handler {
	public static function init(): void {
		add_action( 'wp_ajax_itemnotes_pro_autosave', array( __CLASS__, 'autosave' ) );
		add_action( 'wp_ajax_nopriv_itemnotes_pro_autosave', array( __CLASS__, 'autosave' ) );
	}

	public static function autosave(): void {
		if ( empty( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'itemnotes_pro_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'itemnotes-pro' ) ), 403 );
		}

		$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		$fields     = isset( $_POST['fields'] ) && is_array( $_POST['fields'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['fields'] ) ) : array();

		if ( ! $product_id ) {
			wp_send_json_error( array( 'message' => __( 'Missing product.', 'itemnotes-pro' ) ), 400 );
		}

		$session_key = 'inp_draft_' . $product_id;
		if ( WC()->session ) {
			WC()->session->set( $session_key, $fields );
		}

		wp_send_json_success( array( 'message' => __( 'Draft saved.', 'itemnotes-pro' ) ) );
	}
}
