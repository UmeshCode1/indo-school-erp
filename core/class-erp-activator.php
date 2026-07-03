<?php
/**
 * Database schema and activation tasks.
 * Creates all ERP tables with full schema.
 *
 * @package IndoSchoolERP\Core
 */

namespace IndoSchoolERP\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERP_Activator
 */
class ERP_Activator {

	/**
	 * Run on plugin activation.
	 */
	public static function activate(): void {
		try {
			self::create_tables();
			self::seed_defaults();
			self::setup_roles_caps();
			flush_rewrite_rules();
		} catch ( \Throwable $e ) {
			wp_die( 'Activation Error: ' . esc_html( $e->getMessage() ) . ' in ' . esc_html( $e->getFile() ) . ' on line ' . esc_html( $e->getLine() ) );
		}
	}

	/**
	 * Create all database tables.
	 */
	public static function create_tables(): void {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$tables = [

			// Sessions.
			"CREATE TABLE {$wpdb->prefix}erp_sessions (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				name VARCHAR(100) NOT NULL,
				start_date DATE NULL,
				end_date DATE NULL,
				is_current TINYINT(1) NOT NULL DEFAULT 0,
				PRIMARY KEY (id)
			) {$charset_collate}",

			// Classes.
			"CREATE TABLE {$wpdb->prefix}erp_classes (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				name VARCHAR(100) NOT NULL,
				numeric_id TINYINT UNSIGNED NOT NULL DEFAULT 0,
				PRIMARY KEY (id)
			) {$charset_collate}",

			// Sections.
			"CREATE TABLE {$wpdb->prefix}erp_sections (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				class_id INT UNSIGNED NOT NULL,
				name VARCHAR(20) NOT NULL,
				capacity SMALLINT UNSIGNED NOT NULL DEFAULT 40,
				teacher_id INT UNSIGNED NULL,
				PRIMARY KEY (id)
			) {$charset_collate}",

			// Subjects.
			"CREATE TABLE {$wpdb->prefix}erp_subjects (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				name VARCHAR(100) NOT NULL,
				code VARCHAR(20) NOT NULL DEFAULT '',
				subject_type ENUM('theory','practical','both') NOT NULL DEFAULT 'theory',
				PRIMARY KEY (id)
			) {$charset_collate}",

			// Students.
			"CREATE TABLE {$wpdb->prefix}erp_students (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				student_id VARCHAR(30) NOT NULL UNIQUE,
				admission_number VARCHAR(30) NOT NULL DEFAULT '',
				roll_number VARCHAR(20) NOT NULL DEFAULT '',
				first_name VARCHAR(80) NOT NULL,
				last_name VARCHAR(80) NOT NULL DEFAULT '',
				class_id INT UNSIGNED NULL,
				section_id INT UNSIGNED NULL,
				session_id INT UNSIGNED NULL,
				dob DATE NULL,
				gender ENUM('male','female','other') NOT NULL DEFAULT 'male',
				religion VARCHAR(50) NULL,
				blood_group VARCHAR(10) NULL,
				nationality VARCHAR(60) NULL DEFAULT 'Indian',
				category VARCHAR(30) NULL,
				mother_tongue VARCHAR(60) NULL,
				aadhar_number VARCHAR(20) NULL,
				admission_date DATE NULL,
				father_name VARCHAR(120) NULL,
				father_occupation VARCHAR(100) NULL,
				father_mobile VARCHAR(15) NULL,
				father_email VARCHAR(120) NULL,
				mother_name VARCHAR(120) NULL,
				mother_occupation VARCHAR(100) NULL,
				mother_mobile VARCHAR(15) NULL,
				mother_email VARCHAR(120) NULL,
				mobile VARCHAR(15) NULL,
				email VARCHAR(120) NULL,
				address TEXT NULL,
				city VARCHAR(60) NULL,
				state VARCHAR(60) NULL,
				pincode VARCHAR(10) NULL,
				transport TINYINT(1) NOT NULL DEFAULT 0,
				hostel TINYINT(1) NOT NULL DEFAULT 0,
				photo VARCHAR(500) NULL,
				status ENUM('active','inactive','graduated','transferred','cancelled') NOT NULL DEFAULT 'active',
				previous_school VARCHAR(200) NULL,
				wp_user_id BIGINT UNSIGNED NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY idx_class_id (class_id),
				KEY idx_status (status),
				KEY idx_session_id (session_id)
			) {$charset_collate}",

			// Teachers.
			"CREATE TABLE {$wpdb->prefix}erp_teachers (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				teacher_id VARCHAR(30) NOT NULL UNIQUE,
				first_name VARCHAR(80) NOT NULL,
				last_name VARCHAR(80) NOT NULL DEFAULT '',
				gender ENUM('male','female','other') NOT NULL DEFAULT 'male',
				dob DATE NULL,
				email VARCHAR(120) NULL,
				mobile VARCHAR(15) NULL,
				phone VARCHAR(15) NULL,
				aadhar_number VARCHAR(20) NULL,
				pan_number VARCHAR(20) NULL,
				blood_group VARCHAR(10) NULL,
				religion VARCHAR(50) NULL,
				nationality VARCHAR(60) NULL DEFAULT 'Indian',
				category VARCHAR(30) NULL,
				designation VARCHAR(100) NULL,
				qualification VARCHAR(200) NULL,
				subjects_teach TEXT NULL,
				join_date DATE NULL,
				employment_type ENUM('permanent','contractual','part_time') NOT NULL DEFAULT 'permanent',
				salary DECIMAL(10,2) NOT NULL DEFAULT 0,
				address TEXT NULL,
				city VARCHAR(60) NULL,
				state VARCHAR(60) NULL,
				pincode VARCHAR(10) NULL,
				photo VARCHAR(500) NULL,
				emergency_contact VARCHAR(15) NULL,
				account_number VARCHAR(30) NULL,
				bank_name VARCHAR(100) NULL,
				ifsc VARCHAR(20) NULL,
				status ENUM('active','inactive','resigned') NOT NULL DEFAULT 'active',
				wp_user_id BIGINT UNSIGNED NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (id)
			) {$charset_collate}",

			// Attendance — Students.
			"CREATE TABLE {$wpdb->prefix}erp_attendance (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				student_id INT UNSIGNED NOT NULL,
				class_id INT UNSIGNED NULL,
				date DATE NOT NULL,
				status ENUM('present','absent','late','excused','holiday') NOT NULL DEFAULT 'present',
				remark TEXT NULL,
				marked_by BIGINT UNSIGNED NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				UNIQUE KEY uniq_student_date (student_id, date),
				KEY idx_date (date),
				KEY idx_class_date (class_id, date)
			) {$charset_collate}",

			// Teacher Attendance.
			"CREATE TABLE {$wpdb->prefix}erp_teacher_attendance (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				teacher_id INT UNSIGNED NOT NULL,
				date DATE NOT NULL,
				status ENUM('present','absent','late','half_day','leave') NOT NULL DEFAULT 'present',
				remark TEXT NULL,
				marked_by BIGINT UNSIGNED NULL,
				PRIMARY KEY (id),
				UNIQUE KEY uniq_teacher_date (teacher_id, date)
			) {$charset_collate}",

			// Fee Categories.
			"CREATE TABLE {$wpdb->prefix}erp_fee_categories (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				name VARCHAR(100) NOT NULL,
				code VARCHAR(30) NOT NULL DEFAULT '',
				description TEXT NULL,
				is_active TINYINT(1) NOT NULL DEFAULT 1,
				PRIMARY KEY (id)
			) {$charset_collate}",

			// Fee Structures.
			"CREATE TABLE {$wpdb->prefix}erp_fee_structures (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				category_id INT UNSIGNED NOT NULL,
				class_id INT UNSIGNED NOT NULL,
				session_id INT UNSIGNED NOT NULL,
				amount DECIMAL(10,2) NOT NULL DEFAULT 0,
				frequency ENUM('monthly','quarterly','half_yearly','annually','one_time') NOT NULL DEFAULT 'monthly',
				due_date DATE NULL,
				late_fee_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
				grace_days TINYINT UNSIGNED NOT NULL DEFAULT 0,
				PRIMARY KEY (id),
				UNIQUE KEY uniq_cat_class_session (category_id, class_id, session_id)
			) {$charset_collate}",

			// Fee Collections.
			"CREATE TABLE {$wpdb->prefix}erp_fee_collections (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				receipt_number VARCHAR(40) NOT NULL UNIQUE,
				student_id INT UNSIGNED NOT NULL,
				session_id INT UNSIGNED NOT NULL,
				amount_paid DECIMAL(10,2) NOT NULL DEFAULT 0,
				discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
				late_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
				total_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
				payment_date DATE NOT NULL,
				payment_method ENUM('cash','upi','cheque','bank_transfer','online','dd') NOT NULL DEFAULT 'cash',
				transaction_id VARCHAR(100) NULL,
				payment_for JSON NULL,
				months_covered TEXT NULL,
				remark TEXT NULL,
				collected_by BIGINT UNSIGNED NULL,
				status ENUM('paid','pending','refunded','partial') NOT NULL DEFAULT 'paid',
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY idx_student_id (student_id),
				KEY idx_payment_date (payment_date),
				KEY idx_status (status)
			) {$charset_collate}",

			// Fee Discounts.
			"CREATE TABLE {$wpdb->prefix}erp_fee_discounts (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				name VARCHAR(100) NOT NULL,
				discount_type ENUM('percentage','fixed') NOT NULL DEFAULT 'percentage',
				value DECIMAL(10,2) NOT NULL DEFAULT 0,
				applicable_to VARCHAR(50) NOT NULL DEFAULT 'all',
				is_scholarship TINYINT(1) NOT NULL DEFAULT 0,
				is_active TINYINT(1) NOT NULL DEFAULT 1,
				PRIMARY KEY (id)
			) {$charset_collate}",

			// Exams.
			"CREATE TABLE {$wpdb->prefix}erp_exams (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				name VARCHAR(150) NOT NULL,
				session_id INT UNSIGNED NOT NULL,
				start_date DATE NULL,
				end_date DATE NULL,
				description TEXT NULL,
				PRIMARY KEY (id)
			) {$charset_collate}",

			// Marks.
			"CREATE TABLE {$wpdb->prefix}erp_marks (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				exam_id INT UNSIGNED NOT NULL,
				student_id INT UNSIGNED NOT NULL,
				subject_id INT UNSIGNED NOT NULL,
				session_id INT UNSIGNED NOT NULL,
				max_marks DECIMAL(7,2) NOT NULL DEFAULT 100,
				marks DECIMAL(7,2) NOT NULL DEFAULT 0,
				grade VARCHAR(5) NULL,
				remarks VARCHAR(200) NULL,
				entered_by BIGINT UNSIGNED NULL,
				PRIMARY KEY (id),
				UNIQUE KEY uniq_exam_student_subject (exam_id, student_id, subject_id)
			) {$charset_collate}",

			// Timetable.
			"CREATE TABLE {$wpdb->prefix}erp_timetable (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				class_id INT UNSIGNED NOT NULL,
				session_id INT UNSIGNED NOT NULL,
				subject_id INT UNSIGNED NOT NULL,
				teacher_id INT UNSIGNED NULL,
				day_of_week TINYINT UNSIGNED NOT NULL COMMENT '1=Mon,6=Sat',
				start_time TIME NOT NULL,
				end_time TIME NOT NULL,
				room VARCHAR(30) NULL,
				PRIMARY KEY (id)
			) {$charset_collate}",

			// Homework.
			"CREATE TABLE {$wpdb->prefix}erp_homework (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				title VARCHAR(200) NOT NULL,
				description TEXT NULL,
				class_id INT UNSIGNED NOT NULL,
				subject_id INT UNSIGNED NOT NULL,
				session_id INT UNSIGNED NOT NULL,
				assign_date DATE NOT NULL,
				due_date DATE NOT NULL,
				created_by BIGINT UNSIGNED NULL,
				PRIMARY KEY (id)
			) {$charset_collate}",

			// Library books.
			"CREATE TABLE {$wpdb->prefix}erp_library_books (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				title VARCHAR(300) NOT NULL,
				author VARCHAR(200) NULL,
				isbn VARCHAR(30) NULL,
				category VARCHAR(100) NULL,
				publisher VARCHAR(200) NULL,
				pub_year YEAR NULL,
				language VARCHAR(50) NOT NULL DEFAULT 'English',
				total_copies SMALLINT UNSIGNED NOT NULL DEFAULT 1,
				issued_copies SMALLINT UNSIGNED NOT NULL DEFAULT 0,
				price DECIMAL(10,2) NOT NULL DEFAULT 0,
				PRIMARY KEY (id)
			) {$charset_collate}",

			// Library issues.
			"CREATE TABLE {$wpdb->prefix}erp_library_issues (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				book_id INT UNSIGNED NOT NULL,
				student_id INT UNSIGNED NOT NULL,
				issue_date DATE NOT NULL,
				due_date DATE NOT NULL,
				return_date DATE NULL,
				fine_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
				status ENUM('issued','returned','lost') NOT NULL DEFAULT 'issued',
				issued_by BIGINT UNSIGNED NULL,
				PRIMARY KEY (id),
				KEY idx_status (status),
				KEY idx_due_date (due_date)
			) {$charset_collate}",

			// Transport routes.
			"CREATE TABLE {$wpdb->prefix}erp_transport_routes (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				name VARCHAR(150) NOT NULL,
				stops TEXT NULL,
				distance_km DECIMAL(7,2) NULL,
				monthly_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
				is_active TINYINT(1) NOT NULL DEFAULT 1,
				PRIMARY KEY (id)
			) {$charset_collate}",

			// Transport vehicles.
			"CREATE TABLE {$wpdb->prefix}erp_transport_vehicles (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				vehicle_number VARCHAR(30) NOT NULL UNIQUE,
				vehicle_type ENUM('bus','van','tempo') NOT NULL DEFAULT 'bus',
				capacity SMALLINT UNSIGNED NOT NULL DEFAULT 40,
				route_id INT UNSIGNED NULL,
				driver_name VARCHAR(120) NULL,
				driver_mobile VARCHAR(15) NULL,
				insurance_expiry DATE NULL,
				fitness_expiry DATE NULL,
				PRIMARY KEY (id)
			) {$charset_collate}",

			// Transport assignments.
			"CREATE TABLE {$wpdb->prefix}erp_transport_assignments (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				student_id INT UNSIGNED NOT NULL,
				route_id INT UNSIGNED NOT NULL,
				pickup_stop VARCHAR(100) NULL,
				PRIMARY KEY (id),
				UNIQUE KEY uniq_student (student_id)
			) {$charset_collate}",

			// Notices.
			"CREATE TABLE {$wpdb->prefix}erp_notices (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				title VARCHAR(300) NOT NULL,
				content LONGTEXT NULL,
				target_audience VARCHAR(50) NOT NULL DEFAULT 'all',
				priority ENUM('high','medium','low') NOT NULL DEFAULT 'medium',
				expiry_date DATE NULL,
				created_by BIGINT UNSIGNED NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY (id)
			) {$charset_collate}",

			// Events.
			"CREATE TABLE {$wpdb->prefix}erp_events (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				title VARCHAR(300) NOT NULL,
				event_date DATE NOT NULL,
				venue VARCHAR(200) NULL,
				description TEXT NULL,
				created_by BIGINT UNSIGNED NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY (id)
			) {$charset_collate}",

			// Holidays.
			"CREATE TABLE {$wpdb->prefix}erp_holidays (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				name VARCHAR(200) NOT NULL,
				holiday_date DATE NOT NULL,
				holiday_type ENUM('national','state','school','festival') NOT NULL DEFAULT 'national',
				PRIMARY KEY (id)
			) {$charset_collate}",

			// Payroll.
			"CREATE TABLE {$wpdb->prefix}erp_payroll (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				teacher_id INT UNSIGNED NOT NULL,
				month VARCHAR(7) NOT NULL COMMENT 'YYYY-MM',
				basic_salary DECIMAL(10,2) NOT NULL DEFAULT 0,
				allowances DECIMAL(10,2) NOT NULL DEFAULT 0,
				deductions DECIMAL(10,2) NOT NULL DEFAULT 0,
				net_salary DECIMAL(10,2) NOT NULL DEFAULT 0,
				payment_date DATE NULL,
				payment_method VARCHAR(30) NOT NULL DEFAULT 'bank_transfer',
				status ENUM('paid','pending','hold') NOT NULL DEFAULT 'pending',
				remarks TEXT NULL,
				PRIMARY KEY (id),
				UNIQUE KEY uniq_teacher_month (teacher_id, month)
			) {$charset_collate}",

			// Inventory.
			"CREATE TABLE {$wpdb->prefix}erp_inventory (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				name VARCHAR(200) NOT NULL,
				category VARCHAR(100) NULL,
				quantity INT NOT NULL DEFAULT 0,
				unit VARCHAR(20) NOT NULL DEFAULT 'piece',
				purchase_price DECIMAL(10,2) NOT NULL DEFAULT 0,
				supplier VARCHAR(200) NULL,
				purchase_date DATE NULL,
				location VARCHAR(100) NULL,
				description TEXT NULL,
				PRIMARY KEY (id)
			) {$charset_collate}",

			// Audit logs.
			"CREATE TABLE {$wpdb->prefix}erp_audit_logs (
				id INT UNSIGNED NOT NULL AUTO_INCREMENT,
				user_id BIGINT UNSIGNED NULL,
				action VARCHAR(100) NOT NULL,
				object_type VARCHAR(60) NULL,
				object_id INT UNSIGNED NULL,
				description TEXT NULL,
				ip_address VARCHAR(45) NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY idx_user_id (user_id),
				KEY idx_created_at (created_at)
			) {$charset_collate}",

		];

		foreach ( $tables as $sql ) {
			dbDelta( $sql );
		}
	}

	/**
	 * Seed default records.
	 */
	private static function seed_defaults(): void {
		global $wpdb;

		// Default session.
		$existing = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_sessions" );
		if ( ! $existing ) {
			$session_name = get_option( 'iserp_academic_year', '2025-2026' );
			$wpdb->insert( $wpdb->prefix . 'erp_sessions', [
				'name'       => $session_name,
				'start_date' => '2025-04-01',
				'end_date'   => '2026-03-31',
				'is_current' => 1,
			] );
			update_option( 'iserp_current_session_id', $wpdb->insert_id );
		}

		// Default fee categories.
		$cats = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_fee_categories" );
		if ( ! $cats ) {
			$fee_cats = [
				[ 'Tuition Fee', 'TUITION', 'Monthly tuition charges' ],
				[ 'Transportation', 'TRANSPORT', 'School bus charges' ],
				[ 'Exam Fee', 'EXAM', 'Examination charges' ],
				[ 'Annual Charges', 'ANNUAL', 'Annual miscellaneous charges' ],
				[ 'Development Fee', 'DEV', 'School development fund' ],
				[ 'Computer Fee', 'COMP', 'Computer lab usage' ],
			];
			foreach ( $fee_cats as $cat ) {
				$wpdb->insert( $wpdb->prefix . 'erp_fee_categories', [
					'name'        => $cat[0],
					'code'        => $cat[1],
					'description' => $cat[2],
					'is_active'   => 1,
				] );
			}
		}

		// Default classes.
		$classes = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_classes" );
		if ( ! $classes ) {
			$class_list = [ 'Nursery', 'LKG', 'UKG', 'Class 1', 'Class 2', 'Class 3', 'Class 4', 'Class 5', 'Class 6', 'Class 7', 'Class 8' ];
			foreach ( $class_list as $i => $name ) {
				$wpdb->insert( $wpdb->prefix . 'erp_classes', [ 'name' => $name, 'numeric_id' => $i ] );
			}
		}

		// Default subjects.
		$subs = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_subjects" );
		if ( ! $subs ) {
			$sub_list = [
				[ 'English', 'ENG', 'theory' ],
				[ 'Mathematics', 'MATH', 'theory' ],
				[ 'Hindi', 'HIN', 'theory' ],
				[ 'Science', 'SCI', 'both' ],
				[ 'Social Studies', 'SST', 'theory' ],
				[ 'Computer Science', 'COMP', 'both' ],
				[ 'Physical Education', 'PE', 'practical' ],
				[ 'Art & Craft', 'ART', 'practical' ],
			];
			foreach ( $sub_list as $sub ) {
				$wpdb->insert( $wpdb->prefix . 'erp_subjects', [ 'name' => $sub[0], 'code' => $sub[1], 'subject_type' => $sub[2] ] );
			}
		}

		// Plugin defaults.
		add_option( 'iserp_school_name', 'Indo American Play School' );
		add_option( 'iserp_academic_year', '2025-2026' );
		add_option( 'iserp_currency_symbol', '₹' );
		add_option( 'iserp_date_format', 'd/m/Y' );
		add_option( 'iserp_adm_prefix', 'ADM' );
		add_option( 'iserp_tc_prefix', 'TC' );
		add_option( 'iserp_receipt_prefix', 'RCP' );
	}

	/**
	 * Set up ERP capabilities.
	 */
	private static function setup_roles_caps(): void {
		$capabilities = [
			// Students.
			'iserp_view_students', 'iserp_add_students', 'iserp_edit_students',
			'iserp_delete_students', 'iserp_promote_students',

			// Teachers.
			'iserp_view_teachers', 'iserp_add_teachers', 'iserp_edit_teachers', 'iserp_delete_teachers',

			// Attendance.
			'iserp_view_attendance', 'iserp_manage_attendance',

			// Fees.
			'iserp_view_fees', 'iserp_manage_fees',

			// Academics.
			'iserp_view_academics', 'iserp_manage_academics',

			// Library.
			'iserp_view_library', 'iserp_manage_library',

			// Transport.
			'iserp_view_transport', 'iserp_manage_transport',

			// Communication.
			'iserp_manage_notices',

			// Reports.
			'iserp_view_reports',

			// Payroll.
			'iserp_manage_payroll',

			// Certificates.
			'iserp_generate_certificates',

			// ERP general.
			'iserp_access_erp',
		];

		// Grant all ERP caps to administrator.
		$admin_role = get_role( 'administrator' );
		if ( $admin_role ) {
			foreach ( $capabilities as $cap ) {
				$admin_role->add_cap( $cap, true );
			}
		}

		// Custom roles.
		self::add_or_update_role(
			'iserp_super_admin',
			'ERP Super Admin',
			$capabilities
		);

		self::add_or_update_role(
			'iserp_teacher',
			'ERP Teacher',
			[ 'iserp_access_erp', 'iserp_view_students', 'iserp_view_attendance', 'iserp_manage_attendance', 'iserp_view_academics', 'iserp_manage_academics' ]
		);

		self::add_or_update_role(
			'iserp_accountant',
			'ERP Accountant',
			[ 'iserp_access_erp', 'iserp_view_students', 'iserp_view_fees', 'iserp_manage_fees', 'iserp_view_reports', 'iserp_manage_payroll' ]
		);

		self::add_or_update_role(
			'iserp_receptionist',
			'ERP Receptionist',
			[ 'iserp_access_erp', 'iserp_view_students', 'iserp_add_students', 'iserp_edit_students', 'iserp_manage_notices', 'iserp_view_fees' ]
		);

		self::add_or_update_role(
			'iserp_principal',
			'ERP Principal',
			[ 'iserp_access_erp', 'iserp_view_students', 'iserp_view_teachers', 'iserp_view_fees', 'iserp_view_attendance', 'iserp_view_academics', 'iserp_view_reports', 'iserp_view_library', 'iserp_generate_certificates' ]
		);

		self::add_or_update_role(
			'iserp_parent',
			'ERP Parent',
			[ 'iserp_access_erp', 'read' ]
		);

		self::add_or_update_role(
			'iserp_student',
			'ERP Student',
			[ 'iserp_access_erp', 'read' ]
		);
	}

	/**
	 * Add or update a WordPress role.
	 *
	 * @param string   $slug         Role slug.
	 * @param string   $name         Display name.
	 * @param string[] $capabilities Capabilities.
	 */
	private static function add_or_update_role( string $slug, string $name, array $capabilities ): void {
		$role = get_role( $slug );
		if ( ! $role ) {
			$cap_map = array_fill_keys( $capabilities, true );
			$cap_map['read'] = true;
			add_role( $slug, $name, $cap_map );
		} else {
			// Sync caps.
			foreach ( $capabilities as $cap ) {
				$role->add_cap( $cap, true );
			}
		}
	}

	/**
	 * Deactivation cleanup.
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	/**
	 * Uninstall cleanup — DROPS ALL ERP TABLES.
	 * Only called via uninstall.php.
	 */
	public static function uninstall(): void {
		global $wpdb;

		$tables = [
			'erp_audit_logs', 'erp_inventory', 'erp_payroll',
			'erp_holidays', 'erp_events', 'erp_notices',
			'erp_transport_assignments', 'erp_transport_vehicles', 'erp_transport_routes',
			'erp_library_issues', 'erp_library_books',
			'erp_homework', 'erp_timetable', 'erp_marks', 'erp_exams',
			'erp_fee_discounts', 'erp_fee_collections', 'erp_fee_structures', 'erp_fee_categories',
			'erp_teacher_attendance', 'erp_attendance',
			'erp_students', 'erp_teachers',
			'erp_subjects', 'erp_sections', 'erp_classes', 'erp_sessions',
		];

		foreach ( $tables as $table ) {
			$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$table}" );
		}

		// Remove options.
		$wpdb->query( "DELETE FROM {$wpdb->prefix}options WHERE option_name LIKE 'iserp_%'" );

		// Remove roles.
		$roles = [ 'iserp_super_admin', 'iserp_teacher', 'iserp_accountant', 'iserp_receptionist', 'iserp_principal', 'iserp_parent', 'iserp_student' ];
		foreach ( $roles as $role ) {
			remove_role( $role );
		}
	}
}
