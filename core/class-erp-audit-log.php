<?php
/**
 * Audit log writer — records user actions to the DB.
 *
 * @package IndoSchoolERP\Core
 */

namespace IndoSchoolERP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use IndoSchoolERP\Core\ERP_Security;

/**
 * Class ERP_Audit_Log
 */
class ERP_Audit_Log {

	/**
	 * Log a user action.
	 *
	 * @param string   $action      Short action identifier (e.g. 'student_added').
	 * @param string   $object_type Object type (e.g. 'student').
	 * @param int|null $object_id   Object ID.
	 * @param string   $description Human-readable description.
	 */
	public static function log(
		string $action,
		string $object_type = '',
		?int $object_id = null,
		string $description = ''
	): void {
		global $wpdb;

		$wpdb->insert(
			$wpdb->prefix . 'erp_audit_logs',
			[
				'user_id'     => get_current_user_id() ?: null,
				'action'      => sanitize_text_field( $action ),
				'object_type' => sanitize_text_field( $object_type ),
				'object_id'   => $object_id,
				'description' => sanitize_textarea_field( $description ),
				'ip_address'  => ERP_Security::get_client_ip(),
				'user_agent'  => isset( $_SERVER['HTTP_USER_AGENT'] )
					? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) )
					: '',
			],
			[ '%d', '%s', '%s', '%d', '%s', '%s', '%s' ]
		);
	}

	/**
	 * Get recent audit logs.
	 *
	 * @param int $limit Number of records.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_recent( int $limit = 50 ): array {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT l.*, u.display_name AS user_name
				 FROM {$wpdb->prefix}erp_audit_logs l
				 LEFT JOIN {$wpdb->users} u ON l.user_id = u.ID
				 ORDER BY l.created_at DESC
				 LIMIT %d",
				$limit
			),
			ARRAY_A
		) ?: [];
	}

	/**
	 * Get audit logs for a specific object.
	 *
	 * @param string $object_type Object type.
	 * @param int    $object_id   Object ID.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_for_object( string $object_type, int $object_id ): array {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT l.*, u.display_name AS user_name
				 FROM {$wpdb->prefix}erp_audit_logs l
				 LEFT JOIN {$wpdb->users} u ON l.user_id = u.ID
				 WHERE l.object_type = %s AND l.object_id = %d
				 ORDER BY l.created_at DESC",
				$object_type,
				$object_id
			),
			ARRAY_A
		) ?: [];
	}

	/**
	 * Purge logs older than N days.
	 *
	 * @param int $days Days to keep.
	 */
	public static function purge_old( int $days = 90 ): void {
		global $wpdb;
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}erp_audit_logs
				 WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
				$days
			)
		);
	}
}
