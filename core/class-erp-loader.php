<?php
/**
 * Core plugin loader — registers all hooks and initializes modules.
 *
 * @package IndoSchoolERP\Core
 */

namespace IndoSchoolERP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use IndoSchoolERP\Admin\ERP_Admin;
use IndoSchoolERP\Core\ERP_i18n;
use IndoSchoolERP\Core\ERP_Ajax;
use IndoSchoolERP\Core\ERP_REST_API;
use IndoSchoolERP\Public\ERP_Public;
use IndoSchoolERP\Core\ERP_Cron;

/**
 * Class ERP_Loader
 *
 * Central hook manager. Collects all actions and filters and
 * registers them with WordPress at once.
 */
class ERP_Loader {

	/**
	 * Registered actions.
	 *
	 * @var array<array<string, mixed>>
	 */
	private array $actions = [];

	/**
	 * Registered filters.
	 *
	 * @var array<array<string, mixed>>
	 */
	private array $filters = [];

	/**
	 * ERP_Loader constructor.
	 * Define and register all plugin hooks.
	 */
	public function __construct() {
		$this->load_dependencies();
		$this->set_locale();
		$this->define_admin_hooks();
		$this->define_public_hooks();
		$this->define_ajax_hooks();
		$this->define_rest_hooks();
		$this->define_cron_hooks();
	}

	/**
	 * Require all dependencies (module class files).
	 */
	private function load_dependencies(): void {
		// Core.
		require_once ISERP_INCLUDES_DIR . 'class-erp-i18n.php';
		require_once ISERP_INCLUDES_DIR . 'class-erp-security.php';
		require_once ISERP_INCLUDES_DIR . 'class-erp-helper.php';
		require_once ISERP_INCLUDES_DIR . 'class-erp-ajax.php';
		require_once ISERP_INCLUDES_DIR . 'class-erp-rest-api.php';
		require_once ISERP_INCLUDES_DIR . 'class-erp-audit-log.php';
		require_once ISERP_INCLUDES_DIR . 'class-erp-mailer.php';
		require_once ISERP_INCLUDES_DIR . 'class-erp-cron.php';

		// Admin.
		require_once ISERP_ADMIN_DIR . 'class-erp-admin.php';

		// Public.
		require_once ISERP_PLUGIN_DIR . 'public/class-erp-public.php';

		// Modules.
		$modules = [
			'dashboard'     => 'class-dashboard.php',
			'students'      => 'class-students.php',
			'teachers'      => 'class-teachers.php',
			'parents'       => 'class-parents.php',
			'attendance'    => 'class-attendance.php',
			'fees'          => 'class-fees.php',
			'academics'     => 'class-academics.php',
			'library'       => 'class-library.php',
			'transport'     => 'class-transport.php',
			'inventory'     => 'class-inventory.php',
			'communication' => 'class-communication.php',
			'reports'       => 'class-reports.php',
			'certificates'  => 'class-certificates.php',
			'settings'      => 'class-settings.php',
		];

		foreach ( $modules as $module => $file ) {
			$path = ISERP_MODULES_DIR . $module . '/' . $file;
			if ( file_exists( $path ) ) {
				require_once $path;
			}
		}

		// Wizard.
		if ( file_exists( ISERP_PLUGIN_DIR . 'wizard/class-wizard.php' ) ) {
			require_once ISERP_PLUGIN_DIR . 'wizard/class-wizard.php';
		}
	}

	/**
	 * Set plugin locale for i18n.
	 */
	private function set_locale(): void {
		$i18n = new ERP_i18n();
		$this->add_action( 'plugins_loaded', $i18n, 'load_plugin_textdomain' );
	}

	/**
	 * Register admin-side hooks.
	 */
	private function define_admin_hooks(): void {
		$admin = new ERP_Admin();

		$this->add_action( 'admin_menu', $admin, 'register_menus' );
		$this->add_action( 'admin_enqueue_scripts', $admin, 'enqueue_assets' );
		$this->add_action( 'admin_notices', $admin, 'show_wizard_notice' );
		$this->add_action( 'admin_init', $admin, 'handle_redirects' );

		// Column customization.
		$this->add_filter( 'set-screen-option', $admin, 'set_screen_option', 10, 3 );

		// Plugin action links.
		$this->add_filter(
			'plugin_action_links_' . ISERP_PLUGIN_BASENAME,
			$admin,
			'plugin_action_links'
		);
	}

	/**
	 * Register public-side hooks.
	 */
	private function define_public_hooks(): void {
		$public = new ERP_Public();

		$this->add_action( 'wp_enqueue_scripts', $public, 'enqueue_assets' );
		$this->add_action( 'init', $public, 'register_shortcodes' );
		$this->add_action( 'template_redirect', $public, 'handle_portal_redirect' );
	}

	/**
	 * Register AJAX hooks.
	 */
	private function define_ajax_hooks(): void {
		$ajax = new ERP_Ajax();
		$ajax->register_handlers();
	}

	/**
	 * Register REST API routes.
	 */
	private function define_rest_hooks(): void {
		$rest = new ERP_REST_API();
		$this->add_action( 'rest_api_init', $rest, 'register_routes' );
	}

	/**
	 * Register WP-Cron hooks.
	 */
	private function define_cron_hooks(): void {
		$cron = new ERP_Cron();
		$this->add_action( 'iserp_daily_tasks', $cron, 'run_daily' );
		$this->add_action( 'iserp_monthly_tasks', $cron, 'run_monthly' );
	}

	/**
	 * Queue an action hook.
	 *
	 * @param string $hook     The WordPress action hook.
	 * @param object $component The object instance.
	 * @param string $callback  The method name.
	 * @param int    $priority  Hook priority.
	 * @param int    $args      Number of arguments.
	 */
	public function add_action(
		string $hook,
		object $component,
		string $callback,
		int $priority = 10,
		int $args = 1
	): void {
		$this->actions[] = compact( 'hook', 'component', 'callback', 'priority', 'args' );
	}

	/**
	 * Queue a filter hook.
	 *
	 * @param string $hook     The WordPress filter hook.
	 * @param object $component The object instance.
	 * @param string $callback  The method name.
	 * @param int    $priority  Hook priority.
	 * @param int    $args      Number of arguments.
	 */
	public function add_filter(
		string $hook,
		object $component,
		string $callback,
		int $priority = 10,
		int $args = 1
	): void {
		$this->filters[] = compact( 'hook', 'component', 'callback', 'priority', 'args' );
	}

	/**
	 * Register all hooks with WordPress.
	 */
	public function run(): void {
		foreach ( $this->filters as $f ) {
			add_filter( $f['hook'], [ $f['component'], $f['callback'] ], $f['priority'], $f['args'] );
		}
		foreach ( $this->actions as $a ) {
			add_action( $a['hook'], [ $a['component'], $a['callback'] ], $a['priority'], $a['args'] );
		}
	}
}
