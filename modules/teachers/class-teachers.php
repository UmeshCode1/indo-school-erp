<?php
/**
 * Teacher management module.
 *
 * @package IndoSchoolERP\Modules\Teachers
 */

namespace IndoSchoolERP\Modules\Teachers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use IndoSchoolERP\Core\ERP_Security;
use IndoSchoolERP\Core\ERP_Helper;
use IndoSchoolERP\Core\ERP_Audit_Log;

/**
 * Class Teachers
 */
class Teachers {

	/**
	 * Render the teachers page.
	 *
	 * @param string $action Action.
	 * @param string $tab    Tab.
	 */
	public function render( string $action = 'list', string $tab = '' ): void {
		ERP_Security::check_capability( 'iserp_view_teachers' );

		if ( 'add' === $action || ( 'edit' === $action && isset( $_GET['id'] ) ) ) {
			$this->render_form( isset( $_GET['id'] ) ? (int) $_GET['id'] : 0 );
			return;
		}

		if ( 'view' === $action && isset( $_GET['id'] ) ) {
			$this->render_profile( (int) $_GET['id'] );
			return;
		}

		$this->render_list();
	}

	/**
	 * Render teacher list.
	 */
	private function render_list(): void {
		global $wpdb;

		$search  = isset( $_GET['search'] ) ? ERP_Security::sanitize_text( $_GET['search'] ) : '';
		$status  = isset( $_GET['status'] ) ? ERP_Security::sanitize_text( $_GET['status'] ) : 'active';
		$per_page = 25;
		$paged   = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;
		$offset  = ( $paged - 1 ) * $per_page;

		$where  = [ '1=1' ];
		$params = [];

		if ( $search ) {
			$like     = '%' . $wpdb->esc_like( $search ) . '%';
			$where[]  = '(t.first_name LIKE %s OR t.last_name LIKE %s OR t.teacher_id LIKE %s OR t.mobile LIKE %s)';
			$params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
		}

		if ( $status ) { $where[] = "t.status = '" . esc_sql( $status ) . "'"; }

		$where_sql = implode( ' AND ', $where );

		$total = (int) $wpdb->get_var(
			$params
				? $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_teachers t WHERE {$where_sql}", ...$params )
				: "SELECT COUNT(*) FROM {$wpdb->prefix}erp_teachers t WHERE {$where_sql}"
		);

		$query = "SELECT t.* FROM {$wpdb->prefix}erp_teachers t WHERE {$where_sql} ORDER BY t.id DESC LIMIT {$per_page} OFFSET {$offset}";
		$teachers = $params ? $wpdb->get_results( $wpdb->prepare( $query, ...$params ), ARRAY_A ) : $wpdb->get_results( $query, ARRAY_A );

		$base_url   = admin_url( 'admin.php?page=iserp-teachers' );
		$pagination = ERP_Helper::paginate( $total, $per_page, $paged, $base_url );

		?>
		<div class="iserp-page-header">
			<div>
				<h1 class="iserp-page-title">🧑‍🏫 Teachers</h1>
				<div class="iserp-breadcrumb"><a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-dashboard' ) ); ?>">Dashboard</a> › Teachers</div>
			</div>
			<div class="btn-group">
				<?php if ( current_user_can( 'iserp_add_teachers' ) ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-teachers&action=add' ) ); ?>" class="iserp-btn btn-primary">➕ Add Teacher</a>
				<?php endif; ?>
				<a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=iserp_export_teachers&nonce=' . wp_create_nonce( 'iserp_ajax' ) ) ); ?>" class="iserp-btn btn-secondary">⬇️ Export CSV</a>
			</div>
		</div>

		<div class="iserp-card">
			<div class="iserp-card-body" style="padding:16px 20px">
				<form method="GET">
					<input type="hidden" name="page" value="iserp-teachers">
					<div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
						<div class="iserp-search-box"><input type="text" name="search" placeholder="Search name, ID, mobile…" value="<?php echo esc_attr( $search ); ?>"></div>
						<select name="status" class="form-control" style="width:auto">
							<option value="">All Status</option>
							<option value="active" <?php selected( $status, 'active' ); ?>>Active</option>
							<option value="inactive" <?php selected( $status, 'inactive' ); ?>>Inactive</option>
							<option value="resigned" <?php selected( $status, 'resigned' ); ?>>Resigned</option>
						</select>
						<button type="submit" class="iserp-btn btn-primary">🔍 Filter</button>
						<a href="<?php echo esc_url( $base_url ); ?>" class="iserp-btn btn-secondary">✕ Clear</a>
					</div>
				</form>
			</div>
		</div>

		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">All Teachers <span class="iserp-badge badge-info" style="margin-left:8px"><?php echo esc_html( $total ); ?></span></h3>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead>
						<tr>
							<th>Photo</th><th>Teacher ID</th><th>Name</th><th>Designation</th>
							<th>Mobile</th><th>Experience</th><th>Salary</th><th>Status</th><th>Actions</th>
						</tr>
					</thead>
					<tbody>
					<?php if ( empty( $teachers ) ) : ?>
					<tr><td colspan="9">
						<div class="iserp-empty-state">
							<div class="empty-icon">🧑‍🏫</div>
							<h3>No Teachers Found</h3>
							<?php if ( current_user_can( 'iserp_add_teachers' ) ) : ?>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-teachers&action=add' ) ); ?>" class="iserp-btn btn-primary">➕ Add Teacher</a>
							<?php endif; ?>
						</div>
					</td></tr>
					<?php else : ?>
					<?php foreach ( $teachers as $t ) : ?>
					<tr>
						<td>
							<?php if ( $t['photo'] ) : ?>
							<img src="<?php echo esc_url( $t['photo'] ); ?>" alt="" style="width:36px;height:36px;border-radius:50%;object-fit:cover">
							<?php else : ?>
							<div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#10b981,#0ea5e9);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700"><?php echo esc_html( mb_strtoupper( mb_substr( $t['first_name'], 0, 1 ) ) ); ?></div>
							<?php endif; ?>
						</td>
						<td><code style="font-size:12px"><?php echo esc_html( $t['teacher_id'] ); ?></code></td>
						<td>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-teachers&action=view&id=' . $t['id'] ) ); ?>" style="font-weight:600;color:var(--iserp-primary);text-decoration:none">
								<?php echo esc_html( $t['first_name'] . ' ' . $t['last_name'] ); ?>
							</a>
							<div style="font-size:11px;color:var(--text-muted)"><?php echo esc_html( $t['qualification'] ?: '—' ); ?></div>
						</td>
						<td><?php echo esc_html( $t['designation'] ?: '—' ); ?></td>
						<td><?php echo esc_html( $t['mobile'] ?: '—' ); ?></td>
						<td><?php echo esc_html( $t['experience_yrs'] . ' yrs' ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_currency( (float) $t['salary'] ) ); ?></td>
						<td>
							<?php $sc = [ 'active' => 'badge-success', 'inactive' => 'badge-muted', 'resigned' => 'badge-danger' ]; ?>
							<span class="iserp-badge <?php echo esc_attr( $sc[ $t['status'] ] ?? 'badge-muted' ); ?>"><?php echo esc_html( ucfirst( $t['status'] ) ); ?></span>
						</td>
						<td>
							<div class="btn-group">
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-teachers&action=view&id=' . $t['id'] ) ); ?>" class="iserp-btn btn-sm btn-secondary">👁️</a>
								<?php if ( current_user_can( 'iserp_edit_teachers' ) ) : ?>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-teachers&action=edit&id=' . $t['id'] ) ); ?>" class="iserp-btn btn-sm btn-primary">✏️</a>
								<?php endif; ?>
								<?php if ( current_user_can( 'iserp_delete_teachers' ) ) : ?>
								<button class="iserp-btn btn-sm btn-danger iserp-delete-btn" data-action="iserp_delete_teacher" data-id="<?php echo esc_attr( $t['id'] ); ?>" data-label="<?php echo esc_attr( $t['first_name'] . ' ' . $t['last_name'] ); ?>">🗑️</button>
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
	 * Render add/edit form.
	 *
	 * @param int $id Teacher DB ID.
	 */
	private function render_form( int $id = 0 ): void {
		ERP_Security::check_capability( $id ? 'iserp_edit_teachers' : 'iserp_add_teachers' );

		global $wpdb;
		$teacher  = [];
		$is_edit  = $id > 0;

		if ( $is_edit ) {
			$teacher = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}erp_teachers WHERE id = %d", $id ), ARRAY_A );
			if ( ! $teacher ) { echo '<div class="iserp-alert alert-danger">Teacher not found.</div>'; return; }
		}

		$subjects = ERP_Helper::get_subjects();
		$nonce    = wp_create_nonce( 'iserp_ajax' );
		$form_action = $is_edit ? 'iserp_update_teacher' : 'iserp_add_teacher';

		?>
		<div class="iserp-page-header">
			<h1 class="iserp-page-title"><?php echo $is_edit ? '✏️ Edit Teacher' : '➕ Add Teacher'; ?></h1>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-teachers' ) ); ?>" class="iserp-btn btn-secondary">← Back</a>
		</div>

		<form class="iserp-ajax-form" data-action="<?php echo esc_attr( $form_action ); ?>" enctype="multipart/form-data">
			<?php if ( $is_edit ) : ?><input type="hidden" name="teacher_id" value="<?php echo esc_attr( $id ); ?>"><?php endif; ?>
			<input type="hidden" name="nonce" value="<?php echo esc_attr( $nonce ); ?>">

			<div class="iserp-card">
				<div class="iserp-card-header"><h3 class="iserp-card-title">👤 Personal Information</h3></div>
				<div class="iserp-card-body">
					<div style="display:flex;gap:24px;flex-wrap:wrap;align-items:flex-start">
						<div style="text-align:center">
							<div style="width:110px;height:110px;border-radius:12px;overflow:hidden;border:3px solid var(--iserp-success);background:var(--bg-hover);display:flex;align-items:center;justify-content:center;margin:0 auto 12px">
								<img id="photo-preview" src="<?php echo $teacher['photo'] ? esc_url( $teacher['photo'] ) : ''; ?>" style="width:100%;height:100%;object-fit:cover;<?php echo $teacher['photo'] ? '' : 'display:none'; ?>">
								<?php if ( ! isset( $teacher['photo'] ) || ! $teacher['photo'] ) : ?><span style="font-size:36px">📷</span><?php endif; ?>
							</div>
							<label for="teacher_photo" class="iserp-btn btn-secondary btn-sm" style="cursor:pointer">Upload Photo</label>
							<input type="file" id="teacher_photo" name="teacher_photo" accept="image/*" style="display:none">
						</div>
						<div style="flex:1">
							<div class="iserp-form-grid">
								<div class="form-group">
									<label class="form-label">First Name <span class="required">*</span></label>
									<input type="text" class="form-control" name="first_name" value="<?php echo esc_attr( $teacher['first_name'] ?? '' ); ?>" required>
								</div>
								<div class="form-group">
									<label class="form-label">Last Name <span class="required">*</span></label>
									<input type="text" class="form-control" name="last_name" value="<?php echo esc_attr( $teacher['last_name'] ?? '' ); ?>" required>
								</div>
								<div class="form-group">
									<label class="form-label">Email</label>
									<input type="email" class="form-control" name="email" value="<?php echo esc_attr( $teacher['email'] ?? '' ); ?>">
								</div>
								<div class="form-group">
									<label class="form-label">Mobile <span class="required">*</span></label>
									<input type="tel" class="form-control" name="mobile" value="<?php echo esc_attr( $teacher['mobile'] ?? '' ); ?>">
								</div>
								<div class="form-group">
									<label class="form-label">Date of Birth</label>
									<input type="date" class="form-control iserp-datepicker" name="dob" value="<?php echo esc_attr( $teacher['dob'] ?? '' ); ?>">
								</div>
								<div class="form-group">
									<label class="form-label">Gender</label>
									<select class="form-control" name="gender">
										<option value="male" <?php selected( $teacher['gender'] ?? '', 'male' ); ?>>Male</option>
										<option value="female" <?php selected( $teacher['gender'] ?? '', 'female' ); ?>>Female</option>
										<option value="other" <?php selected( $teacher['gender'] ?? '', 'other' ); ?>>Other</option>
									</select>
								</div>
								<div class="form-group">
									<label class="form-label">Blood Group</label>
									<select class="form-control" name="blood_group">
										<option value="">—</option>
										<?php foreach ( [ 'A+','A-','B+','B-','AB+','AB-','O+','O-' ] as $bg ) : ?>
										<option value="<?php echo esc_attr( $bg ); ?>" <?php selected( $teacher['blood_group'] ?? '', $bg ); ?>><?php echo esc_html( $bg ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
								<div class="form-group">
									<label class="form-label">Aadhaar Number</label>
									<input type="text" class="form-control" name="aadhaar_number" value="<?php echo esc_attr( $teacher['aadhaar_number'] ?? '' ); ?>" maxlength="12">
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>

			<div class="iserp-card">
				<div class="iserp-card-header"><h3 class="iserp-card-title">💼 Professional Information</h3></div>
				<div class="iserp-card-body">
					<div class="iserp-form-grid">
						<div class="form-group">
							<label class="form-label">Designation</label>
							<input type="text" class="form-control" name="designation" value="<?php echo esc_attr( $teacher['designation'] ?? '' ); ?>" placeholder="e.g. Class Teacher, Subject Teacher">
						</div>
						<div class="form-group">
							<label class="form-label">Department</label>
							<input type="text" class="form-control" name="department" value="<?php echo esc_attr( $teacher['department'] ?? '' ); ?>">
						</div>
						<div class="form-group">
							<label class="form-label">Qualification</label>
							<input type="text" class="form-control" name="qualification" value="<?php echo esc_attr( $teacher['qualification'] ?? '' ); ?>" placeholder="B.Ed, M.A, M.Sc…">
						</div>
						<div class="form-group">
							<label class="form-label">Experience (Years)</label>
							<input type="number" class="form-control" name="experience_yrs" value="<?php echo esc_attr( $teacher['experience_yrs'] ?? 0 ); ?>" min="0">
						</div>
						<div class="form-group">
							<label class="form-label">Join Date</label>
							<input type="date" class="form-control iserp-datepicker" name="join_date" value="<?php echo esc_attr( $teacher['join_date'] ?? '' ); ?>">
						</div>
						<div class="form-group">
							<label class="form-label">Monthly Salary (₹)</label>
							<input type="number" step="0.01" class="form-control" name="salary" value="<?php echo esc_attr( $teacher['salary'] ?? '0' ); ?>">
						</div>
						<div class="form-group">
							<label class="form-label">Status</label>
							<select class="form-control" name="status">
								<option value="active" <?php selected( $teacher['status'] ?? 'active', 'active' ); ?>>Active</option>
								<option value="inactive" <?php selected( $teacher['status'] ?? '', 'inactive' ); ?>>Inactive</option>
								<option value="resigned" <?php selected( $teacher['status'] ?? '', 'resigned' ); ?>>Resigned</option>
							</select>
						</div>
					</div>
					<div class="form-group" style="margin-top:8px">
						<label class="form-label">Address</label>
						<textarea class="form-control" name="address" rows="2"><?php echo esc_textarea( $teacher['address'] ?? '' ); ?></textarea>
					</div>
				</div>
			</div>

			<div class="iserp-card">
				<div class="iserp-card-body">
					<div class="form-actions">
						<button type="submit" class="iserp-btn btn-primary btn-lg"><?php echo $is_edit ? '💾 Update Teacher' : '✅ Save Teacher'; ?></button>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-teachers' ) ); ?>" class="iserp-btn btn-secondary btn-lg">Cancel</a>
					</div>
				</div>
			</div>
		</form>
		<?php
	}

	/**
	 * Render teacher profile.
	 *
	 * @param int $id Teacher ID.
	 */
	private function render_profile( int $id ): void {
		global $wpdb;
		$teacher = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}erp_teachers WHERE id = %d", $id ), ARRAY_A );
		if ( ! $teacher ) { echo '<div class="iserp-alert alert-danger">Teacher not found.</div>'; return; }

		?>
		<div class="iserp-page-header">
			<h1 class="iserp-page-title">🧑‍🏫 <?php echo esc_html( $teacher['first_name'] . ' ' . $teacher['last_name'] ); ?></h1>
			<div class="btn-group">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-teachers&action=edit&id=' . $id ) ); ?>" class="iserp-btn btn-primary">✏️ Edit</a>
				<a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=iserp_download_teacher_idcard&id=' . $id . '&nonce=' . wp_create_nonce( 'iserp_ajax' ) ) ); ?>" class="iserp-btn btn-secondary">🆔 ID Card</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-teachers' ) ); ?>" class="iserp-btn btn-secondary">← Back</a>
			</div>
		</div>

		<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
			<div class="iserp-card">
				<div class="iserp-card-body" style="text-align:center">
					<?php if ( $teacher['photo'] ) : ?>
					<img src="<?php echo esc_url( $teacher['photo'] ); ?>" style="width:100px;height:100px;border-radius:50%;object-fit:cover;border:3px solid var(--iserp-success)" alt="">
					<?php else : ?>
					<div style="width:100px;height:100px;border-radius:50%;background:linear-gradient(135deg,#10b981,#0ea5e9);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:36px;margin:0 auto"><?php echo esc_html( mb_strtoupper( mb_substr( $teacher['first_name'], 0, 1 ) ) ); ?></div>
					<?php endif; ?>
					<h2 style="margin:12px 0 4px"><?php echo esc_html( $teacher['first_name'] . ' ' . $teacher['last_name'] ); ?></h2>
					<div class="iserp-badge badge-info" style="margin-bottom:8px"><?php echo esc_html( $teacher['teacher_id'] ); ?></div>
					<p style="color:var(--text-secondary)"><?php echo esc_html( $teacher['designation'] ?: 'Teacher' ); ?></p>
				</div>
			</div>
			<div class="iserp-card">
				<div class="iserp-card-header"><h3 class="iserp-card-title">Details</h3></div>
				<div class="iserp-card-body">
					<?php
					$fields = [
						'Mobile'        => $teacher['mobile'],
						'Email'         => $teacher['email'],
						'Qualification' => $teacher['qualification'],
						'Experience'    => $teacher['experience_yrs'] . ' years',
						'Join Date'     => ERP_Helper::format_date( $teacher['join_date'] ),
						'Salary'        => ERP_Helper::format_currency( (float) $teacher['salary'] ),
						'Blood Group'   => $teacher['blood_group'],
						'Status'        => ucfirst( $teacher['status'] ),
					];
					foreach ( $fields as $label => $val ) :
					?>
					<div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border-color);font-size:13.5px">
						<span style="color:var(--text-secondary)"><?php echo esc_html( $label ); ?></span>
						<span style="font-weight:500"><?php echo esc_html( $val ?: '—' ); ?></span>
					</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Save new teacher (called by AJAX handler).
	 *
	 * @param array<string, mixed> $data Posted data.
	 * @return array{success: bool, message: string}
	 */
	public static function save( array $data ): array {
		global $wpdb;

		$teacher_id = ERP_Helper::generate_teacher_id();

		$insert = [
			'teacher_id'     => $teacher_id,
			'first_name'     => ERP_Security::sanitize_text( $data['first_name'] ?? '' ),
			'last_name'      => ERP_Security::sanitize_text( $data['last_name'] ?? '' ),
			'email'          => ERP_Security::sanitize_email( $data['email'] ?? '' ),
			'mobile'         => ERP_Security::sanitize_text( $data['mobile'] ?? '' ),
			'dob'            => ERP_Security::sanitize_date( $data['dob'] ?? '' ),
			'gender'         => in_array( $data['gender'] ?? '', [ 'male', 'female', 'other' ], true ) ? $data['gender'] : 'male',
			'blood_group'    => ERP_Security::sanitize_text( $data['blood_group'] ?? '' ),
			'aadhaar_number' => ERP_Security::sanitize_text( $data['aadhaar_number'] ?? '' ),
			'qualification'  => ERP_Security::sanitize_text( $data['qualification'] ?? '' ),
			'experience_yrs' => ERP_Security::sanitize_int( $data['experience_yrs'] ?? 0 ),
			'designation'    => ERP_Security::sanitize_text( $data['designation'] ?? '' ),
			'department'     => ERP_Security::sanitize_text( $data['department'] ?? '' ),
			'join_date'      => ERP_Security::sanitize_date( $data['join_date'] ?? gmdate( 'Y-m-d' ) ),
			'salary'         => ERP_Security::sanitize_decimal( $data['salary'] ?? 0 ),
			'address'        => ERP_Security::sanitize_textarea( $data['address'] ?? '' ),
			'status'         => 'active',
			'created_by'     => get_current_user_id(),
		];

		$result = $wpdb->insert( $wpdb->prefix . 'erp_teachers', $insert );

		if ( false === $result ) {
			return [ 'success' => false, 'message' => 'Database error.' ];
		}

		$new_id = $wpdb->insert_id;
		ERP_Audit_Log::log( 'teacher_added', 'teacher', $new_id, "Added teacher {$teacher_id}" );

		return [
			'success'  => true,
			'message'  => "Teacher {$teacher_id} added!",
			'redirect' => admin_url( 'admin.php?page=iserp-teachers&action=view&id=' . $new_id ),
		];
	}

	/**
	 * Update teacher.
	 *
	 * @param int                  $id   Teacher ID.
	 * @param array<string, mixed> $data Data.
	 * @return array{success: bool, message: string}
	 */
	public static function update( int $id, array $data ): array {
		global $wpdb;

		$wpdb->update(
			$wpdb->prefix . 'erp_teachers',
			[
				'first_name'     => ERP_Security::sanitize_text( $data['first_name'] ?? '' ),
				'last_name'      => ERP_Security::sanitize_text( $data['last_name'] ?? '' ),
				'email'          => ERP_Security::sanitize_email( $data['email'] ?? '' ),
				'mobile'         => ERP_Security::sanitize_text( $data['mobile'] ?? '' ),
				'dob'            => ERP_Security::sanitize_date( $data['dob'] ?? '' ),
				'gender'         => in_array( $data['gender'] ?? '', [ 'male', 'female', 'other' ], true ) ? $data['gender'] : 'male',
				'blood_group'    => ERP_Security::sanitize_text( $data['blood_group'] ?? '' ),
				'aadhaar_number' => ERP_Security::sanitize_text( $data['aadhaar_number'] ?? '' ),
				'qualification'  => ERP_Security::sanitize_text( $data['qualification'] ?? '' ),
				'experience_yrs' => ERP_Security::sanitize_int( $data['experience_yrs'] ?? 0 ),
				'designation'    => ERP_Security::sanitize_text( $data['designation'] ?? '' ),
				'department'     => ERP_Security::sanitize_text( $data['department'] ?? '' ),
				'join_date'      => ERP_Security::sanitize_date( $data['join_date'] ?? '' ),
				'salary'         => ERP_Security::sanitize_decimal( $data['salary'] ?? 0 ),
				'address'        => ERP_Security::sanitize_textarea( $data['address'] ?? '' ),
				'status'         => ERP_Security::sanitize_text( $data['status'] ?? 'active' ),
			],
			[ 'id' => $id ]
		);

		ERP_Audit_Log::log( 'teacher_updated', 'teacher', $id, "Updated teacher {$id}" );
		return [ 'success' => true, 'message' => 'Teacher updated!', 'redirect' => admin_url( 'admin.php?page=iserp-teachers&action=view&id=' . $id ) ];
	}

	/**
	 * Delete teacher.
	 *
	 * @param int $id Teacher ID.
	 * @return array{success: bool, message: string}
	 */
	public static function delete( int $id ): array {
		global $wpdb;
		$wpdb->delete( $wpdb->prefix . 'erp_teachers', [ 'id' => $id ], [ '%d' ] );
		ERP_Audit_Log::log( 'teacher_deleted', 'teacher', $id, "Deleted teacher {$id}" );
		return [ 'success' => true, 'message' => 'Teacher deleted.' ];
	}
}
