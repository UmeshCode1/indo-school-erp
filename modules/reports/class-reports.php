<?php
/**
 * Reports module — student, fee, attendance, payroll reports.
 *
 * @package IndoSchoolERP\Modules\Reports
 */

namespace IndoSchoolERP\Modules\Reports;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use IndoSchoolERP\Core\ERP_Security;
use IndoSchoolERP\Core\ERP_Helper;

/**
 * Class Reports
 */
class Reports {

	/**
	 * Render reports page.
	 *
	 * @param string $tab Active tab.
	 */
	public function render( string $tab = '' ): void {
		ERP_Security::check_capability( 'iserp_view_reports' );

		$tab = $tab ?: 'overview';

		?>
		<div class="iserp-page-header">
			<h1 class="iserp-page-title">📊 Reports</h1>
		</div>

		<div class="iserp-tabs">
			<?php
			$tabs = [
				'overview'   => '📊 Overview',
				'students'   => '👤 Student Report',
				'fees'       => '💰 Fee Report',
				'attendance' => '✅ Attendance Report',
				'payroll'    => '💼 Payroll Report',
				'audit'      => '🕓 Audit Log',
			];
			foreach ( $tabs as $key => $label ) :
				$url = admin_url( 'admin.php?page=iserp-reports&tab=' . $key );
				?>
			<a class="iserp-tab <?php echo $tab === $key ? 'active' : ''; ?>" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</div>

		<?php
		switch ( $tab ) {
			case 'students':   $this->render_students_report(); break;
			case 'fees':       $this->render_fees_report(); break;
			case 'attendance': $this->render_attendance_report(); break;
			case 'payroll':    $this->render_payroll_report(); break;
			case 'audit':      $this->render_audit_log(); break;
			default:           $this->render_overview();
		}
	}

	/** Render overview stats. */
	private function render_overview(): void {
		global $wpdb;

		$session_id = ERP_Helper::get_current_session_id();

		$total_students = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_students WHERE status='active'" );
		$total_teachers = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_teachers WHERE status='active'" );

		$fee_this_month = (float) $wpdb->get_var( "SELECT COALESCE(SUM(amount_paid),0) FROM {$wpdb->prefix}erp_fee_collections WHERE MONTH(payment_date)=MONTH(NOW()) AND YEAR(payment_date)=YEAR(NOW()) AND status='paid'" );
		$fee_this_year  = (float) $wpdb->get_var( "SELECT COALESCE(SUM(amount_paid),0) FROM {$wpdb->prefix}erp_fee_collections WHERE YEAR(payment_date)=YEAR(NOW()) AND status='paid'" );

		$att_today = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_attendance WHERE date=%s AND status='present'", gmdate( 'Y-m-d' ) ) );
		$att_pct   = $total_students > 0 ? round( ( $att_today / $total_students ) * 100 ) : 0;

		$books_issued   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_library_issues WHERE status='issued'" );
		$books_overdue  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_library_issues WHERE status='issued' AND due_date < CURDATE()" );

		?>
		<div class="iserp-stats-grid">
			<div class="iserp-stat-card stat-blue">
				<div class="stat-icon">👤</div>
				<div class="stat-info"><div class="stat-value"><?php echo esc_html( $total_students ); ?></div><div class="stat-label">Active Students</div></div>
			</div>
			<div class="iserp-stat-card stat-green">
				<div class="stat-icon">🧑‍🏫</div>
				<div class="stat-info"><div class="stat-value"><?php echo esc_html( $total_teachers ); ?></div><div class="stat-label">Active Teachers</div></div>
			</div>
			<div class="iserp-stat-card stat-purple">
				<div class="stat-icon">💰</div>
				<div class="stat-info"><div class="stat-value"><?php echo esc_html( ERP_Helper::format_currency( $fee_this_month ) ); ?></div><div class="stat-label">Fee (This Month)</div></div>
			</div>
			<div class="iserp-stat-card stat-orange">
				<div class="stat-icon">📅</div>
				<div class="stat-info"><div class="stat-value"><?php echo esc_html( ERP_Helper::format_currency( $fee_this_year ) ); ?></div><div class="stat-label">Fee (This Year)</div></div>
			</div>
			<div class="iserp-stat-card stat-teal">
				<div class="stat-icon">✅</div>
				<div class="stat-info"><div class="stat-value"><?php echo esc_html( $att_pct . '%' ); ?></div><div class="stat-label">Today's Attendance</div></div>
			</div>
			<div class="iserp-stat-card stat-sky">
				<div class="stat-icon">📖</div>
				<div class="stat-info"><div class="stat-value"><?php echo esc_html( $books_issued ); ?></div><div class="stat-label">Books Issued <span style="font-size:11px;color:var(--iserp-danger)">(<?php echo esc_html( $books_overdue ); ?> overdue)</span></div></div>
			</div>
		</div>

		<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
			<div class="iserp-card">
				<div class="iserp-card-header"><h3 class="iserp-card-title">📊 Fee Collection (Month-wise)</h3></div>
				<div class="iserp-card-body">
					<div class="chart-container">
						<canvas id="repFeeChart"></canvas>
					</div>
				</div>
			</div>
			<div class="iserp-card">
				<div class="iserp-card-header"><h3 class="iserp-card-title">👤 Student Gender Distribution</h3></div>
				<div class="iserp-card-body">
					<div class="chart-container">
						<canvas id="repGenderChart"></canvas>
					</div>
				</div>
			</div>
		</div>
		<?php

		// Gather data.
		$fee_labels = $fee_values = [];
		for ( $i = 5; $i >= 0; $i-- ) {
			$month  = gmdate( 'Y-m', strtotime( "-{$i} months" ) );
			$start  = $month . '-01';
			$end    = gmdate( 'Y-m-t', strtotime( $start ) );
			$amount = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount_paid),0) FROM {$wpdb->prefix}erp_fee_collections WHERE payment_date BETWEEN %s AND %s AND status='paid'", $start, $end ) );
			$fee_labels[] = gmdate( 'M', strtotime( $start ) );
			$fee_values[] = $amount;
		}

		$males   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_students WHERE gender='male' AND status='active'" );
		$females = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_students WHERE gender='female' AND status='active'" );
		$others  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_students WHERE gender='other' AND status='active'" );

		?>
		<script>
		(function() {
			new Chart(document.getElementById('repFeeChart'), {
				type: 'line',
				data: {
					labels: <?php echo wp_json_encode( $fee_labels ); ?>,
					datasets: [{ label: 'Fee (₹)', data: <?php echo wp_json_encode( $fee_values ); ?>, borderColor: '#4f46e5', backgroundColor: 'rgba(79,70,229,.1)', tension: 0.4, fill: true }]
				},
				options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
			});

			new Chart(document.getElementById('repGenderChart'), {
				type: 'doughnut',
				data: {
					labels: ['Male', 'Female', 'Other'],
					datasets: [{ data: [<?php echo esc_js( $males ); ?>, <?php echo esc_js( $females ); ?>, <?php echo esc_js( $others ); ?>], backgroundColor: ['#4f46e5', '#ec4899', '#10b981'] }]
				},
				options: { responsive: true, maintainAspectRatio: false }
			});
		}());
		</script>
		<?php
	}

	/** Render student report. */
	private function render_students_report(): void {
		global $wpdb;

		$classes  = ERP_Helper::get_classes();
		$class_id = isset( $_GET['class_id'] ) ? (int) $_GET['class_id'] : 0;

		$where = [ "s.status = 'active'" ];
		if ( $class_id ) $where[] = "s.class_id = {$class_id}";

		$students = $wpdb->get_results(
			"SELECT s.*, c.name AS class_name
			 FROM {$wpdb->prefix}erp_students s
			 LEFT JOIN {$wpdb->prefix}erp_classes c ON s.class_id = c.id
			 WHERE " . implode( ' AND ', $where ) . " ORDER BY c.numeric_id ASC, s.first_name ASC",
			ARRAY_A
		) ?: [];

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">👤 Student Report</h3>
				<a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=iserp_export_students&status=active&class_id=' . $class_id . '&nonce=' . wp_create_nonce( 'iserp_ajax' ) ) ); ?>" class="iserp-btn btn-sm btn-secondary">⬇️ Export CSV</a>
			</div>
			<div class="iserp-card-body" style="padding:12px 20px">
				<form method="GET" style="display:flex;gap:10px;align-items:flex-end;margin-bottom:12px">
					<input type="hidden" name="page" value="iserp-reports">
					<input type="hidden" name="tab" value="students">
					<div class="form-group">
						<label class="form-label">Class</label>
						<select class="form-control" name="class_id">
							<option value="">All Classes</option>
							<?php foreach ( $classes as $c ) : ?>
							<option value="<?php echo esc_attr( $c['id'] ); ?>" <?php selected( $class_id, $c['id'] ); ?>><?php echo esc_html( $c['name'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<button type="submit" class="iserp-btn btn-primary">Generate</button>
				</form>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>#</th><th>Student ID</th><th>Name</th><th>Class</th><th>Father</th><th>Mobile</th><th>DOB</th><th>Gender</th></tr></thead>
					<tbody>
					<?php foreach ( $students as $i => $s ) : ?>
					<tr>
						<td><?php echo esc_html( $i + 1 ); ?></td>
						<td><code><?php echo esc_html( $s['student_id'] ); ?></code></td>
						<td style="font-weight:500"><?php echo esc_html( $s['first_name'] . ' ' . $s['last_name'] ); ?></td>
						<td><?php echo esc_html( $s['class_name'] ?? '—' ); ?></td>
						<td><?php echo esc_html( $s['father_name'] ?: '—' ); ?></td>
						<td><?php echo esc_html( $s['mobile'] ?: '—' ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_date( $s['dob'] ) ); ?></td>
						<td><?php echo esc_html( ucfirst( $s['gender'] ) ); ?></td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	/** Render fee report. */
	private function render_fees_report(): void {
		global $wpdb;

		$month      = isset( $_GET['month'] ) ? sanitize_text_field( $_GET['month'] ) : gmdate( 'Y-m' );
		$class_id   = isset( $_GET['class_id'] ) ? (int) $_GET['class_id'] : 0;
		$classes    = ERP_Helper::get_classes();
		$start      = $month . '-01';
		$end        = gmdate( 'Y-m-t', strtotime( $start ) );

		$where = [ "fc.payment_date BETWEEN '{$start}' AND '{$end}'" ];
		if ( $class_id ) $where[] = "s.class_id = {$class_id}";

		$records = $wpdb->get_results(
			"SELECT fc.*, s.first_name, s.last_name, s.student_id AS student_no, c.name AS class_name
			 FROM {$wpdb->prefix}erp_fee_collections fc
			 LEFT JOIN {$wpdb->prefix}erp_students s ON fc.student_id = s.id
			 LEFT JOIN {$wpdb->prefix}erp_classes c ON s.class_id = c.id
			 WHERE " . implode( ' AND ', $where ) . " ORDER BY fc.payment_date DESC",
			ARRAY_A
		) ?: [];

		$total_collected = array_sum( array_column( $records, 'amount_paid' ) );

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">💰 Fee Report <span class="iserp-badge badge-success" style="margin-left:8px"><?php echo esc_html( ERP_Helper::format_currency( $total_collected ) ); ?> collected</span></h3>
				<a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=iserp_export_fees&nonce=' . wp_create_nonce( 'iserp_ajax' ) ) ); ?>" class="iserp-btn btn-sm btn-secondary">⬇️ Export</a>
			</div>
			<div class="iserp-card-body" style="padding:12px 20px">
				<form method="GET" style="display:flex;gap:10px;align-items:flex-end;margin-bottom:12px">
					<input type="hidden" name="page" value="iserp-reports">
					<input type="hidden" name="tab" value="fees">
					<div class="form-group"><label class="form-label">Month</label><input type="month" class="form-control" name="month" value="<?php echo esc_attr( $month ); ?>"></div>
					<div class="form-group">
						<label class="form-label">Class</label>
						<select class="form-control" name="class_id">
							<option value="">All Classes</option>
							<?php foreach ( $classes as $c ) : ?>
							<option value="<?php echo esc_attr( $c['id'] ); ?>" <?php selected( $class_id, $c['id'] ); ?>><?php echo esc_html( $c['name'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<button type="submit" class="iserp-btn btn-primary">Generate</button>
				</form>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Receipt</th><th>Student</th><th>Class</th><th>Date</th><th>Amount</th><th>Method</th></tr></thead>
					<tbody>
					<?php foreach ( $records as $r ) : ?>
					<tr>
						<td><code><?php echo esc_html( $r['receipt_number'] ); ?></code></td>
						<td><?php echo esc_html( $r['first_name'] . ' ' . $r['last_name'] ); ?><div style="font-size:11px;color:var(--text-muted)"><?php echo esc_html( $r['student_no'] ); ?></div></td>
						<td><?php echo esc_html( $r['class_name'] ?? '—' ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_date( $r['payment_date'] ) ); ?></td>
						<td style="font-weight:700;color:var(--iserp-success)"><?php echo esc_html( ERP_Helper::format_currency( (float) $r['amount_paid'] ) ); ?></td>
						<td><?php echo esc_html( ucwords( str_replace( '_', ' ', $r['payment_method'] ) ) ); ?></td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	/** Render attendance report. */
	private function render_attendance_report(): void {
		$month    = isset( $_GET['month'] ) ? sanitize_text_field( $_GET['month'] ) : gmdate( 'Y-m' );
		$class_id = isset( $_GET['class_id'] ) ? (int) $_GET['class_id'] : 0;
		$classes  = ERP_Helper::get_classes();
		$start    = $month . '-01';
		$end      = gmdate( 'Y-m-t', strtotime( $start ) );

		global $wpdb;

		$report = [];
		if ( $class_id ) {
			$report = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT s.student_id, s.first_name, s.last_name, s.roll_number,
					        COUNT(a.id) AS total_days,
					        SUM(CASE WHEN a.status='present' THEN 1 ELSE 0 END) AS present,
					        SUM(CASE WHEN a.status='absent' THEN 1 ELSE 0 END) AS absent
					 FROM {$wpdb->prefix}erp_students s
					 LEFT JOIN {$wpdb->prefix}erp_attendance a ON a.student_id = s.id AND a.date BETWEEN %s AND %s
					 WHERE s.class_id=%d AND s.status='active'
					 GROUP BY s.id ORDER BY s.roll_number",
					$start,
					$end,
					$class_id
				),
				ARRAY_A
			) ?: [];
		}

		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">✅ Attendance Report</h3></div>
			<div class="iserp-card-body" style="padding:12px 20px">
				<form method="GET" style="display:flex;gap:10px;align-items:flex-end;margin-bottom:12px">
					<input type="hidden" name="page" value="iserp-reports">
					<input type="hidden" name="tab" value="attendance">
					<div class="form-group"><label class="form-label">Month</label><input type="month" class="form-control" name="month" value="<?php echo esc_attr( $month ); ?>"></div>
					<div class="form-group">
						<label class="form-label">Class</label>
						<select class="form-control" name="class_id" required>
							<option value="">— Select Class —</option>
							<?php foreach ( $classes as $c ) : ?>
							<option value="<?php echo esc_attr( $c['id'] ); ?>" <?php selected( $class_id, $c['id'] ); ?>><?php echo esc_html( $c['name'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<button type="submit" class="iserp-btn btn-primary">Generate</button>
				</form>
			</div>
			<?php if ( ! empty( $report ) ) : ?>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>#</th><th>Student ID</th><th>Name</th><th>Roll</th><th>Working Days</th><th>Present</th><th>Absent</th><th>%</th><th>Status</th></tr></thead>
					<tbody>
					<?php foreach ( $report as $i => $r ) :
						$pct   = $r['total_days'] > 0 ? round( ( $r['present'] / $r['total_days'] ) * 100 ) : 0;
						$badge = $pct >= 75 ? 'badge-success' : ( $pct >= 50 ? 'badge-warning' : 'badge-danger' );
						?>
					<tr>
						<td><?php echo esc_html( $i + 1 ); ?></td>
						<td><code><?php echo esc_html( $r['student_id'] ); ?></code></td>
						<td><?php echo esc_html( $r['first_name'] . ' ' . $r['last_name'] ); ?></td>
						<td><?php echo esc_html( $r['roll_number'] ?: '—' ); ?></td>
						<td><?php echo esc_html( $r['total_days'] ); ?></td>
						<td style="color:var(--iserp-success);font-weight:600"><?php echo esc_html( $r['present'] ); ?></td>
						<td style="color:var(--iserp-danger);font-weight:600"><?php echo esc_html( $r['absent'] ); ?></td>
						<td style="font-weight:700"><?php echo esc_html( $pct . '%' ); ?></td>
						<td><span class="iserp-badge <?php echo esc_attr( $badge ); ?>"><?php echo $pct >= 75 ? 'Good' : ( $pct >= 50 ? 'Average' : 'Low' ); ?></span></td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/** Render payroll report. */
	private function render_payroll_report(): void {
		ERP_Security::check_capability( 'iserp_manage_payroll' );

		global $wpdb;

		$month    = isset( $_GET['month'] ) ? sanitize_text_field( $_GET['month'] ) : gmdate( 'Y-m' );
		$teachers = $wpdb->get_results( "SELECT t.*, p.id AS payroll_id, p.basic_salary, p.allowances, p.deductions, p.net_salary, p.status AS payroll_status FROM {$wpdb->prefix}erp_teachers t LEFT JOIN {$wpdb->prefix}erp_payroll p ON p.teacher_id=t.id AND p.month='{$month}' WHERE t.status='active' ORDER BY t.first_name", ARRAY_A ) ?: [];

		$total_salaries = array_sum( array_column( $teachers, 'salary' ) );

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">💼 Payroll — <?php echo esc_html( gmdate( 'F Y', strtotime( $month . '-01' ) ) ); ?></h3>
			</div>
			<div class="iserp-card-body" style="padding:12px 20px">
				<form method="GET" style="display:flex;gap:10px;align-items:flex-end;margin-bottom:12px">
					<input type="hidden" name="page" value="iserp-reports">
					<input type="hidden" name="tab" value="payroll">
					<div class="form-group"><label class="form-label">Month</label><input type="month" class="form-control" name="month" value="<?php echo esc_attr( $month ); ?>"></div>
					<button type="submit" class="iserp-btn btn-primary">Load</button>
				</form>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>#</th><th>Teacher</th><th>Designation</th><th>Basic</th><th>Allowances</th><th>Deductions</th><th>Net Pay</th><th>Status</th><th>Action</th></tr></thead>
					<tbody>
					<?php foreach ( $teachers as $i => $t ) :
						$basic       = $t['basic_salary'] ?? $t['salary'];
						$allowances  = $t['allowances'] ?? 0;
						$deductions  = $t['deductions'] ?? 0;
						$net         = $t['net_salary'] ?? ( (float) $basic + (float) $allowances - (float) $deductions );
						$is_paid     = 'paid' === ( $t['payroll_status'] ?? '' );
						?>
					<tr>
						<td><?php echo esc_html( $i + 1 ); ?></td>
						<td style="font-weight:600"><?php echo esc_html( $t['first_name'] . ' ' . $t['last_name'] ); ?><div style="font-size:11px;color:var(--text-muted)"><?php echo esc_html( $t['teacher_id'] ); ?></div></td>
						<td><?php echo esc_html( $t['designation'] ?: '—' ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_currency( (float) $basic ) ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_currency( (float) $allowances ) ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_currency( (float) $deductions ) ); ?></td>
						<td style="font-weight:700"><?php echo esc_html( ERP_Helper::format_currency( $net ) ); ?></td>
						<td><span class="iserp-badge <?php echo $is_paid ? 'badge-success' : 'badge-warning'; ?>"><?php echo $is_paid ? 'Paid' : 'Pending'; ?></span></td>
						<td>
							<div class="btn-group">
								<?php if ( ! $is_paid ) : ?>
								<button class="iserp-btn btn-sm btn-primary" onclick="markPaid(<?php echo esc_attr( $t['id'] ); ?>, '<?php echo esc_js( $month ); ?>', <?php echo esc_attr( $t['salary'] ); ?>)">Mark Paid</button>
								<?php endif; ?>
								<a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=iserp_generate_payslip&id=' . $t['id'] . '&month=' . $month . '&nonce=' . wp_create_nonce( 'iserp_ajax' ) ) ); ?>" target="_blank" class="iserp-btn btn-sm btn-secondary">🖨️ Payslip</a>
							</div>
						</td>
					</tr>
					<?php endforeach; ?>
					</tbody>
					<tfoot>
						<tr style="font-weight:700;background:var(--iserp-primary-light)">
							<td colspan="6" style="text-align:right;padding:8px 12px">Total Salaries:</td>
							<td style="padding:8px 12px"><?php echo esc_html( ERP_Helper::format_currency( $total_salaries ) ); ?></td>
							<td colspan="2"></td>
						</tr>
					</tfoot>
				</table>
			</div>
		</div>
		<script>
		function markPaid(teacherId, month, salary) {
			var data = new FormData();
			data.append('action', 'iserp_save_salary');
			data.append('nonce', window.iserpData.nonce);
			data.append('teacher_id', teacherId);
			data.append('month', month);
			data.append('basic_salary', salary);
			data.append('net_salary', salary);
			data.append('status', 'paid');
			data.append('payment_date', new Date().toISOString().split('T')[0]);
			data.append('payment_method', 'bank_transfer');

			fetch(window.iserpData.ajaxUrl, { method: 'POST', body: data })
				.then(r => r.json())
				.then(res => {
					if (res.success) { ISERP.toast(res.data.message, 'success'); setTimeout(() => location.reload(), 600); }
					else ISERP.toast(res.data?.message || 'Error', 'error');
				});
		}
		</script>
		<?php
	}

	/** Render audit log. */
	private function render_audit_log(): void {
		global $wpdb;

		$logs = $wpdb->get_results(
			"SELECT al.*, u.display_name AS user_name
			 FROM {$wpdb->prefix}erp_audit_logs al
			 LEFT JOIN {$wpdb->prefix}users u ON al.user_id = u.ID
			 ORDER BY al.created_at DESC LIMIT 200",
			ARRAY_A
		) ?: [];

		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">🕓 Audit Log</h3></div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>#</th><th>Action</th><th>Description</th><th>User</th><th>IP</th><th>Date/Time</th></tr></thead>
					<tbody>
					<?php foreach ( $logs as $i => $log ) : ?>
					<tr>
						<td><?php echo esc_html( $i + 1 ); ?></td>
						<td><span class="iserp-badge badge-info"><?php echo esc_html( $log['action'] ); ?></span></td>
						<td><?php echo esc_html( $log['description'] ); ?></td>
						<td><?php echo esc_html( $log['user_name'] ?: 'System' ); ?></td>
						<td><code><?php echo esc_html( $log['ip_address'] ?: '—' ); ?></code></td>
						<td><?php echo esc_html( ERP_Helper::format_date( substr( $log['created_at'], 0, 10 ) ) . ' ' . substr( $log['created_at'], 11, 5 ) ); ?></td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}
}
