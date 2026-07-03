<?php
/**
 * Student management — CRUD, search, promotion, transfer.
 *
 * @package IndoSchoolERP\Modules\Students
 */

namespace IndoSchoolERP\Modules\Students;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use IndoSchoolERP\Core\ERP_Security;
use IndoSchoolERP\Core\ERP_Helper;
use IndoSchoolERP\Core\ERP_Audit_Log;
use IndoSchoolERP\Core\ERP_Mailer;

/**
 * Class Students
 */
class Students {

	/**
	 * Render the students page.
	 *
	 * @param string $action Current action.
	 * @param string $tab    Current tab.
	 */
	public function render( string $action = 'list', string $tab = '' ): void {
		ERP_Security::check_capability( 'iserp_view_students' );

		if ( 'add' === $action || ( 'edit' === $action && isset( $_GET['id'] ) ) ) {
			$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
			$this->render_form( $id );
			return;
		}

		if ( 'view' === $action && isset( $_GET['id'] ) ) {
			$this->render_profile( (int) $_GET['id'] );
			return;
		}

		if ( 'promote' === $action ) {
			$this->render_promotion();
			return;
		}

		$this->render_list( $tab );
	}

	/**
	 * Render the student list page.
	 *
	 * @param string $tab Active tab.
	 */
	private function render_list( string $tab ): void {
		global $wpdb;

		// Filters.
		$search     = isset( $_GET['search'] ) ? ERP_Security::sanitize_text( $_GET['search'] ) : '';
		$class_id   = isset( $_GET['class_id'] ) ? (int) $_GET['class_id'] : 0;
		$section_id = isset( $_GET['section_id'] ) ? (int) $_GET['section_id'] : 0;
		$session_id = isset( $_GET['session_id'] ) ? (int) $_GET['session_id'] : ERP_Helper::get_current_session_id();
		$status     = isset( $_GET['status'] ) ? ERP_Security::sanitize_text( $_GET['status'] ) : 'active';
		$per_page   = 25;
		$paged      = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;
		$offset     = ( $paged - 1 ) * $per_page;

		// Build query.
		$where  = [ '1=1' ];
		$params = [];

		if ( $search ) {
			$like     = '%' . $wpdb->esc_like( $search ) . '%';
			$where[]  = "(s.first_name LIKE %s OR s.last_name LIKE %s OR s.student_id LIKE %s OR s.admission_number LIKE %s OR s.mobile LIKE %s)";
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		if ( $class_id ) { $where[] = 's.class_id = ' . $class_id; }
		if ( $section_id ) { $where[] = 's.section_id = ' . $section_id; }
		if ( $session_id ) { $where[] = 's.session_id = ' . $session_id; }
		if ( $status ) { $where[] = "s.status = '" . esc_sql( $status ) . "'"; }

		$where_sql = implode( ' AND ', $where );

		$total = (int) $wpdb->get_var(
			$params
				? $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_students s WHERE {$where_sql}", ...$params )
				: "SELECT COUNT(*) FROM {$wpdb->prefix}erp_students s WHERE {$where_sql}"
		);

		$base_query = "SELECT s.*, c.name AS class_name, sec.name AS section_name
					   FROM {$wpdb->prefix}erp_students s
					   LEFT JOIN {$wpdb->prefix}erp_classes c ON s.class_id = c.id
					   LEFT JOIN {$wpdb->prefix}erp_sections sec ON s.section_id = sec.id
					   WHERE {$where_sql}
					   ORDER BY s.id DESC
					   LIMIT {$per_page} OFFSET {$offset}";

		$students = $params
			? $wpdb->get_results( $wpdb->prepare( $base_query, ...$params ), ARRAY_A )
			: $wpdb->get_results( $base_query, ARRAY_A );

		$classes  = ERP_Helper::get_classes();
		$sessions = ERP_Helper::get_sessions();
		$sections = $class_id ? ERP_Helper::get_sections( $class_id ) : [];

		$base_url    = admin_url( 'admin.php?page=iserp-students' );
		$pagination  = ERP_Helper::paginate( $total, $per_page, $paged, $base_url );
		$add_url     = admin_url( 'admin.php?page=iserp-students&action=add' );

		?>
		<div class="iserp-page-header">
			<div>
				<h1 class="iserp-page-title">👤 Students</h1>
				<div class="iserp-breadcrumb">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-dashboard' ) ); ?>">Dashboard</a> › Students
				</div>
			</div>
			<div class="btn-group">
				<?php if ( current_user_can( 'iserp_add_students' ) ) : ?>
				<a href="<?php echo esc_url( $add_url ); ?>" class="iserp-btn btn-primary">➕ Add Student</a>
				<?php endif; ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-students&action=promote' ) ); ?>" class="iserp-btn btn-secondary">⬆️ Promote</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-reports&tab=students' ) ); ?>" class="iserp-btn btn-secondary">📊 Reports</a>
				<a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=iserp_export_students&nonce=' . wp_create_nonce( 'iserp_ajax' ) . '&class_id=' . $class_id . '&status=' . $status ) ); ?>" class="iserp-btn btn-secondary">⬇️ Export CSV</a>
			</div>
		</div>

		<!-- Filters -->
		<div class="iserp-card">
			<div class="iserp-card-body" style="padding:16px 20px">
				<form method="GET" action="">
					<input type="hidden" name="page" value="iserp-students">
					<div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
						<div class="iserp-search-box" style="max-width:280px">
							<input type="text" name="search" placeholder="Search name, ID, mobile…" value="<?php echo esc_attr( $search ); ?>">
						</div>

						<select name="class_id" class="form-control" style="width:auto" onchange="this.form.submit()">
							<option value="">All Classes</option>
							<?php foreach ( $classes as $c ) : ?>
							<option value="<?php echo esc_attr( $c['id'] ); ?>" <?php selected( $class_id, $c['id'] ); ?>><?php echo esc_html( $c['name'] ); ?></option>
							<?php endforeach; ?>
						</select>

						<?php if ( $sections ) : ?>
						<select name="section_id" class="form-control" style="width:auto">
							<option value="">All Sections</option>
							<?php foreach ( $sections as $sec ) : ?>
							<option value="<?php echo esc_attr( $sec['id'] ); ?>" <?php selected( $section_id, $sec['id'] ); ?>><?php echo esc_html( $sec['name'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<?php endif; ?>

						<select name="session_id" class="form-control" style="width:auto">
							<?php foreach ( $sessions as $ses ) : ?>
							<option value="<?php echo esc_attr( $ses['id'] ); ?>" <?php selected( $session_id, $ses['id'] ); ?>><?php echo esc_html( $ses['name'] ); ?></option>
							<?php endforeach; ?>
						</select>

						<select name="status" class="form-control" style="width:auto">
							<option value="">All Status</option>
							<option value="active" <?php selected( $status, 'active' ); ?>>Active</option>
							<option value="inactive" <?php selected( $status, 'inactive' ); ?>>Inactive</option>
							<option value="transferred" <?php selected( $status, 'transferred' ); ?>>Transferred</option>
							<option value="alumni" <?php selected( $status, 'alumni' ); ?>>Alumni</option>
						</select>

						<button type="submit" class="iserp-btn btn-primary">🔍 Filter</button>
						<a href="<?php echo esc_url( $base_url ); ?>" class="iserp-btn btn-secondary">✕ Clear</a>
					</div>
				</form>
			</div>
		</div>

		<!-- Table -->
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">All Students <span class="iserp-badge badge-info" style="margin-left:8px"><?php echo esc_html( $total ); ?></span></h3>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead>
						<tr>
							<th>Photo</th>
							<th>Student ID</th>
							<th>Name</th>
							<th>Class / Section</th>
							<th>Father's Name</th>
							<th>Mobile</th>
							<th>DOB</th>
							<th>Status</th>
							<th>Actions</th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $students ) ) : ?>
						<tr>
							<td colspan="9">
								<div class="iserp-empty-state">
									<div class="empty-icon">👤</div>
									<h3>No Students Found</h3>
									<p>No students match your search criteria.</p>
									<?php if ( current_user_can( 'iserp_add_students' ) ) : ?>
									<a href="<?php echo esc_url( $add_url ); ?>" class="iserp-btn btn-primary">➕ Add First Student</a>
									<?php endif; ?>
								</div>
							</td>
						</tr>
						<?php else : ?>
						<?php foreach ( $students as $student ) : ?>
						<tr>
							<td>
								<?php if ( $student['photo'] ) : ?>
								<img src="<?php echo esc_url( $student['photo'] ); ?>" alt="" style="width:36px;height:36px;border-radius:50%;object-fit:cover">
								<?php else : ?>
								<div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#4f46e5,#0ea5e9);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:14px"><?php echo esc_html( mb_strtoupper( mb_substr( $student['first_name'], 0, 1 ) ) ); ?></div>
								<?php endif; ?>
							</td>
							<td><code style="font-size:12px"><?php echo esc_html( $student['student_id'] ); ?></code></td>
							<td>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-students&action=view&id=' . $student['id'] ) ); ?>" style="font-weight:600;color:var(--iserp-primary);text-decoration:none">
									<?php echo esc_html( ERP_Helper::student_full_name( $student ) ); ?>
								</a>
								<div style="font-size:11px;color:var(--text-muted)">Adm: <?php echo esc_html( $student['admission_number'] ); ?></div>
							</td>
							<td>
								<?php echo esc_html( $student['class_name'] ?? '—' ); ?>
								<?php if ( $student['section_name'] ) : ?>
								<span class="iserp-badge badge-muted" style="margin-left:4px"><?php echo esc_html( $student['section_name'] ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $student['father_name'] ?: '—' ); ?></td>
							<td><?php echo esc_html( $student['mobile'] ?: '—' ); ?></td>
							<td><?php echo esc_html( ERP_Helper::format_date( $student['dob'] ) ); ?></td>
							<td>
								<?php
								$status_badge = [
									'active'      => 'badge-success',
									'inactive'    => 'badge-muted',
									'transferred' => 'badge-warning',
									'alumni'      => 'badge-purple',
								];
								$badge_cls = $status_badge[ $student['status'] ] ?? 'badge-muted';
								?>
								<span class="iserp-badge <?php echo esc_attr( $badge_cls ); ?>"><?php echo esc_html( ucfirst( $student['status'] ) ); ?></span>
							</td>
							<td>
								<div class="btn-group">
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-students&action=view&id=' . $student['id'] ) ); ?>" class="iserp-btn btn-sm btn-secondary" title="View Profile">👁️</a>
									<?php if ( current_user_can( 'iserp_edit_students' ) ) : ?>
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-students&action=edit&id=' . $student['id'] ) ); ?>" class="iserp-btn btn-sm btn-primary" title="Edit">✏️</a>
									<?php endif; ?>
									<?php if ( current_user_can( 'iserp_delete_students' ) ) : ?>
									<button
										class="iserp-btn btn-sm btn-danger iserp-delete-btn"
										data-action="iserp_delete_student"
										data-id="<?php echo esc_attr( $student['id'] ); ?>"
										data-label="<?php echo esc_attr( ERP_Helper::student_full_name( $student ) ); ?>"
										title="Delete"
									>🗑️</button>
									<?php endif; ?>
								</div>
							</td>
						</tr>
						<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<?php if ( $pagination['pages'] > 1 ) : ?>
			<div style="padding:0 20px 16px"><?php echo wp_kses_post( $pagination['html'] ); ?></div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render the add/edit student form.
	 *
	 * @param int $id Student ID (0 = add new).
	 */
	private function render_form( int $id = 0 ): void {
		ERP_Security::check_capability( $id ? 'iserp_edit_students' : 'iserp_add_students' );

		$student  = [];
		$is_edit  = $id > 0;

		if ( $is_edit ) {
			global $wpdb;
			$student = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$wpdb->prefix}erp_students WHERE id = %d",
					$id
				),
				ARRAY_A
			);

			if ( ! $student ) {
				echo '<div class="iserp-alert alert-danger">Student not found.</div>';
				return;
			}
		}

		$classes  = ERP_Helper::get_classes();
		$sessions = ERP_Helper::get_sessions();
		$sections = isset( $student['class_id'] ) ? ERP_Helper::get_sections( (int) $student['class_id'] ) : [];

		$title   = $is_edit ? '✏️ Edit Student: ' . ERP_Helper::student_full_name( $student ) : '➕ Add New Student';
		$nonce   = wp_create_nonce( 'iserp_ajax' );
		$form_action = $is_edit ? 'iserp_update_student' : 'iserp_add_student';

		?>
		<div class="iserp-page-header">
			<div>
				<h1 class="iserp-page-title"><?php echo esc_html( $title ); ?></h1>
				<div class="iserp-breadcrumb">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-dashboard' ) ); ?>">Dashboard</a> ›
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-students' ) ); ?>">Students</a> ›
					<?php echo esc_html( $is_edit ? 'Edit' : 'Add' ); ?>
				</div>
			</div>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-students' ) ); ?>" class="iserp-btn btn-secondary">← Back</a>
		</div>

		<form class="iserp-ajax-form" data-action="<?php echo esc_attr( $form_action ); ?>" enctype="multipart/form-data">
			<?php if ( $is_edit ) : ?>
				<input type="hidden" name="student_id" value="<?php echo esc_attr( $id ); ?>">
			<?php endif; ?>
			<input type="hidden" name="nonce" value="<?php echo esc_attr( $nonce ); ?>">

			<!-- Personal Info -->
			<div class="iserp-card">
				<div class="iserp-card-header">
					<h3 class="iserp-card-title">👤 Personal Information</h3>
				</div>
				<div class="iserp-card-body">
					<div style="display:flex;gap:24px;flex-wrap:wrap;margin-bottom:24px;align-items:flex-start">
						<!-- Photo Upload -->
						<div style="text-align:center">
							<div style="width:110px;height:110px;border-radius:12px;overflow:hidden;border:3px solid var(--iserp-primary);background:var(--bg-hover);display:flex;align-items:center;justify-content:center;margin:0 auto 12px">
								<img id="photo-preview" src="<?php echo $student['photo'] ? esc_url( $student['photo'] ) : ''; ?>" style="width:100%;height:100%;object-fit:cover;<?php echo $student['photo'] ? '' : 'display:none'; ?>">
								<?php if ( ! isset( $student['photo'] ) || ! $student['photo'] ) : ?>
								<span style="font-size:36px">📷</span>
								<?php endif; ?>
							</div>
							<label for="student_photo" class="iserp-btn btn-secondary btn-sm" style="cursor:pointer">Upload Photo</label>
							<input type="file" id="student_photo" name="student_photo" accept="image/*" style="display:none">
						</div>

						<!-- Core fields -->
						<div style="flex:1">
							<div class="iserp-form-grid">
								<div class="form-group">
									<label class="form-label">First Name <span class="required">*</span></label>
									<input type="text" class="form-control" name="first_name" value="<?php echo esc_attr( $student['first_name'] ?? '' ); ?>" required>
								</div>
								<div class="form-group">
									<label class="form-label">Last Name <span class="required">*</span></label>
									<input type="text" class="form-control" name="last_name" value="<?php echo esc_attr( $student['last_name'] ?? '' ); ?>" required>
								</div>
								<div class="form-group">
									<label class="form-label">Date of Birth</label>
									<input type="date" class="form-control iserp-datepicker" name="dob" value="<?php echo esc_attr( $student['dob'] ?? '' ); ?>">
								</div>
								<div class="form-group">
									<label class="form-label">Gender</label>
									<select class="form-control" name="gender">
										<option value="male" <?php selected( $student['gender'] ?? '', 'male' ); ?>>Male</option>
										<option value="female" <?php selected( $student['gender'] ?? '', 'female' ); ?>>Female</option>
										<option value="other" <?php selected( $student['gender'] ?? '', 'other' ); ?>>Other</option>
									</select>
								</div>
								<div class="form-group">
									<label class="form-label">Blood Group</label>
									<select class="form-control" name="blood_group">
										<option value="">— Select —</option>
										<?php foreach ( [ 'A+','A-','B+','B-','AB+','AB-','O+','O-' ] as $bg ) : ?>
										<option value="<?php echo esc_attr( $bg ); ?>" <?php selected( $student['blood_group'] ?? '', $bg ); ?>><?php echo esc_html( $bg ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
								<div class="form-group">
									<label class="form-label">Aadhaar Number</label>
									<input type="text" class="form-control" name="aadhaar_number" value="<?php echo esc_attr( $student['aadhaar_number'] ?? '' ); ?>" maxlength="12" pattern="\d{12}">
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>

			<!-- Academic Info -->
			<div class="iserp-card">
				<div class="iserp-card-header">
					<h3 class="iserp-card-title">📚 Academic Information</h3>
				</div>
				<div class="iserp-card-body">
					<div class="iserp-form-grid">
						<div class="form-group">
							<label class="form-label">Academic Session <span class="required">*</span></label>
							<select class="form-control" name="session_id" required>
								<option value="">— Select Session —</option>
								<?php foreach ( $sessions as $s ) : ?>
								<option value="<?php echo esc_attr( $s['id'] ); ?>" <?php selected( $student['session_id'] ?? ERP_Helper::get_current_session_id(), $s['id'] ); ?>><?php echo esc_html( $s['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="form-group">
							<label class="form-label">Class <span class="required">*</span></label>
							<select class="form-control iserp-class-select" name="class_id" data-section-target="#section-select" required>
								<option value="">— Select Class —</option>
								<?php foreach ( $classes as $c ) : ?>
								<option value="<?php echo esc_attr( $c['id'] ); ?>" <?php selected( $student['class_id'] ?? '', $c['id'] ); ?>><?php echo esc_html( $c['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="form-group">
							<label class="form-label">Section</label>
							<select class="form-control" name="section_id" id="section-select">
								<option value="">— Select Section —</option>
								<?php foreach ( $sections as $sec ) : ?>
								<option value="<?php echo esc_attr( $sec['id'] ); ?>" <?php selected( $student['section_id'] ?? '', $sec['id'] ); ?>><?php echo esc_html( $sec['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="form-group">
							<label class="form-label">Admission Date</label>
							<input type="date" class="form-control iserp-datepicker" name="admission_date" value="<?php echo esc_attr( $student['admission_date'] ?? gmdate( 'Y-m-d' ) ); ?>">
						</div>
						<div class="form-group">
							<label class="form-label">Roll Number</label>
							<input type="text" class="form-control" name="roll_number" value="<?php echo esc_attr( $student['roll_number'] ?? '' ); ?>">
						</div>
						<div class="form-group">
							<label class="form-label">Previous School</label>
							<input type="text" class="form-control" name="previous_school" value="<?php echo esc_attr( $student['previous_school'] ?? '' ); ?>">
						</div>
					</div>

					<div class="iserp-form-grid-3" style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-top:8px">
						<div class="form-group">
							<label class="form-label">Transport</label>
							<select class="form-control" name="transport">
								<option value="0" <?php selected( $student['transport'] ?? 0, 0 ); ?>>No</option>
								<option value="1" <?php selected( $student['transport'] ?? 0, 1 ); ?>>Yes</option>
							</select>
						</div>
						<div class="form-group">
							<label class="form-label">Hostel</label>
							<select class="form-control" name="hostel">
								<option value="0" <?php selected( $student['hostel'] ?? 0, 0 ); ?>>No</option>
								<option value="1" <?php selected( $student['hostel'] ?? 0, 1 ); ?>>Yes</option>
							</select>
						</div>
						<div class="form-group">
							<label class="form-label">Status</label>
							<select class="form-control" name="status">
								<option value="active" <?php selected( $student['status'] ?? 'active', 'active' ); ?>>Active</option>
								<option value="inactive" <?php selected( $student['status'] ?? '', 'inactive' ); ?>>Inactive</option>
								<option value="transferred" <?php selected( $student['status'] ?? '', 'transferred' ); ?>>Transferred</option>
								<option value="alumni" <?php selected( $student['status'] ?? '', 'alumni' ); ?>>Alumni</option>
							</select>
						</div>
					</div>
				</div>
			</div>

			<!-- Family Info -->
			<div class="iserp-card">
				<div class="iserp-card-header">
					<h3 class="iserp-card-title">👨‍👩‍👧 Family Information</h3>
				</div>
				<div class="iserp-card-body">
					<div class="iserp-form-grid">
						<div class="form-group">
							<label class="form-label">Father's Name</label>
							<input type="text" class="form-control" name="father_name" value="<?php echo esc_attr( $student['father_name'] ?? '' ); ?>">
						</div>
						<div class="form-group">
							<label class="form-label">Mother's Name</label>
							<input type="text" class="form-control" name="mother_name" value="<?php echo esc_attr( $student['mother_name'] ?? '' ); ?>">
						</div>
						<div class="form-group">
							<label class="form-label">Guardian Name</label>
							<input type="text" class="form-control" name="guardian_name" value="<?php echo esc_attr( $student['guardian_name'] ?? '' ); ?>">
						</div>
						<div class="form-group">
							<label class="form-label">Guardian Relation</label>
							<input type="text" class="form-control" name="guardian_relation" value="<?php echo esc_attr( $student['guardian_relation'] ?? '' ); ?>">
						</div>
						<div class="form-group">
							<label class="form-label">Mobile <span class="required">*</span></label>
							<input type="tel" class="form-control" name="mobile" value="<?php echo esc_attr( $student['mobile'] ?? '' ); ?>" maxlength="15">
						</div>
						<div class="form-group">
							<label class="form-label">Email</label>
							<input type="email" class="form-control" name="email" value="<?php echo esc_attr( $student['email'] ?? '' ); ?>">
						</div>
						<div class="form-group">
							<label class="form-label">Emergency Contact</label>
							<input type="tel" class="form-control" name="emergency_contact" value="<?php echo esc_attr( $student['emergency_contact'] ?? '' ); ?>">
						</div>
						<div class="form-group">
							<label class="form-label">Emergency Contact Name</label>
							<input type="text" class="form-control" name="emergency_name" value="<?php echo esc_attr( $student['emergency_name'] ?? '' ); ?>">
						</div>
						<div class="form-group">
							<label class="form-label">Pickup Person</label>
							<input type="text" class="form-control" name="pickup_person" value="<?php echo esc_attr( $student['pickup_person'] ?? '' ); ?>">
						</div>
					</div>
				</div>
			</div>

			<!-- Address -->
			<div class="iserp-card">
				<div class="iserp-card-header">
					<h3 class="iserp-card-title">🏠 Address</h3>
				</div>
				<div class="iserp-card-body">
					<div class="iserp-form-grid">
						<div class="form-group full-width" style="grid-column:1/-1">
							<label class="form-label">Address</label>
							<textarea class="form-control" name="address" rows="2"><?php echo esc_textarea( $student['address'] ?? '' ); ?></textarea>
						</div>
						<div class="form-group">
							<label class="form-label">City</label>
							<input type="text" class="form-control" name="city" value="<?php echo esc_attr( $student['city'] ?? '' ); ?>">
						</div>
						<div class="form-group">
							<label class="form-label">State</label>
							<input type="text" class="form-control" name="state" value="<?php echo esc_attr( $student['state'] ?? 'Uttar Pradesh' ); ?>">
						</div>
						<div class="form-group">
							<label class="form-label">PIN Code</label>
							<input type="text" class="form-control" name="pin_code" value="<?php echo esc_attr( $student['pin_code'] ?? '' ); ?>" maxlength="6" pattern="\d{6}">
						</div>
					</div>
				</div>
			</div>

			<!-- Medical & Notes -->
			<div class="iserp-card">
				<div class="iserp-card-header">
					<h3 class="iserp-card-title">🏥 Medical Information</h3>
				</div>
				<div class="iserp-card-body">
					<div class="iserp-form-grid">
						<div class="form-group full-width" style="grid-column:1/-1">
							<label class="form-label">Medical Notes / Allergies</label>
							<textarea class="form-control" name="medical_notes" rows="3"><?php echo esc_textarea( $student['medical_notes'] ?? '' ); ?></textarea>
						</div>
						<div class="form-group full-width" style="grid-column:1/-1">
							<label class="form-label">Vaccination Records</label>
							<textarea class="form-control" name="vaccination_records" rows="2"><?php echo esc_textarea( $student['vaccination_records'] ?? '' ); ?></textarea>
						</div>
					</div>
				</div>
			</div>

			<!-- Document Upload -->
			<div class="iserp-card">
				<div class="iserp-card-header">
					<h3 class="iserp-card-title">📎 Documents</h3>
				</div>
				<div class="iserp-card-body">
					<div class="iserp-form-grid">
						<div class="form-group">
							<label class="form-label">Birth Certificate</label>
							<input type="file" class="form-control" name="doc_birth_certificate" accept=".pdf,.jpg,.jpeg,.png">
						</div>
						<div class="form-group">
							<label class="form-label">Aadhaar Card</label>
							<input type="file" class="form-control" name="doc_aadhaar" accept=".pdf,.jpg,.jpeg,.png">
						</div>
						<div class="form-group">
							<label class="form-label">Transfer Certificate</label>
							<input type="file" class="form-control" name="doc_tc" accept=".pdf,.jpg,.jpeg,.png">
						</div>
						<div class="form-group">
							<label class="form-label">Medical Records</label>
							<input type="file" class="form-control" name="doc_medical" accept=".pdf,.jpg,.jpeg,.png">
						</div>
					</div>
				</div>
			</div>

			<!-- Form Actions -->
			<div class="iserp-card">
				<div class="iserp-card-body">
					<div class="form-actions">
						<button type="submit" class="iserp-btn btn-primary btn-lg">
							<?php echo $is_edit ? '💾 Update Student' : '✅ Save Student'; ?>
						</button>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-students' ) ); ?>" class="iserp-btn btn-secondary btn-lg">Cancel</a>
					</div>
				</div>
			</div>
		</form>
		<?php
	}

	/**
	 * Render the student profile page.
	 *
	 * @param int $id Student ID.
	 */
	private function render_profile( int $id ): void {
		global $wpdb;

		$student = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT s.*, c.name AS class_name, sec.name AS section_name, ses.name AS session_name
				 FROM {$wpdb->prefix}erp_students s
				 LEFT JOIN {$wpdb->prefix}erp_classes c ON s.class_id = c.id
				 LEFT JOIN {$wpdb->prefix}erp_sections sec ON s.section_id = sec.id
				 LEFT JOIN {$wpdb->prefix}erp_sessions ses ON s.session_id = ses.id
				 WHERE s.id = %d",
				$id
			),
			ARRAY_A
		);

		if ( ! $student ) {
			echo '<div class="iserp-alert alert-danger">Student not found.</div>';
			return;
		}

		// Get recent attendance.
		$attendance = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}erp_attendance
				 WHERE student_id = %d ORDER BY date DESC LIMIT 30",
				$id
			),
			ARRAY_A
		) ?: [];

		// Get fee history.
		$fees = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}erp_fee_collections
				 WHERE student_id = %d ORDER BY payment_date DESC LIMIT 10",
				$id
			),
			ARRAY_A
		) ?: [];

		// Calculate attendance stats.
		$att_present = count( array_filter( $attendance, fn($a) => 'present' === $a['status'] ) );
		$att_total   = count( $attendance );
		$att_pct     = $att_total ? round( ( $att_present / $att_total ) * 100 ) : 0;

		// Docs.
		$docs = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}erp_documents WHERE entity_type = 'student' AND entity_id = %d",
				$id
			),
			ARRAY_A
		) ?: [];

		$audit = \IndoSchoolERP\Core\ERP_Audit_Log::get_for_object( 'student', $id );

		?>
		<div class="iserp-page-header">
			<div>
				<h1 class="iserp-page-title">👤 Student Profile</h1>
				<div class="iserp-breadcrumb">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-dashboard' ) ); ?>">Dashboard</a> ›
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-students' ) ); ?>">Students</a> ›
					<?php echo esc_html( ERP_Helper::student_full_name( $student ) ); ?>
				</div>
			</div>
			<div class="btn-group">
				<?php if ( current_user_can( 'iserp_edit_students' ) ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-students&action=edit&id=' . $id ) ); ?>" class="iserp-btn btn-primary">✏️ Edit</a>
				<?php endif; ?>
				<a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=iserp_download_idcard&id=' . $id . '&nonce=' . wp_create_nonce( 'iserp_ajax' ) ) ); ?>" class="iserp-btn btn-secondary">🆔 ID Card</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-students' ) ); ?>" class="iserp-btn btn-secondary">← Back</a>
			</div>
		</div>

		<!-- Profile Header Card -->
		<div class="iserp-card">
			<div class="iserp-card-body">
				<div class="student-profile-header">
					<div class="student-photo-wrapper">
						<?php if ( $student['photo'] ) : ?>
						<img src="<?php echo esc_url( $student['photo'] ); ?>" alt="">
						<?php else : ?>
						<span><?php echo esc_html( mb_strtoupper( mb_substr( $student['first_name'], 0, 1 ) ) ); ?></span>
						<?php endif; ?>
					</div>
					<div class="student-profile-info">
						<div class="student-id-badge"><?php echo esc_html( $student['student_id'] ); ?></div>
						<h2><?php echo esc_html( ERP_Helper::student_full_name( $student ) ); ?></h2>
						<div class="profile-meta">
							<div class="profile-meta-item">🏫 <?php echo esc_html( $student['class_name'] . ' ' . ( $student['section_name'] ? '— ' . $student['section_name'] : '' ) ); ?></div>
							<div class="profile-meta-item">📅 <?php echo esc_html( $student['session_name'] ?? ERP_Helper::get_setting( 'academic_year' ) ); ?></div>
							<div class="profile-meta-item">📋 Adm: <?php echo esc_html( $student['admission_number'] ); ?></div>
							<div class="profile-meta-item">🎂 <?php echo esc_html( ERP_Helper::format_date( $student['dob'] ) ); ?> (<?php echo esc_html( ERP_Helper::calculate_age( $student['dob'] ) ); ?>)</div>
						</div>
					</div>
					<div style="margin-left:auto;text-align:center">
						<?php
						$qr = ERP_Helper::qr_code_url( $student['student_id'] . '|' . ERP_Helper::student_full_name( $student ), 120 );
						?>
						<img src="<?php echo esc_url( $qr ); ?>" alt="QR Code" style="border:1px solid var(--border-color);border-radius:8px">
						<div style="font-size:11px;color:var(--text-muted);margin-top:4px">QR Code</div>
					</div>
				</div>
			</div>
		</div>

		<!-- Detail Tabs -->
		<div class="iserp-tabs">
			<a class="iserp-tab active" href="?page=iserp-students&action=view&id=<?php echo esc_attr( $id ); ?>&vtab=info">📋 Details</a>
			<a class="iserp-tab" href="?page=iserp-students&action=view&id=<?php echo esc_attr( $id ); ?>&vtab=attendance">✅ Attendance</a>
			<a class="iserp-tab" href="?page=iserp-students&action=view&id=<?php echo esc_attr( $id ); ?>&vtab=fees">💰 Fees</a>
			<a class="iserp-tab" href="?page=iserp-students&action=view&id=<?php echo esc_attr( $id ); ?>&vtab=docs">📎 Documents</a>
			<a class="iserp-tab" href="?page=iserp-students&action=view&id=<?php echo esc_attr( $id ); ?>&vtab=logs">🕓 Activity</a>
		</div>

		<?php $vtab = isset( $_GET['vtab'] ) ? sanitize_key( $_GET['vtab'] ) : 'info'; ?>

		<?php if ( 'info' === $vtab ) : ?>
		<!-- Personal Details -->
		<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
			<div class="iserp-card">
				<div class="iserp-card-header"><h3 class="iserp-card-title">👤 Personal</h3></div>
				<div class="iserp-card-body">
					<?php
					$fields = [
						'Gender'       => ucfirst( $student['gender'] ),
						'Blood Group'  => $student['blood_group'] ?: '—',
						'Aadhaar'      => $student['aadhaar_number'] ?: '—',
						'Mobile'       => $student['mobile'] ?: '—',
						'Email'        => $student['email'] ?: '—',
						'Address'      => trim( ( $student['address'] ?? '' ) . ' ' . ( $student['city'] ?? '' ) . ' ' . ( $student['state'] ?? '' ) . ' ' . ( $student['pin_code'] ?? '' ) ) ?: '—',
					];
					foreach ( $fields as $label => $value ) :
					?>
					<div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border-color);font-size:13.5px">
						<span style="color:var(--text-secondary)"><?php echo esc_html( $label ); ?></span>
						<span style="font-weight:500"><?php echo esc_html( $value ); ?></span>
					</div>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="iserp-card">
				<div class="iserp-card-header"><h3 class="iserp-card-title">👨‍👩‍👧 Family</h3></div>
				<div class="iserp-card-body">
					<?php
					$ffields = [
						"Father's Name"  => $student['father_name'] ?: '—',
						"Mother's Name"  => $student['mother_name'] ?: '—',
						'Guardian'       => ( $student['guardian_name'] ?: '—' ) . ( $student['guardian_relation'] ? ' (' . $student['guardian_relation'] . ')' : '' ),
						'Emergency No.'  => $student['emergency_contact'] ?: '—',
						'Emergency Name' => $student['emergency_name'] ?: '—',
						'Pickup Person'  => $student['pickup_person'] ?: '—',
						'Medical Notes'  => $student['medical_notes'] ?: '—',
					];
					foreach ( $ffields as $label => $value ) :
					?>
					<div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border-color);font-size:13.5px">
						<span style="color:var(--text-secondary)"><?php echo esc_html( $label ); ?></span>
						<span style="font-weight:500"><?php echo esc_html( $value ); ?></span>
					</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<?php elseif ( 'attendance' === $vtab ) : ?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">✅ Attendance History</h3>
				<span class="iserp-badge badge-<?php echo $att_pct >= 75 ? 'success' : 'danger'; ?>"><?php echo esc_html( $att_pct ); ?>% Present (<?php echo esc_html( count( $attendance ) ); ?> days)</span>
			</div>
			<div class="iserp-card-body">
				<div style="display:flex;flex-wrap:wrap;gap:4px">
					<?php foreach ( array_reverse( $attendance ) as $att ) :
						$cls = 'att-' . $att['status'];
						?>
					<div class="att-cell <?php echo esc_attr( $cls ); ?>" title="<?php echo esc_attr( ERP_Helper::format_date( $att['date'] ) . ' — ' . ucfirst( $att['status'] ) ); ?>">
						<?php echo esc_html( gmdate( 'd', strtotime( $att['date'] ) ) ); ?>
					</div>
					<?php endforeach; ?>
				</div>
				<div style="display:flex;gap:16px;margin-top:16px;font-size:12px">
					<span><span class="att-cell att-present" style="display:inline-flex;width:20px;height:20px">P</span> Present</span>
					<span><span class="att-cell att-absent" style="display:inline-flex;width:20px;height:20px">A</span> Absent</span>
					<span><span class="att-cell att-late" style="display:inline-flex;width:20px;height:20px">L</span> Late</span>
				</div>
			</div>
		</div>

		<?php elseif ( 'fees' === $vtab ) : ?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">💰 Fee History</h3>
				<?php if ( current_user_can( 'iserp_manage_fees' ) ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-fees&tab=collect&student_id=' . $id ) ); ?>" class="iserp-btn btn-sm btn-primary">+ Collect Fee</a>
				<?php endif; ?>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Receipt</th><th>Date</th><th>Amount</th><th>Method</th><th>Status</th><th>Action</th></tr></thead>
					<tbody>
					<?php if ( empty( $fees ) ) : ?>
					<tr><td colspan="6" class="text-center text-muted" style="padding:24px">No fee records found.</td></tr>
					<?php else : ?>
					<?php foreach ( $fees as $fee ) : ?>
					<tr>
						<td><code><?php echo esc_html( $fee['receipt_number'] ); ?></code></td>
						<td><?php echo esc_html( ERP_Helper::format_date( $fee['payment_date'] ) ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_currency( (float) $fee['amount_paid'] ) ); ?></td>
						<td><?php echo esc_html( ucwords( str_replace( '_', ' ', $fee['payment_method'] ) ) ); ?></td>
						<td><span class="iserp-badge badge-success"><?php echo esc_html( ucfirst( $fee['status'] ) ); ?></span></td>
						<td><a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=iserp_fee_receipt&id=' . $fee['id'] . '&nonce=' . wp_create_nonce( 'iserp_ajax' ) ) ); ?>" class="iserp-btn btn-sm btn-secondary">🖨️ Receipt</a></td>
					</tr>
					<?php endforeach; ?>
					<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

		<?php elseif ( 'docs' === $vtab ) : ?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">📎 Documents</h3></div>
			<div class="iserp-card-body">
				<?php if ( empty( $docs ) ) : ?>
				<p class="text-muted text-center" style="padding:24px 0">No documents uploaded.</p>
				<?php else : ?>
				<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px">
					<?php foreach ( $docs as $doc ) : ?>
					<div class="iserp-card" style="margin:0">
						<div class="iserp-card-body" style="text-align:center;padding:16px">
							<div style="font-size:36px;margin-bottom:8px">📄</div>
							<div style="font-size:12px;font-weight:600"><?php echo esc_html( ucwords( str_replace( '_', ' ', $doc['doc_type'] ) ) ); ?></div>
							<div style="font-size:11px;color:var(--text-muted)"><?php echo esc_html( $doc['file_name'] ); ?></div>
							<a href="<?php echo esc_url( $doc['file_path'] ); ?>" class="iserp-btn btn-sm btn-secondary" style="margin-top:8px" target="_blank">⬇️ Download</a>
						</div>
					</div>
					<?php endforeach; ?>
				</div>
				<?php endif; ?>
			</div>
		</div>

		<?php elseif ( 'logs' === $vtab ) : ?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">🕓 Activity Log</h3></div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Action</th><th>Description</th><th>User</th><th>Date/Time</th></tr></thead>
					<tbody>
					<?php if ( empty( $audit ) ) : ?>
					<tr><td colspan="4" class="text-center text-muted" style="padding:24px">No activity recorded.</td></tr>
					<?php else : ?>
					<?php foreach ( $audit as $log ) : ?>
					<tr>
						<td><span class="iserp-badge badge-info"><?php echo esc_html( $log['action'] ); ?></span></td>
						<td><?php echo esc_html( $log['description'] ); ?></td>
						<td><?php echo esc_html( $log['user_name'] ?? 'System' ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_date( substr( $log['created_at'], 0, 10 ) ) . ' ' . substr( $log['created_at'], 11, 5 ) ); ?></td>
					</tr>
					<?php endforeach; ?>
					<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render the student promotion page.
	 */
	private function render_promotion(): void {
		ERP_Security::check_capability( 'iserp_promote_students' );

		$classes  = ERP_Helper::get_classes();
		$sessions = ERP_Helper::get_sessions();

		?>
		<div class="iserp-page-header">
			<h1 class="iserp-page-title">⬆️ Student Promotion</h1>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-students' ) ); ?>" class="iserp-btn btn-secondary">← Back</a>
		</div>

		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">Promote Students to Next Class</h3></div>
			<div class="iserp-card-body">
				<div class="iserp-alert alert-info">
					ℹ️ Promotion will move all active students from the selected class/section to the new class/section in the new session. This action cannot be undone easily.
				</div>

				<form class="iserp-ajax-form" data-action="iserp_promote_students">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
					<div class="iserp-form-grid">
						<div class="form-group">
							<label class="form-label">From Session</label>
							<select class="form-control" name="from_session_id" required>
								<?php foreach ( $sessions as $s ) : ?>
								<option value="<?php echo esc_attr( $s['id'] ); ?>" <?php selected( $s['is_current'], 1 ); ?>><?php echo esc_html( $s['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="form-group">
							<label class="form-label">To Session <span class="required">*</span></label>
							<select class="form-control" name="to_session_id" required>
								<option value="">— Select New Session —</option>
								<?php foreach ( $sessions as $s ) : ?>
								<option value="<?php echo esc_attr( $s['id'] ); ?>"><?php echo esc_html( $s['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="form-group">
							<label class="form-label">From Class</label>
							<select class="form-control iserp-class-select" name="from_class_id" data-section-target="#from-section">
								<option value="">All Classes</option>
								<?php foreach ( $classes as $c ) : ?>
								<option value="<?php echo esc_attr( $c['id'] ); ?>"><?php echo esc_html( $c['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="form-group">
							<label class="form-label">From Section</label>
							<select class="form-control" name="from_section_id" id="from-section">
								<option value="">All Sections</option>
							</select>
						</div>
						<div class="form-group">
							<label class="form-label">To Class <span class="required">*</span></label>
							<select class="form-control iserp-class-select" name="to_class_id" data-section-target="#to-section" required>
								<option value="">— Select Class —</option>
								<?php foreach ( $classes as $c ) : ?>
								<option value="<?php echo esc_attr( $c['id'] ); ?>"><?php echo esc_html( $c['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="form-group">
							<label class="form-label">To Section</label>
							<select class="form-control" name="to_section_id" id="to-section">
								<option value="">All Sections</option>
							</select>
						</div>
					</div>

					<div class="form-actions">
						<button type="submit" class="iserp-btn btn-primary">⬆️ Promote Students</button>
					</div>
				</form>
			</div>
		</div>
		<?php
	}

	// ── Static CRUD methods called by AJAX handler ─────────────────────

	/**
	 * Save a new student (called from AJAX handler).
	 *
	 * @param array<string, mixed> $data Posted data.
	 * @return array{success: bool, message: string, student_id?: int}
	 */
	public static function save( array $data ): array {
		global $wpdb;

		$student_id      = ERP_Helper::generate_student_id();
		$admission_number = ERP_Helper::generate_admission_number();

		$insert = [
			'student_id'      => $student_id,
			'admission_number' => $admission_number,
			'first_name'      => ERP_Security::sanitize_text( $data['first_name'] ?? '' ),
			'last_name'       => ERP_Security::sanitize_text( $data['last_name'] ?? '' ),
			'father_name'     => ERP_Security::sanitize_text( $data['father_name'] ?? '' ),
			'mother_name'     => ERP_Security::sanitize_text( $data['mother_name'] ?? '' ),
			'guardian_name'   => ERP_Security::sanitize_text( $data['guardian_name'] ?? '' ),
			'guardian_relation' => ERP_Security::sanitize_text( $data['guardian_relation'] ?? '' ),
			'dob'             => ERP_Security::sanitize_date( $data['dob'] ?? '' ),
			'gender'          => in_array( $data['gender'] ?? '', [ 'male', 'female', 'other' ], true ) ? $data['gender'] : 'male',
			'blood_group'     => ERP_Security::sanitize_text( $data['blood_group'] ?? '' ),
			'aadhaar_number'  => ERP_Security::sanitize_text( $data['aadhaar_number'] ?? '' ),
			'mobile'          => ERP_Security::sanitize_text( $data['mobile'] ?? '' ),
			'email'           => ERP_Security::sanitize_email( $data['email'] ?? '' ),
			'address'         => ERP_Security::sanitize_textarea( $data['address'] ?? '' ),
			'city'            => ERP_Security::sanitize_text( $data['city'] ?? '' ),
			'state'           => ERP_Security::sanitize_text( $data['state'] ?? '' ),
			'pin_code'        => ERP_Security::sanitize_text( $data['pin_code'] ?? '' ),
			'emergency_contact' => ERP_Security::sanitize_text( $data['emergency_contact'] ?? '' ),
			'emergency_name'  => ERP_Security::sanitize_text( $data['emergency_name'] ?? '' ),
			'previous_school' => ERP_Security::sanitize_text( $data['previous_school'] ?? '' ),
			'admission_date'  => ERP_Security::sanitize_date( $data['admission_date'] ?? gmdate( 'Y-m-d' ) ),
			'session_id'      => ERP_Security::sanitize_int( $data['session_id'] ?? ERP_Helper::get_current_session_id() ),
			'class_id'        => ERP_Security::sanitize_int( $data['class_id'] ?? 0 ) ?: null,
			'section_id'      => ERP_Security::sanitize_int( $data['section_id'] ?? 0 ) ?: null,
			'transport'       => (int) ( $data['transport'] ?? 0 ),
			'hostel'          => (int) ( $data['hostel'] ?? 0 ),
			'medical_notes'   => ERP_Security::sanitize_textarea( $data['medical_notes'] ?? '' ),
			'vaccination_records' => ERP_Security::sanitize_textarea( $data['vaccination_records'] ?? '' ),
			'pickup_person'   => ERP_Security::sanitize_text( $data['pickup_person'] ?? '' ),
			'status'          => 'active',
			'created_by'      => get_current_user_id(),
		];

		$result = $wpdb->insert( $wpdb->prefix . 'erp_students', $insert );

		if ( false === $result ) {
			return [ 'success' => false, 'message' => 'Database error: ' . $wpdb->last_error ];
		}

		$new_id = $wpdb->insert_id;

		ERP_Audit_Log::log( 'student_added', 'student', $new_id, "Added student {$student_id}" );

		return [
			'success'    => true,
			'message'    => "Student {$student_id} added successfully!",
			'student_id' => $new_id,
			'redirect'   => admin_url( 'admin.php?page=iserp-students&action=view&id=' . $new_id ),
		];
	}

	/**
	 * Update an existing student.
	 *
	 * @param int                  $id   Student DB ID.
	 * @param array<string, mixed> $data Posted data.
	 * @return array{success: bool, message: string}
	 */
	public static function update( int $id, array $data ): array {
		global $wpdb;

		$update = [
			'first_name'      => ERP_Security::sanitize_text( $data['first_name'] ?? '' ),
			'last_name'       => ERP_Security::sanitize_text( $data['last_name'] ?? '' ),
			'father_name'     => ERP_Security::sanitize_text( $data['father_name'] ?? '' ),
			'mother_name'     => ERP_Security::sanitize_text( $data['mother_name'] ?? '' ),
			'guardian_name'   => ERP_Security::sanitize_text( $data['guardian_name'] ?? '' ),
			'guardian_relation' => ERP_Security::sanitize_text( $data['guardian_relation'] ?? '' ),
			'dob'             => ERP_Security::sanitize_date( $data['dob'] ?? '' ),
			'gender'          => in_array( $data['gender'] ?? '', [ 'male', 'female', 'other' ], true ) ? $data['gender'] : 'male',
			'blood_group'     => ERP_Security::sanitize_text( $data['blood_group'] ?? '' ),
			'aadhaar_number'  => ERP_Security::sanitize_text( $data['aadhaar_number'] ?? '' ),
			'mobile'          => ERP_Security::sanitize_text( $data['mobile'] ?? '' ),
			'email'           => ERP_Security::sanitize_email( $data['email'] ?? '' ),
			'address'         => ERP_Security::sanitize_textarea( $data['address'] ?? '' ),
			'city'            => ERP_Security::sanitize_text( $data['city'] ?? '' ),
			'state'           => ERP_Security::sanitize_text( $data['state'] ?? '' ),
			'pin_code'        => ERP_Security::sanitize_text( $data['pin_code'] ?? '' ),
			'emergency_contact' => ERP_Security::sanitize_text( $data['emergency_contact'] ?? '' ),
			'emergency_name'  => ERP_Security::sanitize_text( $data['emergency_name'] ?? '' ),
			'previous_school' => ERP_Security::sanitize_text( $data['previous_school'] ?? '' ),
			'admission_date'  => ERP_Security::sanitize_date( $data['admission_date'] ?? '' ),
			'session_id'      => ERP_Security::sanitize_int( $data['session_id'] ?? 0 ) ?: null,
			'class_id'        => ERP_Security::sanitize_int( $data['class_id'] ?? 0 ) ?: null,
			'section_id'      => ERP_Security::sanitize_int( $data['section_id'] ?? 0 ) ?: null,
			'roll_number'     => ERP_Security::sanitize_text( $data['roll_number'] ?? '' ),
			'transport'       => (int) ( $data['transport'] ?? 0 ),
			'hostel'          => (int) ( $data['hostel'] ?? 0 ),
			'medical_notes'   => ERP_Security::sanitize_textarea( $data['medical_notes'] ?? '' ),
			'vaccination_records' => ERP_Security::sanitize_textarea( $data['vaccination_records'] ?? '' ),
			'pickup_person'   => ERP_Security::sanitize_text( $data['pickup_person'] ?? '' ),
			'status'          => ERP_Security::sanitize_text( $data['status'] ?? 'active' ),
		];

		$result = $wpdb->update(
			$wpdb->prefix . 'erp_students',
			$update,
			[ 'id' => $id ]
		);

		if ( false === $result ) {
			return [ 'success' => false, 'message' => 'Database error: ' . $wpdb->last_error ];
		}

		ERP_Audit_Log::log( 'student_updated', 'student', $id, "Updated student ID {$id}" );

		return [
			'success'  => true,
			'message'  => 'Student updated successfully!',
			'redirect' => admin_url( 'admin.php?page=iserp-students&action=view&id=' . $id ),
		];
	}

	/**
	 * Delete a student.
	 *
	 * @param int $id Student DB ID.
	 * @return array{success: bool, message: string}
	 */
	public static function delete( int $id ): array {
		global $wpdb;
		$wpdb->delete( $wpdb->prefix . 'erp_students', [ 'id' => $id ], [ '%d' ] );
		ERP_Audit_Log::log( 'student_deleted', 'student', $id, "Deleted student ID {$id}" );
		return [ 'success' => true, 'message' => 'Student deleted.' ];
	}

	/**
	 * Promote students.
	 *
	 * @param array<string, mixed> $data Promotion data.
	 * @return array{success: bool, message: string}
	 */
	public static function promote( array $data ): array {
		global $wpdb;

		$from_session = (int) ( $data['from_session_id'] ?? 0 );
		$to_session   = (int) ( $data['to_session_id'] ?? 0 );
		$from_class   = (int) ( $data['from_class_id'] ?? 0 );
		$to_class     = (int) ( $data['to_class_id'] ?? 0 );
		$to_section   = (int) ( $data['to_section_id'] ?? 0 ) ?: null;

		if ( ! $to_session || ! $to_class ) {
			return [ 'success' => false, 'message' => 'Please select the target session and class.' ];
		}

		$where  = [ 'status = "active"' ];
		$params = [];

		if ( $from_session ) { $where[] = 'session_id = ' . $from_session; }
		if ( $from_class ) { $where[] = 'class_id = ' . $from_class; }

		$where_sql = implode( ' AND ', $where );

		$students = $wpdb->get_results(
			"SELECT id FROM {$wpdb->prefix}erp_students WHERE {$where_sql}",
			ARRAY_A
		);

		$count = 0;
		foreach ( $students as $s ) {
			$wpdb->update(
				$wpdb->prefix . 'erp_students',
				[
					'session_id' => $to_session,
					'class_id'   => $to_class,
					'section_id' => $to_section,
				],
				[ 'id' => (int) $s['id'] ]
			);
			$count++;
		}

		ERP_Audit_Log::log( 'students_promoted', 'student', null, "Promoted {$count} students to class {$to_class}" );

		return [ 'success' => true, 'message' => "{$count} students promoted successfully!" ];
	}
}
