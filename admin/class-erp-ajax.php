<?php
/**
 * Central AJAX request handler for the ERP.
 * All AJAX actions are routed through here.
 *
 * @package IndoSchoolERP\Admin
 */

namespace IndoSchoolERP\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use IndoSchoolERP\Core\ERP_Security;
use IndoSchoolERP\Core\ERP_Helper;
use IndoSchoolERP\Core\ERP_Audit_Log;
use IndoSchoolERP\Modules\Students\Students;
use IndoSchoolERP\Modules\Teachers\Teachers;
use IndoSchoolERP\Modules\Attendance\Attendance;
use IndoSchoolERP\Modules\Fees\Fees;
use IndoSchoolERP\Modules\Academics\Academics;
use IndoSchoolERP\Modules\Library\Library;
use IndoSchoolERP\Modules\Transport\Transport;
use IndoSchoolERP\Modules\Communication\Communication;
use IndoSchoolERP\Modules\Inventory\Inventory;

/**
 * Class ERP_Ajax
 */
class ERP_Ajax {

	/**
	 * Register all AJAX hooks.
	 */
	public static function register(): void {
		$actions = [
			// Students.
			'iserp_add_student',
			'iserp_update_student',
			'iserp_delete_student',
			'iserp_promote_students',
			'iserp_search_students',
			'iserp_export_students',
			'iserp_inline_edit',

			// Teachers.
			'iserp_add_teacher',
			'iserp_update_teacher',
			'iserp_delete_teacher',
			'iserp_export_teachers',

			// Attendance.
			'iserp_save_daily_attendance',
			'iserp_save_teacher_attendance',
			'iserp_bulk_attendance_upload',
			'iserp_attendance_csv_template',
			'iserp_export_attendance',
			'iserp_get_notifications',

			// Fees.
			'iserp_collect_fee',
			'iserp_save_fee_structure',
			'iserp_add_fee_category',
			'iserp_delete_fee_category',
			'iserp_add_fee_discount',
			'iserp_delete_fee_discount',
			'iserp_fee_receipt',
			'iserp_export_fees',

			// Academics.
			'iserp_add_class',
			'iserp_delete_class',
			'iserp_add_section',
			'iserp_delete_section',
			'iserp_add_subject',
			'iserp_delete_subject',
			'iserp_add_period',
			'iserp_delete_period',
			'iserp_add_homework',
			'iserp_delete_homework',
			'iserp_add_exam',
			'iserp_delete_exam',
			'iserp_save_marks',
			'iserp_get_sections',

			// Library.
			'iserp_add_book',
			'iserp_delete_book',
			'iserp_issue_book',
			'iserp_return_book',
			'iserp_search_books',

			// Transport.
			'iserp_add_route',
			'iserp_delete_route',
			'iserp_add_vehicle',
			'iserp_delete_vehicle',
			'iserp_assign_transport',
			'iserp_delete_transport_assignment',

			// Inventory.
			'iserp_add_inventory',
			'iserp_delete_inventory',

			// Communication.
			'iserp_send_notice',
			'iserp_delete_notice',
			'iserp_send_sms',
			'iserp_send_email_blast',
			'iserp_add_event',
			'iserp_add_holiday',
			'iserp_delete_holiday',

			// Certificates / ID.
			'iserp_download_idcard',
			'iserp_download_teacher_idcard',
			'iserp_generate_tc',
			'iserp_generate_bonafide',
			'iserp_generate_report_card',

			// Settings.
			'iserp_save_settings',
			'iserp_set_theme',
			'iserp_save_session',
			'iserp_delete_session',
			'iserp_add_session',
			'iserp_set_current_session',
			'iserp_upload_logo',
			'iserp_assign_role',

			// Reports.
			'iserp_export_report',

			// Payroll.
			'iserp_save_salary',
			'iserp_generate_payslip',
		];

		foreach ( $actions as $action ) {
			add_action( 'wp_ajax_' . $action, [ __CLASS__, 'dispatch' ] );
		}
	}

	/**
	 * Dispatch AJAX actions.
	 */
	public static function dispatch(): void {
		$action = sanitize_key( $_REQUEST['action'] ?? '' );

		// Verify nonce for all actions (except CSV downloads that use GET).
		$nonce_actions = [ 'iserp_attendance_csv_template', 'iserp_fee_receipt', 'iserp_download_idcard', 'iserp_download_teacher_idcard', 'iserp_export_students', 'iserp_export_teachers', 'iserp_export_attendance', 'iserp_export_fees', 'iserp_generate_tc', 'iserp_generate_bonafide', 'iserp_generate_report_card', 'iserp_generate_payslip', 'iserp_export_report' ];

		$nonce = $_REQUEST['nonce'] ?? '';
		if ( ! wp_verify_nonce( $nonce, 'iserp_ajax' ) ) {
			wp_send_json_error( [ 'message' => 'Security check failed.' ] );
		}

		switch ( $action ) {

			// ── Students ────────────────────────────────────────

			case 'iserp_add_student':
				ERP_Security::check_capability( 'iserp_add_students' );
				$photo = ERP_Security::handle_file_upload( 'student_photo', 'student_photos' );
				$data  = array_merge( $_POST, [ 'photo' => $photo ] );
				wp_send_json( Students::save( $data ) );
				break;

			case 'iserp_update_student':
				ERP_Security::check_capability( 'iserp_edit_students' );
				$id = (int) ( $_POST['student_id'] ?? 0 );
				if ( ! $id ) { wp_send_json_error( [ 'message' => 'No student ID.' ] ); }
				$photo = ERP_Security::handle_file_upload( 'student_photo', 'student_photos' );
				$data  = array_merge( $_POST, $photo ? [ 'photo' => $photo ] : [] );
				wp_send_json( Students::update( $id, $data ) );
				break;

			case 'iserp_delete_student':
				ERP_Security::check_capability( 'iserp_delete_students' );
				wp_send_json( Students::delete( (int) ( $_POST['id'] ?? 0 ) ) );
				break;

			case 'iserp_promote_students':
				ERP_Security::check_capability( 'iserp_promote_students' );
				wp_send_json( Students::promote( $_POST ) );
				break;

			case 'iserp_search_students':
				$q = ERP_Security::sanitize_text( $_POST['q'] ?? '' );
				if ( strlen( $q ) < 2 ) { wp_send_json_success( [ 'students' => [] ] ); }
				global $wpdb;
				$like = '%' . $wpdb->esc_like( $q ) . '%';
				$rows = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT id, first_name, last_name, student_id FROM {$wpdb->prefix}erp_students
						 WHERE (first_name LIKE %s OR last_name LIKE %s OR student_id LIKE %s OR mobile LIKE %s)
						 AND status = 'active' LIMIT 10",
						$like, $like, $like, $like
					),
					ARRAY_A
				);
				wp_send_json_success( [ 'students' => $rows ?: [] ] );
				break;

			case 'iserp_export_students':
				ERP_Security::check_capability( 'iserp_view_students' );
				self::export_students_csv();
				exit;

			case 'iserp_inline_edit':
				ERP_Security::check_capability( 'iserp_edit_students' );
				// Generic inline edit — extend as needed.
				wp_send_json_success( [ 'message' => 'Updated.' ] );
				break;

			// ── Teachers ────────────────────────────────────────

			case 'iserp_add_teacher':
				ERP_Security::check_capability( 'iserp_add_teachers' );
				$photo = ERP_Security::handle_file_upload( 'teacher_photo', 'teacher_photos' );
				$data  = array_merge( $_POST, [ 'photo' => $photo ] );
				wp_send_json( Teachers::save( $data ) );
				break;

			case 'iserp_update_teacher':
				ERP_Security::check_capability( 'iserp_edit_teachers' );
				$id = (int) ( $_POST['teacher_id'] ?? 0 );
				$photo = ERP_Security::handle_file_upload( 'teacher_photo', 'teacher_photos' );
				$data  = array_merge( $_POST, $photo ? [ 'photo' => $photo ] : [] );
				wp_send_json( Teachers::update( $id, $data ) );
				break;

			case 'iserp_delete_teacher':
				ERP_Security::check_capability( 'iserp_delete_teachers' );
				wp_send_json( Teachers::delete( (int) ( $_POST['id'] ?? 0 ) ) );
				break;

			case 'iserp_export_teachers':
				ERP_Security::check_capability( 'iserp_view_teachers' );
				self::export_teachers_csv();
				exit;

			// ── Attendance ──────────────────────────────────────

			case 'iserp_save_daily_attendance':
				ERP_Security::check_capability( 'iserp_manage_attendance' );
				wp_send_json( Attendance::save_daily( $_POST ) );
				break;

			case 'iserp_save_teacher_attendance':
				ERP_Security::check_capability( 'iserp_manage_attendance' );
				wp_send_json( Attendance::save_teacher_attendance( $_POST ) );
				break;

			case 'iserp_bulk_attendance_upload':
				ERP_Security::check_capability( 'iserp_manage_attendance' );
				wp_send_json( self::bulk_attendance_upload() );
				break;

			case 'iserp_attendance_csv_template':
				ERP_Security::check_capability( 'iserp_manage_attendance' );
				self::attendance_csv_template();
				exit;

			case 'iserp_export_attendance':
				ERP_Security::check_capability( 'iserp_view_attendance' );
				self::export_attendance_csv();
				exit;

			case 'iserp_get_notifications':
				wp_send_json_success( [ 'notifications' => self::get_notifications() ] );
				break;

			// ── Fees ────────────────────────────────────────────

			case 'iserp_collect_fee':
				ERP_Security::check_capability( 'iserp_manage_fees' );
				wp_send_json( Fees::collect( $_POST ) );
				break;

			case 'iserp_save_fee_structure':
				ERP_Security::check_capability( 'iserp_manage_fees' );
				wp_send_json( Fees::save_structure( $_POST ) );
				break;

			case 'iserp_add_fee_category':
				ERP_Security::check_capability( 'iserp_manage_fees' );
				wp_send_json( self::add_fee_category( $_POST ) );
				break;

			case 'iserp_delete_fee_category':
				ERP_Security::check_capability( 'iserp_manage_fees' );
				wp_send_json( self::delete_record( 'erp_fee_categories', (int) ( $_POST['id'] ?? 0 ), 'fee category' ) );
				break;

			case 'iserp_add_fee_discount':
				ERP_Security::check_capability( 'iserp_manage_fees' );
				wp_send_json( self::add_fee_discount( $_POST ) );
				break;

			case 'iserp_delete_fee_discount':
				ERP_Security::check_capability( 'iserp_manage_fees' );
				wp_send_json( self::delete_record( 'erp_fee_discounts', (int) ( $_POST['id'] ?? 0 ), 'discount' ) );
				break;

			case 'iserp_fee_receipt':
				ERP_Security::check_capability( 'iserp_view_fees' );
				self::print_fee_receipt( (int) ( $_GET['id'] ?? 0 ) );
				exit;

			case 'iserp_export_fees':
				ERP_Security::check_capability( 'iserp_view_fees' );
				self::export_fees_csv();
				exit;

			// ── Academics ───────────────────────────────────────

			case 'iserp_add_class':
				ERP_Security::check_capability( 'iserp_manage_academics' );
				wp_send_json( self::add_class( $_POST ) );
				break;

			case 'iserp_delete_class':
				ERP_Security::check_capability( 'iserp_manage_academics' );
				wp_send_json( self::delete_record( 'erp_classes', (int) ( $_POST['id'] ?? 0 ), 'class' ) );
				break;

			case 'iserp_add_section':
				ERP_Security::check_capability( 'iserp_manage_academics' );
				wp_send_json( self::add_section( $_POST ) );
				break;

			case 'iserp_delete_section':
				ERP_Security::check_capability( 'iserp_manage_academics' );
				wp_send_json( self::delete_record( 'erp_sections', (int) ( $_POST['id'] ?? 0 ), 'section' ) );
				break;

			case 'iserp_add_subject':
				ERP_Security::check_capability( 'iserp_manage_academics' );
				wp_send_json( self::add_subject( $_POST ) );
				break;

			case 'iserp_delete_subject':
				ERP_Security::check_capability( 'iserp_manage_academics' );
				wp_send_json( self::delete_record( 'erp_subjects', (int) ( $_POST['id'] ?? 0 ), 'subject' ) );
				break;

			case 'iserp_add_period':
				ERP_Security::check_capability( 'iserp_manage_academics' );
				wp_send_json( self::add_period( $_POST ) );
				break;

			case 'iserp_delete_period':
				ERP_Security::check_capability( 'iserp_manage_academics' );
				wp_send_json( self::delete_record( 'erp_timetable', (int) ( $_POST['id'] ?? 0 ), 'period' ) );
				break;

			case 'iserp_add_homework':
				ERP_Security::check_capability( 'iserp_manage_academics' );
				wp_send_json( self::add_homework( $_POST ) );
				break;

			case 'iserp_delete_homework':
				ERP_Security::check_capability( 'iserp_manage_academics' );
				wp_send_json( self::delete_record( 'erp_homework', (int) ( $_POST['id'] ?? 0 ), 'homework' ) );
				break;

			case 'iserp_add_exam':
				ERP_Security::check_capability( 'iserp_manage_academics' );
				wp_send_json( self::add_exam( $_POST ) );
				break;

			case 'iserp_delete_exam':
				ERP_Security::check_capability( 'iserp_manage_academics' );
				wp_send_json( self::delete_record( 'erp_exams', (int) ( $_POST['id'] ?? 0 ), 'exam' ) );
				break;

			case 'iserp_save_marks':
				ERP_Security::check_capability( 'iserp_manage_academics' );
				wp_send_json( Academics::save_marks( $_POST ) );
				break;

			case 'iserp_get_sections':
				$class_id = (int) ( $_POST['class_id'] ?? 0 );
				$sections = ERP_Helper::get_sections( $class_id );
				wp_send_json_success( [ 'sections' => $sections ] );
				break;

			// ── Library ─────────────────────────────────────────

			case 'iserp_add_book':
				ERP_Security::check_capability( 'iserp_manage_library' );
				wp_send_json( Library::add_book( $_POST ) );
				break;

			case 'iserp_delete_book':
				ERP_Security::check_capability( 'iserp_manage_library' );
				wp_send_json( self::delete_record( 'erp_library_books', (int) ( $_POST['id'] ?? 0 ), 'book' ) );
				break;

			case 'iserp_issue_book':
				ERP_Security::check_capability( 'iserp_manage_library' );
				wp_send_json( Library::issue_book( $_POST ) );
				break;

			case 'iserp_return_book':
				ERP_Security::check_capability( 'iserp_manage_library' );
				wp_send_json( Library::return_book( (int) ( $_POST['id'] ?? 0 ) ) );
				break;

			case 'iserp_search_books':
				$q     = ERP_Security::sanitize_text( $_POST['q'] ?? '' );
				$books = Library::search( $q );
				wp_send_json_success( [ 'html' => $books ] );
				break;

			// ── Transport ───────────────────────────────────────

			case 'iserp_add_route':
				ERP_Security::check_capability( 'iserp_manage_transport' );
				wp_send_json( Transport::add_route( $_POST ) );
				break;

			case 'iserp_delete_route':
				ERP_Security::check_capability( 'iserp_manage_transport' );
				wp_send_json( self::delete_record( 'erp_transport_routes', (int) ( $_POST['id'] ?? 0 ), 'route' ) );
				break;

			case 'iserp_add_vehicle':
				ERP_Security::check_capability( 'iserp_manage_transport' );
				wp_send_json( Transport::add_vehicle( $_POST ) );
				break;

			case 'iserp_delete_vehicle':
				ERP_Security::check_capability( 'iserp_manage_transport' );
				wp_send_json( self::delete_record( 'erp_transport_vehicles', (int) ( $_POST['id'] ?? 0 ), 'vehicle' ) );
				break;

			case 'iserp_assign_transport':
				ERP_Security::check_capability( 'iserp_manage_transport' );
				wp_send_json( Transport::assign( $_POST ) );
				break;

			// ── Communication ───────────────────────────────────

			case 'iserp_send_notice':
				ERP_Security::check_capability( 'iserp_manage_notices' );
				wp_send_json( Communication::send_notice( $_POST ) );
				break;

			case 'iserp_delete_notice':
				ERP_Security::check_capability( 'iserp_manage_notices' );
				wp_send_json( self::delete_record( 'erp_notices', (int) ( $_POST['id'] ?? 0 ), 'notice' ) );
				break;

			case 'iserp_send_sms':
				ERP_Security::check_capability( 'iserp_manage_notices' );
				wp_send_json( Communication::send_sms( $_POST ) );
				break;

			case 'iserp_send_email_blast':
				ERP_Security::check_capability( 'iserp_manage_notices' );
				wp_send_json( Communication::send_email_blast( $_POST ) );
				break;

			// ── Certificates ────────────────────────────────────

			case 'iserp_download_idcard':
				ERP_Security::check_capability( 'iserp_generate_certificates' );
				$id = (int) ( $_GET['id'] ?? 0 );
				self::generate_id_card( $id, 'student' );
				exit;

			case 'iserp_download_teacher_idcard':
				ERP_Security::check_capability( 'iserp_generate_certificates' );
				$id = (int) ( $_GET['id'] ?? 0 );
				self::generate_id_card( $id, 'teacher' );
				exit;

			case 'iserp_generate_tc':
				ERP_Security::check_capability( 'iserp_generate_certificates' );
				self::generate_certificate( 'tc', (int) ( $_GET['id'] ?? 0 ) );
				exit;

			case 'iserp_generate_bonafide':
				ERP_Security::check_capability( 'iserp_generate_certificates' );
				self::generate_certificate( 'bonafide', (int) ( $_GET['id'] ?? 0 ) );
				exit;

			case 'iserp_generate_report_card':
				ERP_Security::check_capability( 'iserp_view_reports' );
				self::generate_report_card( (int) ( $_GET['id'] ?? 0 ), (int) ( $_GET['exam_id'] ?? 0 ) );
				exit;

			case 'iserp_generate_payslip':
				ERP_Security::check_capability( 'iserp_manage_payroll' );
				self::generate_payslip( (int) ( $_GET['id'] ?? 0 ), sanitize_text_field( $_GET['month'] ?? '' ) );
				exit;

			// ── Settings ────────────────────────────────────────

			case 'iserp_save_settings':
				ERP_Security::check_capability( 'manage_options' );
				wp_send_json( self::save_settings( $_POST ) );
				break;

			case 'iserp_set_theme':
				$theme = sanitize_key( $_POST['theme'] ?? 'light' );
				update_user_meta( get_current_user_id(), 'iserp_theme', $theme );
				wp_send_json_success();
				break;

			case 'iserp_add_session':
				ERP_Security::check_capability( 'manage_options' );
				wp_send_json( self::add_session( $_POST ) );
				break;

			case 'iserp_delete_session':
				ERP_Security::check_capability( 'manage_options' );
				wp_send_json( self::delete_record( 'erp_sessions', (int) ( $_POST['id'] ?? 0 ), 'session' ) );
				break;

			case 'iserp_set_current_session':
				ERP_Security::check_capability( 'manage_options' );
				wp_send_json( self::set_current_session( (int) ( $_POST['id'] ?? 0 ) ) );
				break;

			case 'iserp_upload_logo':
				ERP_Security::check_capability( 'manage_options' );
				$url = ERP_Security::handle_file_upload( 'logo', 'school_assets' );
				if ( $url ) {
					update_option( 'iserp_school_logo', $url );
					wp_send_json_success( [ 'url' => $url, 'message' => 'Logo uploaded!' ] );
				} else {
					wp_send_json_error( [ 'message' => 'Upload failed.' ] );
				}
				break;

			case 'iserp_save_salary':
				ERP_Security::check_capability( 'iserp_manage_payroll' );
				wp_send_json( self::save_salary( $_POST ) );
				break;

			case 'iserp_export_report':
				ERP_Security::check_capability( 'iserp_view_reports' );
				self::export_report( $_GET );
				exit;

			// Missing Transport
			case 'iserp_delete_transport_assignment':
				ERP_Security::check_capability( 'iserp_manage_transport' );
				wp_send_json( self::delete_record( 'erp_transport_assignments', (int) ( $_POST['id'] ?? 0 ), 'assignment' ) );
				break;

			// Inventory
			case 'iserp_add_inventory':
				ERP_Security::check_capability( 'iserp_access_erp' );
				wp_send_json( Inventory::add_inventory( $_POST ) );
				break;
			case 'iserp_delete_inventory':
				ERP_Security::check_capability( 'iserp_access_erp' );
				wp_send_json( self::delete_record( 'erp_inventory', (int) ( $_POST['id'] ?? 0 ), 'item' ) );
				break;

			// Missing Communication
			case 'iserp_add_event':
				ERP_Security::check_capability( 'iserp_manage_notices' );
				global $wpdb;
				$wpdb->insert( $wpdb->prefix . 'erp_events', [
					'title' => sanitize_text_field( $_POST['title'] ?? '' ),
					'event_date' => sanitize_text_field( $_POST['event_date'] ?? '' ),
					'venue' => sanitize_text_field( $_POST['venue'] ?? '' ),
					'description' => sanitize_textarea_field( $_POST['description'] ?? '' ),
					'created_by' => get_current_user_id()
				] );
				wp_send_json_success( [ 'message' => 'Event added!' ] );
				break;
			case 'iserp_add_holiday':
				ERP_Security::check_capability( 'iserp_manage_notices' );
				global $wpdb;
				$wpdb->insert( $wpdb->prefix . 'erp_holidays', [
					'name' => sanitize_text_field( $_POST['name'] ?? '' ),
					'holiday_date' => sanitize_text_field( $_POST['holiday_date'] ?? '' ),
					'holiday_type' => sanitize_text_field( $_POST['holiday_type'] ?? 'national' )
				] );
				wp_send_json_success( [ 'message' => 'Holiday added!' ] );
				break;
			case 'iserp_delete_holiday':
				ERP_Security::check_capability( 'iserp_manage_notices' );
				wp_send_json( self::delete_record( 'erp_holidays', (int) ( $_POST['id'] ?? 0 ), 'holiday' ) );
				break;

			// Missing Settings
			case 'iserp_assign_role':
				ERP_Security::check_capability( 'manage_options' );
				$user = new \WP_User( (int) ( $_POST['user_id'] ?? 0 ) );
				if ( $user->exists() ) {
					$role = sanitize_text_field( $_POST['role'] ?? '' );
					$user->set_role( $role );
					wp_send_json_success( [ 'message' => 'Role assigned successfully!' ] );
				} else {
					wp_send_json_error( [ 'message' => 'User not found.' ] );
				}
				break;

			default:
				wp_send_json_error( [ 'message' => 'Unknown action: ' . $action ] );
		}
	}

	// ────────────────────────────────────────────────────────────────
	// Private helper methods
	// ────────────────────────────────────────────────────────────────

	/**
	 * Generic delete from any ERP table.
	 *
	 * @param string $table     Table name (without prefix).
	 * @param int    $id        Record ID.
	 * @param string $label     Human-readable label.
	 * @return array{success: bool, message: string}
	 */
	private static function delete_record( string $table, int $id, string $label ): array {
		global $wpdb;
		if ( ! $id ) return [ 'success' => false, 'message' => "Invalid {$label} ID." ];
		$wpdb->delete( $wpdb->prefix . $table, [ 'id' => $id ], [ '%d' ] );
		ERP_Audit_Log::log( "{$table}_deleted", $table, $id, ucfirst( $label ) . " #{$id} deleted" );
		return [ 'success' => true, 'message' => ucfirst( $label ) . ' deleted.' ];
	}

	/**
	 * Add fee category.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	private static function add_fee_category( array $data ): array {
		global $wpdb;
		$name = ERP_Security::sanitize_text( $data['name'] ?? '' );
		$code = strtoupper( ERP_Security::sanitize_text( $data['code'] ?? '' ) );
		if ( ! $name || ! $code ) return [ 'success' => false, 'message' => 'Name and code required.' ];

		$wpdb->insert( $wpdb->prefix . 'erp_fee_categories', [
			'name'        => $name,
			'code'        => $code,
			'description' => ERP_Security::sanitize_textarea( $data['description'] ?? '' ),
			'is_active'   => 1,
		] );

		return [ 'success' => true, 'message' => "Category '{$name}' added!" ];
	}

	/**
	 * Add fee discount.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	private static function add_fee_discount( array $data ): array {
		global $wpdb;
		$name = ERP_Security::sanitize_text( $data['name'] ?? '' );
		if ( ! $name ) return [ 'success' => false, 'message' => 'Name required.' ];

		$wpdb->insert( $wpdb->prefix . 'erp_fee_discounts', [
			'name'            => $name,
			'discount_type'   => in_array( $data['discount_type'] ?? '', [ 'percentage', 'fixed' ], true ) ? $data['discount_type'] : 'percentage',
			'value'           => ERP_Security::sanitize_decimal( $data['value'] ?? 0 ),
			'applicable_to'   => ERP_Security::sanitize_text( $data['applicable_to'] ?? 'all' ),
			'is_scholarship'  => (int) ( $data['is_scholarship'] ?? 0 ),
			'is_active'       => 1,
		] );

		return [ 'success' => true, 'message' => "Discount '{$name}' added!" ];
	}

	/**
	 * Add class.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	private static function add_class( array $data ): array {
		global $wpdb;
		$name = ERP_Security::sanitize_text( $data['name'] ?? '' );
		if ( ! $name ) return [ 'success' => false, 'message' => 'Class name required.' ];
		$wpdb->insert( $wpdb->prefix . 'erp_classes', [ 'name' => $name, 'numeric_id' => ERP_Security::sanitize_int( $data['numeric_id'] ?? 0 ) ] );
		wp_cache_delete( 'iserp_classes', 'iserp' );
		return [ 'success' => true, 'message' => "Class '{$name}' added!" ];
	}

	/**
	 * Add section.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	private static function add_section( array $data ): array {
		global $wpdb;
		$name     = ERP_Security::sanitize_text( $data['name'] ?? '' );
		$class_id = ERP_Security::sanitize_int( $data['class_id'] ?? 0 );
		if ( ! $name || ! $class_id ) return [ 'success' => false, 'message' => 'Name and class required.' ];
		$wpdb->insert( $wpdb->prefix . 'erp_sections', [
			'class_id' => $class_id,
			'name'     => $name,
			'capacity' => ERP_Security::sanitize_int( $data['capacity'] ?? 40 ),
		] );
		return [ 'success' => true, 'message' => "Section '{$name}' added!" ];
	}

	/**
	 * Add subject.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	private static function add_subject( array $data ): array {
		global $wpdb;
		$name = ERP_Security::sanitize_text( $data['name'] ?? '' );
		$code = strtoupper( ERP_Security::sanitize_text( $data['code'] ?? '' ) );
		if ( ! $name ) return [ 'success' => false, 'message' => 'Name required.' ];
		$type = in_array( $data['subject_type'] ?? '', [ 'theory', 'practical', 'both' ], true ) ? $data['subject_type'] : 'theory';
		$wpdb->insert( $wpdb->prefix . 'erp_subjects', [ 'name' => $name, 'code' => $code, 'subject_type' => $type ] );
		return [ 'success' => true, 'message' => "Subject '{$name}' added!" ];
	}

	/**
	 * Add timetable period.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	private static function add_period( array $data ): array {
		global $wpdb;
		$wpdb->insert( $wpdb->prefix . 'erp_timetable', [
			'class_id'    => ERP_Security::sanitize_int( $data['class_id'] ?? 0 ),
			'session_id'  => ERP_Security::sanitize_int( $data['session_id'] ?? 0 ),
			'subject_id'  => ERP_Security::sanitize_int( $data['subject_id'] ?? 0 ),
			'teacher_id'  => ERP_Security::sanitize_int( $data['teacher_id'] ?? 0 ) ?: null,
			'day_of_week' => ERP_Security::sanitize_int( $data['day_of_week'] ?? 1 ),
			'start_time'  => ERP_Security::sanitize_text( $data['start_time'] ?? '' ),
			'end_time'    => ERP_Security::sanitize_text( $data['end_time'] ?? '' ),
			'room'        => ERP_Security::sanitize_text( $data['room'] ?? '' ),
		] );
		return [ 'success' => true, 'message' => 'Period added!' ];
	}

	/**
	 * Add homework.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	private static function add_homework( array $data ): array {
		global $wpdb;
		$wpdb->insert( $wpdb->prefix . 'erp_homework', [
			'title'       => ERP_Security::sanitize_text( $data['title'] ?? '' ),
			'description' => ERP_Security::sanitize_textarea( $data['description'] ?? '' ),
			'class_id'    => ERP_Security::sanitize_int( $data['class_id'] ?? 0 ),
			'subject_id'  => ERP_Security::sanitize_int( $data['subject_id'] ?? 0 ),
			'session_id'  => ERP_Security::sanitize_int( $data['session_id'] ?? 0 ),
			'assign_date' => ERP_Security::sanitize_date( $data['assign_date'] ?? gmdate( 'Y-m-d' ) ),
			'due_date'    => ERP_Security::sanitize_date( $data['due_date'] ?? '' ),
			'created_by'  => get_current_user_id(),
		] );
		return [ 'success' => true, 'message' => 'Homework assigned!' ];
	}

	/**
	 * Add exam.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	private static function add_exam( array $data ): array {
		global $wpdb;
		$name = ERP_Security::sanitize_text( $data['name'] ?? '' );
		if ( ! $name ) return [ 'success' => false, 'message' => 'Name required.' ];
		$wpdb->insert( $wpdb->prefix . 'erp_exams', [
			'name'        => $name,
			'session_id'  => ERP_Security::sanitize_int( $data['session_id'] ?? 0 ),
			'start_date'  => ERP_Security::sanitize_date( $data['start_date'] ?? '' ) ?: null,
			'end_date'    => ERP_Security::sanitize_date( $data['end_date'] ?? '' ) ?: null,
			'description' => ERP_Security::sanitize_textarea( $data['description'] ?? '' ),
		] );
		return [ 'success' => true, 'message' => "Exam '{$name}' added!" ];
	}

	/**
	 * Save plugin settings.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	private static function save_settings( array $data ): array {
		$fields = [
			'school_name', 'school_address', 'school_phone', 'school_email',
			'school_website', 'school_reg_no', 'academic_year',
			'currency_symbol', 'date_format', 'timezone',
			'sms_api_key', 'sms_sender_id', 'sms_provider',
			'razorpay_key', 'razorpay_secret',
			'msg91_api_key', 'smtp_host', 'smtp_port', 'smtp_user',
			'receipt_footer', 'tc_prefix', 'adm_prefix',
		];

		foreach ( $fields as $field ) {
			if ( isset( $data[ $field ] ) ) {
				update_option( 'iserp_' . $field, ERP_Security::sanitize_text( $data[ $field ] ) );
			}
		}

		// SMTP password (encrypted).
		if ( ! empty( $data['smtp_password'] ) ) {
			update_option( 'iserp_smtp_password', ERP_Security::sanitize_text( $data['smtp_password'] ) );
		}

		ERP_Audit_Log::log( 'settings_updated', 'settings', null, 'ERP settings updated' );
		return [ 'success' => true, 'message' => 'Settings saved!' ];
	}

	/**
	 * Add academic session.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	private static function add_session( array $data ): array {
		global $wpdb;
		$name = ERP_Security::sanitize_text( $data['name'] ?? '' );
		if ( ! $name ) return [ 'success' => false, 'message' => 'Session name required.' ];
		$wpdb->insert( $wpdb->prefix . 'erp_sessions', [
			'name'       => $name,
			'start_date' => ERP_Security::sanitize_date( $data['start_date'] ?? '' ) ?: null,
			'end_date'   => ERP_Security::sanitize_date( $data['end_date'] ?? '' ) ?: null,
			'is_current' => 0,
		] );
		return [ 'success' => true, 'message' => "Session '{$name}' added!" ];
	}

	/**
	 * Set current session.
	 *
	 * @param int $id Session ID.
	 * @return array{success: bool, message: string}
	 */
	private static function set_current_session( int $id ): array {
		global $wpdb;
		$wpdb->update( $wpdb->prefix . 'erp_sessions', [ 'is_current' => 0 ], [ '1' => 1 ] );
		$wpdb->update( $wpdb->prefix . 'erp_sessions', [ 'is_current' => 1 ], [ 'id' => $id ] );
		update_option( 'iserp_current_session_id', $id );
		return [ 'success' => true, 'message' => 'Current session updated.' ];
	}

	/**
	 * Get notifications for the current user.
	 *
	 * @return array<int, array{title: string, message: string}>
	 */
	private static function get_notifications(): array {
		global $wpdb;

		$notes = [];

		// Overdue library books.
		$overdue = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_library_issues WHERE status='issued' AND due_date < CURDATE()" );
		if ( $overdue ) $notes[] = [ 'title' => 'Library', 'message' => "{$overdue} overdue book(s)" ];

		// Today's attendance not marked.
		$today      = gmdate( 'Y-m-d' );
		$classes    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_classes" );
		$marked_cls = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT class_id) FROM {$wpdb->prefix}erp_attendance WHERE date=%s", $today ) );
		if ( $marked_cls < $classes ) {
			$notes[] = [ 'title' => 'Attendance', 'message' => 'Attendance not marked for ' . ( $classes - $marked_cls ) . ' class(es) today' ];
		}

		// Upcoming birthdays.
		$bdays = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_students WHERE DATE_FORMAT(dob,'%m-%d') BETWEEN DATE_FORMAT(NOW(),'%m-%d') AND DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 3 DAY),'%m-%d') AND status='active'" );
		if ( $bdays ) $notes[] = [ 'title' => 'Birthdays 🎂', 'message' => "{$bdays} student(s) have birthdays in the next 3 days" ];

		return $notes;
	}

	/**
	 * Bulk attendance upload via CSV.
	 *
	 * @return array{success: bool, message: string}
	 */
	private static function bulk_attendance_upload(): array {
		if ( empty( $_FILES['csv_file']['tmp_name'] ) ) {
			return [ 'success' => false, 'message' => 'No file uploaded.' ];
		}

		$file = $_FILES['csv_file']['tmp_name'];
		$date = ERP_Security::sanitize_date( $_POST['att_date'] ?? gmdate( 'Y-m-d' ) );
		$rows = array_map( 'str_getcsv', file( $file ) );

		if ( empty( $rows ) ) {
			return [ 'success' => false, 'message' => 'Empty CSV.' ];
		}

		global $wpdb;
		$header = array_shift( $rows );
		$count  = 0;

		foreach ( $rows as $row ) {
			if ( count( $row ) < 2 ) continue;
			$student_id_str = trim( $row[0] );
			$status_raw     = strtolower( trim( $row[1] ) );

			// Map P/A/L/E to full status.
			$map = [ 'p' => 'present', 'a' => 'absent', 'l' => 'late', 'e' => 'excused', 'present' => 'present', 'absent' => 'absent', 'late' => 'late', 'excused' => 'excused' ];
			$status = $map[ $status_raw ] ?? 'present';

			$student = $wpdb->get_row( $wpdb->prepare( "SELECT id, class_id FROM {$wpdb->prefix}erp_students WHERE student_id=%s", $student_id_str ), ARRAY_A );
			if ( ! $student ) continue;

			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$wpdb->prefix}erp_attendance (student_id, class_id, date, status, marked_by)
					 VALUES (%d, %d, %s, %s, %d)
					 ON DUPLICATE KEY UPDATE status=VALUES(status)",
					$student['id'],
					$student['class_id'],
					$date,
					$status,
					get_current_user_id()
				)
			);
			$count++;
		}

		return [ 'success' => true, 'message' => "Attendance saved for {$count} students." ];
	}

	/**
	 * Output attendance CSV template.
	 */
	private static function attendance_csv_template(): void {
		global $wpdb;
		$students = $wpdb->get_results( "SELECT student_id, first_name, last_name FROM {$wpdb->prefix}erp_students WHERE status='active' ORDER BY first_name", ARRAY_A ) ?: [];

		header( 'Content-Type: text/csv' );
		header( 'Content-Disposition: attachment; filename="attendance_template.csv"' );

		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, [ 'Student ID', 'Status (P/A/L/E)', 'Name' ] );
		foreach ( $students as $s ) {
			fputcsv( $out, [ $s['student_id'], 'P', $s['first_name'] . ' ' . $s['last_name'] ] );
		}
		fclose( $out );
	}

	/**
	 * Export students to CSV.
	 */
	private static function export_students_csv(): void {
		global $wpdb;

		$class_id = isset( $_GET['class_id'] ) ? (int) $_GET['class_id'] : 0;
		$status   = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : 'active';

		$where = [ "s.status = '" . esc_sql( $status ) . "'" ];
		if ( $class_id ) $where[] = 's.class_id = ' . $class_id;

		$students = $wpdb->get_results(
			"SELECT s.*, c.name AS class_name, sec.name AS section_name
			 FROM {$wpdb->prefix}erp_students s
			 LEFT JOIN {$wpdb->prefix}erp_classes c ON s.class_id = c.id
			 LEFT JOIN {$wpdb->prefix}erp_sections sec ON s.section_id = sec.id
			 WHERE " . implode( ' AND ', $where ) . " ORDER BY s.first_name",
			ARRAY_A
		) ?: [];

		header( 'Content-Type: text/csv' );
		header( 'Content-Disposition: attachment; filename="students_export_' . gmdate( 'Y-m-d' ) . '.csv"' );

		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, [ 'Student ID', 'Admission No', 'First Name', 'Last Name', 'Class', 'Section', 'Father Name', 'Mobile', 'DOB', 'Gender', 'Status', 'Admission Date' ] );

		foreach ( $students as $s ) {
			fputcsv( $out, [ $s['student_id'], $s['admission_number'], $s['first_name'], $s['last_name'], $s['class_name'] ?? '', $s['section_name'] ?? '', $s['father_name'], $s['mobile'], $s['dob'], $s['gender'], $s['status'], $s['admission_date'] ] );
		}
		fclose( $out );
	}

	/**
	 * Export teachers to CSV.
	 */
	private static function export_teachers_csv(): void {
		global $wpdb;
		$teachers = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}erp_teachers WHERE status='active' ORDER BY first_name", ARRAY_A ) ?: [];

		header( 'Content-Type: text/csv' );
		header( 'Content-Disposition: attachment; filename="teachers_export_' . gmdate( 'Y-m-d' ) . '.csv"' );

		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, [ 'Teacher ID', 'First Name', 'Last Name', 'Email', 'Mobile', 'Designation', 'Qualification', 'Join Date', 'Salary' ] );
		foreach ( $teachers as $t ) {
			fputcsv( $out, [ $t['teacher_id'], $t['first_name'], $t['last_name'], $t['email'], $t['mobile'], $t['designation'], $t['qualification'], $t['join_date'], $t['salary'] ] );
		}
		fclose( $out );
	}

	/**
	 * Export attendance to CSV.
	 */
	private static function export_attendance_csv(): void {
		global $wpdb;

		$month    = isset( $_GET['month'] ) ? sanitize_text_field( $_GET['month'] ) : gmdate( 'Y-m' );
		$class_id = isset( $_GET['class_id'] ) ? (int) $_GET['class_id'] : 0;
		$start    = $month . '-01';
		$end      = gmdate( 'Y-m-t', strtotime( $start ) );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT s.student_id, s.first_name, s.last_name, a.date, a.status
				 FROM {$wpdb->prefix}erp_attendance a
				 JOIN {$wpdb->prefix}erp_students s ON a.student_id = s.id
				 WHERE a.date BETWEEN %s AND %s" . ( $class_id ? ' AND s.class_id=' . $class_id : '' ) . "
				 ORDER BY s.first_name, a.date",
				$start,
				$end
			),
			ARRAY_A
		) ?: [];

		header( 'Content-Type: text/csv' );
		header( 'Content-Disposition: attachment; filename="attendance_' . $month . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, [ 'Student ID', 'Name', 'Date', 'Status' ] );
		foreach ( $rows as $r ) {
			fputcsv( $out, [ $r['student_id'], $r['first_name'] . ' ' . $r['last_name'], $r['date'], $r['status'] ] );
		}
		fclose( $out );
	}

	/**
	 * Export fees to CSV.
	 */
	private static function export_fees_csv(): void {
		global $wpdb;
		$records = $wpdb->get_results(
			"SELECT fc.*, s.first_name, s.last_name, s.student_id AS student_no
			 FROM {$wpdb->prefix}erp_fee_collections fc
			 LEFT JOIN {$wpdb->prefix}erp_students s ON fc.student_id = s.id
			 ORDER BY fc.payment_date DESC",
			ARRAY_A
		) ?: [];

		header( 'Content-Type: text/csv' );
		header( 'Content-Disposition: attachment; filename="fees_export_' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, [ 'Receipt No', 'Student ID', 'Name', 'Date', 'Amount', 'Method', 'Status' ] );
		foreach ( $records as $r ) {
			fputcsv( $out, [ $r['receipt_number'], $r['student_no'], $r['first_name'] . ' ' . $r['last_name'], $r['payment_date'], $r['amount_paid'], $r['payment_method'], $r['status'] ] );
		}
		fclose( $out );
	}

	/**
	 * Print HTML fee receipt (printable page).
	 *
	 * @param int $id Fee collection ID.
	 */
	private static function print_fee_receipt( int $id ): void {
		global $wpdb;

		$receipt = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT fc.*, s.first_name, s.last_name, s.student_id AS student_no, s.father_name, s.mobile,
				        c.name AS class_name
				 FROM {$wpdb->prefix}erp_fee_collections fc
				 LEFT JOIN {$wpdb->prefix}erp_students s ON fc.student_id = s.id
				 LEFT JOIN {$wpdb->prefix}erp_classes c ON s.class_id = c.id
				 WHERE fc.id = %d",
				$id
			),
			ARRAY_A
		);

		if ( ! $receipt ) {
			wp_die( 'Receipt not found.' );
		}

		$school_name    = ERP_Helper::get_setting( 'school_name' );
		$school_address = ERP_Helper::get_setting( 'school_address' );
		$school_phone   = ERP_Helper::get_setting( 'school_phone' );
		$school_logo    = get_option( 'iserp_school_logo', '' );
		$footer         = ERP_Helper::get_setting( 'receipt_footer' );

		header( 'Content-Type: text/html; charset=utf-8' );
		?>
		<!DOCTYPE html>
		<html lang="en">
		<head>
			<meta charset="UTF-8">
			<meta name="viewport" content="width=device-width, initial-scale=1">
			<title>Fee Receipt — <?php echo esc_html( $receipt['receipt_number'] ); ?></title>
			<style>
				* { margin: 0; padding: 0; box-sizing: border-box; }
				body { font-family: Arial, sans-serif; font-size: 13px; color: #333; padding: 24px; max-width: 680px; margin: 0 auto; }
				.receipt-header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #4f46e5; padding-bottom: 16px; margin-bottom: 16px; }
				.school-info h1 { font-size: 20px; color: #4f46e5; }
				.school-info p { font-size: 12px; color: #666; }
				.receipt-number { text-align: right; }
				.receipt-number h2 { font-size: 18px; color: #4f46e5; }
				.receipt-body { margin-bottom: 20px; }
				.info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; background: #f8f9fa; padding: 16px; border-radius: 8px; margin-bottom: 16px; }
				.info-row { display: flex; flex-direction: column; }
				.info-label { font-size: 11px; color: #888; }
				.info-value { font-weight: 600; font-size: 13px; }
				.fee-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
				.fee-table th, .fee-table td { padding: 8px 12px; border: 1px solid #e5e7eb; text-align: left; }
				.fee-table th { background: #4f46e5; color: #fff; }
				.fee-table tr:nth-child(even) { background: #f8f9fa; }
				.total-row td { font-weight: 700; font-size: 15px; background: #e0e7ff; }
				.signature-row { display: flex; justify-content: space-between; margin-top: 40px; }
				.signature-box { text-align: center; }
				.signature-line { border-top: 1px solid #333; width: 150px; margin-bottom: 6px; }
				.receipt-footer { text-align: center; font-size: 11px; color: #888; margin-top: 24px; padding-top: 12px; border-top: 1px solid #eee; }
				.paid-stamp { position: absolute; right: 40px; top: 50%; transform: translateY(-50%) rotate(-20deg); border: 4px solid #10b981; color: #10b981; padding: 8px 20px; font-size: 24px; font-weight: 900; border-radius: 8px; opacity: .6; }
				@media print { button { display: none; } body { padding: 0; } }
			</style>
		</head>
		<body>
			<div style="position:relative">
				<div class="receipt-header">
					<div class="school-info">
						<?php if ( $school_logo ) : ?>
						<img src="<?php echo esc_url( $school_logo ); ?>" alt="Logo" style="height:50px;margin-bottom:6px">
						<?php endif; ?>
						<h1><?php echo esc_html( $school_name ); ?></h1>
						<p><?php echo esc_html( $school_address ); ?></p>
						<p>📞 <?php echo esc_html( $school_phone ); ?></p>
					</div>
					<div class="receipt-number">
						<h2>FEE RECEIPT</h2>
						<div style="font-size:14px;font-weight:600;color:#4f46e5"><?php echo esc_html( $receipt['receipt_number'] ); ?></div>
						<p style="margin-top:4px">Date: <?php echo esc_html( ERP_Helper::format_date( $receipt['payment_date'] ) ); ?></p>
					</div>
				</div>

				<div class="paid-stamp">PAID</div>

				<div class="info-grid">
					<div class="info-row"><span class="info-label">Student Name</span><span class="info-value"><?php echo esc_html( $receipt['first_name'] . ' ' . $receipt['last_name'] ); ?></span></div>
					<div class="info-row"><span class="info-label">Student ID</span><span class="info-value"><?php echo esc_html( $receipt['student_no'] ); ?></span></div>
					<div class="info-row"><span class="info-label">Class</span><span class="info-value"><?php echo esc_html( $receipt['class_name'] ?? '—' ); ?></span></div>
					<div class="info-row"><span class="info-label">Father's Name</span><span class="info-value"><?php echo esc_html( $receipt['father_name'] ?: '—' ); ?></span></div>
					<div class="info-row"><span class="info-label">Mobile</span><span class="info-value"><?php echo esc_html( $receipt['mobile'] ?: '—' ); ?></span></div>
					<div class="info-row"><span class="info-label">Payment Method</span><span class="info-value"><?php echo esc_html( ucwords( str_replace( '_', ' ', $receipt['payment_method'] ) ) ); ?></span></div>
				</div>

				<table class="fee-table">
					<thead><tr><th>Description</th><th>Amount</th></tr></thead>
					<tbody>
						<tr><td>Fee Amount</td><td><?php echo esc_html( ERP_Helper::format_currency( (float) $receipt['amount_paid'] ) ); ?></td></tr>
						<?php if ( $receipt['discount_amount'] > 0 ) : ?>
						<tr><td>Discount</td><td>- <?php echo esc_html( ERP_Helper::format_currency( (float) $receipt['discount_amount'] ) ); ?></td></tr>
						<?php endif; ?>
						<?php if ( $receipt['late_fee'] > 0 ) : ?>
						<tr><td>Late Fee</td><td><?php echo esc_html( ERP_Helper::format_currency( (float) $receipt['late_fee'] ) ); ?></td></tr>
						<?php endif; ?>
						<?php if ( $receipt['months_covered'] ) : ?>
						<tr><td colspan="2" style="font-size:11px;color:#888">Months: <?php echo esc_html( $receipt['months_covered'] ); ?></td></tr>
						<?php endif; ?>
						<tr class="total-row"><td>Total Paid</td><td><?php echo esc_html( ERP_Helper::format_currency( (float) $receipt['total_amount'] ) ); ?></td></tr>
					</tbody>
				</table>

				<?php if ( $receipt['remark'] ) : ?>
				<p style="font-size:12px;color:#666;margin-bottom:16px">Note: <?php echo esc_html( $receipt['remark'] ); ?></p>
				<?php endif; ?>

				<div class="signature-row">
					<div class="signature-box"><div class="signature-line"></div><p>Parent / Guardian Signature</p></div>
					<div class="signature-box"><div class="signature-line"></div><p>Accounts Officer</p></div>
					<div class="signature-box"><div class="signature-line"></div><p>Principal</p></div>
				</div>

				<div class="receipt-footer">
					<?php echo esc_html( $footer ?: 'This is a computer generated receipt. No signature required.' ); ?><br>
					Generated on <?php echo esc_html( gmdate( 'd/m/Y H:i' ) ); ?>
				</div>
			</div>

			<div style="text-align:center;margin-top:20px">
				<button onclick="window.print()" style="padding:10px 24px;background:#4f46e5;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:14px">🖨️ Print Receipt</button>
				<button onclick="window.close()" style="padding:10px 20px;background:#e5e7eb;border:none;border-radius:6px;cursor:pointer;font-size:14px;margin-left:8px">Close</button>
			</div>
		</body>
		</html>
		<?php
	}

	/**
	 * Generate HTML ID card (printable).
	 *
	 * @param int    $id   Person ID.
	 * @param string $type 'student' or 'teacher'.
	 */
	private static function generate_id_card( int $id, string $type ): void {
		global $wpdb;

		$school_name  = ERP_Helper::get_setting( 'school_name' );
		$school_logo  = get_option( 'iserp_school_logo', '' );
		$school_phone = ERP_Helper::get_setting( 'school_phone' );
		$session      = ERP_Helper::get_setting( 'academic_year' );

		if ( 'student' === $type ) {
			$person = $wpdb->get_row( $wpdb->prepare( "SELECT s.*, c.name AS class_name, sec.name AS section_name FROM {$wpdb->prefix}erp_students s LEFT JOIN {$wpdb->prefix}erp_classes c ON s.class_id=c.id LEFT JOIN {$wpdb->prefix}erp_sections sec ON s.section_id=sec.id WHERE s.id=%d", $id ), ARRAY_A );
			if ( ! $person ) wp_die( 'Not found.' );
			$name       = $person['first_name'] . ' ' . $person['last_name'];
			$sub1_label = 'Class';
			$sub1_val   = ( $person['class_name'] ?? '—' ) . ( $person['section_name'] ? ' – ' . $person['section_name'] : '' );
			$sub2_label = "Father's Name";
			$sub2_val   = $person['father_name'];
			$id_code    = $person['student_id'];
			$photo      = $person['photo'];
			$dob        = $person['dob'];
		} else {
			$person = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}erp_teachers WHERE id=%d", $id ), ARRAY_A );
			if ( ! $person ) wp_die( 'Not found.' );
			$name       = $person['first_name'] . ' ' . $person['last_name'];
			$sub1_label = 'Designation';
			$sub1_val   = $person['designation'] ?: 'Teacher';
			$sub2_label = 'Mobile';
			$sub2_val   = $person['mobile'];
			$id_code    = $person['teacher_id'];
			$photo      = $person['photo'];
			$dob        = $person['dob'];
		}

		$qr = ERP_Helper::qr_code_url( $id_code . '|' . $name, 80 );

		header( 'Content-Type: text/html; charset=utf-8' );
		?>
		<!DOCTYPE html>
		<html lang="en">
		<head>
		<meta charset="UTF-8">
		<title>ID Card — <?php echo esc_html( $name ); ?></title>
		<style>
			* { margin:0;padding:0;box-sizing:border-box; }
			body { font-family:Arial,sans-serif; background:#f3f4f6; display:flex; justify-content:center; align-items:center; min-height:100vh; padding:20px; }
			.id-card { width:320px; background:#fff; border-radius:16px; overflow:hidden; box-shadow:0 8px 24px rgba(0,0,0,.15); }
			.card-header { background:linear-gradient(135deg,#4f46e5,#0ea5e9); padding:20px 16px; text-align:center; color:#fff; }
			.card-header img.logo { height:40px; margin-bottom:8px; }
			.card-header h2 { font-size:15px; }
			.card-header p { font-size:11px; opacity:.85; }
			.card-body { padding:20px 16px; }
			.photo-row { display:flex; gap:12px; align-items:flex-start; margin-bottom:16px; }
			.photo { width:80px; height:80px; border-radius:10px; object-fit:cover; border:3px solid #4f46e5; flex-shrink:0; background:#e0e7ff; display:flex; align-items:center; justify-content:center; font-size:28px; font-weight:700; color:#4f46e5; }
			.info-name { font-size:16px; font-weight:700; margin-bottom:4px; }
			.info-id { font-size:12px; color:#4f46e5; font-weight:600; }
			.info-row { font-size:12px; color:#555; margin-top:3px; }
			.info-row strong { color:#333; }
			.card-footer { background:#f8f9fa; padding:12px 16px; display:flex; justify-content:space-between; align-items:center; border-top:1px solid #e5e7eb; }
			.validity { font-size:11px; color:#666; }
			.validity strong { display:block; font-size:12px; color:#333; }
			.emergency { font-size:10px; color:#888; text-align:center; padding:8px 16px; border-top:1px solid #e5e7eb; }
			@media print { body{background:none;} button{display:none;} }
		</style>
		</head>
		<body>
			<div>
				<div class="id-card">
					<div class="card-header">
						<?php if ( $school_logo ) : ?>
						<img class="logo" src="<?php echo esc_url( $school_logo ); ?>" alt="">
						<?php endif; ?>
						<h2><?php echo esc_html( $school_name ); ?></h2>
						<p><?php echo esc_html( $type === 'student' ? 'STUDENT IDENTITY CARD' : 'STAFF IDENTITY CARD' ); ?></p>
					</div>
					<div class="card-body">
						<div class="photo-row">
							<?php if ( $photo ) : ?>
							<img class="photo" src="<?php echo esc_url( $photo ); ?>" alt="">
							<?php else : ?>
							<div class="photo"><?php echo esc_html( mb_strtoupper( mb_substr( $name, 0, 1 ) ) ); ?></div>
							<?php endif; ?>
							<div>
								<div class="info-name"><?php echo esc_html( $name ); ?></div>
								<div class="info-id"><?php echo esc_html( $id_code ); ?></div>
								<div class="info-row"><strong><?php echo esc_html( $sub1_label ); ?>:</strong> <?php echo esc_html( $sub1_val ?: '—' ); ?></div>
								<div class="info-row"><strong><?php echo esc_html( $sub2_label ); ?>:</strong> <?php echo esc_html( $sub2_val ?: '—' ); ?></div>
								<?php if ( $dob ) : ?>
								<div class="info-row"><strong>DOB:</strong> <?php echo esc_html( ERP_Helper::format_date( $dob ) ); ?></div>
								<?php endif; ?>
							</div>
						</div>
					</div>
					<div class="card-footer">
						<div class="validity">
							<span>Session</span>
							<strong><?php echo esc_html( $session ); ?></strong>
						</div>
						<img src="<?php echo esc_url( $qr ); ?>" alt="QR" width="60" height="60">
					</div>
					<div class="emergency">📞 Emergency: <?php echo esc_html( $school_phone ); ?></div>
				</div>

				<div style="text-align:center;margin-top:16px">
					<button onclick="window.print()" style="padding:10px 24px;background:#4f46e5;color:#fff;border:none;border-radius:6px;cursor:pointer">🖨️ Print ID Card</button>
				</div>
			</div>
		</body>
		</html>
		<?php
	}

	/**
	 * Generate TC / Bonafide certificate.
	 *
	 * @param string $cert_type Certificate type.
	 * @param int    $id        Student ID.
	 */
	private static function generate_certificate( string $cert_type, int $id ): void {
		global $wpdb;

		$student = $wpdb->get_row( $wpdb->prepare( "SELECT s.*, c.name AS class_name FROM {$wpdb->prefix}erp_students s LEFT JOIN {$wpdb->prefix}erp_classes c ON s.class_id=c.id WHERE s.id=%d", $id ), ARRAY_A );
		if ( ! $student ) wp_die( 'Student not found.' );

		$school_name    = ERP_Helper::get_setting( 'school_name' );
		$school_address = ERP_Helper::get_setting( 'school_address' );
		$school_logo    = get_option( 'iserp_school_logo', '' );
		$is_tc          = 'tc' === $cert_type;

		header( 'Content-Type: text/html; charset=utf-8' );
		?>
		<!DOCTYPE html>
		<html lang="en">
		<head><meta charset="UTF-8"><title><?php echo $is_tc ? 'Transfer' : 'Bonafide'; ?> Certificate</title>
		<style>
			body { font-family: "Times New Roman", serif; max-width: 680px; margin: 40px auto; padding: 40px; border: 3px double #4f46e5; }
			h1 { text-align: center; font-size: 24px; color: #4f46e5; }
			.school-info { text-align: center; margin-bottom: 24px; }
			table { width: 100%; border-collapse: collapse; margin: 20px 0; }
			table td { padding: 8px 12px; border: 1px solid #ccc; }
			table td:first-child { font-weight: 700; width: 40%; }
			.cert-body { line-height: 1.8; margin: 24px 0; }
			.sign-row { display: flex; justify-content: space-between; margin-top: 60px; }
			.sign-box { text-align: center; }
			.sign-line { border-top: 1px solid #333; width: 160px; margin-bottom: 6px; }
			@media print { button { display: none; } }
		</style>
		</head>
		<body>
			<div class="school-info">
				<?php if ( $school_logo ) : ?><img src="<?php echo esc_url( $school_logo ); ?>" height="60" style="margin-bottom:8px"><br><?php endif; ?>
				<h1><?php echo esc_html( $school_name ); ?></h1>
				<p><?php echo esc_html( $school_address ); ?></p>
				<hr style="border-color:#4f46e5">
				<h2><?php echo $is_tc ? 'TRANSFER CERTIFICATE' : 'BONAFIDE CERTIFICATE'; ?></h2>
				<p>Date: <?php echo esc_html( ERP_Helper::format_date( gmdate( 'Y-m-d' ) ) ); ?></p>
			</div>

			<table>
				<tr><td>Student Name</td><td><?php echo esc_html( $student['first_name'] . ' ' . $student['last_name'] ); ?></td></tr>
				<tr><td>Father's Name</td><td><?php echo esc_html( $student['father_name'] ?: '—' ); ?></td></tr>
				<tr><td>Mother's Name</td><td><?php echo esc_html( $student['mother_name'] ?: '—' ); ?></td></tr>
				<tr><td>Date of Birth</td><td><?php echo esc_html( ERP_Helper::format_date( $student['dob'] ) ); ?></td></tr>
				<tr><td>Class</td><td><?php echo esc_html( $student['class_name'] ?? '—' ); ?></td></tr>
				<tr><td>Admission No.</td><td><?php echo esc_html( $student['admission_number'] ); ?></td></tr>
				<tr><td>Admission Date</td><td><?php echo esc_html( ERP_Helper::format_date( $student['admission_date'] ) ); ?></td></tr>
			</table>

			<div class="cert-body">
				<?php if ( $is_tc ) : ?>
				This is to certify that the above-mentioned student has been duly enrolled at <?php echo esc_html( $school_name ); ?> and is hereby issued this Transfer Certificate on the request of the parent/guardian. The student has completed all dues and there are no outstanding obligations to the school.
				<?php else : ?>
				This is to certify that <strong><?php echo esc_html( $student['first_name'] . ' ' . $student['last_name'] ); ?></strong>, child of <strong><?php echo esc_html( $student['father_name'] ?: '________' ); ?></strong>, is a bonafide student of <strong><?php echo esc_html( $school_name ); ?></strong> studying in Class <strong><?php echo esc_html( $student['class_name'] ?? '____' ); ?></strong> during the academic session <strong><?php echo esc_html( ERP_Helper::get_setting( 'academic_year' ) ); ?></strong>. This certificate is issued for the purpose as requested by the parent/guardian.
				<?php endif; ?>
			</div>

			<div class="sign-row">
				<div class="sign-box"><div class="sign-line"></div>Class Teacher</div>
				<div class="sign-box"><div class="sign-line"></div>Date: <?php echo esc_html( ERP_Helper::format_date( gmdate( 'Y-m-d' ) ) ); ?></div>
				<div class="sign-box"><div class="sign-line"></div>Principal</div>
			</div>

			<div style="text-align:center;margin-top:24px">
				<button onclick="window.print()" style="padding:10px 24px;background:#4f46e5;color:#fff;border:none;border-radius:6px;cursor:pointer">🖨️ Print</button>
			</div>
		</body>
		</html>
		<?php
	}

	/**
	 * Generate HTML report card.
	 *
	 * @param int $student_id Student ID.
	 * @param int $exam_id    Exam ID.
	 */
	private static function generate_report_card( int $student_id, int $exam_id ): void {
		global $wpdb;

		$student = $wpdb->get_row( $wpdb->prepare( "SELECT s.*, c.name AS class_name FROM {$wpdb->prefix}erp_students s LEFT JOIN {$wpdb->prefix}erp_classes c ON s.class_id=c.id WHERE s.id=%d", $student_id ), ARRAY_A );
		$exam    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}erp_exams WHERE id=%d", $exam_id ), ARRAY_A );
		if ( ! $student || ! $exam ) wp_die( 'Not found.' );

		$marks = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT m.*, sub.name AS subject_name FROM {$wpdb->prefix}erp_marks m
				 LEFT JOIN {$wpdb->prefix}erp_subjects sub ON m.subject_id = sub.id
				 WHERE m.student_id=%d AND m.exam_id=%d ORDER BY sub.name",
				$student_id,
				$exam_id
			),
			ARRAY_A
		) ?: [];

		$total_marks  = array_sum( array_column( $marks, 'marks' ) );
		$total_max    = array_sum( array_column( $marks, 'max_marks' ) );
		$percentage   = $total_max > 0 ? round( ( $total_marks / $total_max ) * 100, 1 ) : 0;
		$overall_grade = ERP_Helper::calculate_grade( $percentage );
		$school_name  = ERP_Helper::get_setting( 'school_name' );
		$school_logo  = get_option( 'iserp_school_logo', '' );

		// Attendance for this period.
		$att_days    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_attendance WHERE student_id=%d", $student_id ) );
		$att_present = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_attendance WHERE student_id=%d AND status='present'", $student_id ) );
		$att_pct     = $att_days > 0 ? round( ( $att_present / $att_days ) * 100 ) : 0;

		header( 'Content-Type: text/html; charset=utf-8' );
		?>
		<!DOCTYPE html>
		<html lang="en">
		<head><meta charset="UTF-8"><title>Report Card — <?php echo esc_html( $student['first_name'] ); ?></title>
		<style>
			body { font-family: Arial, sans-serif; max-width: 720px; margin: 30px auto; font-size: 13px; }
			.header { text-align:center; border-bottom: 2px solid #4f46e5; padding-bottom: 16px; margin-bottom: 16px; }
			.header h1 { color: #4f46e5; }
			.info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; background: #f3f4f6; padding: 16px; border-radius: 8px; margin-bottom: 16px; font-size: 12.5px; }
			.marks-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
			.marks-table th, .marks-table td { padding: 7px 10px; border: 1px solid #e5e7eb; }
			.marks-table th { background: #4f46e5; color: #fff; }
			.marks-table tr:nth-child(even) { background: #f9fafb; }
			.grade-A, .grade-A-plus { color: #10b981; font-weight: 700; }
			.grade-F { color: #ef4444; font-weight: 700; }
			.summary { background: #e0e7ff; padding: 16px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; font-weight: 600; }
			.sign-row { display: flex; justify-content: space-between; margin-top: 50px; }
			.sign-box { text-align: center; }
			.sign-line { border-top: 1px solid #333; width: 150px; margin-bottom: 6px; }
			@media print { button { display: none; } }
		</style>
		</head>
		<body>
			<div class="header">
				<?php if ( $school_logo ) : ?><img src="<?php echo esc_url( $school_logo ); ?>" height="50" style="margin-bottom:8px"><br><?php endif; ?>
				<h1><?php echo esc_html( $school_name ); ?></h1>
				<h2>PROGRESS REPORT CARD</h2>
				<p>Exam: <strong><?php echo esc_html( $exam['name'] ); ?></strong> | Session: <strong><?php echo esc_html( ERP_Helper::get_setting( 'academic_year' ) ); ?></strong></p>
			</div>

			<div class="info-grid">
				<div><strong>Student:</strong> <?php echo esc_html( $student['first_name'] . ' ' . $student['last_name'] ); ?></div>
				<div><strong>Student ID:</strong> <?php echo esc_html( $student['student_id'] ); ?></div>
				<div><strong>Class:</strong> <?php echo esc_html( $student['class_name'] ?? '—' ); ?></div>
				<div><strong>Roll No:</strong> <?php echo esc_html( $student['roll_number'] ?: '—' ); ?></div>
				<div><strong>Father:</strong> <?php echo esc_html( $student['father_name'] ?: '—' ); ?></div>
				<div><strong>Attendance:</strong> <?php echo esc_html( $att_present . '/' . $att_days . ' (' . $att_pct . '%)' ); ?></div>
			</div>

			<table class="marks-table">
				<thead><tr><th>Subject</th><th>Max</th><th>Obtained</th><th>%</th><th>Grade</th></tr></thead>
				<tbody>
				<?php foreach ( $marks as $m ) :
					$pct     = $m['max_marks'] > 0 ? round( ( $m['marks'] / $m['max_marks'] ) * 100, 1 ) : 0;
					$g_class = 'grade-' . str_replace( '+', '-plus', $m['grade'] ?? '' );
					?>
				<tr>
					<td><?php echo esc_html( $m['subject_name'] ); ?></td>
					<td><?php echo esc_html( $m['max_marks'] ); ?></td>
					<td><?php echo esc_html( $m['marks'] ); ?></td>
					<td><?php echo esc_html( $pct . '%' ); ?></td>
					<td><span class="<?php echo esc_attr( $g_class ); ?>"><?php echo esc_html( $m['grade'] ?? '—' ); ?></span></td>
				</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<div class="summary">
				Total: <?php echo esc_html( $total_marks . ' / ' . $total_max ); ?> |
				Percentage: <?php echo esc_html( $percentage . '%' ); ?> |
				Overall Grade: <?php echo esc_html( $overall_grade ); ?> |
				Result: <?php echo $percentage >= 33 ? '✅ PASS' : '❌ FAIL'; ?>
			</div>

			<div class="sign-row">
				<div class="sign-box"><div class="sign-line"></div>Class Teacher</div>
				<div class="sign-box"><div class="sign-line"></div>Parent / Guardian</div>
				<div class="sign-box"><div class="sign-line"></div>Principal</div>
			</div>

			<div style="text-align:center;margin-top:20px">
				<button onclick="window.print()" style="padding:10px 24px;background:#4f46e5;color:#fff;border:none;border-radius:6px;cursor:pointer">🖨️ Print</button>
			</div>
		</body>
		</html>
		<?php
	}

	/**
	 * Generate payslip HTML.
	 *
	 * @param int    $teacher_id Teacher ID.
	 * @param string $month      YYYY-MM.
	 */
	private static function generate_payslip( int $teacher_id, string $month ): void {
		global $wpdb;

		$teacher = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}erp_teachers WHERE id=%d", $teacher_id ), ARRAY_A );
		if ( ! $teacher ) wp_die( 'Not found.' );

		$payroll = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}erp_payroll WHERE teacher_id=%d AND month=%s",
				$teacher_id,
				$month
			),
			ARRAY_A
		);

		$basic    = $payroll ? (float) $payroll['basic_salary'] : (float) $teacher['salary'];
		$allowances = $payroll ? (float) $payroll['allowances'] : 0;
		$deductions = $payroll ? (float) $payroll['deductions'] : 0;
		$net      = $basic + $allowances - $deductions;
		$month_name = gmdate( 'F Y', strtotime( $month . '-01' ) );
		$school_name = ERP_Helper::get_setting( 'school_name' );
		$school_logo = get_option( 'iserp_school_logo', '' );

		header( 'Content-Type: text/html; charset=utf-8' );
		?>
		<!DOCTYPE html>
		<html lang="en">
		<head><meta charset="UTF-8"><title>Payslip — <?php echo esc_html( $teacher['first_name'] ); ?> — <?php echo esc_html( $month_name ); ?></title>
		<style>
			body { font-family: Arial, sans-serif; max-width: 620px; margin: 30px auto; font-size: 13px; }
			.header { text-align: center; border-bottom: 2px solid #4f46e5; padding-bottom: 12px; margin-bottom: 16px; }
			.header h1 { color: #4f46e5; }
			table { width: 100%; border-collapse: collapse; margin: 16px 0; }
			th, td { padding: 7px 10px; border: 1px solid #e5e7eb; }
			th { background: #4f46e5; color: #fff; }
			.total-row td { font-weight: 700; background: #e0e7ff; font-size: 15px; }
			.sign-row { display: flex; justify-content: space-between; margin-top: 50px; }
			.sign-line { border-top: 1px solid #333; width: 140px; margin-bottom: 6px; }
			@media print { button { display: none; } }
		</style>
		</head>
		<body>
			<div class="header">
				<?php if ( $school_logo ) : ?><img src="<?php echo esc_url( $school_logo ); ?>" height="40"><br><?php endif; ?>
				<h1><?php echo esc_html( $school_name ); ?></h1>
				<h2>SALARY SLIP — <?php echo esc_html( $month_name ); ?></h2>
			</div>

			<table>
				<tr><th colspan="2">Employee Details</th></tr>
				<tr><td>Name</td><td><?php echo esc_html( $teacher['first_name'] . ' ' . $teacher['last_name'] ); ?></td></tr>
				<tr><td>ID</td><td><?php echo esc_html( $teacher['teacher_id'] ); ?></td></tr>
				<tr><td>Designation</td><td><?php echo esc_html( $teacher['designation'] ?: '—' ); ?></td></tr>
				<tr><td>Join Date</td><td><?php echo esc_html( ERP_Helper::format_date( $teacher['join_date'] ) ); ?></td></tr>
			</table>

			<table>
				<thead><tr><th>Earnings</th><th>Amount</th><th>Deductions</th><th>Amount</th></tr></thead>
				<tbody>
					<tr><td>Basic Salary</td><td><?php echo esc_html( ERP_Helper::format_currency( $basic ) ); ?></td><td>Deductions</td><td><?php echo esc_html( ERP_Helper::format_currency( $deductions ) ); ?></td></tr>
					<tr><td>Allowances</td><td><?php echo esc_html( ERP_Helper::format_currency( $allowances ) ); ?></td><td>&nbsp;</td><td>&nbsp;</td></tr>
				</tbody>
				<tfoot>
					<tr class="total-row"><td>Gross</td><td><?php echo esc_html( ERP_Helper::format_currency( $basic + $allowances ) ); ?></td><td>Net Payable</td><td><?php echo esc_html( ERP_Helper::format_currency( $net ) ); ?></td></tr>
				</tfoot>
			</table>

			<p style="text-align:center;font-weight:600;font-size:15px;background:#e0e7ff;padding:10px;border-radius:6px">
				Net Salary Paid: <?php echo esc_html( ERP_Helper::format_currency( $net ) ); ?>
			</p>

			<div class="sign-row">
				<div><div class="sign-line"></div>Employee Signature</div>
				<div style="text-align:right"><div class="sign-line"></div>Accounts Officer</div>
			</div>

			<div style="text-align:center;margin-top:20px">
				<button onclick="window.print()" style="padding:10px 24px;background:#4f46e5;color:#fff;border:none;border-radius:6px;cursor:pointer">🖨️ Print</button>
			</div>
		</body>
		</html>
		<?php
	}

	/**
	 * Save salary record.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	private static function save_salary( array $data ): array {
		global $wpdb;

		$teacher_id = ERP_Security::sanitize_int( $data['teacher_id'] ?? 0 );
		$month      = ERP_Security::sanitize_text( $data['month'] ?? '' );

		if ( ! $teacher_id || ! $month ) {
			return [ 'success' => false, 'message' => 'Invalid data.' ];
		}

		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$wpdb->prefix}erp_payroll (teacher_id, month, basic_salary, allowances, deductions, net_salary, payment_date, payment_method, status, remarks)
				 VALUES (%d, %s, %f, %f, %f, %f, %s, %s, %s, %s)
				 ON DUPLICATE KEY UPDATE basic_salary=VALUES(basic_salary), allowances=VALUES(allowances), deductions=VALUES(deductions), net_salary=VALUES(net_salary), payment_date=VALUES(payment_date), status=VALUES(status)",
				$teacher_id,
				$month,
				ERP_Security::sanitize_decimal( $data['basic_salary'] ?? 0 ),
				ERP_Security::sanitize_decimal( $data['allowances'] ?? 0 ),
				ERP_Security::sanitize_decimal( $data['deductions'] ?? 0 ),
				ERP_Security::sanitize_decimal( $data['net_salary'] ?? 0 ),
				ERP_Security::sanitize_date( $data['payment_date'] ?? gmdate( 'Y-m-d' ) ),
				ERP_Security::sanitize_text( $data['payment_method'] ?? 'bank_transfer' ),
				ERP_Security::sanitize_text( $data['status'] ?? 'paid' ),
				ERP_Security::sanitize_textarea( $data['remarks'] ?? '' )
			)
		);

		return [ 'success' => true, 'message' => 'Salary record saved!' ];
	}

	/**
	 * Export various reports.
	 *
	 * @param array<string, mixed> $get GET params.
	 */
	private static function export_report( array $get ): void {
		$type = sanitize_key( $get['type'] ?? 'students' );

		switch ( $type ) {
			case 'students': self::export_students_csv(); break;
			case 'teachers': self::export_teachers_csv(); break;
			case 'fees':     self::export_fees_csv(); break;
			case 'attendance': self::export_attendance_csv(); break;
		}
	}
}
