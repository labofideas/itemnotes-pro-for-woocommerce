<?php
namespace ItemNotes_Pro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once ITEMNOTES_PRO_PATH . 'admin/field-builder-ui.php';

class Product_Tab {
	public static function init(): void {
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'register_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'render_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save' ) );
	}

	public static function register_tab( array $tabs ): array {
		$tabs['itemnotes_pro'] = array(
			'label'    => __( 'Item Notes', 'itemnotes-pro' ),
			'target'   => 'itemnotes_pro_panel',
			'class'    => array(),
			'priority' => 85,
		);
		return $tabs;
	}

	public static function render_panel(): void {
		global $post;
		$enabled = get_post_meta( $post->ID, '_inp_enabled', true );
		$fields  = get_post_meta( $post->ID, '_inp_fields', true );
		$fields  = is_array( $fields ) ? $fields : array();
		?>
		<div id="itemnotes_pro_panel" class="panel woocommerce_options_panel">
			<div class="options_group">
				<p class="form-field">
					<label for="_inp_enabled"><?php esc_html_e( 'Enable ItemNotes', 'itemnotes-pro' ); ?></label>
					<input type="checkbox" id="_inp_enabled" name="_inp_enabled" value="yes" <?php checked( 'yes', $enabled ); ?> />
				</p>
				<?php wp_nonce_field( 'itemnotes_pro_product_nonce', 'itemnotes_pro_product_nonce' ); ?>
				<p class="description" style="margin:0 0 12px;">
					<?php esc_html_e( 'Custom rule syntax supports: qty>50, subtotal>=100, role:customer, variation:123, category:engraving, field:engraving_enabled=1. Combine with &&.', 'itemnotes-pro' ); ?>
				</p>
				<p>
					<button type="button" class="button button-secondary" id="inp-add-field-row"><?php esc_html_e( 'Add Field', 'itemnotes-pro' ); ?></button>
				</p>
				<div class="inp-builder-wrap">
					<table class="widefat striped" id="inp-field-builder">
						<thead>
							<tr>
								<th></th>
								<th><?php esc_html_e( 'Field ID', 'itemnotes-pro' ); ?></th>
								<th><?php esc_html_e( 'Label', 'itemnotes-pro' ); ?></th>
								<th><?php esc_html_e( 'Type', 'itemnotes-pro' ); ?></th>
								<th><?php esc_html_e( 'Req', 'itemnotes-pro' ); ?></th>
								<th><?php esc_html_e( 'Placeholder', 'itemnotes-pro' ); ?></th>
								<th><?php esc_html_e( 'Options', 'itemnotes-pro' ); ?></th>
								<th><?php esc_html_e( 'Max Chars', 'itemnotes-pro' ); ?></th>
								<th><?php esc_html_e( 'Cond. Field', 'itemnotes-pro' ); ?></th>
								<th><?php esc_html_e( 'Op', 'itemnotes-pro' ); ?></th>
								<th><?php esc_html_e( 'Cond. Value', 'itemnotes-pro' ); ?></th>
								<th><?php esc_html_e( 'Min Qty', 'itemnotes-pro' ); ?></th>
								<th><?php esc_html_e( 'Min Subtotal', 'itemnotes-pro' ); ?></th>
								<th><?php esc_html_e( 'User Roles', 'itemnotes-pro' ); ?></th>
								<th><?php esc_html_e( 'Variation IDs', 'itemnotes-pro' ); ?></th>
								<th><?php esc_html_e( 'Categories', 'itemnotes-pro' ); ?></th>
								<th><?php esc_html_e( 'Custom Rule', 'itemnotes-pro' ); ?></th>
								<th></th>
							</tr>
						</thead>
						<tbody>
							<?php Field_Builder_UI::render_rows( $fields ); ?>
						</tbody>
					</table>
					<table style="display:none;"><tbody id="inp-row-template"><?php Field_Builder_UI::render_template_row(); ?></tbody></table>
				</div>
			</div>
		</div>
		<?php
	}

	public static function save( \WC_Product $product ): void {
		if ( empty( $_POST['itemnotes_pro_product_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['itemnotes_pro_product_nonce'] ) ), 'itemnotes_pro_product_nonce' ) ) {
			return;
		}

		$product->update_meta_data( '_inp_enabled', ! empty( $_POST['_inp_enabled'] ) ? 'yes' : 'no' );

		$rows   = isset( $_POST['inp_fields'] ) && is_array( $_POST['inp_fields'] ) ? wp_unslash( $_POST['inp_fields'] ) : array();
		$fields = array();

		foreach ( $rows as $row ) {
			$id = isset( $row['id'] ) ? sanitize_key( $row['id'] ) : '';
			if ( empty( $id ) ) {
				continue;
			}

			$fields[] = array(
				'id'                 => $id,
				'label'              => sanitize_text_field( $row['label'] ?? $id ),
				'type'               => sanitize_key( $row['type'] ?? 'text' ),
				'required'           => ! empty( $row['required'] ) ? 1 : 0,
				'placeholder'        => sanitize_text_field( $row['placeholder'] ?? '' ),
				'options'            => sanitize_text_field( $row['options'] ?? '' ),
				'max_chars'          => absint( $row['max_chars'] ?? 0 ),
				'condition_field'    => sanitize_key( $row['condition_field'] ?? '' ),
				'condition_operator' => sanitize_key( $row['condition_operator'] ?? 'equals' ),
				'condition_value'    => sanitize_text_field( $row['condition_value'] ?? '' ),
				'min_qty'            => absint( $row['min_qty'] ?? 0 ),
				'min_subtotal'       => isset( $row['min_subtotal'] ) ? max( 0, (float) $row['min_subtotal'] ) : 0,
				'user_roles'         => sanitize_text_field( $row['user_roles'] ?? '' ),
				'variation_ids'      => sanitize_text_field( $row['variation_ids'] ?? '' ),
				'categories'         => sanitize_text_field( $row['categories'] ?? '' ),
				'custom_rule'        => sanitize_text_field( $row['custom_rule'] ?? '' ),
			);
		}

		$product->update_meta_data( '_inp_fields', $fields );
	}
}
