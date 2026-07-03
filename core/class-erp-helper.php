<?php
/**
 * Helper utilities.
 *
 * @package IndoSchoolERP\Core
 */

namespace IndoSchoolERP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERP_Helper
 */
class ERP_Helper {

	/**
	 * Get a plugin option.
	 *
	 * @param string $key     Option key (without iserp_ prefix).
	 * @param string $default Default value.
	 * @return string
	 */
	public static function get_setting( string $key, string $default = '' ): string {
		return (string) get_option( 'iserp_' . $key, $default );
	}

	/**
	 * Format currency.
	 *
	 * @param float $amount Amount.
	 * @return string Formatted string.
	 */
	public static function format_currency( float $amount ): string {
		$symbol = get_option( 'iserp_currency_symbol', '₹' );
		return $symbol . number_format( $amount, 2 );
	}

	/**
	 * Format date.
	 *
	 * @param string $date_str Date string.
	 * @return string Formatted date.
	 */
	public static function format_date( string $date_str ): string {
		if ( ! $date_str || '0000-00-00' === $date_str ) return '—';
		$fmt = get_option( 'iserp_date_format', 'd/m/Y' );
		return gmdate( $fmt, strtotime( $date_str ) );
	}

	/**
	 * Get student full name.
	 *
	 * @param array<string, mixed> $student Student row.
	 * @return string
	 */
	public static function student_full_name( array $student ): string {
		return trim( ( $student['first_name'] ?? '' ) . ' ' . ( $student['last_name'] ?? '' ) );
	}

	/**
	 * Get current session ID.
	 *
	 * @return int
	 */
	public static function get_current_session_id(): int {
		$id = (int) get_option( 'iserp_current_session_id', 0 );
		if ( ! $id ) {
			global $wpdb;
			$id = (int) $wpdb->get_var( "SELECT id FROM {$wpdb->prefix}erp_sessions WHERE is_current=1 LIMIT 1" );
			if ( ! $id ) {
				$id = (int) $wpdb->get_var( "SELECT id FROM {$wpdb->prefix}erp_sessions ORDER BY id DESC LIMIT 1" );
			}
			if ( $id ) update_option( 'iserp_current_session_id', $id );
		}
		return $id;
	}

	/**
	 * Get all academic sessions.
	 *
	 * @return array<int, array{id: int, name: string}>
	 */
	public static function get_sessions(): array {
		global $wpdb;
		return $wpdb->get_results( "SELECT id, name FROM {$wpdb->prefix}erp_sessions ORDER BY start_date DESC", ARRAY_A ) ?: [];
	}

	/**
	 * Get all classes.
	 *
	 * @return array<int, array{id: int, name: string, numeric_id: int}>
	 */
	public static function get_classes(): array {
		global $wpdb;
		$cached = wp_cache_get( 'iserp_classes', 'iserp' );
		if ( false !== $cached ) return $cached;

		$classes = $wpdb->get_results( "SELECT id, name, numeric_id FROM {$wpdb->prefix}erp_classes ORDER BY numeric_id ASC, name ASC", ARRAY_A ) ?: [];
		wp_cache_set( 'iserp_classes', $classes, 'iserp', 600 );
		return $classes;
	}

	/**
	 * Get sections for a class.
	 *
	 * @param int $class_id Class ID.
	 * @return array<int, array{id: int, name: string, capacity: int}>
	 */
	public static function get_sections( int $class_id ): array {
		global $wpdb;
		if ( ! $class_id ) return [];
		return $wpdb->get_results( $wpdb->prepare( "SELECT id, name, capacity FROM {$wpdb->prefix}erp_sections WHERE class_id=%d ORDER BY name", $class_id ), ARRAY_A ) ?: [];
	}

	/**
	 * Get all subjects.
	 *
	 * @return array<int, array{id: int, name: string, code: string, subject_type: string}>
	 */
	public static function get_subjects(): array {
		global $wpdb;
		return $wpdb->get_results( "SELECT id, name, code, subject_type FROM {$wpdb->prefix}erp_subjects ORDER BY name", ARRAY_A ) ?: [];
	}

	/**
	 * Generate a unique receipt number.
	 *
	 * @return string
	 */
	public static function generate_receipt_number(): string {
		$prefix = get_option( 'iserp_receipt_prefix', 'RCP' );
		$year   = gmdate( 'Y' );
		$seq    = (int) get_option( 'iserp_receipt_seq', 0 ) + 1;
		update_option( 'iserp_receipt_seq', $seq );
		return sprintf( '%s%s%05d', $prefix, $year, $seq );
	}

	/**
	 * Generate a unique admission number.
	 *
	 * @return string
	 */
	public static function generate_admission_number(): string {
		$prefix = get_option( 'iserp_adm_prefix', 'ADM' );
		$year   = gmdate( 'Y' );
		$seq    = (int) get_option( 'iserp_adm_seq', 0 ) + 1;
		update_option( 'iserp_adm_seq', $seq );
		return sprintf( '%s%s%04d', $prefix, substr( $year, -2 ), $seq );
	}

	/**
	 * Generate a unique student ID.
	 *
	 * @return string
	 */
	public static function generate_student_id(): string {
		$seq = (int) get_option( 'iserp_student_seq', 1000 ) + 1;
		update_option( 'iserp_student_seq', $seq );
		return 'STU' . $seq;
	}

	/**
	 * Generate a unique teacher ID.
	 *
	 * @return string
	 */
	public static function generate_teacher_id(): string {
		$seq = (int) get_option( 'iserp_teacher_seq', 100 ) + 1;
		update_option( 'iserp_teacher_seq', $seq );
		return 'TCH' . $seq;
	}

	/**
	 * Calculate grade from percentage.
	 *
	 * @param float $pct Percentage.
	 * @return string Grade letter.
	 */
	public static function calculate_grade( float $pct ): string {
		if ( $pct >= 90 ) return 'A+';
		if ( $pct >= 80 ) return 'A';
		if ( $pct >= 70 ) return 'B+';
		if ( $pct >= 60 ) return 'B';
		if ( $pct >= 50 ) return 'C+';
		if ( $pct >= 40 ) return 'C';
		if ( $pct >= 33 ) return 'D';
		return 'F';
	}

	/**
	 * Return QR code image URL using an external free API (no library required).
	 *
	 * @param string $data Data to encode.
	 * @param int    $size Size in px.
	 * @return string URL.
	 */
	public static function qr_code_url( string $data, int $size = 100 ): string {
		return 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size . '&data=' . rawurlencode( $data );
	}

	/**
	 * Build simple HTML pagination.
	 *
	 * @param int    $total    Total items.
	 * @param int    $per_page Items per page.
	 * @param int    $current  Current page.
	 * @param string $base_url Base URL without paged param.
	 * @return array{pages: int, html: string}
	 */
	public static function paginate( int $total, int $per_page, int $current, string $base_url ): array {
		$pages = (int) ceil( $total / max( 1, $per_page ) );

		if ( $pages <= 1 ) return [ 'pages' => $pages, 'html' => '' ];

		$html  = '<div class="iserp-pagination">';
		$start = max( 1, $current - 2 );
		$end   = min( $pages, $current + 2 );

		if ( $current > 1 ) {
			$html .= '<a href="' . esc_url( add_query_arg( 'paged', $current - 1, $base_url ) ) . '" class="page-btn">‹ Prev</a>';
		}

		for ( $i = $start; $i <= $end; $i++ ) {
			$active = $i === $current ? 'active' : '';
			$html .= '<a href="' . esc_url( add_query_arg( 'paged', $i, $base_url ) ) . '" class="page-btn ' . $active . '">' . $i . '</a>';
		}

		if ( $current < $pages ) {
			$html .= '<a href="' . esc_url( add_query_arg( 'paged', $current + 1, $base_url ) ) . '" class="page-btn">Next ›</a>';
		}

		$html .= '</div>';
		return [ 'pages' => $pages, 'html' => $html ];
	}

	/**
	 * Render a notice box in admin.
	 *
	 * @param string $message Message.
	 * @param string $type    Type: success|error|warning|info.
	 */
	public static function admin_notice( string $message, string $type = 'info' ): void {
		printf(
			'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
			esc_attr( $type ),
			esc_html( $message )
		);
	}

	/**
	 * Check if current user has an ERP capability.
	 *
	 * @param string $cap Capability name.
	 * @return bool
	 */
	public static function can( string $cap ): bool {
		return current_user_can( $cap );
	}

	/**
	 * Get age from DOB.
	 *
	 * @param string $dob Date of birth.
	 * @return string e.g. "7 years 3 months"
	 */
	public static function get_age( string $dob ): string {
		if ( ! $dob || '0000-00-00' === $dob ) return '—';
		$d    = new \DateTime( $dob );
		$now  = new \DateTime();
		$diff = $now->diff( $d );
		return $diff->y . ' yr' . ( $diff->y !== 1 ? 's' : '' ) . ( $diff->m > 0 ? ' ' . $diff->m . ' mo' : '' );
	}
}
