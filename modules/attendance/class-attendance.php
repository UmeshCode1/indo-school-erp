<?php
/**
 * Attendance module — daily marking, bulk, reports.
 *
 * @package IndoSchoolERP\Modules\Attendance
 */

namespace IndoSchoolERP\Modules\Attendance;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use IndoSchoolERP\Core\ERP_Security;
use IndoSchoolERP\Core\ERP_Helper;
use IndoSchoolERP\Core\ERP_Audit_Log;

/**
 * Class Attendance
 */
class Attendance {

	/**
	 * Render attendance page.
	 *
	 * @param string $tab Active tab.
	 */
	public function render( string $tab = '' ): void {
		ERP_Security::check_capability( 'iserp_view_attendance' );

		$tab = $tab ?: 'daily';

		?>
		<div class="iserp-page-header">
			<h1 class="iserp-page-title">✅ Attendance</h1>
			<div class="iserp-breadcrumb"><a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-dashboard' ) ); ?>">Dashboard</a> › Attendance</div>
		</div>

		<div class="iserp-tabs">
			<?php
			$tabs = [
				'daily'    => '📋 Daily',
				'bulk'     => '📑 Bulk Entry',
				'teacher'  => '🧑‍🏫 Teacher',
				'report'   => '📊 Monthly Report',
			];
			foreach ( $tabs as $t_key => $t_label ) :
				$active = $tab === $t_key ? 'active' : '';
				$url    = admin_url( 'admin.php?page=iserp-attendance&tab=' . $t_key );
				?>
			<a class="iserp-tab <?php echo esc_attr( $active ); ?>" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $t_label ); ?></a>
			<?php endforeach; ?>
		</div>

		<?php
		switch ( $tab ) {
			case 'bulk':
				$this->render_bulk();
				break;
			case 'teacher':
				$this->render_teacher_attendance();
				break;
			case 'report':
				$this->render_monthly_report();
				break;
			default:
				$this->render_daily();
		}
	}

	/**
	 * Render daily attendance form.
	 */
	private function render_daily(): void {
		global $wpdb;

		$date      = isset( $_GET['att_date'] ) ? ERP_Security::sanitize_date( $_GET['att_date'] ) : gmdate( 'Y-m-d' );
		$class_id  = isset( $_GET['class_id'] ) ? (int) $_GET['class_id'] : 0;
		$section_id = isset( $_GET['section_id'] ) ? (int) $_GET['section_id'] : 0;

		$classes  = ERP_Helper::get_classes();
		$sections = $class_id ? ERP_Helper::get_sections( $class_id ) : [];
		$students = [];

		if ( $class_id ) {
			$sec_cond = $section_id ? "AND s.section_id = {$section_id}" : '';
			$students = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT s.id, s.first_name, s.last_name, s.student_id, s.roll_number,
					        a.status AS att_status, a.remark
					 FROM {$wpdb->prefix}erp_students s
					 LEFT JOIN {$wpdb->prefix}erp_attendance a ON a.student_id = s.id AND a.date = %s
					 WHERE s.class_id = %d AND s.status = 'active' {$sec_cond}
					 ORDER BY s.roll_number ASC, s.first_name ASC",
					$date,
					$class_id
				),
				ARRAY_A
			) ?: [];
		}

		$already_marked = ! empty( $students ) && ! empty( $students[0]['att_status'] );

		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">📋 Daily Attendance</h3></div>
			<div class="iserp-card-body">
				<form method="GET">
					<input type="hidden" name="page" value="iserp-attendance">
					<input type="hidden" name="tab" value="daily">
					<div style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
						<div class="form-group">
							<label class="form-label">Date</label>
							<input type="date" class="form-control" name="att_date" value="<?php echo esc_attr( $date ); ?>" max="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>">
						</div>
						<div class="form-group">
							<label class="form-label">Class</label>
							<select class="form-control iserp-class-select" name="class_id" data-section-target="#sec-filter">
								<option value="">— Select Class —</option>
								<?php foreach ( $classes as $c ) : ?>
								<option value="<?php echo esc_attr( $c['id'] ); ?>" <?php selected( $class_id, $c['id'] ); ?>><?php echo esc_html( $c['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="form-group">
							<label class="form-label">Section</label>
							<select class="form-control" name="section_id" id="sec-filter">
								<option value="">All Sections</option>
								<?php foreach ( $sections as $sec ) : ?>
								<option value="<?php echo esc_attr( $sec['id'] ); ?>" <?php selected( $section_id, $sec['id'] ); ?>><?php echo esc_html( $sec['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<button type="submit" class="iserp-btn btn-primary">Load Students</button>
					</div>
				</form>
			</div>
		</div>

		<?php if ( $class_id && ! empty( $students ) ) : ?>
		<?php if ( $already_marked ) : ?>
		<div class="iserp-alert alert-warning">⚠️ Attendance for this date has already been marked. You can update it below.</div>
		<?php endif; ?>

		<form id="daily-att-form">
			<input type="hidden" name="action" value="iserp_save_daily_attendance">
			<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
			<input type="hidden" name="att_date" value="<?php echo esc_attr( $date ); ?>">
			<input type="hidden" name="class_id" value="<?php echo esc_attr( $class_id ); ?>">
			<input type="hidden" name="section_id" value="<?php echo esc_attr( $section_id ); ?>">

			<div class="iserp-card">
				<div class="iserp-card-header">
					<h3 class="iserp-card-title">
						<?php echo esc_html( 'Attendance — ' . ERP_Helper::format_date( $date ) ); ?>
						<span class="iserp-badge badge-info" style="margin-left:8px"><?php echo esc_html( count( $students ) ); ?> Students</span>
					</h3>
					<div class="btn-group">
						<button type="button" class="iserp-btn btn-sm btn-success" onclick="markAll('present')">✅ All Present</button>
						<button type="button" class="iserp-btn btn-sm btn-danger" onclick="markAll('absent')">❌ All Absent</button>
					</div>
				</div>

				<div class="iserp-table-wrapper">
					<table class="iserp-table">
						<thead>
							<tr>
								<th>#</th>
								<th>Student ID</th>
								<th>Name</th>
								<th>Roll No.</th>
								<th style="text-align:center">
									<label style="display:flex;align-items:center;gap:4px;justify-content:center">
										<input type="radio" name="bulk_status" value="present" onchange="markAll('present')"> Present
									</label>
								</th>
								<th style="text-align:center">
									<label style="display:flex;align-items:center;gap:4px;justify-content:center">
										<input type="radio" name="bulk_status" value="absent" onchange="markAll('absent')"> Absent
									</label>
								</th>
								<th style="text-align:center">Late</th>
								<th style="text-align:center">Excused</th>
								<th>Remark</th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ( $students as $i => $stu ) :
							$att = $stu['att_status'] ?: 'present';
							?>
						<tr id="att-row-<?php echo esc_attr( $stu['id'] ); ?>">
							<td><?php echo esc_html( $i + 1 ); ?></td>
							<td><code style="font-size:11px"><?php echo esc_html( $stu['student_id'] ); ?></code></td>
							<td style="font-weight:500"><?php echo esc_html( $stu['first_name'] . ' ' . $stu['last_name'] ); ?></td>
							<td><?php echo esc_html( $stu['roll_number'] ?: '—' ); ?></td>
							<?php foreach ( [ 'present', 'absent', 'late', 'excused' ] as $s ) : ?>
							<td style="text-align:center">
								<input
									type="radio"
									name="att[<?php echo esc_attr( $stu['id'] ); ?>][status]"
									value="<?php echo esc_attr( $s ); ?>"
									<?php checked( $att, $s ); ?>
									style="width:18px;height:18px;cursor:pointer"
									onchange="highlightRow(<?php echo esc_attr( $stu['id'] ); ?>, '<?php echo esc_attr( $s ); ?>')"
								>
							</td>
							<?php endforeach; ?>
							<td>
								<input type="text" name="att[<?php echo esc_attr( $stu['id'] ); ?>][remark]" value="<?php echo esc_attr( $stu['remark'] ?: '' ); ?>" class="form-control" style="min-width:120px" placeholder="Optional">
							</td>
						</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<div style="padding:16px 20px;border-top:1px solid var(--border-color)">
					<button type="submit" class="iserp-btn btn-primary btn-lg" id="save-att-btn">💾 Save Attendance</button>
				</div>
			</div>
		</form>

		<script>
		function markAll(status) {
			document.querySelectorAll('input[type="radio"][value="' + status + '"]').forEach(function(r) {
				if (r.name.startsWith('att[')) r.checked = true;
			});
			document.querySelectorAll('tr[id^="att-row-"]').forEach(function(row) {
				highlightRowEl(row, status);
			});
		}

		function highlightRow(id, status) {
			var row = document.getElementById('att-row-' + id);
			if (row) highlightRowEl(row, status);
		}

		function highlightRowEl(row, status) {
			row.style.background = '';
			var colors = { present: 'rgba(16,185,129,.07)', absent: 'rgba(239,68,68,.07)', late: 'rgba(245,158,11,.07)', excused: 'rgba(79,70,229,.07)' };
			row.style.background = colors[status] || '';
		}

		// AJAX submit.
		document.getElementById('daily-att-form').addEventListener('submit', function(e) {
			e.preventDefault();
			var btn = document.getElementById('save-att-btn');
			btn.disabled = true;
			btn.innerHTML = '<span class="iserp-spinner"></span> Saving…';

			var data = new FormData(this);
			fetch(window.iserpData.ajaxUrl, { method: 'POST', body: data })
				.then(r => r.json())
				.then(res => {
					btn.disabled = false;
					btn.innerHTML = '💾 Save Attendance';
					if (res.success) {
						ISERP.toast(res.data.message || 'Saved!', 'success');
					} else {
						ISERP.toast(res.data?.message || 'Error.', 'error');
					}
				});
		});

		// Highlight pre-marked rows on load.
		document.querySelectorAll('input[type="radio"]:checked').forEach(function(r) {
			if (r.name.startsWith('att[')) {
				var m = r.name.match(/att\[(\d+)\]/);
				if (m) highlightRow(parseInt(m[1]), r.value);
			}
		});
		</script>
		<?php elseif ( $class_id ) : ?>
		<div class="iserp-card">
			<div class="iserp-empty-state">
				<div class="empty-icon">👤</div>
				<h3>No Students Found</h3>
				<p>No active students in the selected class/section.</p>
			</div>
		</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render bulk attendance upload form.
	 */
	private function render_bulk(): void {
		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">📑 Bulk Attendance Upload</h3></div>
			<div class="iserp-card-body">
				<div class="iserp-alert alert-info">
					ℹ️ Download the CSV template, fill attendance (P/A/L/E for Present/Absent/Late/Excused), then upload.
				</div>
				<div class="btn-group" style="margin-bottom:20px">
					<a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=iserp_attendance_csv_template&nonce=' . wp_create_nonce( 'iserp_ajax' ) ) ); ?>" class="iserp-btn btn-secondary">⬇️ Download Template</a>
				</div>
				<form class="iserp-ajax-form" data-action="iserp_bulk_attendance_upload" enctype="multipart/form-data">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
					<div class="iserp-form-grid">
						<div class="form-group">
							<label class="form-label">Attendance Date <span class="required">*</span></label>
							<input type="date" class="form-control" name="att_date" value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>" required>
						</div>
						<div class="form-group">
							<label class="form-label">CSV File <span class="required">*</span></label>
							<input type="file" class="form-control" name="csv_file" accept=".csv" required>
						</div>
					</div>
					<div class="form-actions">
						<button type="submit" class="iserp-btn btn-primary">⬆️ Upload & Save</button>
					</div>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Render teacher attendance tab.
	 */
	private function render_teacher_attendance(): void {
		global $wpdb;

		$date     = isset( $_GET['att_date'] ) ? ERP_Security::sanitize_date( $_GET['att_date'] ) : gmdate( 'Y-m-d' );
		$teachers = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT t.*, ta.status AS att_status, ta.remark
				 FROM {$wpdb->prefix}erp_teachers t
				 LEFT JOIN {$wpdb->prefix}erp_teacher_attendance ta ON ta.teacher_id = t.id AND ta.date = %s
				 WHERE t.status = 'active'
				 ORDER BY t.first_name ASC",
				$date
			),
			ARRAY_A
		) ?: [];

		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">🧑‍🏫 Teacher Attendance — <?php echo esc_html( ERP_Helper::format_date( $date ) ); ?></h3></div>
			<div class="iserp-card-body">
				<form method="GET" style="margin-bottom:16px">
					<input type="hidden" name="page" value="iserp-attendance">
					<input type="hidden" name="tab" value="teacher">
					<div style="display:flex;gap:12px;align-items:flex-end">
						<div class="form-group">
							<label class="form-label">Date</label>
							<input type="date" class="form-control" name="att_date" value="<?php echo esc_attr( $date ); ?>" max="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>">
						</div>
						<button type="submit" class="iserp-btn btn-primary">Load</button>
					</div>
				</form>

				<?php if ( ! empty( $teachers ) ) : ?>
				<form id="teacher-att-form">
					<input type="hidden" name="action" value="iserp_save_teacher_attendance">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
					<input type="hidden" name="att_date" value="<?php echo esc_attr( $date ); ?>">

					<table class="iserp-table">
						<thead><tr><th>#</th><th>Teacher ID</th><th>Name</th><th>Present</th><th>Absent</th><th>Late</th><th>On Leave</th><th>Remark</th></tr></thead>
						<tbody>
						<?php foreach ( $teachers as $i => $t ) :
							$att = $t['att_status'] ?: 'present';
							?>
						<tr>
							<td><?php echo esc_html( $i + 1 ); ?></td>
							<td><code><?php echo esc_html( $t['teacher_id'] ); ?></code></td>
							<td style="font-weight:500"><?php echo esc_html( $t['first_name'] . ' ' . $t['last_name'] ); ?></td>
							<?php foreach ( [ 'present', 'absent', 'late', 'on_leave' ] as $s ) : ?>
							<td style="text-align:center">
								<input type="radio" name="att[<?php echo esc_attr( $t['id'] ); ?>]" value="<?php echo esc_attr( $s ); ?>" <?php checked( $att, $s ); ?> style="width:18px;height:18px">
							</td>
							<?php endforeach; ?>
							<td><input type="text" name="remark[<?php echo esc_attr( $t['id'] ); ?>]" class="form-control" style="min-width:100px" value="<?php echo esc_attr( $t['remark'] ?: '' ); ?>"></td>
						</tr>
						<?php endforeach; ?>
						</tbody>
					</table>

					<div style="margin-top:16px">
						<button type="button" class="iserp-btn btn-primary" onclick="submitTeacherAtt()">💾 Save</button>
					</div>
				</form>

				<script>
				function submitTeacherAtt() {
					var data = new FormData(document.getElementById('teacher-att-form'));
					fetch(window.iserpData.ajaxUrl, { method: 'POST', body: data })
						.then(r => r.json())
						.then(res => {
							if (res.success) ISERP.toast('Saved!', 'success');
							else ISERP.toast(res.data?.message || 'Error', 'error');
						});
				}
				</script>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render monthly report.
	 */
	private function render_monthly_report(): void {
		global $wpdb;

		$month    = isset( $_GET['month'] ) ? ERP_Security::sanitize_text( $_GET['month'] ) : gmdate( 'Y-m' );
		$class_id = isset( $_GET['class_id'] ) ? (int) $_GET['class_id'] : 0;
		$classes  = ERP_Helper::get_classes();

		$start = $month . '-01';
		$end   = gmdate( 'Y-m-t', strtotime( $start ) );

		$report = [];
		if ( $class_id ) {
			$report = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT s.id, s.first_name, s.last_name, s.student_id, s.roll_number,
					        COUNT(a.id) AS total_days,
					        SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) AS present_days,
					        SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) AS absent_days,
					        SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) AS late_days
					 FROM {$wpdb->prefix}erp_students s
					 LEFT JOIN {$wpdb->prefix}erp_attendance a ON a.student_id = s.id AND a.date BETWEEN %s AND %s
					 WHERE s.class_id = %d AND s.status = 'active'
					 GROUP BY s.id ORDER BY s.roll_number ASC",
					$start,
					$end,
					$class_id
				),
				ARRAY_A
			) ?: [];
		}

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">📊 Monthly Attendance Report</h3>
				<?php if ( ! empty( $report ) ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=iserp_export_attendance&month=' . $month . '&class_id=' . $class_id . '&nonce=' . wp_create_nonce( 'iserp_ajax' ) ) ); ?>" class="iserp-btn btn-sm btn-secondary">⬇️ Export CSV</a>
				<?php endif; ?>
			</div>
			<div class="iserp-card-body">
				<form method="GET">
					<input type="hidden" name="page" value="iserp-attendance">
					<input type="hidden" name="tab" value="report">
					<div style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
						<div class="form-group">
							<label class="form-label">Month</label>
							<input type="month" class="form-control" name="month" value="<?php echo esc_attr( $month ); ?>">
						</div>
						<div class="form-group">
							<label class="form-label">Class</label>
							<select class="form-control" name="class_id">
								<option value="">— Select —</option>
								<?php foreach ( $classes as $c ) : ?>
								<option value="<?php echo esc_attr( $c['id'] ); ?>" <?php selected( $class_id, $c['id'] ); ?>><?php echo esc_html( $c['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<button type="submit" class="iserp-btn btn-primary">Generate Report</button>
					</div>
				</form>
			</div>
		</div>

		<?php if ( ! empty( $report ) ) : ?>
		<div class="iserp-card">
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead>
						<tr>
							<th>#</th><th>Student ID</th><th>Name</th><th>Roll No.</th>
							<th>Total Days</th><th>Present</th><th>Absent</th><th>Late</th>
							<th>%</th><th>Status</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $report as $i => $row ) :
						$pct = $row['total_days'] > 0 ? round( ( $row['present_days'] / $row['total_days'] ) * 100 ) : 0;
						$badge = $pct >= 75 ? 'badge-success' : ( $pct >= 50 ? 'badge-warning' : 'badge-danger' );
						?>
					<tr>
						<td><?php echo esc_html( $i + 1 ); ?></td>
						<td><code><?php echo esc_html( $row['student_id'] ); ?></code></td>
						<td><?php echo esc_html( $row['first_name'] . ' ' . $row['last_name'] ); ?></td>
						<td><?php echo esc_html( $row['roll_number'] ?: '—' ); ?></td>
						<td><?php echo esc_html( $row['total_days'] ); ?></td>
						<td style="color:var(--iserp-success);font-weight:600"><?php echo esc_html( $row['present_days'] ); ?></td>
						<td style="color:var(--iserp-danger);font-weight:600"><?php echo esc_html( $row['absent_days'] ); ?></td>
						<td style="color:var(--iserp-warning)"><?php echo esc_html( $row['late_days'] ); ?></td>
						<td style="font-weight:700"><?php echo esc_html( $pct . '%' ); ?></td>
						<td><span class="iserp-badge <?php echo esc_attr( $badge ); ?>"><?php echo $pct >= 75 ? 'Good' : ( $pct >= 50 ? 'Average' : 'Low' ); ?></span></td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * Save daily attendance records (called by AJAX handler).
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	public static function save_daily( array $data ): array {
		global $wpdb;

		$date      = ERP_Security::sanitize_date( $data['att_date'] ?? '' );
		$class_id  = ERP_Security::sanitize_int( $data['class_id'] ?? 0 );
		$att_data  = $data['att'] ?? [];

		if ( ! $date ) {
			return [ 'success' => false, 'message' => 'Invalid date.' ];
		}

		$count = 0;
		foreach ( $att_data as $student_id => $info ) {
			$student_id = (int) $student_id;
			$status     = in_array( $info['status'] ?? '', [ 'present', 'absent', 'late', 'excused' ], true )
				? $info['status'] : 'present';
			$remark     = ERP_Security::sanitize_text( $info['remark'] ?? '' );

			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$wpdb->prefix}erp_attendance (student_id, class_id, date, status, remark, marked_by)
					 VALUES (%d, %d, %s, %s, %s, %d)
					 ON DUPLICATE KEY UPDATE status = VALUES(status), remark = VALUES(remark), marked_by = VALUES(marked_by)",
					$student_id,
					$class_id,
					$date,
					$status,
					$remark,
					get_current_user_id()
				)
			);
			$count++;
		}

		ERP_Audit_Log::log( 'attendance_marked', 'class', $class_id, "Marked attendance for {$count} students on {$date}" );

		return [ 'success' => true, 'message' => "Attendance saved for {$count} students." ];
	}

	/**
	 * Save teacher attendance.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	public static function save_teacher_attendance( array $data ): array {
		global $wpdb;

		$date    = ERP_Security::sanitize_date( $data['att_date'] ?? '' );
		$att     = $data['att'] ?? [];
		$remarks = $data['remark'] ?? [];

		foreach ( $att as $teacher_id => $status ) {
			$teacher_id = (int) $teacher_id;
			$status     = in_array( $status, [ 'present', 'absent', 'late', 'on_leave' ], true ) ? $status : 'present';
			$remark     = ERP_Security::sanitize_text( $remarks[ $teacher_id ] ?? '' );

			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$wpdb->prefix}erp_teacher_attendance (teacher_id, date, status, remark, marked_by)
					 VALUES (%d, %s, %s, %s, %d)
					 ON DUPLICATE KEY UPDATE status = VALUES(status), remark = VALUES(remark)",
					$teacher_id,
					$date,
					$status,
					$remark,
					get_current_user_id()
				)
			);
		}

		return [ 'success' => true, 'message' => 'Teacher attendance saved.' ];
	}
}
