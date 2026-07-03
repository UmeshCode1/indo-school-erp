<?php
/**
 * Frontend Portal for Students and Parents.
 *
 * @package IndoSchoolERP\Public
 */

namespace IndoSchoolERP\Public;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use IndoSchoolERP\Core\ERP_Helper;

/**
 * Class ERP_Portal
 */
class ERP_Portal {

	/**
	 * Init frontend hooks.
	 */
	public function init(): void {
		add_shortcode( 'iserp_portal', [ $this, 'render_portal' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
	}

	/**
	 * Enqueue frontend assets if shortcode is present.
	 */
	public function enqueue_assets(): void {
		global $post;
		if ( is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'iserp_portal' ) ) {
			// Reuse the admin CSS for consistency, or we could load a specific public one.
			// Since it's a SaaS UI, we will load our ERP UI styles scoped to the portal container.
			wp_enqueue_style( 'iserp-public-css', ISERP_URL . 'admin/css/erp-admin.css', [], ISERP_VERSION );
			wp_enqueue_script( 'chartjs', 'https://cdn.jsdelivr.net/npm/chart.js', [], '4.4.1', true );
		}
	}

	/**
	 * Render the portal shortcode.
	 *
	 * @return string HTML output.
	 */
	public function render_portal(): string {
		if ( ! is_user_logged_in() ) {
			return '<div class="iserp-alert alert-warning">Please <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">log in</a> to access the student portal.</div>';
		}

		global $wpdb;
		$user_id = get_current_user_id();

		// Find student by user ID.
		$student = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}erp_students WHERE wp_user_id = %d AND status = 'active'", $user_id ), ARRAY_A );

		if ( ! $student ) {
			return '<div class="iserp-alert alert-error">No active student profile linked to this account. Contact administration.</div>';
		}

		$tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'dashboard';

		ob_start();
		?>
		<div class="iserp-wrap iserp-theme-light" style="margin:20px 0;border:1px solid var(--border-color);border-radius:12px;overflow:hidden;box-shadow:0 10px 15px -3px rgba(0,0,0,.1)">
			
			<!-- Portal Header -->
			<div style="background:var(--iserp-primary);color:#fff;padding:20px;display:flex;align-items:center;gap:20px">
				<?php if ( $student['photo'] ) : ?>
					<img src="<?php echo esc_url( $student['photo'] ); ?>" alt="Photo" style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid rgba(255,255,255,0.3)">
				<?php else : ?>
					<div style="width:80px;height:80px;border-radius:50%;background:rgba(255,255,255,0.2);display:flex;align-items:center;justify-content:center;font-size:32px">👤</div>
				<?php endif; ?>
				<div>
					<h2 style="margin:0;color:#fff;font-size:24px"><?php echo esc_html( ERP_Helper::student_full_name( $student ) ); ?></h2>
					<div style="opacity:0.8;font-size:14px;margin-top:4px">
						ID: <?php echo esc_html( $student['student_id'] ); ?> | Roll No: <?php echo esc_html( $student['roll_number'] ); ?>
					</div>
				</div>
			</div>

			<!-- Portal Nav -->
			<div class="iserp-tabs" style="padding:0 20px;background:var(--bg-card);border-bottom:1px solid var(--border-color);margin-bottom:0">
				<?php
				$tabs = [
					'dashboard'  => '📊 Dashboard',
					'attendance' => '✅ Attendance',
					'fees'       => '💰 Fees',
					'academics'  => '📚 Academics',
					'exams'      => '📝 Exams & Marks',
					'notices'    => '📣 Notices',
				];
				$base_url = get_permalink();
				foreach ( $tabs as $key => $label ) :
					$url = add_query_arg( 'tab', $key, $base_url );
					?>
				<a class="iserp-tab <?php echo $tab === $key ? 'active' : ''; ?>" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</div>

			<!-- Portal Content -->
			<div style="padding:24px;background:var(--bg-main)">
				<?php
				switch ( $tab ) {
					case 'attendance': $this->render_attendance( $student ); break;
					case 'fees':       $this->render_fees( $student ); break;
					case 'academics':  $this->render_academics( $student ); break;
					case 'exams':      $this->render_exams( $student ); break;
					case 'notices':    $this->render_notices( $student ); break;
					default:           $this->render_dashboard( $student ); break;
				}
				?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Dashboard view.
	 *
	 * @param array<string, mixed> $student Student row.
	 */
	private function render_dashboard( array $student ): void {
		global $wpdb;
		$class_id = (int) $student['class_id'];
		$stu_id   = (int) $student['id'];
		$session  = ERP_Helper::get_current_session_id();

		// Attendance %.
		$att = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(id) AS total, SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) AS present FROM {$wpdb->prefix}erp_attendance WHERE student_id=%d", $stu_id ), ARRAY_A );
		$att_pct = ( $att && $att['total'] > 0 ) ? round( ( $att['present'] / $att['total'] ) * 100 ) : 0;

		// Pending Fees.
		$fee_total = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(amount) FROM {$wpdb->prefix}erp_fee_structures WHERE class_id=%d AND session_id=%d", $class_id, $session ) );
		$fee_paid  = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(amount_paid) FROM {$wpdb->prefix}erp_fee_collections WHERE student_id=%d AND session_id=%d AND status='paid'", $stu_id, $session ) );
		$pending   = max( 0, $fee_total - $fee_paid );

		?>
		<div class="iserp-stats-grid">
			<div class="iserp-stat-card stat-teal">
				<div class="stat-icon">✅</div>
				<div class="stat-info"><div class="stat-value"><?php echo esc_html( $att_pct . '%' ); ?></div><div class="stat-label">Attendance</div></div>
			</div>
			<div class="iserp-stat-card stat-orange">
				<div class="stat-icon">💰</div>
				<div class="stat-info"><div class="stat-value"><?php echo esc_html( ERP_Helper::format_currency( $pending ) ); ?></div><div class="stat-label">Pending Fees</div></div>
			</div>
		</div>

		<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-top:20px">
			<div class="iserp-card">
				<div class="iserp-card-header"><h3 class="iserp-card-title">📣 Recent Notices</h3></div>
				<div class="iserp-card-body" style="padding:0">
					<?php
					$notices = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}erp_notices WHERE target_audience IN ('all','students') AND (expiry_date IS NULL OR expiry_date >= CURDATE()) ORDER BY created_at DESC LIMIT 5", ARRAY_A ) ?: [];
					if ( empty( $notices ) ) :
						echo '<p class="text-muted" style="padding:20px">No new notices.</p>';
					else :
						echo '<ul class="iserp-list">';
						foreach ( $notices as $n ) {
							echo '<li><div style="font-weight:600">' . esc_html( $n['title'] ) . '</div><div style="font-size:12px;color:var(--text-muted)">' . esc_html( ERP_Helper::format_date( substr( $n['created_at'], 0, 10 ) ) ) . '</div></li>';
						}
						echo '</ul>';
					endif;
					?>
				</div>
			</div>
			<div class="iserp-card">
				<div class="iserp-card-header"><h3 class="iserp-card-title">📝 Recent Homework</h3></div>
				<div class="iserp-card-body" style="padding:0">
					<?php
					$hw = $wpdb->get_results( $wpdb->prepare( "SELECT h.*, s.name AS subject_name FROM {$wpdb->prefix}erp_homework h LEFT JOIN {$wpdb->prefix}erp_subjects s ON h.subject_id=s.id WHERE h.class_id=%d ORDER BY h.assign_date DESC LIMIT 5", $class_id ), ARRAY_A ) ?: [];
					if ( empty( $hw ) ) :
						echo '<p class="text-muted" style="padding:20px">No homework assigned recently.</p>';
					else :
						echo '<ul class="iserp-list">';
						foreach ( $hw as $h ) {
							echo '<li><div style="font-weight:600">[' . esc_html( $h['subject_name'] ) . '] ' . esc_html( $h['title'] ) . '</div><div style="font-size:12px;color:var(--iserp-danger)">Due: ' . esc_html( ERP_Helper::format_date( $h['due_date'] ) ) . '</div></li>';
						}
						echo '</ul>';
					endif;
					?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Attendance view.
	 *
	 * @param array<string, mixed> $student Student row.
	 */
	private function render_attendance( array $student ): void {
		global $wpdb;
		$stu_id = (int) $student['id'];

		$month = isset( $_GET['month'] ) ? sanitize_text_field( $_GET['month'] ) : gmdate( 'Y-m' );
		$start = $month . '-01';
		$end   = gmdate( 'Y-m-t', strtotime( $start ) );

		$records = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}erp_attendance WHERE student_id=%d AND date BETWEEN %s AND %s ORDER BY date ASC", $stu_id, $start, $end ), ARRAY_A ) ?: [];
		$map = [];
		foreach ( $records as $r ) {
			$map[ $r['date'] ] = $r['status'];
		}

		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">✅ Attendance</h3></div>
			<div class="iserp-card-body">
				<form method="GET" style="display:flex;gap:10px;margin-bottom:20px">
					<input type="hidden" name="tab" value="attendance">
					<input type="month" class="form-control" name="month" value="<?php echo esc_attr( $month ); ?>" onchange="this.form.submit()">
				</form>

				<div style="display:grid;grid-template-columns:repeat(7, 1fr);gap:10px;text-align:center">
					<div style="font-weight:600;padding:10px;background:var(--bg-table-alt)">Mon</div>
					<div style="font-weight:600;padding:10px;background:var(--bg-table-alt)">Tue</div>
					<div style="font-weight:600;padding:10px;background:var(--bg-table-alt)">Wed</div>
					<div style="font-weight:600;padding:10px;background:var(--bg-table-alt)">Thu</div>
					<div style="font-weight:600;padding:10px;background:var(--bg-table-alt)">Fri</div>
					<div style="font-weight:600;padding:10px;background:var(--bg-table-alt)">Sat</div>
					<div style="font-weight:600;padding:10px;background:var(--bg-table-alt)">Sun</div>

					<?php
					$first_day = (int) gmdate( 'N', strtotime( $start ) );
					$total_days = (int) gmdate( 't', strtotime( $start ) );

					for ( $i = 1; $i < $first_day; $i++ ) {
						echo '<div></div>';
					}

					for ( $day = 1; $day <= $total_days; $day++ ) {
						$date = sprintf( '%s-%02d', $month, $day );
						$status = $map[ $date ] ?? '';
						$bg = 'var(--bg-main)';
						$color = 'var(--text-color)';
						
						if ( 'present' === $status ) {
							$bg = 'var(--iserp-success)'; $color = '#fff';
						} elseif ( 'absent' === $status ) {
							$bg = 'var(--iserp-danger)'; $color = '#fff';
						} elseif ( 'holiday' === $status ) {
							$bg = 'var(--iserp-info)'; $color = '#fff';
						}

						echo '<div style="padding:15px;border-radius:8px;background:' . esc_attr( $bg ) . ';color:' . esc_attr( $color ) . ';border:1px solid var(--border-color)">' . $day . '</div>';
					}
					?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Fees view.
	 *
	 * @param array<string, mixed> $student Student row.
	 */
	private function render_fees( array $student ): void {
		global $wpdb;
		$stu_id   = (int) $student['id'];
		$class_id = (int) $student['class_id'];
		$session  = ERP_Helper::get_current_session_id();

		$fee_struct = $wpdb->get_results( $wpdb->prepare( "SELECT fs.*, fc.name FROM {$wpdb->prefix}erp_fee_structures fs LEFT JOIN {$wpdb->prefix}erp_fee_categories fc ON fs.category_id=fc.id WHERE fs.class_id=%d AND fs.session_id=%d", $class_id, $session ), ARRAY_A ) ?: [];
		$payments = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}erp_fee_collections WHERE student_id=%d AND session_id=%d ORDER BY payment_date DESC", $stu_id, $session ), ARRAY_A ) ?: [];

		$total_fee = array_sum( array_column( $fee_struct, 'amount' ) );
		$total_paid = array_sum( array_column( $payments, 'amount_paid' ) );
		$pending = max( 0, $total_fee - $total_paid );

		?>
		<div class="iserp-stats-grid" style="grid-template-columns:1fr 1fr 1fr;margin-bottom:20px">
			<div class="iserp-stat-card stat-blue">
				<div class="stat-info"><div class="stat-value"><?php echo esc_html( ERP_Helper::format_currency( $total_fee ) ); ?></div><div class="stat-label">Total Fee</div></div>
			</div>
			<div class="iserp-stat-card stat-green">
				<div class="stat-info"><div class="stat-value"><?php echo esc_html( ERP_Helper::format_currency( $total_paid ) ); ?></div><div class="stat-label">Total Paid</div></div>
			</div>
			<div class="iserp-stat-card stat-orange">
				<div class="stat-info"><div class="stat-value"><?php echo esc_html( ERP_Helper::format_currency( $pending ) ); ?></div><div class="stat-label">Pending Balance</div></div>
			</div>
		</div>

		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">🧾 Payment History</h3></div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th>Amount</th><th>Status</th></tr></thead>
					<tbody>
					<?php if ( empty( $payments ) ) : ?>
					<tr><td colspan="5" class="text-center text-muted" style="padding:20px">No payments found.</td></tr>
					<?php else : ?>
					<?php foreach ( $payments as $p ) : ?>
					<tr>
						<td><code><?php echo esc_html( $p['receipt_number'] ); ?></code></td>
						<td><?php echo esc_html( ERP_Helper::format_date( $p['payment_date'] ) ); ?></td>
						<td><?php echo esc_html( ucfirst( $p['payment_method'] ) ); ?></td>
						<td style="font-weight:700;color:var(--iserp-success)"><?php echo esc_html( ERP_Helper::format_currency( (float) $p['amount_paid'] ) ); ?></td>
						<td><span class="iserp-badge badge-success">Paid</span></td>
					</tr>
					<?php endforeach; ?>
					<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	/**
	 * Academics & Timetable view.
	 *
	 * @param array<string, mixed> $student Student row.
	 */
	private function render_academics( array $student ): void {
		global $wpdb;
		$class_id = (int) $student['class_id'];
		$session  = ERP_Helper::get_current_session_id();

		$hw = $wpdb->get_results( $wpdb->prepare( "SELECT h.*, s.name AS subject_name FROM {$wpdb->prefix}erp_homework h LEFT JOIN {$wpdb->prefix}erp_subjects s ON h.subject_id=s.id WHERE h.class_id=%d AND h.session_id=%d ORDER BY h.due_date DESC", $class_id, $session ), ARRAY_A ) ?: [];

		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">📝 Homework & Assignments</h3></div>
			<div class="iserp-card-body" style="padding:0">
				<?php if ( empty( $hw ) ) : ?>
				<p class="text-muted" style="padding:20px;text-align:center">No homework assigned.</p>
				<?php else : ?>
				<ul class="iserp-list">
					<?php foreach ( $hw as $h ) : ?>
					<li style="display:flex;flex-direction:column;gap:8px">
						<div style="display:flex;justify-content:space-between">
							<strong><span class="iserp-badge badge-info"><?php echo esc_html( $h['subject_name'] ); ?></span> <?php echo esc_html( $h['title'] ); ?></strong>
							<span style="font-size:12px;color:var(--iserp-danger);font-weight:600">Due: <?php echo esc_html( ERP_Helper::format_date( $h['due_date'] ) ); ?></span>
						</div>
						<div style="font-size:14px;color:var(--text-color)"><?php echo wp_kses_post( nl2br( $h['description'] ) ); ?></div>
					</li>
					<?php endforeach; ?>
				</ul>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Exams & Marks view.
	 *
	 * @param array<string, mixed> $student Student row.
	 */
	private function render_exams( array $student ): void {
		global $wpdb;
		$stu_id  = (int) $student['id'];
		$session = ERP_Helper::get_current_session_id();

		$exams = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}erp_exams WHERE session_id=%d ORDER BY start_date DESC", $session ), ARRAY_A ) ?: [];

		if ( empty( $exams ) ) {
			echo '<div class="iserp-alert alert-info">No exams scheduled for this session.</div>';
			return;
		}

		foreach ( $exams as $exam ) {
			$marks = $wpdb->get_results( $wpdb->prepare( "SELECT m.*, s.name AS subject_name FROM {$wpdb->prefix}erp_marks m LEFT JOIN {$wpdb->prefix}erp_subjects s ON m.subject_id=s.id WHERE m.exam_id=%d AND m.student_id=%d", $exam['id'], $stu_id ), ARRAY_A ) ?: [];
			?>
			<div class="iserp-card" style="margin-bottom:20px">
				<div class="iserp-card-header"><h3 class="iserp-card-title">📝 <?php echo esc_html( $exam['name'] ); ?></h3></div>
				<div class="iserp-table-wrapper">
					<table class="iserp-table">
						<thead><tr><th>Subject</th><th>Max Marks</th><th>Marks Obtained</th><th>Grade</th><th>Remarks</th></tr></thead>
						<tbody>
						<?php if ( empty( $marks ) ) : ?>
						<tr><td colspan="5" class="text-center text-muted" style="padding:20px">Marks not yet published.</td></tr>
						<?php else : ?>
						<?php foreach ( $marks as $m ) : ?>
						<tr>
							<td style="font-weight:600"><?php echo esc_html( $m['subject_name'] ); ?></td>
							<td><?php echo esc_html( (float) $m['max_marks'] ); ?></td>
							<td style="font-weight:700"><?php echo esc_html( (float) $m['marks'] ); ?></td>
							<td><span class="iserp-badge badge-success"><?php echo esc_html( $m['grade'] ); ?></span></td>
							<td><?php echo esc_html( $m['remarks'] ?: '—' ); ?></td>
						</tr>
						<?php endforeach; ?>
						<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
			<?php
		}
	}

	/**
	 * Notices view.
	 *
	 * @param array<string, mixed> $student Student row.
	 */
	private function render_notices( array $student ): void {
		global $wpdb;
		$notices = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}erp_notices WHERE target_audience IN ('all','students') ORDER BY created_at DESC", ARRAY_A ) ?: [];

		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">📣 Notice Board</h3></div>
			<div class="iserp-card-body" style="padding:0">
				<?php if ( empty( $notices ) ) : ?>
				<p class="text-muted" style="padding:20px;text-align:center">No notices available.</p>
				<?php else : ?>
				<ul class="iserp-list">
					<?php foreach ( $notices as $n ) : ?>
					<li style="padding:16px 20px">
						<div style="display:flex;justify-content:space-between;margin-bottom:8px">
							<strong style="font-size:16px"><?php echo esc_html( $n['title'] ); ?></strong>
							<span style="font-size:12px;color:var(--text-muted)"><?php echo esc_html( ERP_Helper::format_date( substr( $n['created_at'], 0, 10 ) ) ); ?></span>
						</div>
						<div style="font-size:14px;color:var(--text-color);line-height:1.6">
							<?php echo wp_kses_post( nl2br( $n['content'] ) ); ?>
						</div>
					</li>
					<?php endforeach; ?>
				</ul>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
