<?php
/**
 * WP-Cron scheduled tasks.
 *
 * @package IndoSchoolERP\Core
 */

namespace IndoSchoolERP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use IndoSchoolERP\Core\ERP_Audit_Log;
use IndoSchoolERP\Core\ERP_Mailer;
use IndoSchoolERP\Core\ERP_Helper;

/**
 * Class ERP_Cron
 */
class ERP_Cron {

	/**
	 * Daily tasks: check overdue fees, birthday notifications, library overdue.
	 */
	public function run_daily(): void {
		$this->check_birthday_reminders();
		$this->check_library_overdue();
		$this->purge_old_logs();
	}

	/**
	 * Monthly tasks: auto-generate pending fee records (if needed).
	 */
	public function run_monthly(): void {
		// Future: auto-generate monthly fee invoices.
	}

	/**
	 * Check for upcoming birthdays and create notices.
	 */
	private function check_birthday_reminders(): void {
		global $wpdb;

		$today     = gmdate( 'Y-m-d' );
		$tomorrow  = gmdate( 'Y-m-d', strtotime( '+1 day' ) );

		$students = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, first_name, last_name, dob FROM {$wpdb->prefix}erp_students
				 WHERE DATE_FORMAT(dob, '%%m-%%d') IN (%s, %s) AND status = 'active'",
				gmdate( 'm-d', strtotime( $today ) ),
				gmdate( 'm-d', strtotime( $tomorrow ) )
			),
			ARRAY_A
		);

		foreach ( $students as $student ) {
			ERP_Audit_Log::log(
				'birthday_reminder',
				'student',
				(int) $student['id'],
				"Birthday: {$student['first_name']} {$student['last_name']} — {$student['dob']}"
			);
		}
	}

	/**
	 * Mark library issues as overdue.
	 */
	private function check_library_overdue(): void {
		global $wpdb;
		$wpdb->query(
			"UPDATE {$wpdb->prefix}erp_library_issues
			 SET status = 'overdue'
			 WHERE status = 'issued' AND due_date < CURDATE()"
		);
	}

	/**
	 * Purge audit logs older than 180 days.
	 */
	private function purge_old_logs(): void {
		ERP_Audit_Log::purge_old( 180 );
	}
}
