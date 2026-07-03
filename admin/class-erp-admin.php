<?php
/**
 * Admin menus and enqueue scripts.
 *
 * @package IndoSchoolERP\Admin
 */

namespace IndoSchoolERP\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use IndoSchoolERP\Core\ERP_Security;
use IndoSchoolERP\Modules\Dashboard\Dashboard;
use IndoSchoolERP\Modules\Students\Students;
use IndoSchoolERP\Modules\Teachers\Teachers;
use IndoSchoolERP\Modules\Attendance\Attendance;
use IndoSchoolERP\Modules\Fees\Fees;
use IndoSchoolERP\Modules\Academics\Academics;
use IndoSchoolERP\Modules\Library\Library;
use IndoSchoolERP\Modules\Transport\Transport;
use IndoSchoolERP\Modules\Inventory\Inventory;
use IndoSchoolERP\Modules\Communication\Communication;
use IndoSchoolERP\Modules\Reports\Reports;
use IndoSchoolERP\Modules\Settings\Settings;

/**
 * Class ERP_Admin
 */
class ERP_Admin {

	/**
	 * Initialize admin hooks.
	 */
	public function init(): void {
		add_action( 'admin_menu', [ $this, 'register_menus' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
		add_action( 'admin_body_class', [ $this, 'admin_body_class' ] );
	}

	/**
	 * Register admin menu pages.
	 */
	public function register_menus(): void {
		// Capability check for the main menu.
		$cap = 'iserp_access_erp';

		add_menu_page(
			'School ERP',
			'School ERP',
			$cap,
			'iserp-dashboard',
			[ $this, 'route_page' ],
			'dashicons-welcome-learn-more',
			3
		);

		$submenus = [
			[ 'Dashboard', 'iserp-dashboard', 'iserp_access_erp' ],
			[ 'Students', 'iserp-students', 'iserp_view_students' ],
			[ 'Teachers', 'iserp-teachers', 'iserp_view_teachers' ],
			[ 'Attendance', 'iserp-attendance', 'iserp_view_attendance' ],
			[ 'Fees', 'iserp-fees', 'iserp_view_fees' ],
			[ 'Academics', 'iserp-academics', 'iserp_view_academics' ],
			[ 'Library', 'iserp-library', 'iserp_view_library' ],
			[ 'Transport', 'iserp-transport', 'iserp_view_transport' ],
			[ 'Inventory', 'iserp-inventory', 'iserp_access_erp' ],
			[ 'Communication', 'iserp-communication', 'iserp_manage_notices' ],
			[ 'Reports', 'iserp-reports', 'iserp_view_reports' ],
			[ 'Settings', 'iserp-settings', 'manage_options' ],
		];

		foreach ( $submenus as $menu ) {
			add_submenu_page(
				'iserp-dashboard',
				$menu[0],
				$menu[0],
				$menu[2],
				$menu[1],
				[ $this, 'route_page' ]
			);
		}
	}

	/**
	 * Route the page request to the correct module.
	 */
	public function route_page(): void {
		$page = sanitize_text_field( wp_unslash( $_GET['page'] ?? '' ) );
		$tab  = sanitize_text_field( wp_unslash( $_GET['tab'] ?? '' ) );

		echo '<div class="wrap iserp-wrap">';

		try {
			switch ( $page ) {
				case 'iserp-dashboard':     ( new Dashboard() )->render( $tab ); break;
				case 'iserp-students':      ( new Students() )->render( $tab ); break;
				case 'iserp-teachers':      ( new Teachers() )->render( $tab ); break;
				case 'iserp-attendance':    ( new Attendance() )->render( $tab ); break;
				case 'iserp-fees':          ( new Fees() )->render( $tab ); break;
				case 'iserp-academics':     ( new Academics() )->render( $tab ); break;
				case 'iserp-library':       ( new Library() )->render( $tab ); break;
				case 'iserp-transport':     ( new Transport() )->render( $tab ); break;
				case 'iserp-inventory':     ( new Inventory() )->render( $tab ); break;
				case 'iserp-communication': ( new Communication() )->render( $tab ); break;
				case 'iserp-reports':       ( new Reports() )->render( $tab ); break;
				case 'iserp-settings':      ( new Settings() )->render( $tab ); break;
				default:                    ( new Dashboard() )->render( $tab ); break;
			}
		} catch ( \Exception $e ) {
			echo '<div class="iserp-alert alert-error">An error occurred: ' . esc_html( $e->getMessage() ) . '</div>';
		}

		echo '</div>';
	}

	/**
	 * Enqueue admin scripts and styles.
	 *
	 * @param string $hook Hook suffix for the current admin page.
	 */
	public function enqueue_assets( string $hook ): void {
		if ( ! str_starts_with( $hook, 'toplevel_page_iserp' ) && ! str_starts_with( $hook, 'school-erp_page_iserp' ) ) {
			return;
		}

		// Core CSS.
		wp_enqueue_style( 'iserp-admin-css', ISERP_URL . 'admin/css/erp-admin.css', [], ISERP_VERSION );

		// Chart.js (used in dashboard and reports).
		wp_enqueue_script( 'chartjs', 'https://cdn.jsdelivr.net/npm/chart.js', [], '4.4.1', true );

		// Core JS.
		wp_enqueue_script( 'iserp-admin-js', ISERP_URL . 'admin/js/erp-admin.js', [], ISERP_VERSION, true );
		wp_localize_script( 'iserp-admin-js', 'iserpData', [
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'iserp_ajax' ),
			'confirmMsg' => 'Are you sure you want to perform this action?',
		] );
	}

	/**
	 * Add body class for theme toggling.
	 *
	 * @param string $classes Existing body classes.
	 * @return string
	 */
	public function admin_body_class( string $classes ): string {
		$theme = isset( $_COOKIE['iserp_theme'] ) && 'dark' === $_COOKIE['iserp_theme'] ? ' iserp-theme-dark' : ' iserp-theme-light';
		return $classes . $theme;
	}
}
