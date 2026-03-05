<?php
namespace ItemNotes_Pro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Order_Handler {
	public static function init(): void {
		add_filter( 'manage_edit-shop_order_columns', array( __CLASS__, 'add_order_column' ) );
		add_action( 'manage_shop_order_posts_custom_column', array( __CLASS__, 'render_order_column' ) );
	}

	public static function add_order_column( array $columns ): array {
		$columns['itemnotes_pro'] = __( 'Item Notes', 'itemnotes-pro' );
		return $columns;
	}

	public static function render_order_column( string $column ): void {
		if ( 'itemnotes_pro' !== $column ) {
			return;
		}

		$order_id = get_the_ID();
		$order    = wc_get_order( $order_id );
		if ( ! $order ) {
			echo '&mdash;';
			return;
		}

		$has = false;
		foreach ( $order->get_items() as $item ) {
			if ( $item->get_meta( '_itemnotes_values', true ) || $item->get_meta( '_itemnotes_files', true ) ) {
				$has = true;
				break;
			}
		}

		echo $has ? '<span style="color:#0a7d2a;font-weight:600;">' . esc_html__( 'Yes', 'itemnotes-pro' ) . '</span>' : '&mdash;';
	}

	public static function maybe_handle_export_download(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		if ( isset( $_POST['itemnotes_export'] ) && check_admin_referer( 'itemnotes_export_action', 'itemnotes_export_nonce' ) ) {
			self::stream_csv();
			exit;
		}
	}

	public static function render_export_panel(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		?>
		<h2><?php esc_html_e( 'Export Item Notes', 'itemnotes-pro' ); ?></h2>
		<form method="post">
			<?php wp_nonce_field( 'itemnotes_export_action', 'itemnotes_export_nonce' ); ?>
			<p><label><?php esc_html_e( 'From Date', 'itemnotes-pro' ); ?> <input type="date" name="from_date" /></label></p>
			<p><label><?php esc_html_e( 'To Date', 'itemnotes-pro' ); ?> <input type="date" name="to_date" /></label></p>
			<p><button class="button button-primary" name="itemnotes_export" value="1"><?php esc_html_e( 'Download CSV', 'itemnotes-pro' ); ?></button></p>
		</form>
		<?php
	}

	public static function render_analytics_panel(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$from = ! empty( $_GET['from_date'] ) ? sanitize_text_field( wp_unslash( $_GET['from_date'] ) ) : gmdate( 'Y-m-01' );
		$to   = ! empty( $_GET['to_date'] ) ? sanitize_text_field( wp_unslash( $_GET['to_date'] ) ) : gmdate( 'Y-m-d' );

		$report = self::build_analytics_report( $from, $to );
		?>
		<div class="itemnotes-analytics-wrap">
			<h2><?php esc_html_e( 'ItemNotes Analytics', 'itemnotes-pro' ); ?></h2>
			<form method="get" style="margin: 12px 0 20px;">
				<input type="hidden" name="page" value="itemnotes-pro" />
				<input type="hidden" name="tab" value="analytics" />
				<label><?php esc_html_e( 'From', 'itemnotes-pro' ); ?> <input type="date" name="from_date" value="<?php echo esc_attr( $from ); ?>" /></label>
				<label style="margin-left:10px;"><?php esc_html_e( 'To', 'itemnotes-pro' ); ?> <input type="date" name="to_date" value="<?php echo esc_attr( $to ); ?>" /></label>
				<button class="button button-secondary" type="submit"><?php esc_html_e( 'Apply', 'itemnotes-pro' ); ?></button>
			</form>

			<div class="notice notice-info"><p><?php echo esc_html( sprintf( __( 'Orders scanned: %d | Items with instructions/uploads: %d', 'itemnotes-pro' ), $report['orders_scanned'], $report['items_with_data'] ) ); ?></p></div>

			<h2><?php esc_html_e( 'Instruction Usage Per Product', 'itemnotes-pro' ); ?></h2>
			<?php self::render_table( array( 'Product', 'Usage Count' ), $report['per_product'] ); ?>

			<h2><?php esc_html_e( 'Most Used Instruction Values', 'itemnotes-pro' ); ?></h2>
			<?php self::render_table( array( 'Field: Value', 'Usage Count' ), $report['top_values'] ); ?>

			<h2><?php esc_html_e( 'Most Uploaded File Types', 'itemnotes-pro' ); ?></h2>
			<?php self::render_table( array( 'File Type', 'Uploads' ), $report['top_file_types'] ); ?>
		</div>
		<?php
	}

	private static function build_analytics_report( string $from, string $to ): array {
		$args = array(
			'limit'        => -1,
			'type'         => 'shop_order',
			'date_created' => $from . '...' . $to,
			'status'       => array_keys( wc_get_order_statuses() ),
		);

		$orders = wc_get_orders( $args );

		$per_product  = array();
		$top_values   = array();
		$top_types    = array();
		$item_counter = 0;

		foreach ( $orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				$notes = (array) $item->get_meta( '_itemnotes_values', true );
				$files = (array) $item->get_meta( '_itemnotes_files', true );

				if ( empty( $notes ) && empty( $files ) ) {
					continue;
				}

				++$item_counter;
				$product_key = (string) $item->get_name();
				$per_product[ $product_key ] = ( $per_product[ $product_key ] ?? 0 ) + 1;

				foreach ( $notes as $note_key => $note_value ) {
					$value = trim( (string) $note_value );
					if ( '' === $value ) {
						continue;
					}
					$key = $note_key . ': ' . $value;
					$top_values[ $key ] = ( $top_values[ $key ] ?? 0 ) + 1;
				}

				foreach ( $files as $file_list ) {
					foreach ( (array) $file_list as $file ) {
						$name = (string) ( $file['name'] ?? '' );
						$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
						if ( '' === $ext ) {
							$ext = 'unknown';
						}
						$top_types[ $ext ] = ( $top_types[ $ext ] ?? 0 ) + 1;
					}
				}
			}
		}

		arsort( $per_product );
		arsort( $top_values );
		arsort( $top_types );

		return array(
			'orders_scanned' => count( $orders ),
			'items_with_data' => $item_counter,
			'per_product'    => self::slice_assoc_to_rows( $per_product ),
			'top_values'     => self::slice_assoc_to_rows( $top_values ),
			'top_file_types' => self::slice_assoc_to_rows( $top_types ),
		);
	}

	private static function slice_assoc_to_rows( array $assoc, int $limit = 15 ): array {
		$rows = array();
		foreach ( array_slice( $assoc, 0, $limit, true ) as $label => $value ) {
			$rows[] = array( (string) $label, (string) $value );
		}
		return $rows;
	}

	private static function render_table( array $headers, array $rows ): void {
		echo '<table class="widefat striped" style="max-width:900px;">';
		echo '<thead><tr>';
		foreach ( $headers as $header ) {
			echo '<th>' . esc_html( $header ) . '</th>';
		}
		echo '</tr></thead><tbody>';

		if ( empty( $rows ) ) {
			echo '<tr><td colspan="2">' . esc_html__( 'No data in selected range.', 'itemnotes-pro' ) . '</td></tr>';
		} else {
			foreach ( $rows as $row ) {
				echo '<tr><td>' . esc_html( (string) $row[0] ) . '</td><td>' . esc_html( (string) $row[1] ) . '</td></tr>';
			}
		}

		echo '</tbody></table>';
	}

	private static function stream_csv(): void {
		$from = ! empty( $_POST['from_date'] ) ? sanitize_text_field( wp_unslash( $_POST['from_date'] ) ) : '';
		$to   = ! empty( $_POST['to_date'] ) ? sanitize_text_field( wp_unslash( $_POST['to_date'] ) ) : '';

		$args = array(
			'limit' => -1,
			'type'  => 'shop_order',
		);
		if ( $from ) {
			$args['date_created'] = $from . '...' . ( $to ?: gmdate( 'Y-m-d' ) );
		}

		$orders = wc_get_orders( $args );
		header( 'Content-Type: text/csv' );
		header( 'Content-Disposition: attachment; filename=itemnotes-export-' . gmdate( 'YmdHis' ) . '.csv' );

		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'Order ID', 'Date', 'Product', 'Notes JSON', 'Files JSON' ) );

		foreach ( $orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				$notes = $item->get_meta( '_itemnotes_values', true );
				$files = $item->get_meta( '_itemnotes_files', true );
				if ( empty( $notes ) && empty( $files ) ) {
					continue;
				}

				fputcsv(
					$out,
					array(
						$order->get_id(),
						$order->get_date_created() ? $order->get_date_created()->date_i18n( 'Y-m-d H:i:s' ) : '',
						$item->get_name(),
						wp_json_encode( $notes ),
						wp_json_encode( $files ),
					)
				);
			}
		}

		fclose( $out );
	}
}
