<?php
/**
 * Plugin Name: Indo School ERP
 * Plugin URI:  https://erp.indoplayschool.com
 * Description: A complete custom School ERP for Indo American Play School.
 * Version:     1.0.0
 * Author:      Indo School ERP Team
 * Author URI:  https://erp.indoplayschool.com
 * Text Domain: indo-school-erp
 *
 * @package IndoSchoolERP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Temporary error handler to catch fatals during activation.
set_exception_handler( function( $e ) {
	echo '<div style="background:#fff;border:2px solid red;padding:20px;margin:20px;z-index:999999;position:relative;">';
	echo '<h2>Plugin Fatal Error Caught!</h2>';
	echo '<strong>Message:</strong> ' . esc_html( $e->getMessage() ) . '<br>';
	echo '<strong>File:</strong> ' . esc_html( $e->getFile() ) . '<br>';
	echo '<strong>Line:</strong> ' . esc_html( $e->getLine() ) . '<br>';
	echo '</div>';
	die();
} );

// Define Plugin Constants.
define( 'ISERP_VERSION', '1.0.0' );
define( 'ISERP_FILE', __FILE__ );
define( 'ISERP_PATH', plugin_dir_path( ISERP_FILE ) );
define( 'ISERP_URL', plugin_dir_url( ISERP_FILE ) );

/**
 * Autoloader for PSR-4.
 */
spl_autoload_register( function ( $class ) {
	$prefix   = 'IndoSchoolERP\\';
	$base_dir = ISERP_PATH;

	$len = strlen( $prefix );
	if ( strncmp( $prefix, $class, $len ) !== 0 ) {
		return;
	}

	$relative_class = substr( $class, $len );

	// Map namespaces to directories.
	$parts = explode( '\\', $relative_class );
	
	// Convert namespace segments to lowercase paths.
	$path_parts = [];
	foreach ( $parts as $part ) {
		// Convert underscores to hyphens and lowercase
		$path_parts[] = strtolower( str_replace( '_', '-', $part ) );
	}

	$file_name = 'class-' . array_pop( $path_parts ) . '.php';
	
	$dir = '';
	if ( ! empty( $path_parts ) ) {
		$dir = implode( '/', $path_parts ) . '/';
	}

	$file = $base_dir . $dir . $file_name;

	if ( file_exists( $file ) ) {
		try {
			require $file;
		} catch ( \Throwable $e ) {
			wp_die( 'Autoload Error loading ' . esc_html( $class ) . ': ' . esc_html( $e->getMessage() ) . ' in ' . esc_html( $e->getFile() ) . ' on line ' . esc_html( $e->getLine() ) );
		}
	}
} );

/**
 * Main Plugin Class.
 */
final class IndoSchoolERP {

	/**
	 * Instance.
	 *
	 * @var IndoSchoolERP|null
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 *
	 * @return IndoSchoolERP
	 */
	public static function instance(): IndoSchoolERP {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialize hooks.
	 */
	private function init_hooks(): void {
		register_activation_hook( ISERP_FILE, [ \IndoSchoolERP\Core\ERP_Activator::class, 'activate' ] );
		register_deactivation_hook( ISERP_FILE, [ \IndoSchoolERP\Core\ERP_Activator::class, 'deactivate' ] );

		add_action( 'plugins_loaded', [ $this, 'init_plugin' ] );
	}

	/**
	 * Initialize core components.
	 */
	public function init_plugin(): void {
		// Load textdomain.
		load_plugin_textdomain( 'indo-school-erp', false, dirname( plugin_basename( ISERP_FILE ) ) . '/languages' );

		// Init Admin.
		if ( is_admin() ) {
			( new \IndoSchoolERP\Admin\ERP_Admin() )->init();
			\IndoSchoolERP\Admin\ERP_Ajax::register();
		}

		// Init Frontend Portal.
		( new \IndoSchoolERP\Public\ERP_Portal() )->init();
	}
}

// Boot the plugin.
IndoSchoolERP::instance();
