<?php
namespace ItemNotes_Pro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Render_Fields {
	public static function init(): void {
		add_action( 'woocommerce_before_add_to_cart_button', array( __CLASS__, 'render' ), 25 );
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate' ), 10, 4 );
		add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'save_to_cart' ), 10, 3 );
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'display_cart_data' ), 10, 2 );
		add_filter( 'render_block', array( __CLASS__, 'append_notes_to_blocks' ), 20, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'store_on_order_item' ), 10, 4 );
		add_action( 'woocommerce_order_item_meta_end', array( __CLASS__, 'render_admin_order_item' ), 10, 4 );
		add_action( 'woocommerce_after_order_itemmeta', array( __CLASS__, 'render_admin_order_item_compat' ), 10, 3 );
		add_filter( 'woocommerce_hidden_order_itemmeta', array( __CLASS__, 'unhide_itemnotes_meta_keys' ) );
		add_filter( 'woocommerce_email_order_item_meta_fields', array( __CLASS__, 'email_item_meta' ), 10, 3 );
	}

	public static function render(): void {
		global $product;
		if ( ! $product ) {
			return;
		}

		$settings = get_option( 'itemnotes_pro_settings', array() );
		if ( ( $settings['enabled'] ?? 'yes' ) !== 'yes' ) {
			return;
		}

		$product_id = $product->get_id();
		$enabled    = get_post_meta( $product_id, '_inp_enabled', true );
		$fields     = get_post_meta( $product_id, '_inp_fields', true );
		$fields     = is_array( $fields ) ? $fields : array();

		if ( 'yes' !== $enabled || empty( $fields ) ) {
			return;
		}

		$context = self::build_context( $product_id, 0, 1 );
		echo '<div class="itemnotes-pro-wrap" data-layout="' . esc_attr( $settings['layout_style'] ?? 'boxed' ) . '" data-label-align="' . esc_attr( $settings['label_alignment'] ?? 'top' ) . '" data-user-role="' . esc_attr( (string) ( $context['user_role'] ?? '' ) ) . '" data-product-categories="' . esc_attr( implode( ',', (array) ( $context['product_categories'] ?? array() ) ) ) . '">';
		echo '<div class="inp-header"><h3>' . esc_html__( 'Item Instructions', 'itemnotes-pro' ) . '</h3><button type="button" class="button-link inp-toggle" aria-expanded="true">' . esc_html__( 'Collapse', 'itemnotes-pro' ) . '</button></div>';
		echo '<div class="inp-status" aria-live="polite"></div>';
		echo '<div class="inp-fields">';
		echo '<input type="hidden" name="itemnotes_product_id" value="' . esc_attr( (string) $product_id ) . '" />';

		foreach ( $fields as $field ) {
			$attrs = array(
				'field-id'          => $field['id'] ?? '',
				'cond-field'        => $field['condition_field'] ?? '',
				'cond-operator'     => $field['condition_operator'] ?? 'equals',
				'cond-value'        => $field['condition_value'] ?? '',
				'min-qty'           => (string) ( $field['min_qty'] ?? 0 ),
				'min-subtotal'      => (string) ( $field['min_subtotal'] ?? 0 ),
				'user-roles'        => (string) ( $field['user_roles'] ?? '' ),
				'variation-ids'     => (string) ( $field['variation_ids'] ?? '' ),
				'categories'        => (string) ( $field['categories'] ?? '' ),
				'custom-rule'       => (string) ( $field['custom_rule'] ?? '' ),
				'max-chars'         => (string) ( $field['max_chars'] ?? 0 ),
				'cart-subtotal'     => (string) ( $context['cart_subtotal'] ?? 0 ),
			);

			echo '<div class="inp-logic" ';
			foreach ( $attrs as $k => $v ) {
				echo 'data-' . esc_attr( $k ) . '="' . esc_attr( (string) $v ) . '" ';
			}
			echo '>';
			echo Field_Types::render( $field );
			echo '</div>';
		}

		echo '</div></div>';
	}

	public static function validate( bool $passed, int $product_id, int $quantity, int $variation_id = 0 ): bool {
		$enabled = get_post_meta( $product_id, '_inp_enabled', true );
		$fields  = get_post_meta( $product_id, '_inp_fields', true );
		$fields  = is_array( $fields ) ? $fields : array();
		$values  = isset( $_POST['inp_fields'] ) ? (array) wp_unslash( $_POST['inp_fields'] ) : array();

		if ( 'yes' !== $enabled || empty( $fields ) ) {
			return $passed;
		}

		if ( ! $variation_id && ! empty( $_POST['variation_id'] ) ) {
			$variation_id = absint( wp_unslash( $_POST['variation_id'] ) );
		}
		$context = self::build_context( $product_id, $variation_id, $quantity );

		foreach ( $fields as $field ) {
			if ( ! Conditional_Logic::should_show( $field, $values, $quantity, $context ) ) {
				continue;
			}

			$id      = $field['id'] ?? '';
			$type    = $field['type'] ?? 'text';
			$is_req  = ! empty( $field['required'] );
			$current = $values[ $id ] ?? '';

			if ( $is_req && 'file' === $type ) {
				if ( empty( $_FILES['inp_files']['name'][ $id ][0] ) ) {
					wc_add_notice( sprintf( __( '%s is required.', 'itemnotes-pro' ), $field['label'] ?? $id ), 'error' );
					$passed = false;
				}
			}

			if ( $is_req && 'file' !== $type && '' === trim( (string) $current ) ) {
				wc_add_notice( sprintf( __( '%s is required.', 'itemnotes-pro' ), $field['label'] ?? $id ), 'error' );
				$passed = false;
			}

			$max_chars = (int) ( $field['max_chars'] ?? 0 );
			if ( $max_chars > 0 && strlen( (string) $current ) > $max_chars ) {
				wc_add_notice( sprintf( __( '%s exceeded max characters.', 'itemnotes-pro' ), $field['label'] ?? $id ), 'error' );
				$passed = false;
			}
		}

		return $passed;
	}

	public static function save_to_cart( array $cart_item_data, int $product_id, int $variation_id ): array {
		$fields   = get_post_meta( $product_id, '_inp_fields', true );
		$fields   = is_array( $fields ) ? $fields : array();
		$values   = isset( $_POST['inp_fields'] ) ? (array) wp_unslash( $_POST['inp_fields'] ) : array();
		$settings = get_option( 'itemnotes_pro_settings', array() );

		$item_values = array();
		$item_files  = array();

		foreach ( $fields as $field ) {
			$id = $field['id'] ?? '';
			if ( ! $id ) {
				continue;
			}

			if ( isset( $values[ $id ] ) ) {
				$item_values[ $id ] = sanitize_text_field( (string) $values[ $id ] );
			}

			if ( 'file' === ( $field['type'] ?? '' ) && ! empty( $_FILES['inp_files']['tmp_name'][ $id ] ) ) {
				$tmp_list  = (array) $_FILES['inp_files']['tmp_name'][ $id ];
				$name_list = (array) $_FILES['inp_files']['name'][ $id ];
				$size_list = (array) $_FILES['inp_files']['size'][ $id ];

				foreach ( $tmp_list as $i => $tmp_name ) {
					if ( empty( $tmp_name ) || ! is_uploaded_file( $tmp_name ) ) {
						continue;
					}

					$result = Upload_Handler::handle(
						array(
							'name'     => $name_list[ $i ] ?? '',
							'tmp_name' => $tmp_name,
							'size'     => $size_list[ $i ] ?? 0,
						),
						$settings
					);

					if ( ! empty( $result['error'] ) ) {
						wc_add_notice( $result['error'], 'error' );
						continue;
					}

					$item_files[ $id ][] = $result;
				}
			}
		}

		if ( ! empty( $item_values ) ) {
			$cart_item_data['_itemnotes_values'] = $item_values;
		}

		if ( ! empty( $item_files ) ) {
			$cart_item_data['_itemnotes_files'] = $item_files;
		}

		if ( ! empty( $item_values ) || ! empty( $item_files ) ) {
			$cart_item_data['itemnotes_uid'] = wp_generate_uuid4();
		}

		return $cart_item_data;
	}

	public static function display_cart_data( array $item_data, array $cart_item ): array {
		$settings = get_option( 'itemnotes_pro_settings', array() );
		if ( ( $settings['show_in_cart'] ?? 'yes' ) !== 'yes' ) {
			return $item_data;
		}

		if ( ! empty( $cart_item['_itemnotes_values'] ) ) {
			foreach ( $cart_item['_itemnotes_values'] as $key => $value ) {
				if ( '' === (string) $value ) {
					continue;
				}
				$item_data[] = array(
					'key'   => ucwords( str_replace( '_', ' ', $key ) ),
					'value' => wc_clean( $value ),
				);
			}
		}

		if ( ! empty( $cart_item['_itemnotes_files'] ) ) {
			foreach ( $cart_item['_itemnotes_files'] as $field_id => $files ) {
				$links = array();
				foreach ( (array) $files as $file ) {
					if ( empty( $file['url'] ) ) {
						continue;
					}
					$links[] = '<a href="' . esc_url( $file['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $file['name'] ?? basename( $file['url'] ) ) . '</a>';
				}
				if ( ! empty( $links ) ) {
					$item_data[] = array(
						'key'   => ucwords( str_replace( '_', ' ', $field_id ) ) . ' ' . __( 'Files', 'itemnotes-pro' ),
						'value' => implode( ', ', $links ),
					);
				}
			}
		}

		return $item_data;
	}

	public static function store_on_order_item( \WC_Order_Item_Product $item, string $cart_item_key, array $values, \WC_Order $order ): void {
		if ( ! empty( $values['_itemnotes_values'] ) ) {
			$item->add_meta_data( '_itemnotes_values', $values['_itemnotes_values'], true );
		}
		if ( ! empty( $values['_itemnotes_files'] ) ) {
			$item->add_meta_data( '_itemnotes_files', $values['_itemnotes_files'], true );
		}
	}

	public static function render_admin_order_item( int $item_id, \WC_Order_Item $item, \WC_Order $order, bool $plain_text ): void {
		$values = $item->get_meta( '_itemnotes_values', true );
		$files  = $item->get_meta( '_itemnotes_files', true );
		if ( empty( $values ) && empty( $files ) ) {
			return;
		}

		echo '<div class="itemnotes-admin-view" style="margin-top:8px;padding:8px;border:1px solid #dcdcde;background:#fff;">';
		echo '<strong>' . esc_html__( 'Item Notes', 'itemnotes-pro' ) . '</strong>';
		if ( ! empty( $values ) ) {
			echo '<ul>';
			foreach ( (array) $values as $key => $value ) {
				echo '<li><strong>' . esc_html( ucwords( str_replace( '_', ' ', $key ) ) ) . ':</strong> ' . esc_html( (string) $value ) . '</li>';
			}
			echo '</ul>';
		}
		if ( ! empty( $files ) ) {
			echo '<ul>';
			foreach ( (array) $files as $key => $list ) {
				foreach ( (array) $list as $file ) {
					if ( empty( $file['url'] ) ) {
						continue;
					}
					echo '<li><strong>' . esc_html( ucwords( str_replace( '_', ' ', $key ) ) ) . ':</strong> <a href="' . esc_url( $file['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $file['name'] ?? basename( $file['url'] ) ) . '</a></li>';
				}
			}
			echo '</ul>';
		}
		echo '</div>';
	}

	public static function render_admin_order_item_compat( int $item_id, \WC_Order_Item $item, $product ): void {
		$order = $item->get_order();
		if ( ! $order instanceof \WC_Order ) {
			return;
		}
		self::render_admin_order_item( $item_id, $item, $order, false );
	}

	public static function unhide_itemnotes_meta_keys( array $hidden ): array {
		return array_values(
			array_diff(
				$hidden,
				array(
					'_itemnotes_values',
					'_itemnotes_files',
				)
			)
		);
	}

	public static function email_item_meta( array $fields, bool $sent_to_admin, \WC_Order_Item $item ): array {
		$settings = get_option( 'itemnotes_pro_settings', array() );
		if ( ( $settings['show_in_emails'] ?? 'yes' ) !== 'yes' ) {
			return $fields;
		}

		$values = $item->get_meta( '_itemnotes_values', true );
		if ( ! empty( $values ) ) {
			foreach ( (array) $values as $key => $value ) {
				$fields[ 'itemnotes_' . $key ] = array(
					'label' => ucwords( str_replace( '_', ' ', $key ) ),
					'value' => wc_clean( $value ),
				);
			}
		}
		return $fields;
	}

	public static function append_notes_to_blocks( string $content, array $block ): string {
		if ( is_admin() || ! function_exists( 'is_cart' ) || ! function_exists( 'is_checkout' ) ) {
			return $content;
		}

		$block_name = $block['blockName'] ?? '';
		if ( ! in_array( $block_name, array( 'woocommerce/cart', 'woocommerce/checkout' ), true ) ) {
			return $content;
		}

		if ( ( 'woocommerce/cart' === $block_name && ! is_cart() ) || ( 'woocommerce/checkout' === $block_name && ! is_checkout() ) ) {
			return $content;
		}

		$notes_html = self::build_cart_notes_panel_html();
		if ( '' === $notes_html ) {
			return $content;
		}

		return $content . $notes_html;
	}

	private static function build_cart_notes_panel_html(): string {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return '';
		}

		$rows = array();
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$product_name = $cart_item['data'] instanceof \WC_Product ? $cart_item['data']->get_name() : __( 'Cart Item', 'itemnotes-pro' );
			$values       = ! empty( $cart_item['_itemnotes_values'] ) ? (array) $cart_item['_itemnotes_values'] : array();
			$files        = ! empty( $cart_item['_itemnotes_files'] ) ? (array) $cart_item['_itemnotes_files'] : array();

			if ( empty( $values ) && empty( $files ) ) {
				continue;
			}

			$line = '<li><strong>' . esc_html( $product_name ) . ':</strong> ';
			$bits = array();
			foreach ( $values as $key => $value ) {
				if ( '' === trim( (string) $value ) ) {
					continue;
				}
				$bits[] = esc_html( ucwords( str_replace( '_', ' ', (string) $key ) ) . ': ' . (string) $value );
			}
			foreach ( $files as $field_key => $file_list ) {
				foreach ( (array) $file_list as $file ) {
					if ( empty( $file['name'] ) ) {
						continue;
					}
					$bits[] = esc_html( ucwords( str_replace( '_', ' ', (string) $field_key ) ) . ' file: ' . (string) $file['name'] );
				}
			}

			if ( empty( $bits ) ) {
				continue;
			}

			$line  .= implode( ' | ', $bits );
			$line  .= '</li>';
			$rows[] = $line;
		}

		if ( empty( $rows ) ) {
			return '';
		}

		return '<div class="itemnotes-cart-panel" style="margin:16px 0;padding:14px;border:1px solid #d8dee8;border-radius:10px;background:#f8fafc;"><h3 style="margin:0 0 8px;">' . esc_html__( 'Item Notes in Cart', 'itemnotes-pro' ) . '</h3><ul style="margin:0;padding-left:20px;">' . implode( '', $rows ) . '</ul></div>';
	}

	private static function build_context( int $product_id, int $variation_id, int $quantity ): array {
		$user_role = 'guest';
		$user      = wp_get_current_user();
		if ( $user instanceof \WP_User && ! empty( $user->roles ) ) {
			$user_role = (string) reset( $user->roles );
		}

		$cart_subtotal = 0.0;
		if ( function_exists( 'WC' ) && WC()->cart ) {
			$cart_subtotal = (float) WC()->cart->get_subtotal();
		}

		$term_slugs = array();
		$terms      = get_the_terms( $product_id, 'product_cat' );
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$term_slugs[] = (string) $term->slug;
			}
		}

		return array(
			'quantity'           => $quantity,
			'variation_id'       => $variation_id,
			'user_role'          => $user_role,
			'cart_subtotal'      => $cart_subtotal,
			'product_categories' => $term_slugs,
		);
	}
}
