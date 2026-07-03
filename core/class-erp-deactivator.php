<?php
/**
 * Deactivation handler.
 *
 * @package IndoSchoolERP\Core
 */

namespace IndoSchoolERP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERP_Deactivator
 */
class ERP_Deactivator {

	/**
	 * Actions to perform on plugin deactivation.
	 * Note: We do NOT drop tables on deactivation — only on uninstall.
	 */
	public static function deactivate(): void {
		// Clear scheduled cron events.
		wp_clear_scheduled_hook( 'iserp_daily_tasks' );
		wp_clear_scheduled_hook( 'iserp_monthly_tasks' );

		// Flush rewrite rules.
		flush_rewrite_rules();
	}
}
