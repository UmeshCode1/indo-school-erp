<?php
/**
 * i18n initialization.
 *
 * @package IndoSchoolERP\Core
 */

namespace IndoSchoolERP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERP_i18n
 */
class ERP_i18n {

	/**
	 * Load the plugin text domain for translation.
	 */
	public function load_plugin_textdomain(): void {
		load_plugin_textdomain(
			'indo-school-erp',
			false,
			ISERP_LANGUAGES_DIR
		);
	}
}
