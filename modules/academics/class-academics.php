<?php
/**
 * Academics module — Classes, Sections, Subjects, Timetable,
 *                    Homework, Exams, Marks, Report Cards.
 *
 * @package IndoSchoolERP\Modules\Academics
 */

namespace IndoSchoolERP\Modules\Academics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use IndoSchoolERP\Core\ERP_Security;
use IndoSchoolERP\Core\ERP_Helper;
use IndoSchoolERP\Core\ERP_Audit_Log;

/**
 * Class Academics
 */
class Academics {

	/**
	 * Render academics page.
	 *
	 * @param string $tab Active tab.
	 */
	public function render( string $tab = '' ): void {
		ERP_Security::check_capability( 'iserp_view_academics' );

		$tab = $tab ?: 'classes';

		?>
		<div class="iserp-page-header">
			<h1 class="iserp-page-title">📚 Academics</h1>
		</div>

		<div class="iserp-tabs">
			<?php
			$tabs = [
				'classes'   => '🏫 Classes',
				'sections'  => '📂 Sections',
				'subjects'  => '📖 Subjects',
				'timetable' => '🗓️ Timetable',
				'homework'  => '📝 Homework',
				'exams'     => '📋 Exams',
				'marks'     => '📊 Marks Entry',
				'grades'    => '🏆 Grade Config',
			];
			foreach ( $tabs as $key => $label ) :
				$url = admin_url( 'admin.php?page=iserp-academics&tab=' . $key );
				?>
			<a class="iserp-tab <?php echo $tab === $key ? 'active' : ''; ?>" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</div>

		<?php
		switch ( $tab ) {
			case 'sections':  $this->render_sections(); break;
			case 'subjects':  $this->render_subjects(); break;
			case 'timetable': $this->render_timetable(); break;
			case 'homework':  $this->render_homework(); break;
			case 'exams':     $this->render_exams(); break;
			case 'marks':     $this->render_marks(); break;
			case 'grades':    $this->render_grades(); break;
			default:          $this->render_classes();
		}
	}

	/** Render classes management. */
	private function render_classes(): void {
		global $wpdb;
		$classes = ERP_Helper::get_classes();

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">🏫 Classes</h3>
				<button class="iserp-btn btn-primary" onclick="document.getElementById('add-class-modal').style.display='flex'">➕ Add Class</button>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>#</th><th>Class Name</th><th>Order</th><th>Sections</th><th>Students</th><th>Del</th></tr></thead>
					<tbody>
					<?php foreach ( $classes as $i => $c ) :
						$secs = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_sections WHERE class_id=%d", $c['id'] ) );
						$stus = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_students WHERE class_id=%d AND status='active'", $c['id'] ) );
						?>
					<tr>
						<td><?php echo esc_html( $i + 1 ); ?></td>
						<td style="font-weight:600"><?php echo esc_html( $c['name'] ); ?></td>
						<td><?php echo esc_html( $c['numeric_id'] ); ?></td>
						<td><span class="iserp-badge badge-info"><?php echo esc_html( $secs ); ?></span></td>
						<td><span class="iserp-badge badge-success"><?php echo esc_html( $stus ); ?></span></td>
						<td><button class="iserp-btn btn-sm btn-danger iserp-delete-btn" data-action="iserp_delete_class" data-id="<?php echo esc_attr( $c['id'] ); ?>" data-label="<?php echo esc_attr( $c['name'] ); ?>">🗑️</button></td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- Add Class Modal -->
		<div id="add-class-modal" class="iserp-modal-overlay" style="display:none">
			<div class="iserp-modal" style="max-width:420px">
				<div class="iserp-modal-header"><h3>Add Class</h3><button class="modal-close" onclick="document.getElementById('add-class-modal').style.display='none'">✕</button></div>
				<div class="iserp-modal-body">
					<form id="add-class-form">
						<input type="hidden" name="action" value="iserp_add_class">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
						<div class="form-group" style="margin-bottom:12px"><label class="form-label">Class Name</label><input type="text" class="form-control" name="name" required placeholder="e.g. Class 6"></div>
						<div class="form-group"><label class="form-label">Order (numeric)</label><input type="number" class="form-control" name="numeric_id" value="0"></div>
					</form>
				</div>
				<div class="iserp-modal-footer">
					<button class="iserp-btn btn-secondary" onclick="document.getElementById('add-class-modal').style.display='none'">Cancel</button>
					<button class="iserp-btn btn-primary" onclick="submitModal('add-class-form')">Save</button>
				</div>
			</div>
		</div>
		<script>
		function submitModal(formId) {
			var data = new FormData(document.getElementById(formId));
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

	/** Render sections. */
	private function render_sections(): void {
		global $wpdb;
		$classes  = ERP_Helper::get_classes();
		$class_id = isset( $_GET['class_id'] ) ? (int) $_GET['class_id'] : ( $classes[0]['id'] ?? 0 );
		$sections = $wpdb->get_results( $wpdb->prepare( "SELECT s.*, t.first_name, t.last_name FROM {$wpdb->prefix}erp_sections s LEFT JOIN {$wpdb->prefix}erp_teachers t ON s.teacher_id = t.id WHERE s.class_id=%d ORDER BY s.name", $class_id ), ARRAY_A ) ?: [];

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">📂 Sections</h3>
				<div class="btn-group">
					<select class="form-control" id="class-filter" onchange="window.location='?page=iserp-academics&tab=sections&class_id='+this.value" style="width:auto">
						<?php foreach ( $classes as $c ) : ?>
						<option value="<?php echo esc_attr( $c['id'] ); ?>" <?php selected( $class_id, $c['id'] ); ?>><?php echo esc_html( $c['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<button class="iserp-btn btn-primary" onclick="document.getElementById('add-sec-modal').style.display='flex'">➕ Add Section</button>
				</div>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Section</th><th>Capacity</th><th>Class Teacher</th><th>Del</th></tr></thead>
					<tbody>
					<?php foreach ( $sections as $sec ) : ?>
					<tr>
						<td style="font-weight:700"><?php echo esc_html( $sec['name'] ); ?></td>
						<td><?php echo esc_html( $sec['capacity'] ); ?></td>
						<td><?php echo $sec['first_name'] ? esc_html( $sec['first_name'] . ' ' . $sec['last_name'] ) : '—'; ?></td>
						<td><button class="iserp-btn btn-sm btn-danger iserp-delete-btn" data-action="iserp_delete_section" data-id="<?php echo esc_attr( $sec['id'] ); ?>" data-label="Section <?php echo esc_attr( $sec['name'] ); ?>">🗑️</button></td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div id="add-sec-modal" class="iserp-modal-overlay" style="display:none">
			<div class="iserp-modal" style="max-width:420px">
				<div class="iserp-modal-header"><h3>Add Section</h3><button class="modal-close" onclick="document.getElementById('add-sec-modal').style.display='none'">✕</button></div>
				<div class="iserp-modal-body">
					<form id="add-sec-form">
						<input type="hidden" name="action" value="iserp_add_section">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
						<input type="hidden" name="class_id" value="<?php echo esc_attr( $class_id ); ?>">
						<div class="form-group" style="margin-bottom:12px"><label class="form-label">Section Name</label><input type="text" class="form-control" name="name" required placeholder="A, B, C…"></div>
						<div class="form-group"><label class="form-label">Capacity</label><input type="number" class="form-control" name="capacity" value="40"></div>
					</form>
				</div>
				<div class="iserp-modal-footer">
					<button class="iserp-btn btn-secondary" onclick="document.getElementById('add-sec-modal').style.display='none'">Cancel</button>
					<button class="iserp-btn btn-primary" onclick="submitModal('add-sec-form')">Save</button>
				</div>
			</div>
		</div>
		<?php
	}

	/** Render subjects. */
	private function render_subjects(): void {
		$subjects = ERP_Helper::get_subjects();

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">📖 Subjects</h3>
				<button class="iserp-btn btn-primary" onclick="document.getElementById('add-sub-modal').style.display='flex'">➕ Add Subject</button>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Name</th><th>Code</th><th>Type</th><th>Del</th></tr></thead>
					<tbody>
					<?php foreach ( $subjects as $sub ) : ?>
					<tr>
						<td style="font-weight:600"><?php echo esc_html( $sub['name'] ); ?></td>
						<td><code><?php echo esc_html( $sub['code'] ); ?></code></td>
						<td><?php echo esc_html( ucfirst( $sub['subject_type'] ) ); ?></td>
						<td><button class="iserp-btn btn-sm btn-danger iserp-delete-btn" data-action="iserp_delete_subject" data-id="<?php echo esc_attr( $sub['id'] ); ?>" data-label="<?php echo esc_attr( $sub['name'] ); ?>">🗑️</button></td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div id="add-sub-modal" class="iserp-modal-overlay" style="display:none">
			<div class="iserp-modal" style="max-width:440px">
				<div class="iserp-modal-header"><h3>Add Subject</h3><button class="modal-close" onclick="document.getElementById('add-sub-modal').style.display='none'">✕</button></div>
				<div class="iserp-modal-body">
					<form id="add-sub-form">
						<input type="hidden" name="action" value="iserp_add_subject">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
						<div class="iserp-form-grid">
							<div class="form-group"><label class="form-label">Name</label><input type="text" class="form-control" name="name" required></div>
							<div class="form-group"><label class="form-label">Code</label><input type="text" class="form-control" name="code" required placeholder="MATH, ENG…"></div>
							<div class="form-group"><label class="form-label">Type</label>
								<select class="form-control" name="subject_type">
									<option value="theory">Theory</option>
									<option value="practical">Practical</option>
									<option value="both">Both</option>
								</select>
							</div>
						</div>
					</form>
				</div>
				<div class="iserp-modal-footer">
					<button class="iserp-btn btn-secondary" onclick="document.getElementById('add-sub-modal').style.display='none'">Cancel</button>
					<button class="iserp-btn btn-primary" onclick="submitModal('add-sub-form')">Save</button>
				</div>
			</div>
		</div>
		<?php
	}

	/** Render timetable. */
	private function render_timetable(): void {
		global $wpdb;
		$classes    = ERP_Helper::get_classes();
		$class_id   = isset( $_GET['class_id'] ) ? (int) $_GET['class_id'] : ( $classes[0]['id'] ?? 0 );
		$session_id = ERP_Helper::get_current_session_id();

		$periods = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT tt.*, sub.name AS subject_name, t.first_name, t.last_name
				 FROM {$wpdb->prefix}erp_timetable tt
				 LEFT JOIN {$wpdb->prefix}erp_subjects sub ON tt.subject_id = sub.id
				 LEFT JOIN {$wpdb->prefix}erp_teachers t ON tt.teacher_id = t.id
				 WHERE tt.class_id = %d AND tt.session_id = %d
				 ORDER BY tt.day_of_week ASC, tt.start_time ASC",
				$class_id,
				$session_id
			),
			ARRAY_A
		) ?: [];

		$days = [ 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday' ];

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">🗓️ Timetable</h3>
				<div class="btn-group">
					<select class="form-control" onchange="window.location='?page=iserp-academics&tab=timetable&class_id='+this.value" style="width:auto">
						<?php foreach ( $classes as $c ) : ?>
						<option value="<?php echo esc_attr( $c['id'] ); ?>" <?php selected( $class_id, $c['id'] ); ?>><?php echo esc_html( $c['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<button class="iserp-btn btn-primary" onclick="document.getElementById('add-period-modal').style.display='flex'">➕ Add Period</button>
				</div>
			</div>
			<div class="iserp-card-body">
				<div style="overflow-x:auto">
					<table class="iserp-table">
						<thead><tr><th>Day</th><th>Time</th><th>Subject</th><th>Teacher</th><th>Room</th><th>Del</th></tr></thead>
						<tbody>
						<?php if ( empty( $periods ) ) : ?>
						<tr><td colspan="6" class="text-center text-muted" style="padding:24px">No timetable set for this class.</td></tr>
						<?php else : ?>
						<?php foreach ( $periods as $p ) : ?>
						<tr>
							<td style="font-weight:600"><?php echo esc_html( $days[ $p['day_of_week'] ] ?? '' ); ?></td>
							<td><?php echo esc_html( substr( $p['start_time'], 0, 5 ) . ' – ' . substr( $p['end_time'], 0, 5 ) ); ?></td>
							<td><?php echo esc_html( $p['subject_name'] ); ?></td>
							<td><?php echo $p['first_name'] ? esc_html( $p['first_name'] . ' ' . $p['last_name'] ) : '—'; ?></td>
							<td><?php echo esc_html( $p['room'] ?: '—' ); ?></td>
							<td><button class="iserp-btn btn-sm btn-danger iserp-delete-btn" data-action="iserp_delete_period" data-id="<?php echo esc_attr( $p['id'] ); ?>" data-label="period">🗑️</button></td>
						</tr>
						<?php endforeach; ?>
						<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>

		<div id="add-period-modal" class="iserp-modal-overlay" style="display:none">
			<div class="iserp-modal">
				<div class="iserp-modal-header"><h3>Add Period</h3><button class="modal-close" onclick="document.getElementById('add-period-modal').style.display='none'">✕</button></div>
				<div class="iserp-modal-body">
					<form id="add-period-form">
						<input type="hidden" name="action" value="iserp_add_period">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
						<input type="hidden" name="class_id" value="<?php echo esc_attr( $class_id ); ?>">
						<input type="hidden" name="session_id" value="<?php echo esc_attr( $session_id ); ?>">
						<div class="iserp-form-grid">
							<div class="form-group"><label class="form-label">Day</label>
								<select class="form-control" name="day_of_week">
									<?php foreach ( $days as $num => $name ) : ?>
									<option value="<?php echo esc_attr( $num ); ?>"><?php echo esc_html( $name ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="form-group"><label class="form-label">Subject</label>
								<select class="form-control" name="subject_id" required>
									<?php foreach ( ERP_Helper::get_subjects() as $sub ) : ?>
									<option value="<?php echo esc_attr( $sub['id'] ); ?>"><?php echo esc_html( $sub['name'] ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="form-group"><label class="form-label">Start Time</label><input type="time" class="form-control" name="start_time" required></div>
							<div class="form-group"><label class="form-label">End Time</label><input type="time" class="form-control" name="end_time" required></div>
							<div class="form-group"><label class="form-label">Room</label><input type="text" class="form-control" name="room" placeholder="Room no."></div>
						</div>
					</form>
				</div>
				<div class="iserp-modal-footer">
					<button class="iserp-btn btn-secondary" onclick="document.getElementById('add-period-modal').style.display='none'">Cancel</button>
					<button class="iserp-btn btn-primary" onclick="submitModal('add-period-form')">Save</button>
				</div>
			</div>
		</div>
		<?php
	}

	/** Render homework. */
	private function render_homework(): void {
		global $wpdb;
		$class_id  = isset( $_GET['class_id'] ) ? (int) $_GET['class_id'] : 0;
		$classes   = ERP_Helper::get_classes();
		$subjects  = ERP_Helper::get_subjects();
		$session_id = ERP_Helper::get_current_session_id();

		$where  = [ '1=1' ];
		if ( $class_id ) $where[] = 'h.class_id = ' . $class_id;
		$where_sql = implode( ' AND ', $where );

		$homework = $wpdb->get_results(
			"SELECT h.*, c.name AS class_name, sub.name AS subject_name
			 FROM {$wpdb->prefix}erp_homework h
			 LEFT JOIN {$wpdb->prefix}erp_classes c ON h.class_id = c.id
			 LEFT JOIN {$wpdb->prefix}erp_subjects sub ON h.subject_id = sub.id
			 WHERE {$where_sql}
			 ORDER BY h.due_date DESC LIMIT 50",
			ARRAY_A
		) ?: [];

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">📝 Homework</h3>
				<button class="iserp-btn btn-primary" onclick="document.getElementById('add-hw-modal').style.display='flex'">➕ Assign Homework</button>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Title</th><th>Class</th><th>Subject</th><th>Assign Date</th><th>Due Date</th><th>Del</th></tr></thead>
					<tbody>
					<?php foreach ( $homework as $hw ) : ?>
					<tr>
						<td style="font-weight:600"><?php echo esc_html( $hw['title'] ); ?></td>
						<td><?php echo esc_html( $hw['class_name'] ); ?></td>
						<td><?php echo esc_html( $hw['subject_name'] ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_date( $hw['assign_date'] ) ); ?></td>
						<td><?php $overdue = strtotime( $hw['due_date'] ) < time(); ?>
							<span class="iserp-badge <?php echo $overdue ? 'badge-danger' : 'badge-success'; ?>"><?php echo esc_html( ERP_Helper::format_date( $hw['due_date'] ) ); ?></span>
						</td>
						<td><button class="iserp-btn btn-sm btn-danger iserp-delete-btn" data-action="iserp_delete_homework" data-id="<?php echo esc_attr( $hw['id'] ); ?>" data-label="<?php echo esc_attr( $hw['title'] ); ?>">🗑️</button></td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div id="add-hw-modal" class="iserp-modal-overlay" style="display:none">
			<div class="iserp-modal">
				<div class="iserp-modal-header"><h3>Assign Homework</h3><button class="modal-close" onclick="document.getElementById('add-hw-modal').style.display='none'">✕</button></div>
				<div class="iserp-modal-body">
					<form id="add-hw-form">
						<input type="hidden" name="action" value="iserp_add_homework">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
						<input type="hidden" name="session_id" value="<?php echo esc_attr( $session_id ); ?>">
						<div class="iserp-form-grid">
							<div class="form-group full-width" style="grid-column:1/-1"><label class="form-label">Title</label><input type="text" class="form-control" name="title" required></div>
							<div class="form-group"><label class="form-label">Class</label>
								<select class="form-control" name="class_id" required>
									<?php foreach ( $classes as $c ) : ?><option value="<?php echo esc_attr( $c['id'] ); ?>"><?php echo esc_html( $c['name'] ); ?></option><?php endforeach; ?>
								</select>
							</div>
							<div class="form-group"><label class="form-label">Subject</label>
								<select class="form-control" name="subject_id" required>
									<?php foreach ( $subjects as $s ) : ?><option value="<?php echo esc_attr( $s['id'] ); ?>"><?php echo esc_html( $s['name'] ); ?></option><?php endforeach; ?>
								</select>
							</div>
							<div class="form-group"><label class="form-label">Assign Date</label><input type="date" class="form-control" name="assign_date" value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>"></div>
							<div class="form-group"><label class="form-label">Due Date</label><input type="date" class="form-control" name="due_date" required></div>
							<div class="form-group full-width" style="grid-column:1/-1"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3"></textarea></div>
						</div>
					</form>
				</div>
				<div class="iserp-modal-footer">
					<button class="iserp-btn btn-secondary" onclick="document.getElementById('add-hw-modal').style.display='none'">Cancel</button>
					<button class="iserp-btn btn-primary" onclick="submitModal('add-hw-form')">Save</button>
				</div>
			</div>
		</div>
		<?php
	}

	/** Render exams. */
	private function render_exams(): void {
		global $wpdb;
		$session_id = ERP_Helper::get_current_session_id();
		$exams = $wpdb->get_results( $wpdb->prepare( "SELECT e.*, s.name AS session_name FROM {$wpdb->prefix}erp_exams e LEFT JOIN {$wpdb->prefix}erp_sessions s ON e.session_id = s.id WHERE e.session_id = %d ORDER BY e.start_date ASC", $session_id ), ARRAY_A ) ?: [];

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">📋 Exams</h3>
				<button class="iserp-btn btn-primary" onclick="document.getElementById('add-exam-modal').style.display='flex'">➕ Add Exam</button>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Exam Name</th><th>Start</th><th>End</th><th>Actions</th></tr></thead>
					<tbody>
					<?php foreach ( $exams as $e ) : ?>
					<tr>
						<td style="font-weight:600"><?php echo esc_html( $e['name'] ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_date( $e['start_date'] ) ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_date( $e['end_date'] ) ); ?></td>
						<td>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-academics&tab=marks&exam_id=' . $e['id'] ) ); ?>" class="iserp-btn btn-sm btn-primary">📊 Enter Marks</a>
							<button class="iserp-btn btn-sm btn-danger iserp-delete-btn" data-action="iserp_delete_exam" data-id="<?php echo esc_attr( $e['id'] ); ?>" data-label="<?php echo esc_attr( $e['name'] ); ?>">🗑️</button>
						</td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div id="add-exam-modal" class="iserp-modal-overlay" style="display:none">
			<div class="iserp-modal" style="max-width:480px">
				<div class="iserp-modal-header"><h3>Add Exam</h3><button class="modal-close" onclick="document.getElementById('add-exam-modal').style.display='none'">✕</button></div>
				<div class="iserp-modal-body">
					<form id="add-exam-form">
						<input type="hidden" name="action" value="iserp_add_exam">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
						<input type="hidden" name="session_id" value="<?php echo esc_attr( $session_id ); ?>">
						<div class="form-group" style="margin-bottom:12px"><label class="form-label">Exam Name</label><input type="text" class="form-control" name="name" required placeholder="Unit Test 1, Mid-Term, Final…"></div>
						<div class="iserp-form-grid">
							<div class="form-group"><label class="form-label">Start Date</label><input type="date" class="form-control" name="start_date"></div>
							<div class="form-group"><label class="form-label">End Date</label><input type="date" class="form-control" name="end_date"></div>
						</div>
						<div class="form-group"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"></textarea></div>
					</form>
				</div>
				<div class="iserp-modal-footer">
					<button class="iserp-btn btn-secondary" onclick="document.getElementById('add-exam-modal').style.display='none'">Cancel</button>
					<button class="iserp-btn btn-primary" onclick="submitModal('add-exam-form')">Save</button>
				</div>
			</div>
		</div>
		<?php
	}

	/** Render marks entry. */
	private function render_marks(): void {
		global $wpdb;

		$exam_id    = isset( $_GET['exam_id'] ) ? (int) $_GET['exam_id'] : 0;
		$class_id   = isset( $_GET['class_id'] ) ? (int) $_GET['class_id'] : 0;
		$subject_id = isset( $_GET['subject_id'] ) ? (int) $_GET['subject_id'] : 0;
		$session_id = ERP_Helper::get_current_session_id();

		$exams   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}erp_exams WHERE session_id=%d", $session_id ), ARRAY_A ) ?: [];
		$classes = ERP_Helper::get_classes();
		$subjects = ERP_Helper::get_subjects();

		$students = [];
		if ( $exam_id && $class_id && $subject_id ) {
			$students = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT s.id, s.first_name, s.last_name, s.student_id, s.roll_number,
					        m.id AS mark_id, m.max_marks, m.marks, m.grade, m.remarks
					 FROM {$wpdb->prefix}erp_students s
					 LEFT JOIN {$wpdb->prefix}erp_marks m ON m.student_id = s.id AND m.exam_id = %d AND m.subject_id = %d
					 WHERE s.class_id = %d AND s.status = 'active'
					 ORDER BY s.roll_number ASC",
					$exam_id,
					$subject_id,
					$class_id
				),
				ARRAY_A
			) ?: [];
		}

		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">📊 Marks Entry</h3></div>
			<div class="iserp-card-body">
				<form method="GET" style="margin-bottom:16px">
					<input type="hidden" name="page" value="iserp-academics">
					<input type="hidden" name="tab" value="marks">
					<div style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
						<div class="form-group"><label class="form-label">Exam</label>
							<select class="form-control" name="exam_id">
								<option value="">— Select Exam —</option>
								<?php foreach ( $exams as $e ) : ?><option value="<?php echo esc_attr( $e['id'] ); ?>" <?php selected( $exam_id, $e['id'] ); ?>><?php echo esc_html( $e['name'] ); ?></option><?php endforeach; ?>
							</select>
						</div>
						<div class="form-group"><label class="form-label">Class</label>
							<select class="form-control" name="class_id">
								<option value="">— Select Class —</option>
								<?php foreach ( $classes as $c ) : ?><option value="<?php echo esc_attr( $c['id'] ); ?>" <?php selected( $class_id, $c['id'] ); ?>><?php echo esc_html( $c['name'] ); ?></option><?php endforeach; ?>
							</select>
						</div>
						<div class="form-group"><label class="form-label">Subject</label>
							<select class="form-control" name="subject_id">
								<option value="">— Select Subject —</option>
								<?php foreach ( $subjects as $sub ) : ?><option value="<?php echo esc_attr( $sub['id'] ); ?>" <?php selected( $subject_id, $sub['id'] ); ?>><?php echo esc_html( $sub['name'] ); ?></option><?php endforeach; ?>
							</select>
						</div>
						<button type="submit" class="iserp-btn btn-primary">Load Students</button>
					</div>
				</form>

				<?php if ( ! empty( $students ) ) : ?>
				<form id="marks-form">
					<input type="hidden" name="action" value="iserp_save_marks">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
					<input type="hidden" name="exam_id" value="<?php echo esc_attr( $exam_id ); ?>">
					<input type="hidden" name="subject_id" value="<?php echo esc_attr( $subject_id ); ?>">
					<input type="hidden" name="session_id" value="<?php echo esc_attr( $session_id ); ?>">

					<table class="iserp-table">
						<thead><tr><th>#</th><th>Student</th><th>Roll</th><th>Max Marks</th><th>Marks Obtained</th><th>Grade</th><th>Remarks</th></tr></thead>
						<tbody>
						<?php foreach ( $students as $i => $stu ) : ?>
						<tr>
							<td><?php echo esc_html( $i + 1 ); ?></td>
							<td style="font-weight:500"><?php echo esc_html( $stu['first_name'] . ' ' . $stu['last_name'] ); ?><br><code style="font-size:11px"><?php echo esc_html( $stu['student_id'] ); ?></code></td>
							<td><?php echo esc_html( $stu['roll_number'] ?: '—' ); ?></td>
							<td><input type="number" step="0.01" name="marks[<?php echo esc_attr( $stu['id'] ); ?>][max]" class="form-control" style="width:80px" value="<?php echo esc_attr( $stu['max_marks'] ?? '100' ); ?>"></td>
							<td><input type="number" step="0.01" name="marks[<?php echo esc_attr( $stu['id'] ); ?>][marks]" class="form-control" style="width:100px" value="<?php echo esc_attr( $stu['marks'] ?? '' ); ?>" onchange="calcGrade(this)"></td>
							<td><span id="grade-<?php echo esc_attr( $stu['id'] ); ?>" class="iserp-badge badge-info"><?php echo esc_html( $stu['grade'] ?: '—' ); ?></span></td>
							<td><input type="text" name="marks[<?php echo esc_attr( $stu['id'] ); ?>][remarks]" class="form-control" style="width:120px" value="<?php echo esc_attr( $stu['remarks'] ?? '' ); ?>"></td>
						</tr>
						<?php endforeach; ?>
						</tbody>
					</table>

					<div style="margin-top:16px">
						<button type="button" class="iserp-btn btn-primary" onclick="saveMarks()">💾 Save Marks</button>
					</div>
				</form>

				<script>
				function calcGrade(input) {
					var row = input.closest('tr');
					var marks = parseFloat(input.value || 0);
					var maxEl = row.querySelector('input[name*="[max]"]');
					var max = parseFloat(maxEl ? maxEl.value : 100);
					var pct = max > 0 ? (marks / max) * 100 : 0;
					var grade = pct >= 90 ? 'A+' : pct >= 80 ? 'A' : pct >= 70 ? 'B+' : pct >= 60 ? 'B' : pct >= 50 ? 'C+' : pct >= 40 ? 'C' : pct >= 33 ? 'D' : 'F';
					var id = input.name.match(/marks\[(\d+)\]/)[1];
					document.getElementById('grade-' + id).textContent = grade;
				}

				function saveMarks() {
					var data = new FormData(document.getElementById('marks-form'));
					fetch(window.iserpData.ajaxUrl, { method: 'POST', body: data })
						.then(r => r.json())
						.then(res => {
							if (res.success) ISERP.toast(res.data.message, 'success');
							else ISERP.toast(res.data?.message || 'Error', 'error');
						});
				}
				</script>
				<?php elseif ( $exam_id && $class_id && $subject_id ) : ?>
				<p class="text-muted">No students found.</p>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/** Render grade configuration. */
	private function render_grades(): void {
		$grades = [
			[ 'A+', '90–100', 'Outstanding' ],
			[ 'A',  '80–89',  'Excellent' ],
			[ 'B+', '70–79',  'Very Good' ],
			[ 'B',  '60–69',  'Good' ],
			[ 'C+', '50–59',  'Above Average' ],
			[ 'C',  '40–49',  'Average' ],
			[ 'D',  '33–39',  'Below Average' ],
			[ 'F',  '0–32',   'Fail' ],
		];
		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">🏆 Grading Scale</h3></div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Grade</th><th>Percentage Range</th><th>Remark</th></tr></thead>
					<tbody>
					<?php foreach ( $grades as $g ) : ?>
					<tr>
						<td><span class="iserp-badge badge-info" style="font-size:14px"><?php echo esc_html( $g[0] ); ?></span></td>
						<td><?php echo esc_html( $g[1] ); ?>%</td>
						<td><?php echo esc_html( $g[2] ); ?></td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	// ── Static CRUD methods ────────────────────────────────────

	/**
	 * Save marks.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	public static function save_marks( array $data ): array {
		global $wpdb;

		$exam_id    = (int) ( $data['exam_id'] ?? 0 );
		$subject_id = (int) ( $data['subject_id'] ?? 0 );
		$session_id = (int) ( $data['session_id'] ?? 0 );
		$marks_data = $data['marks'] ?? [];

		foreach ( $marks_data as $student_id => $info ) {
			$student_id = (int) $student_id;
			$marks      = isset( $info['marks'] ) && '' !== $info['marks'] ? (float) $info['marks'] : null;
			$max_marks  = (float) ( $info['max'] ?? 100 );
			$grade      = null;
			$remarks    = ERP_Security::sanitize_text( $info['remarks'] ?? '' );

			if ( null !== $marks ) {
				$pct   = $max_marks > 0 ? ( $marks / $max_marks ) * 100 : 0;
				$grade = ERP_Helper::calculate_grade( $pct );
			}

			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$wpdb->prefix}erp_marks (exam_id, student_id, subject_id, session_id, max_marks, marks, grade, remarks, entered_by)
					 VALUES (%d, %d, %d, %d, %f, %f, %s, %s, %d)
					 ON DUPLICATE KEY UPDATE max_marks=VALUES(max_marks), marks=VALUES(marks), grade=VALUES(grade), remarks=VALUES(remarks), entered_by=VALUES(entered_by)",
					$exam_id,
					$student_id,
					$subject_id,
					$session_id,
					$max_marks,
					$marks ?? 0,
					$grade ?? '',
					$remarks,
					get_current_user_id()
				)
			);
		}

		return [ 'success' => true, 'message' => 'Marks saved for ' . count( $marks_data ) . ' students.' ];
	}
}
