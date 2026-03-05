<?php
namespace ItemNotes_Pro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Upload_Handler {
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'ensure_secure_directory' ) );
	}

	public static function ensure_secure_directory(): void {
		$upload = wp_upload_dir();
		$dir    = trailingslashit( $upload['basedir'] ) . 'itemnotes-pro';

		if ( ! file_exists( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		$htaccess = $dir . '/.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			file_put_contents( $htaccess, "Options -Indexes\n<FilesMatch \"\\.(php|phtml|php3|php4|php5|phar)$\">\nDeny from all\n</FilesMatch>\n" );
		}
	}

	public static function handle( array $file, array $settings = array() ): array {
		$max_mb  = max( 1, (int) ( $settings['max_file_size_mb'] ?? 5 ) );
		$allowed = array_filter( array_map( 'trim', explode( ',', (string) ( $settings['allowed_file_types'] ?? '' ) ) ) );
		$ext     = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );

		if ( ! empty( $allowed ) && ! in_array( $ext, $allowed, true ) ) {
			return array( 'error' => __( 'This file type is not allowed.', 'itemnotes-pro' ) );
		}

		if ( (int) $file['size'] > ( $max_mb * 1024 * 1024 ) ) {
			return array( 'error' => __( 'File size exceeds the configured limit.', 'itemnotes-pro' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		$upload = wp_upload_bits( self::rename_for_order( $file['name'] ), null, file_get_contents( $file['tmp_name'] ) );
		if ( ! empty( $upload['error'] ) ) {
			return array( 'error' => $upload['error'] );
		}

		return array(
			'url'  => $upload['url'],
			'path' => $upload['file'],
			'name' => basename( $upload['file'] ),
		);
	}

	private static function rename_for_order( string $filename ): string {
		$ext  = pathinfo( $filename, PATHINFO_EXTENSION );
		$base = pathinfo( $filename, PATHINFO_FILENAME );
		return sanitize_file_name( $base . '-' . gmdate( 'YmdHis' ) . '-' . wp_generate_password( 4, false, false ) . '.' . $ext );
	}
}
