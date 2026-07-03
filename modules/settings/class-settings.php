<?php
/**
 * Settings module.
 *
 * @package IndoSchoolERP\Modules\Settings
 */

namespace IndoSchoolERP\Modules\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use IndoSchoolERP\Core\ERP_Security;
use IndoSchoolERP\Core\ERP_Helper;

/**
 * Class Settings
 */
class Settings {

	/**
	 * Render the settings page.
	 *
	 * @param string $tab Active tab.
	 */
	public function render( string $tab = '' ): void {
		ERP_Security::check_capability( 'manage_options' );

		$tab = $tab ?: 'school';

		?>
		<div class="iserp-page-header">
			<h1 class="iserp-page-title">⚙️ Settings</h1>
		</div>

		<div class="iserp-tabs">
			<?php
			$tabs = [
				'school'   => '🏫 School Info',
				'sessions' => '📅 Sessions',
				'roles'    => '👥 Roles & Users',
				'sms'      => '📱 SMS / Email',
				'payment'  => '💳 Payment Gateway',
				'system'   => '🛠️ System',
			];
			foreach ( $tabs as $key => $label ) :
				$url = admin_url( 'admin.php?page=iserp-settings&tab=' . $key );
				?>
			<a class="iserp-tab <?php echo $tab === $key ? 'active' : ''; ?>" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</div>

		<?php
		switch ( $tab ) {
			case 'sessions': $this->render_sessions(); break;
			case 'roles':    $this->render_roles(); break;
			case 'sms':      $this->render_sms(); break;
			case 'payment':  $this->render_payment(); break;
			case 'system':   $this->render_system(); break;
			default:         $this->render_school_info();
		}
	}

	/**
	 * Render school info settings.
	 */
	private function render_school_info(): void {
		$settings = [
			'school_name'    => get_option( 'iserp_school_name', 'Indo American Play School' ),
			'school_address' => get_option( 'iserp_school_address', '' ),
			'school_phone'   => get_option( 'iserp_school_phone', '' ),
			'school_email'   => get_option( 'iserp_school_email', '' ),
			'school_website' => get_option( 'iserp_school_website', '' ),
			'school_reg_no'  => get_option( 'iserp_school_reg_no', '' ),
			'academic_year'  => get_option( 'iserp_academic_year', '2025-2026' ),
			'date_format'    => get_option( 'iserp_date_format', 'd/m/Y' ),
			'currency_symbol'=> get_option( 'iserp_currency_symbol', '₹' ),
			'adm_prefix'     => get_option( 'iserp_adm_prefix', 'ADM' ),
			'tc_prefix'      => get_option( 'iserp_tc_prefix', 'TC' ),
			'receipt_footer' => get_option( 'iserp_receipt_footer', 'This is a computer-generated receipt. No signature required.' ),
		];

		$logo_url = get_option( 'iserp_school_logo', '' );

		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">🏫 School Information</h3></div>
			<div class="iserp-card-body">

				<!-- Logo Upload -->
				<div style="display:flex;align-items:center;gap:20px;margin-bottom:24px;padding-bottom:20px;border-bottom:1px solid var(--border-color)">
					<div id="logo-preview">
						<?php if ( $logo_url ) : ?>
						<img src="<?php echo esc_url( $logo_url ); ?>" alt="Logo" style="height:80px;border-radius:8px;object-fit:contain">
						<?php else : ?>
						<div style="width:80px;height:80px;background:var(--bg-table-alt);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:24px">🏫</div>
						<?php endif; ?>
					</div>
					<div>
						<div style="font-weight:600;margin-bottom:8px">School Logo</div>
						<input type="file" id="logo-file" accept="image/*" style="display:none" onchange="uploadLogo()">
						<button type="button" class="iserp-btn btn-secondary" onclick="document.getElementById('logo-file').click()">📤 Upload Logo</button>
						<input type="hidden" id="logo-nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
						<p style="font-size:11px;color:var(--text-muted);margin-top:6px">Recommended: 200×80px, PNG/SVG</p>
					</div>
				</div>

				<form id="school-settings-form">
					<input type="hidden" name="action" value="iserp_save_settings">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">

					<div class="iserp-form-grid">
						<div class="form-group full-width" style="grid-column:1/-1">
							<label class="form-label">School Name <span class="required">*</span></label>
							<input type="text" class="form-control" name="school_name" value="<?php echo esc_attr( $settings['school_name'] ); ?>" required>
						</div>
						<div class="form-group full-width" style="grid-column:1/-1">
							<label class="form-label">Address</label>
							<textarea class="form-control" name="school_address" rows="2"><?php echo esc_textarea( $settings['school_address'] ); ?></textarea>
						</div>
						<div class="form-group"><label class="form-label">Phone</label><input type="tel" class="form-control" name="school_phone" value="<?php echo esc_attr( $settings['school_phone'] ); ?>"></div>
						<div class="form-group"><label class="form-label">Email</label><input type="email" class="form-control" name="school_email" value="<?php echo esc_attr( $settings['school_email'] ); ?>"></div>
						<div class="form-group"><label class="form-label">Website</label><input type="url" class="form-control" name="school_website" value="<?php echo esc_attr( $settings['school_website'] ); ?>"></div>
						<div class="form-group"><label class="form-label">Registration No.</label><input type="text" class="form-control" name="school_reg_no" value="<?php echo esc_attr( $settings['school_reg_no'] ); ?>"></div>
						<div class="form-group"><label class="form-label">Academic Year</label><input type="text" class="form-control" name="academic_year" value="<?php echo esc_attr( $settings['academic_year'] ); ?>" placeholder="2025-2026"></div>
						<div class="form-group"><label class="form-label">Currency Symbol</label><input type="text" class="form-control" name="currency_symbol" value="<?php echo esc_attr( $settings['currency_symbol'] ); ?>" style="width:80px"></div>
						<div class="form-group"><label class="form-label">Date Format</label>
							<select class="form-control" name="date_format">
								<?php foreach ( [ 'd/m/Y', 'm/d/Y', 'Y-m-d', 'd-M-Y' ] as $fmt ) : ?>
								<option value="<?php echo esc_attr( $fmt ); ?>" <?php selected( $settings['date_format'], $fmt ); ?>><?php echo esc_html( gmdate( $fmt ) . ' (' . $fmt . ')' ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="form-group"><label class="form-label">Admission No. Prefix</label><input type="text" class="form-control" name="adm_prefix" value="<?php echo esc_attr( $settings['adm_prefix'] ); ?>" style="width:100px"></div>
						<div class="form-group"><label class="form-label">TC Prefix</label><input type="text" class="form-control" name="tc_prefix" value="<?php echo esc_attr( $settings['tc_prefix'] ); ?>" style="width:80px"></div>
						<div class="form-group full-width" style="grid-column:1/-1">
							<label class="form-label">Receipt Footer Text</label>
							<textarea class="form-control" name="receipt_footer" rows="2"><?php echo esc_textarea( $settings['receipt_footer'] ); ?></textarea>
						</div>
					</div>

					<div style="margin-top:20px">
						<button type="button" class="iserp-btn btn-primary btn-lg" onclick="saveSettings()">💾 Save Settings</button>
					</div>
				</form>
			</div>
		</div>

		<script>
		function saveSettings() {
			var data = new FormData(document.getElementById('school-settings-form'));
			fetch(window.iserpData.ajaxUrl, { method: 'POST', body: data })
				.then(r => r.json())
				.then(res => {
					if (res.success) ISERP.toast(res.data.message, 'success');
					else ISERP.toast(res.data?.message || 'Error', 'error');
				});
		}

		function uploadLogo() {
			var file = document.getElementById('logo-file').files[0];
			if (!file) return;
			var fd = new FormData();
			fd.append('action', 'iserp_upload_logo');
			fd.append('nonce', document.getElementById('logo-nonce').value);
			fd.append('logo', file);
			fetch(window.iserpData.ajaxUrl, { method: 'POST', body: fd })
				.then(r => r.json())
				.then(res => {
					if (res.success) {
						document.getElementById('logo-preview').innerHTML = '<img src="' + res.data.url + '" alt="Logo" style="height:80px;border-radius:8px;object-fit:contain">';
						ISERP.toast('Logo updated!', 'success');
					} else {
						ISERP.toast(res.data?.message || 'Upload failed', 'error');
					}
				});
		}
		</script>
		<?php
	}

	/**
	 * Render session management.
	 */
	private function render_sessions(): void {
		global $wpdb;
		$sessions = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}erp_sessions ORDER BY start_date DESC", ARRAY_A ) ?: [];
		$current  = (int) get_option( 'iserp_current_session_id', 0 );

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">📅 Academic Sessions</h3>
				<button class="iserp-btn btn-primary" onclick="document.getElementById('add-session-modal').style.display='flex'">➕ Add Session</button>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Session Name</th><th>Start</th><th>End</th><th>Current</th><th>Actions</th></tr></thead>
					<tbody>
					<?php foreach ( $sessions as $s ) : ?>
					<tr>
						<td style="font-weight:700"><?php echo esc_html( $s['name'] ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_date( $s['start_date'] ) ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_date( $s['end_date'] ) ); ?></td>
						<td><?php echo (int) $s['id'] === $current ? '<span class="iserp-badge badge-success">✅ Current</span>' : ''; ?></td>
						<td>
							<div class="btn-group">
								<?php if ( (int) $s['id'] !== $current ) : ?>
								<button class="iserp-btn btn-sm btn-primary" onclick="setCurrentSession(<?php echo esc_attr( $s['id'] ); ?>)">Set Current</button>
								<?php endif; ?>
								<button class="iserp-btn btn-sm btn-danger iserp-delete-btn" data-action="iserp_delete_session" data-id="<?php echo esc_attr( $s['id'] ); ?>" data-label="<?php echo esc_attr( $s['name'] ); ?>">🗑️</button>
							</div>
						</td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div id="add-session-modal" class="iserp-modal-overlay" style="display:none">
			<div class="iserp-modal" style="max-width:440px">
				<div class="iserp-modal-header"><h3>Add Session</h3><button class="modal-close" onclick="document.getElementById('add-session-modal').style.display='none'">✕</button></div>
				<div class="iserp-modal-body">
					<form id="add-session-form">
						<input type="hidden" name="action" value="iserp_add_session">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
						<div class="form-group" style="margin-bottom:12px"><label class="form-label">Session Name</label><input type="text" class="form-control" name="name" required placeholder="2026-2027"></div>
						<div class="iserp-form-grid">
							<div class="form-group"><label class="form-label">Start Date</label><input type="date" class="form-control" name="start_date"></div>
							<div class="form-group"><label class="form-label">End Date</label><input type="date" class="form-control" name="end_date"></div>
						</div>
					</form>
				</div>
				<div class="iserp-modal-footer">
					<button class="iserp-btn btn-secondary" onclick="document.getElementById('add-session-modal').style.display='none'">Cancel</button>
					<button class="iserp-btn btn-primary" onclick="submitSession()">Save</button>
				</div>
			</div>
		</div>

		<script>
		function submitSession() {
			var data = new FormData(document.getElementById('add-session-form'));
			fetch(window.iserpData.ajaxUrl, { method: 'POST', body: data })
				.then(r => r.json())
				.then(res => {
					if (res.success) { ISERP.toast(res.data.message, 'success'); setTimeout(() => location.reload(), 600); }
					else ISERP.toast(res.data?.message || 'Error', 'error');
				});
		}

		function setCurrentSession(id) {
			var fd = new FormData();
			fd.append('action', 'iserp_set_current_session');
			fd.append('nonce', window.iserpData.nonce);
			fd.append('id', id);
			fetch(window.iserpData.ajaxUrl, { method: 'POST', body: fd })
				.then(r => r.json())
				.then(res => {
					if (res.success) { ISERP.toast(res.data.message, 'success'); setTimeout(() => location.reload(), 600); }
				});
		}
		</script>
		<?php
	}

	/**
	 * Render roles & users.
	 */
	private function render_roles(): void {
		$roles = [
			'iserp_super_admin'   => [ 'label' => 'Super Admin', 'desc' => 'Full access to all modules' ],
			'iserp_principal'     => [ 'label' => 'Principal', 'desc' => 'View everything, limited edit' ],
			'iserp_administrator' => [ 'label' => 'Administrator', 'desc' => 'Manage students, fees, staff' ],
			'iserp_teacher'       => [ 'label' => 'Teacher', 'desc' => 'Mark attendance, enter marks, view students' ],
			'iserp_accountant'    => [ 'label' => 'Accountant', 'desc' => 'Manage fees, payroll, reports' ],
			'iserp_receptionist'  => [ 'label' => 'Receptionist', 'desc' => 'Admission, notices, communication' ],
			'iserp_parent'        => [ 'label' => 'Parent', 'desc' => 'View child's profile, fees, attendance' ],
			'iserp_student'       => [ 'label' => 'Student', 'desc' => 'View own profile, timetable, homework' ],
		];

		$wp_users = get_users( [ 'number' => 50, 'orderby' => 'display_name' ] );

		?>
		<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
			<div class="iserp-card">
				<div class="iserp-card-header"><h3 class="iserp-card-title">👥 ERP Roles</h3></div>
				<div class="iserp-table-wrapper">
					<table class="iserp-table">
						<thead><tr><th>Role</th><th>Description</th></tr></thead>
						<tbody>
						<?php foreach ( $roles as $role => $info ) : ?>
						<tr>
							<td><code><?php echo esc_html( $info['label'] ); ?></code></td>
							<td><?php echo esc_html( $info['desc'] ); ?></td>
						</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>

			<div class="iserp-card">
				<div class="iserp-card-header"><h3 class="iserp-card-title">Assign ERP Role</h3></div>
				<div class="iserp-card-body">
					<div class="form-group" style="margin-bottom:12px">
						<label class="form-label">WordPress User</label>
						<select class="form-control" id="role-user-id">
							<?php foreach ( $wp_users as $u ) : ?>
							<option value="<?php echo esc_attr( $u->ID ); ?>"><?php echo esc_html( $u->display_name . ' (' . $u->user_email . ')' ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="form-group" style="margin-bottom:16px">
						<label class="form-label">ERP Role</label>
						<select class="form-control" id="role-name">
							<?php foreach ( $roles as $role => $info ) : ?>
							<option value="<?php echo esc_attr( $role ); ?>"><?php echo esc_html( $info['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<button type="button" class="iserp-btn btn-primary" onclick="assignRole()">Assign Role</button>
				</div>
			</div>
		</div>

		<script>
		function assignRole() {
			var userId = document.getElementById('role-user-id').value;
			var role   = document.getElementById('role-name').value;
			var fd = new FormData();
			fd.append('action', 'iserp_assign_role');
			fd.append('nonce', window.iserpData.nonce);
			fd.append('user_id', userId);
			fd.append('role', role);
			fetch(window.iserpData.ajaxUrl, { method: 'POST', body: fd })
				.then(r => r.json())
				.then(res => {
					if (res.success) ISERP.toast(res.data.message, 'success');
					else ISERP.toast(res.data?.message || 'Error', 'error');
				});
		}
		</script>
		<?php
	}

	/**
	 * Render SMS / Email settings.
	 */
	private function render_sms(): void {
		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">📱 SMS & Email Integration</h3></div>
			<div class="iserp-card-body">
				<form id="sms-settings-form">
					<input type="hidden" name="action" value="iserp_save_settings">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">

					<h4 style="margin-bottom:12px;color:var(--iserp-primary)">MSG91 SMS Gateway</h4>
					<div class="iserp-form-grid">
						<div class="form-group"><label class="form-label">API Key</label><input type="text" class="form-control" name="msg91_api_key" value="<?php echo esc_attr( get_option( 'iserp_msg91_api_key', '' ) ); ?>"></div>
						<div class="form-group"><label class="form-label">Sender ID</label><input type="text" class="form-control" name="sms_sender_id" value="<?php echo esc_attr( get_option( 'iserp_sms_sender_id', 'SCHOOL' ) ); ?>"></div>
					</div>

					<h4 style="margin:20px 0 12px;color:var(--iserp-primary)">SMTP Email</h4>
					<div class="iserp-form-grid">
						<div class="form-group"><label class="form-label">SMTP Host</label><input type="text" class="form-control" name="smtp_host" value="<?php echo esc_attr( get_option( 'iserp_smtp_host', '' ) ); ?>"></div>
						<div class="form-group"><label class="form-label">Port</label><input type="number" class="form-control" name="smtp_port" value="<?php echo esc_attr( get_option( 'iserp_smtp_port', '587' ) ); ?>"></div>
						<div class="form-group"><label class="form-label">Username</label><input type="text" class="form-control" name="smtp_user" value="<?php echo esc_attr( get_option( 'iserp_smtp_user', '' ) ); ?>"></div>
						<div class="form-group"><label class="form-label">Password</label><input type="password" class="form-control" name="smtp_password" placeholder="Leave blank to keep existing"></div>
					</div>

					<button type="button" class="iserp-btn btn-primary" onclick="saveSettings()">💾 Save</button>
				</form>
			</div>
		</div>
		<script>
		function saveSettings() {
			var data = new FormData(document.getElementById('sms-settings-form'));
			fetch(window.iserpData.ajaxUrl, { method: 'POST', body: data })
				.then(r => r.json())
				.then(res => {
					if (res.success) ISERP.toast(res.data.message, 'success');
					else ISERP.toast(res.data?.message || 'Error', 'error');
				});
		}
		</script>
		<?php
	}

	/**
	 * Render payment gateway settings.
	 */
	private function render_payment(): void {
		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">💳 Payment Gateway — Razorpay</h3></div>
			<div class="iserp-card-body">
				<div class="iserp-alert alert-info">ℹ️ Razorpay integration allows parents to pay fees online via the student portal.</div>
				<form id="payment-settings-form">
					<input type="hidden" name="action" value="iserp_save_settings">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
					<div class="iserp-form-grid">
						<div class="form-group"><label class="form-label">Key ID</label><input type="text" class="form-control" name="razorpay_key" value="<?php echo esc_attr( get_option( 'iserp_razorpay_key', '' ) ); ?>"></div>
						<div class="form-group"><label class="form-label">Secret Key</label><input type="password" class="form-control" name="razorpay_secret" value="<?php echo esc_attr( get_option( 'iserp_razorpay_secret', '' ) ); ?>"></div>
					</div>
					<button type="button" class="iserp-btn btn-primary" onclick="savePayment()">💾 Save</button>
				</form>
			</div>
		</div>
		<script>
		function savePayment() {
			var data = new FormData(document.getElementById('payment-settings-form'));
			fetch(window.iserpData.ajaxUrl, { method: 'POST', body: data })
				.then(r => r.json())
				.then(res => {
					if (res.success) ISERP.toast(res.data.message, 'success');
					else ISERP.toast(res.data?.message || 'Error', 'error');
				});
		}
		</script>
		<?php
	}

	/**
	 * Render system settings.
	 */
	private function render_system(): void {
		global $wpdb;

		$db_tables = $wpdb->get_results( "SHOW TABLES LIKE '{$wpdb->prefix}erp_%'", ARRAY_N );
		$table_count = count( $db_tables );

		$plugin_version = ISERP_VERSION;
		$wp_version     = get_bloginfo( 'version' );
		$php_version    = phpversion();

		?>
		<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
			<div class="iserp-card">
				<div class="iserp-card-header"><h3 class="iserp-card-title">🛠️ System Info</h3></div>
				<div class="iserp-card-body">
					<table class="iserp-table">
						<tbody>
							<tr><td>ERP Version</td><td><strong><?php echo esc_html( $plugin_version ); ?></strong></td></tr>
							<tr><td>WordPress</td><td><strong><?php echo esc_html( $wp_version ); ?></strong></td></tr>
							<tr><td>PHP</td><td><strong><?php echo esc_html( $php_version ); ?></strong></td></tr>
							<tr><td>MySQL</td><td><strong><?php echo esc_html( $wpdb->db_version() ); ?></strong></td></tr>
							<tr><td>ERP DB Tables</td><td><strong><?php echo esc_html( $table_count ); ?></strong></td></tr>
							<tr><td>Max Upload Size</td><td><strong><?php echo esc_html( size_format( wp_max_upload_size() ) ); ?></strong></td></tr>
						</tbody>
					</table>
				</div>
			</div>

			<div class="iserp-card">
				<div class="iserp-card-header"><h3 class="iserp-card-title">🗄️ Database Tables</h3></div>
				<div class="iserp-card-body" style="max-height:300px;overflow-y:auto">
					<?php foreach ( $db_tables as $t ) : ?>
					<div style="font-size:12px;padding:4px 0;border-bottom:1px solid var(--border-color)"><code><?php echo esc_html( $t[0] ); ?></code></div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">🎨 Appearance</h3></div>
			<div class="iserp-card-body">
				<div style="display:flex;gap:12px;align-items:center">
					<span>Theme Mode:</span>
					<button class="iserp-btn btn-secondary" onclick="ISERP.toggleTheme()">🌙 Toggle Dark/Light Mode</button>
				</div>
			</div>
		</div>
		<?php
	}
}
