<?php
/**
 * Security helpers: nonces, capability checks, sanitization, rate limiting.
 *
 * @package IndoSchoolERP\Core
 */

namespace IndoSchoolERP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERP_Security
 */
class ERP_Security {

	/**
	 * Verify a nonce and die on failure.
	 *
	 * @param string $nonce  The nonce value.
	 * @param string $action The nonce action string.
	 */
	public static function verify_nonce( string $nonce, string $action ): void {
		if ( ! wp_verify_nonce( $nonce, $action ) ) {
			wp_send_json_error( [ 'message' => __( 'Security check failed. Please refresh and try again.', 'indo-school-erp' ) ], 403 );
		}
	}

	/**
	 * Verify AJAX nonce from $_POST and check capability.
	 *
	 * @param string $capability Required capability.
	 * @param string $nonce_key  POST key holding the nonce (default: 'nonce').
	 * @param string $action     Nonce action (default: 'iserp_ajax').
	 */
	public static function verify_ajax_request(
		string $capability = 'iserp_view_dashboard',
		string $nonce_key = 'nonce',
		string $action = 'iserp_ajax'
	): void {
		$nonce = isset( $_POST[ $nonce_key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $nonce_key ] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, $action ) ) {
			wp_send_json_error( [ 'message' => __( 'Security verification failed.', 'indo-school-erp' ) ], 403 );
		}

		if ( ! current_user_can( $capability ) ) {
			wp_send_json_error( [ 'message' => __( 'You do not have permission to perform this action.', 'indo-school-erp' ) ], 403 );
		}
	}

	/**
	 * Check capability and die if not allowed.
	 *
	 * @param string $capability The required capability.
	 */
	public static function check_capability( string $capability ): void {
		if ( ! current_user_can( $capability ) ) {
			wp_die(
				esc_html__( 'You do not have sufficient permissions to access this page.', 'indo-school-erp' ),
				esc_html__( 'Access Denied', 'indo-school-erp' ),
				[ 'response' => 403, 'back_link' => true ]
			);
		}
	}

	/**
	 * Sanitize a text input value.
	 *
	 * @param mixed $value The raw input value.
	 * @return string
	 */
	public static function sanitize_text( mixed $value ): string {
		return sanitize_text_field( wp_unslash( (string) $value ) );
	}

	/**
	 * Sanitize textarea input.
	 *
	 * @param mixed $value The raw input value.
	 * @return string
	 */
	public static function sanitize_textarea( mixed $value ): string {
		return sanitize_textarea_field( wp_unslash( (string) $value ) );
	}

	/**
	 * Sanitize and validate an email address.
	 *
	 * @param mixed $value The raw email value.
	 * @return string Empty string if invalid.
	 */
	public static function sanitize_email( mixed $value ): string {
		$email = sanitize_email( wp_unslash( (string) $value ) );
		return is_email( $email ) ? $email : '';
	}

	/**
	 * Sanitize an integer value.
	 *
	 * @param mixed $value The raw value.
	 * @return int
	 */
	public static function sanitize_int( mixed $value ): int {
		return (int) $value;
	}

	/**
	 * Sanitize a float/decimal value.
	 *
	 * @param mixed $value The raw value.
	 * @return float
	 */
	public static function sanitize_decimal( mixed $value ): float {
		return (float) filter_var( $value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION );
	}

	/**
	 * Sanitize a date string (Y-m-d format).
	 *
	 * @param mixed  $value  The raw date string.
	 * @param string $format Expected format.
	 * @return string Empty string if invalid.
	 */
	public static function sanitize_date( mixed $value, string $format = 'Y-m-d' ): string {
		$date = sanitize_text_field( wp_unslash( (string) $value ) );
		$d    = \DateTime::createFromFormat( $format, $date );
		return ( $d && $d->format( $format ) === $date ) ? $date : '';
	}

	/**
	 * Sanitize file upload, enforce allowed MIME types, and move to secure location.
	 *
	 * @param array<string, mixed> $file         The $_FILES entry.
	 * @param array<string>        $allowed_types Allowed MIME types.
	 * @param string               $sub_dir       Upload sub-directory.
	 * @return array{url: string, path: string, error: string}
	 */
	public static function handle_file_upload( array $file, array $allowed_types, string $sub_dir = 'erp-docs' ): array {
		$result = [ 'url' => '', 'path' => '', 'error' => '' ];

		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$finfo     = finfo_open( FILEINFO_MIME_TYPE );
		$mime_type = finfo_file( $finfo, $file['tmp_name'] );
		finfo_close( $finfo );

		if ( ! in_array( $mime_type, $allowed_types, true ) ) {
			$result['error'] = __( 'File type not allowed.', 'indo-school-erp' );
			return $result;
		}

		// Max file size: 5 MB.
		if ( $file['size'] > 5 * 1024 * 1024 ) {
			$result['error'] = __( 'File size must not exceed 5 MB.', 'indo-school-erp' );
			return $result;
		}

		add_filter( 'upload_dir', fn( $dirs ) => self::custom_upload_dir( $dirs, $sub_dir ) );
		$uploaded = wp_handle_upload( $file, [ 'test_form' => false, 'mimes' => array_combine( $allowed_types, $allowed_types ) ] );
		remove_filter( 'upload_dir', fn( $dirs ) => self::custom_upload_dir( $dirs, $sub_dir ) );

		if ( isset( $uploaded['error'] ) ) {
			$result['error'] = $uploaded['error'];
		} else {
			$result['url']  = $uploaded['url'];
			$result['path'] = $uploaded['file'];
		}

		return $result;
	}

	/**
	 * Redirect uploads to a custom sub-directory.
	 *
	 * @param array<string, string> $dirs   Upload dirs array.
	 * @param string                $sub_dir Sub-directory name.
	 * @return array<string, string>
	 */
	private static function custom_upload_dir( array $dirs, string $sub_dir ): array {
		$dirs['subdir'] = '/' . $sub_dir;
		$dirs['path']   = $dirs['basedir'] . '/' . $sub_dir;
		$dirs['url']    = $dirs['baseurl'] . '/' . $sub_dir;
		return $dirs;
	}

	/**
	 * Simple rate limiter using WordPress transients.
	 * Returns true if rate limit is exceeded.
	 *
	 * @param string $key     Unique rate-limit key.
	 * @param int    $limit   Max attempts.
	 * @param int    $window  Time window in seconds.
	 * @return bool True if limit exceeded.
	 */
	public static function is_rate_limited( string $key, int $limit = 10, int $window = 60 ): bool {
		$transient_key = 'iserp_rl_' . md5( $key );
		$attempts      = (int) get_transient( $transient_key );

		if ( $attempts >= $limit ) {
			return true;
		}

		if ( 0 === $attempts ) {
			set_transient( $transient_key, 1, $window );
		} else {
			set_transient( $transient_key, $attempts + 1, $window );
		}

		return false;
	}

	/**
	 * Get the client's real IP address.
	 *
	 * @return string
	 */
	public static function get_client_ip(): string {
		$headers = [
			'HTTP_CF_CONNECTING_IP',
			'HTTP_X_FORWARDED_FOR',
			'HTTP_X_FORWARDED',
			'HTTP_FORWARDED_FOR',
			'HTTP_FORWARDED',
			'REMOTE_ADDR',
		];

		foreach ( $headers as $header ) {
			if ( ! empty( $_SERVER[ $header ] ) ) {
				$ip = sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) );
				// Take the first IP if comma-separated.
				$ip = explode( ',', $ip )[0];
				$ip = trim( $ip );
				if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					return $ip;
				}
			}
		}

		return '0.0.0.0';
	}
}
