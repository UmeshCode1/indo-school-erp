<?php
/**
 * Dashboard module — stats, charts, recent activities.
 *
 * @package IndoSchoolERP\Modules\Dashboard
 */

namespace IndoSchoolERP\Modules\Dashboard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use IndoSchoolERP\Core\ERP_Helper;

/**
 * Class Dashboard
 */
class Dashboard {

	/**
	 * Render the dashboard page.
	 */
	public function render(): void {
		$stats      = $this->get_stats();
		$birthdays  = $this->get_upcoming_birthdays();
		$activities = $this->get_recent_activities();
		$fee_graph  = $this->get_fee_chart_data();
		$att_graph  = $this->get_attendance_chart_data();

		?>
		<div class="iserp-page-header">
			<div>
				<h1 class="iserp-page-title">⊞ Dashboard</h1>
				<div class="iserp-breadcrumb">Welcome back, <?php echo esc_html( wp_get_current_user()->display_name ); ?> 👋 — <?php echo esc_html( ERP_Helper::get_setting( 'school_name' ) ); ?></div>
			</div>
			<div class="btn-group">
				<span class="iserp-badge badge-success"><?php echo esc_html( ERP_Helper::get_setting( 'academic_year' ) ); ?> Session</span>
				<span class="iserp-badge badge-info"><?php echo esc_html( gmdate( 'l, d M Y' ) ); ?></span>
			</div>
		</div>

		<!-- Stat Cards -->
		<div class="iserp-stats-grid">
			<div class="iserp-stat-card stat-blue">
				<div class="stat-icon">👤</div>
				<div class="stat-info">
					<div class="stat-value"><?php echo esc_html( $stats['total_students'] ); ?></div>
					<div class="stat-label">Total Students</div>
					<div class="stat-change up">↑ <?php echo esc_html( $stats['new_this_month'] ); ?> this month</div>
				</div>
			</div>

			<div class="iserp-stat-card stat-green">
				<div class="stat-icon">🧑‍🏫</div>
				<div class="stat-info">
					<div class="stat-value"><?php echo esc_html( $stats['total_teachers'] ); ?></div>
					<div class="stat-label">Total Teachers</div>
				</div>
			</div>

			<div class="iserp-stat-card stat-purple">
				<div class="stat-icon">🏫</div>
				<div class="stat-info">
					<div class="stat-value"><?php echo esc_html( $stats['total_classes'] ); ?></div>
					<div class="stat-label">Classes</div>
				</div>
			</div>

			<div class="iserp-stat-card stat-orange">
				<div class="stat-icon">✅</div>
				<div class="stat-info">
					<div class="stat-value"><?php echo esc_html( $stats['today_attendance'] . '%' ); ?></div>
					<div class="stat-label">Today's Attendance</div>
				</div>
			</div>

			<div class="iserp-stat-card stat-red">
				<div class="stat-icon">💸</div>
				<div class="stat-info">
					<div class="stat-value"><?php echo esc_html( ERP_Helper::format_currency( $stats['pending_fees'] ) ); ?></div>
					<div class="stat-label">Pending Fees</div>
				</div>
			</div>

			<div class="iserp-stat-card stat-teal">
				<div class="stat-icon">💰</div>
				<div class="stat-info">
					<div class="stat-value"><?php echo esc_html( ERP_Helper::format_currency( $stats['collected_today'] ) ); ?></div>
					<div class="stat-label">Collected Today</div>
				</div>
			</div>

			<div class="iserp-stat-card stat-sky">
				<div class="stat-icon">📝</div>
				<div class="stat-info">
					<div class="stat-value"><?php echo esc_html( $stats['new_admissions'] ); ?></div>
					<div class="stat-label">New Admissions</div>
				</div>
			</div>

			<div class="iserp-stat-card stat-pink">
				<div class="stat-icon">📖</div>
				<div class="stat-info">
					<div class="stat-value"><?php echo esc_html( $stats['library_issued'] ); ?></div>
					<div class="stat-label">Books Issued</div>
				</div>
			</div>
		</div>

		<!-- Charts -->
		<div class="iserp-charts-grid">
			<div class="iserp-card">
				<div class="iserp-card-header">
					<h3 class="iserp-card-title">💰 Fee Collection (Last 6 Months)</h3>
				</div>
				<div class="iserp-card-body">
					<div class="chart-container">
						<canvas id="feeChart"></canvas>
					</div>
				</div>
			</div>

			<div class="iserp-card">
				<div class="iserp-card-header">
					<h3 class="iserp-card-title">✅ Attendance (Last 7 Days)</h3>
				</div>
				<div class="iserp-card-body">
					<div class="chart-container">
						<canvas id="attendanceChart"></canvas>
					</div>
				</div>
			</div>
		</div>

		<!-- Bottom Row -->
		<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;">

			<!-- Quick Actions -->
			<div class="iserp-card">
				<div class="iserp-card-header">
					<h3 class="iserp-card-title">⚡ Quick Actions</h3>
				</div>
				<div class="iserp-card-body">
					<div class="iserp-quick-actions">
						<?php if ( current_user_can( 'iserp_add_students' ) ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-students&action=add' ) ); ?>" class="quick-action-btn">
							<span class="quick-action-icon">➕</span>
							Add Student
						</a>
						<?php endif; ?>
						<?php if ( current_user_can( 'iserp_manage_attendance' ) ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-attendance&tab=daily' ) ); ?>" class="quick-action-btn">
							<span class="quick-action-icon">✅</span>
							Mark Attendance
						</a>
						<?php endif; ?>
						<?php if ( current_user_can( 'iserp_manage_fees' ) ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-fees&tab=collect' ) ); ?>" class="quick-action-btn">
							<span class="quick-action-icon">💰</span>
							Collect Fee
						</a>
						<?php endif; ?>
						<?php if ( current_user_can( 'iserp_view_reports' ) ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-reports' ) ); ?>" class="quick-action-btn">
							<span class="quick-action-icon">📊</span>
							Reports
						</a>
						<?php endif; ?>
						<?php if ( current_user_can( 'iserp_generate_certificates' ) ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-certificates' ) ); ?>" class="quick-action-btn">
							<span class="quick-action-icon">🆔</span>
							ID Cards
						</a>
						<?php endif; ?>
						<?php if ( current_user_can( 'iserp_manage_notices' ) ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-communication' ) ); ?>" class="quick-action-btn">
							<span class="quick-action-icon">📣</span>
							Notice
						</a>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<!-- Upcoming Birthdays -->
			<div class="iserp-card">
				<div class="iserp-card-header">
					<h3 class="iserp-card-title">🎂 Upcoming Birthdays</h3>
				</div>
				<div class="iserp-card-body" style="padding:12px 20px;">
					<?php if ( empty( $birthdays ) ) : ?>
						<p class="text-muted text-center" style="padding:24px 0">No birthdays in the next 7 days</p>
					<?php else : ?>
					<ul class="birthday-list">
						<?php foreach ( $birthdays as $b ) : ?>
						<li class="birthday-item">
							<div class="birthday-avatar"><?php echo esc_html( mb_strtoupper( mb_substr( $b['first_name'], 0, 1 ) ) ); ?></div>
							<div>
								<div class="birthday-name"><?php echo esc_html( $b['first_name'] . ' ' . $b['last_name'] ); ?></div>
								<div class="birthday-class"><?php echo esc_html( $b['class_name'] ?? 'N/A' ); ?></div>
							</div>
							<span class="birthday-date">🎂 <?php echo esc_html( gmdate( 'd M', strtotime( $b['dob'] ) ) ); ?></span>
						</li>
						<?php endforeach; ?>
					</ul>
					<?php endif; ?>
				</div>
			</div>

			<!-- Recent Activities -->
			<div class="iserp-card">
				<div class="iserp-card-header">
					<h3 class="iserp-card-title">🕓 Recent Activities</h3>
				</div>
				<div class="iserp-card-body" style="padding:12px 20px;">
					<?php if ( empty( $activities ) ) : ?>
						<p class="text-muted text-center" style="padding:24px 0">No recent activities</p>
					<?php else : ?>
					<ul class="activity-feed">
						<?php foreach ( $activities as $a ) : ?>
						<li class="activity-item">
							<div class="activity-dot"></div>
							<div>
								<div><?php echo esc_html( ucwords( str_replace( '_', ' ', $a['action'] ) ) ); ?></div>
								<div style="font-size:11px;color:var(--text-muted)"><?php echo esc_html( $a['description'] ); ?></div>
							</div>
							<div class="activity-time"><?php echo esc_html( $this->time_ago( $a['created_at'] ) ); ?></div>
						</li>
						<?php endforeach; ?>
					</ul>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<!-- Chart.js Init -->
		<script>
		(function () {
			var feeData  = <?php echo wp_json_encode( $fee_graph ); ?>;
			var attData  = <?php echo wp_json_encode( $att_graph ); ?>;
			var isDark   = document.getElementById('iserp-app').classList.contains('dark-mode');
			var gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
			var tickColor = isDark ? '#94a3b8' : '#475569';

			// Fee Chart.
			new Chart(document.getElementById('feeChart'), {
				type: 'bar',
				data: {
					labels: feeData.labels,
					datasets: [{
						label: 'Fee Collected (₹)',
						data: feeData.values,
						backgroundColor: 'rgba(79,70,229,0.8)',
						borderRadius: 6,
						borderSkipped: false,
					}]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					plugins: { legend: { display: false } },
					scales: {
						y: { grid: { color: gridColor }, ticks: { color: tickColor } },
						x: { grid: { display: false }, ticks: { color: tickColor } },
					}
				}
			});

			// Attendance Chart.
			new Chart(document.getElementById('attendanceChart'), {
				type: 'line',
				data: {
					labels: attData.labels,
					datasets: [
						{
							label: 'Present',
							data: attData.present,
							borderColor: '#10b981',
							backgroundColor: 'rgba(16,185,129,0.1)',
							tension: 0.4,
							fill: true,
						},
						{
							label: 'Absent',
							data: attData.absent,
							borderColor: '#ef4444',
							backgroundColor: 'rgba(239,68,68,0.1)',
							tension: 0.4,
							fill: true,
						}
					]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					plugins: { legend: { labels: { color: tickColor } } },
					scales: {
						y: { grid: { color: gridColor }, ticks: { color: tickColor } },
						x: { grid: { display: false }, ticks: { color: tickColor } },
					}
				}
			});
		}());
		</script>
		<?php
	}

	/**
	 * Get dashboard statistics.
	 *
	 * @return array<string, mixed>
	 */
	private function get_stats(): array {
		global $wpdb;

		$session_id = ERP_Helper::get_current_session_id();
		$today      = gmdate( 'Y-m-d' );
		$month_start = gmdate( 'Y-m-01' );

		$total_students = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->prefix}erp_students WHERE status = 'active'"
		);

		$total_teachers = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->prefix}erp_teachers WHERE status = 'active'"
		);

		$total_classes = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->prefix}erp_classes"
		);

		// Today's attendance %.
		$present_today = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}erp_attendance WHERE date = %s AND status = 'present'",
				$today
			)
		);

		$today_att_pct = $total_students > 0
			? round( ( $present_today / $total_students ) * 100 )
			: 0;

		// Pending fees — students with no full payment this month.
		$pending_fees = (float) $wpdb->get_var(
			"SELECT COALESCE(SUM(fs.amount), 0)
			 FROM {$wpdb->prefix}erp_fee_structures fs
			 WHERE fs.session_id = {$session_id}"
		) - (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(amount_paid), 0) FROM {$wpdb->prefix}erp_fee_collections
				 WHERE payment_date BETWEEN %s AND %s AND status = 'paid'",
				$month_start,
				$today
			)
		);

		$collected_today = (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(amount_paid), 0) FROM {$wpdb->prefix}erp_fee_collections
				 WHERE payment_date = %s AND status = 'paid'",
				$today
			)
		);

		$new_admissions = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}erp_students WHERE admission_date BETWEEN %s AND %s",
				$month_start,
				$today
			)
		);

		$new_this_month = $new_admissions;

		$library_issued = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->prefix}erp_library_issues WHERE status = 'issued'"
		);

		return compact(
			'total_students',
			'total_teachers',
			'total_classes',
			'today_attendance',
			'pending_fees',
			'collected_today',
			'new_admissions',
			'new_this_month',
			'library_issued'
		) + [ 'today_attendance' => $today_att_pct ];
	}

	/**
	 * Get students with upcoming birthdays (next 7 days).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function get_upcoming_birthdays(): array {
		global $wpdb;

		$results = [];
		for ( $i = 0; $i <= 7; $i++ ) {
			$md = gmdate( 'm-d', strtotime( "+{$i} days" ) );

			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT s.*, c.name AS class_name
					 FROM {$wpdb->prefix}erp_students s
					 LEFT JOIN {$wpdb->prefix}erp_classes c ON s.class_id = c.id
					 WHERE DATE_FORMAT(s.dob, '%%m-%%d') = %s AND s.status = 'active'
					 LIMIT 5",
					$md
				),
				ARRAY_A
			);

			if ( $rows ) {
				$results = array_merge( $results, $rows );
			}
		}

		return array_slice( $results, 0, 10 );
	}

	/**
	 * Get recent audit log activities.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function get_recent_activities(): array {
		global $wpdb;
		return $wpdb->get_results(
			"SELECT action, description, created_at FROM {$wpdb->prefix}erp_audit_logs
			 ORDER BY created_at DESC LIMIT 10",
			ARRAY_A
		) ?: [];
	}

	/**
	 * Get fee collection chart data for last 6 months.
	 *
	 * @return array{labels: array<string>, values: array<float>}
	 */
	private function get_fee_chart_data(): array {
		global $wpdb;

		$labels = [];
		$values = [];

		for ( $i = 5; $i >= 0; $i-- ) {
			$month  = gmdate( 'Y-m', strtotime( "-{$i} months" ) );
			$label  = gmdate( 'M Y', strtotime( "-{$i} months" ) );
			$start  = $month . '-01';
			$end    = gmdate( 'Y-m-t', strtotime( $start ) );

			$amount = (float) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COALESCE(SUM(amount_paid), 0) FROM {$wpdb->prefix}erp_fee_collections
					 WHERE payment_date BETWEEN %s AND %s AND status = 'paid'",
					$start,
					$end
				)
			);

			$labels[] = $label;
			$values[] = $amount;
		}

		return [ 'labels' => $labels, 'values' => $values ];
	}

	/**
	 * Get attendance chart data for last 7 days.
	 *
	 * @return array{labels: array<string>, present: array<int>, absent: array<int>}
	 */
	private function get_attendance_chart_data(): array {
		global $wpdb;

		$labels  = [];
		$present = [];
		$absent  = [];

		for ( $i = 6; $i >= 0; $i-- ) {
			$date   = gmdate( 'Y-m-d', strtotime( "-{$i} days" ) );
			$label  = gmdate( 'D d', strtotime( $date ) );

			$p = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->prefix}erp_attendance WHERE date = %s AND status = 'present'",
					$date
				)
			);

			$a = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->prefix}erp_attendance WHERE date = %s AND status = 'absent'",
					$date
				)
			);

			$labels[]  = $label;
			$present[] = $p;
			$absent[]  = $a;
		}

		return [ 'labels' => $labels, 'present' => $present, 'absent' => $absent ];
	}

	/**
	 * Human-readable time ago.
	 *
	 * @param string $datetime MySQL datetime string.
	 * @return string
	 */
	private function time_ago( string $datetime ): string {
		$ts   = strtotime( $datetime );
		$diff = time() - $ts;

		if ( $diff < 60 ) return 'Just now';
		if ( $diff < 3600 ) return (int) ( $diff / 60 ) . 'm ago';
		if ( $diff < 86400 ) return (int) ( $diff / 3600 ) . 'h ago';
		return (int) ( $diff / 86400 ) . 'd ago';
	}
}
