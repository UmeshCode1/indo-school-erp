<?php
/**
 * Fee Management module.
 *
 * @package IndoSchoolERP\Modules\Fees
 */

namespace IndoSchoolERP\Modules\Fees;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use IndoSchoolERP\Core\ERP_Security;
use IndoSchoolERP\Core\ERP_Helper;
use IndoSchoolERP\Core\ERP_Audit_Log;

/**
 * Class Fees
 */
class Fees {

	/**
	 * Render the fees page.
	 *
	 * @param string $tab Active tab.
	 */
	public function render( string $tab = '' ): void {
		ERP_Security::check_capability( 'iserp_view_fees' );

		$tab = $tab ?: 'collect';

		?>
		<div class="iserp-page-header">
			<h1 class="iserp-page-title">💰 Fee Management</h1>
		</div>

		<div class="iserp-tabs">
			<?php
			$tabs = [
				'collect'    => '💰 Collect Fee',
				'history'    => '📋 History',
				'pending'    => '⏳ Pending',
				'structure'  => '📐 Structure',
				'categories' => '🏷️ Categories',
				'discounts'  => '🎁 Discounts',
			];
			foreach ( $tabs as $key => $label ) :
				if ( ! current_user_can( 'iserp_manage_fees' ) && in_array( $key, [ 'structure', 'categories', 'discounts' ], true ) ) continue;
				$url = admin_url( 'admin.php?page=iserp-fees&tab=' . $key );
				?>
			<a class="iserp-tab <?php echo $tab === $key ? 'active' : ''; ?>" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</div>

		<?php
		switch ( $tab ) {
			case 'history':    $this->render_history(); break;
			case 'pending':    $this->render_pending(); break;
			case 'structure':  $this->render_structure(); break;
			case 'categories': $this->render_categories(); break;
			case 'discounts':  $this->render_discounts(); break;
			default:           $this->render_collect();
		}
	}

	/**
	 * Render fee collection form.
	 */
	private function render_collect(): void {
		global $wpdb;

		$student_id   = isset( $_GET['student_id'] ) ? (int) $_GET['student_id'] : 0;
		$student      = null;
		$fee_structure = [];
		$pending_amount = 0;

		if ( $student_id ) {
			$student = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT s.*, c.name AS class_name FROM {$wpdb->prefix}erp_students s
					 LEFT JOIN {$wpdb->prefix}erp_classes c ON s.class_id = c.id
					 WHERE s.id = %d",
					$student_id
				),
				ARRAY_A
			);

			if ( $student && $student['class_id'] ) {
				$session_id = ERP_Helper::get_current_session_id();
				$fee_structure = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT fs.*, fc.name AS cat_name, fc.code AS cat_code
						 FROM {$wpdb->prefix}erp_fee_structures fs
						 LEFT JOIN {$wpdb->prefix}erp_fee_categories fc ON fs.category_id = fc.id
						 WHERE fs.class_id = %d AND fs.session_id = %d",
						$student['class_id'],
						$session_id
					),
					ARRAY_A
				) ?: [];
			}
		}

		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">💰 Collect Fee</h3></div>
			<div class="iserp-card-body">
				<!-- Student Search -->
				<div style="margin-bottom:20px">
					<label class="form-label">Search Student</label>
					<div style="display:flex;gap:10px;max-width:500px">
						<input type="text" id="fee-student-search" class="form-control" placeholder="Enter name, student ID or mobile…" value="<?php echo $student ? esc_attr( ERP_Helper::student_full_name( $student ) ) : ''; ?>">
						<button type="button" class="iserp-btn btn-primary" onclick="searchFeeStudent()">🔍 Search</button>
					</div>
					<div id="fee-student-results" style="position:relative;z-index:10"></div>
				</div>

				<?php if ( $student ) : ?>
				<!-- Student Card -->
				<div style="background:var(--bg-table-alt);border-radius:10px;padding:16px;margin-bottom:20px;display:flex;gap:16px;align-items:center">
					<div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,#4f46e5,#0ea5e9);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:20px">
						<?php echo esc_html( mb_strtoupper( mb_substr( $student['first_name'], 0, 1 ) ) ); ?>
					</div>
					<div>
						<div style="font-weight:700;font-size:16px"><?php echo esc_html( ERP_Helper::student_full_name( $student ) ); ?></div>
						<div style="font-size:12px;color:var(--text-secondary)"><?php echo esc_html( $student['student_id'] . ' · ' . ( $student['class_name'] ?? 'N/A' ) ); ?></div>
					</div>
					<div style="margin-left:auto">
						<div style="font-size:12px;color:var(--text-secondary)">Father</div>
						<div style="font-weight:500"><?php echo esc_html( $student['father_name'] ?: '—' ); ?></div>
					</div>
					<div>
						<div style="font-size:12px;color:var(--text-secondary)">Mobile</div>
						<div style="font-weight:500"><?php echo esc_html( $student['mobile'] ?: '—' ); ?></div>
					</div>
				</div>

				<form id="fee-collection-form">
					<input type="hidden" name="action" value="iserp_collect_fee">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
					<input type="hidden" name="student_id" value="<?php echo esc_attr( $student_id ); ?>">

					<div class="iserp-form-grid">
						<div class="form-group">
							<label class="form-label">Payment Date <span class="required">*</span></label>
							<input type="date" class="form-control" name="payment_date" value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>" required>
						</div>
						<div class="form-group">
							<label class="form-label">Payment Method <span class="required">*</span></label>
							<select class="form-control" name="payment_method" required>
								<option value="cash">Cash</option>
								<option value="upi">UPI</option>
								<option value="cheque">Cheque</option>
								<option value="bank_transfer">Bank Transfer</option>
								<option value="online">Online</option>
							</select>
						</div>
						<div class="form-group">
							<label class="form-label">Transaction ID / Cheque No.</label>
							<input type="text" class="form-control" name="transaction_id" placeholder="Optional">
						</div>
					</div>

					<!-- Fee Categories Selection -->
					<?php if ( ! empty( $fee_structure ) ) : ?>
					<div style="margin-bottom:20px">
						<label class="form-label">Select Fee Categories</label>
						<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:10px;margin-top:8px">
							<?php foreach ( $fee_structure as $fs ) : ?>
							<label style="display:flex;align-items:center;gap:12px;padding:12px 16px;border:1px solid var(--border-color);border-radius:8px;cursor:pointer;transition:all .2s" class="fee-cat-item">
								<input type="checkbox" name="categories[]" value="<?php echo esc_attr( $fs['id'] ); ?>" data-amount="<?php echo esc_attr( $fs['amount'] ); ?>" onchange="recalcFeeTotal()">
								<div style="flex:1">
									<div style="font-weight:600"><?php echo esc_html( $fs['cat_name'] ); ?></div>
									<div style="font-size:11px;color:var(--text-muted)"><?php echo esc_html( ucwords( str_replace( '_', ' ', $fs['frequency'] ) ) ); ?></div>
								</div>
								<div style="font-weight:700;color:var(--iserp-primary)"><?php echo esc_html( ERP_Helper::format_currency( (float) $fs['amount'] ) ); ?></div>
							</label>
							<?php endforeach; ?>
						</div>
					</div>
					<?php endif; ?>

					<div class="iserp-form-grid">
						<div class="form-group">
							<label class="form-label">Fee Amount (₹) <span class="required">*</span></label>
							<input type="number" step="0.01" class="form-control" name="amount_paid" id="fee-amount" placeholder="0.00" required>
						</div>
						<div class="form-group">
							<label class="form-label">Discount (₹)</label>
							<input type="number" step="0.01" class="form-control" name="discount_amount" id="fee-discount" value="0" onchange="recalcFeeTotal()">
						</div>
						<div class="form-group">
							<label class="form-label">Late Fee (₹)</label>
							<input type="number" step="0.01" class="form-control" name="late_fee" id="fee-late" value="0" onchange="recalcFeeTotal()">
						</div>
					</div>

					<!-- Fee Summary -->
					<div style="background:var(--iserp-primary-light);border-radius:10px;padding:16px;margin-bottom:20px">
						<div style="display:flex;justify-content:space-between;margin-bottom:8px;font-size:13.5px">
							<span>Sub-total:</span>
							<span id="fee-subtotal">₹0.00</span>
						</div>
						<div style="display:flex;justify-content:space-between;margin-bottom:8px;font-size:13.5px;color:var(--iserp-success)">
							<span>Discount:</span>
							<span id="fee-discount-display">-₹0.00</span>
						</div>
						<div style="display:flex;justify-content:space-between;margin-bottom:8px;font-size:13.5px;color:var(--iserp-warning)">
							<span>Late Fee:</span>
							<span id="fee-late-display">+₹0.00</span>
						</div>
						<div style="display:flex;justify-content:space-between;font-size:18px;font-weight:700;border-top:1px solid rgba(0,0,0,.1);padding-top:8px;color:var(--iserp-primary)">
							<span>Total Payable:</span>
							<span id="fee-total">₹0.00</span>
						</div>
					</div>

					<div class="form-group" style="margin-bottom:16px">
						<label class="form-label">Months Covered</label>
						<input type="text" class="form-control" name="months_covered" placeholder="e.g. April 2025, May 2025">
					</div>

					<div class="form-group" style="margin-bottom:20px">
						<label class="form-label">Remark</label>
						<textarea class="form-control" name="remark" rows="2" placeholder="Optional note"></textarea>
					</div>

					<button type="button" class="iserp-btn btn-primary btn-lg" onclick="submitFeeCollection()">💰 Generate Receipt</button>
				</form>

				<script>
				function recalcFeeTotal() {
					var checked = document.querySelectorAll('input[name="categories[]"]:checked');
					var subtotal = 0;
					checked.forEach(function(c) { subtotal += parseFloat(c.dataset.amount || 0); });

					var manualAmount = parseFloat(document.getElementById('fee-amount').value || 0);
					if (manualAmount > 0) subtotal = manualAmount;
					else document.getElementById('fee-amount').value = subtotal.toFixed(2);

					var discount = parseFloat(document.getElementById('fee-discount').value || 0);
					var late     = parseFloat(document.getElementById('fee-late').value || 0);
					var total    = subtotal - discount + late;

					document.getElementById('fee-subtotal').textContent = '₹' + subtotal.toFixed(2);
					document.getElementById('fee-discount-display').textContent = '-₹' + discount.toFixed(2);
					document.getElementById('fee-late-display').textContent = '+₹' + late.toFixed(2);
					document.getElementById('fee-total').textContent = '₹' + Math.max(0, total).toFixed(2);
				}

				function submitFeeCollection() {
					var form = document.getElementById('fee-collection-form');
					var data = new FormData(form);
					// set total
					var total = document.getElementById('fee-total').textContent.replace('₹', '');
					data.set('total_amount', total);

					fetch(window.iserpData.ajaxUrl, { method: 'POST', body: data })
						.then(r => r.json())
						.then(res => {
							if (res.success) {
								ISERP.toast(res.data.message, 'success');
								if (res.data.receipt_id) {
									setTimeout(() => {
										window.open('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>?action=iserp_fee_receipt&id=' + res.data.receipt_id + '&nonce=<?php echo esc_js( wp_create_nonce( 'iserp_ajax' ) ); ?>', '_blank');
									}, 500);
								}
							} else {
								ISERP.toast(res.data?.message || 'Error', 'error');
							}
						});
				}

				function searchFeeStudent() {
					var q = document.getElementById('fee-student-search').value;
					if (q.length < 2) return;
					ISERP.ajax('iserp_search_students', { q }, function(data) {
						var results = document.getElementById('fee-student-results');
						results.innerHTML = '<div style="position:absolute;background:var(--bg-card);border:1px solid var(--border-color);border-radius:8px;box-shadow:var(--shadow-md);width:100%;max-width:500px;z-index:100">' +
							(data.students || []).map(s =>
								'<a href="?page=iserp-fees&tab=collect&student_id=' + s.id + '" style="display:flex;gap:12px;padding:10px 16px;color:var(--text-primary);text-decoration:none;border-bottom:1px solid var(--border-color)">' +
								'<strong>' + window.iserpEscHtml(s.first_name + ' ' + s.last_name) + '</strong>' +
								' <span style="color:var(--text-muted)">' + window.iserpEscHtml(s.student_id) + '</span></a>'
							).join('') + '</div>';
					});
				}
				</script>

				<?php else : ?>
				<p class="text-muted" style="padding:24px 0">Search for a student above to collect fee.</p>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render fee collection history.
	 */
	private function render_history(): void {
		global $wpdb;

		$search    = isset( $_GET['search'] ) ? ERP_Security::sanitize_text( $_GET['search'] ) : '';
		$per_page  = 25;
		$paged     = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;
		$offset    = ( $paged - 1 ) * $per_page;

		$where  = [ '1=1' ];
		$params = [];

		if ( $search ) {
			$like    = '%' . $wpdb->esc_like( $search ) . '%';
			$where[] = '(s.first_name LIKE %s OR s.last_name LIKE %s OR fc.receipt_number LIKE %s)';
			$params[] = $like; $params[] = $like; $params[] = $like;
		}

		$where_sql = implode( ' AND ', $where );

		$total = (int) $wpdb->get_var(
			$params
				? $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_fee_collections fc LEFT JOIN {$wpdb->prefix}erp_students s ON fc.student_id = s.id WHERE {$where_sql}", ...$params )
				: "SELECT COUNT(*) FROM {$wpdb->prefix}erp_fee_collections fc LEFT JOIN {$wpdb->prefix}erp_students s ON fc.student_id = s.id WHERE {$where_sql}"
		);

		$query = "SELECT fc.*, s.first_name, s.last_name, s.student_id AS student_no, c.name AS class_name
				  FROM {$wpdb->prefix}erp_fee_collections fc
				  LEFT JOIN {$wpdb->prefix}erp_students s ON fc.student_id = s.id
				  LEFT JOIN {$wpdb->prefix}erp_classes c ON s.class_id = c.id
				  WHERE {$where_sql}
				  ORDER BY fc.id DESC LIMIT {$per_page} OFFSET {$offset}";

		$records = $params ? $wpdb->get_results( $wpdb->prepare( $query, ...$params ), ARRAY_A ) : $wpdb->get_results( $query, ARRAY_A );

		$base_url   = admin_url( 'admin.php?page=iserp-fees&tab=history' );
		$pagination = ERP_Helper::paginate( $total, $per_page, $paged, $base_url );

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">📋 Fee Collection History <span class="iserp-badge badge-info" style="margin-left:8px"><?php echo esc_html( $total ); ?></span></h3>
				<a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=iserp_export_fees&nonce=' . wp_create_nonce( 'iserp_ajax' ) ) ); ?>" class="iserp-btn btn-sm btn-secondary">⬇️ Export CSV</a>
			</div>
			<div class="iserp-card-body" style="padding:12px 20px">
				<form method="GET" style="margin-bottom:12px">
					<input type="hidden" name="page" value="iserp-fees">
					<input type="hidden" name="tab" value="history">
					<div class="iserp-search-box"><input type="text" name="search" placeholder="Search receipt, student…" value="<?php echo esc_attr( $search ); ?>"></div>
				</form>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Receipt</th><th>Student</th><th>Class</th><th>Date</th><th>Amount</th><th>Method</th><th>Status</th><th>Action</th></tr></thead>
					<tbody>
					<?php if ( empty( $records ) ) : ?>
					<tr><td colspan="8" class="text-center text-muted" style="padding:32px">No records found.</td></tr>
					<?php else : ?>
					<?php foreach ( $records as $r ) : ?>
					<tr>
						<td><code><?php echo esc_html( $r['receipt_number'] ); ?></code></td>
						<td>
							<div style="font-weight:500"><?php echo esc_html( $r['first_name'] . ' ' . $r['last_name'] ); ?></div>
							<div style="font-size:11px;color:var(--text-muted)"><?php echo esc_html( $r['student_no'] ); ?></div>
						</td>
						<td><?php echo esc_html( $r['class_name'] ?: '—' ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_date( $r['payment_date'] ) ); ?></td>
						<td style="font-weight:700;color:var(--iserp-success)"><?php echo esc_html( ERP_Helper::format_currency( (float) $r['amount_paid'] ) ); ?></td>
						<td><?php echo esc_html( ucwords( str_replace( '_', ' ', $r['payment_method'] ) ) ); ?></td>
						<td><span class="iserp-badge badge-success"><?php echo esc_html( ucfirst( $r['status'] ) ); ?></span></td>
						<td>
							<a href="<?php echo esc_url( admin_url( 'admin-ajax.php?action=iserp_fee_receipt&id=' . $r['id'] . '&nonce=' . wp_create_nonce( 'iserp_ajax' ) ) ); ?>" class="iserp-btn btn-sm btn-secondary" target="_blank">🖨️ Receipt</a>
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
	 * Render pending fees list.
	 */
	private function render_pending(): void {
		global $wpdb;

		$class_id  = isset( $_GET['class_id'] ) ? (int) $_GET['class_id'] : 0;
		$classes   = ERP_Helper::get_classes();
		$session_id = ERP_Helper::get_current_session_id();

		$where = [ 's.status = "active"' ];
		if ( $class_id ) $where[] = 's.class_id = ' . $class_id;
		$where_sql = implode( ' AND ', $where );

		// Students with pending fees: have fee structure but no full payment this month.
		$students = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT s.id, s.first_name, s.last_name, s.student_id, s.mobile, c.name AS class_name,
				        COALESCE(SUM(fs.amount), 0) AS total_due,
				        COALESCE(paid.paid_this_month, 0) AS paid_this_month
				 FROM {$wpdb->prefix}erp_students s
				 LEFT JOIN {$wpdb->prefix}erp_classes c ON s.class_id = c.id
				 LEFT JOIN {$wpdb->prefix}erp_fee_structures fs ON fs.class_id = s.class_id AND fs.session_id = %d
				 LEFT JOIN (
				   SELECT student_id, SUM(amount_paid) AS paid_this_month
				   FROM {$wpdb->prefix}erp_fee_collections
				   WHERE MONTH(payment_date) = MONTH(NOW()) AND YEAR(payment_date) = YEAR(NOW()) AND status = 'paid'
				   GROUP BY student_id
				 ) paid ON paid.student_id = s.id
				 WHERE {$where_sql}
				 HAVING (total_due - paid_this_month) > 0
				 ORDER BY (total_due - paid_this_month) DESC",
				$session_id
			),
			ARRAY_A
		) ?: [];

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">⏳ Pending Fees <span class="iserp-badge badge-danger" style="margin-left:8px"><?php echo esc_html( count( $students ) ); ?></span></h3>
			</div>
			<div class="iserp-card-body" style="padding:12px 20px">
				<form method="GET">
					<input type="hidden" name="page" value="iserp-fees">
					<input type="hidden" name="tab" value="pending">
					<div style="display:flex;gap:10px;align-items:flex-end">
						<div class="form-group">
							<label class="form-label">Class</label>
							<select class="form-control" name="class_id">
								<option value="">All Classes</option>
								<?php foreach ( $classes as $c ) : ?>
								<option value="<?php echo esc_attr( $c['id'] ); ?>" <?php selected( $class_id, $c['id'] ); ?>><?php echo esc_html( $c['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<button type="submit" class="iserp-btn btn-primary">Filter</button>
					</div>
				</form>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>#</th><th>Student</th><th>Class</th><th>Mobile</th><th>Due</th><th>Paid (Month)</th><th>Pending</th><th>Action</th></tr></thead>
					<tbody>
					<?php if ( empty( $students ) ) : ?>
					<tr><td colspan="8" class="text-center text-muted" style="padding:32px">No pending fees! 🎉</td></tr>
					<?php else : ?>
					<?php foreach ( $students as $i => $stu ) :
						$pending = (float) $stu['total_due'] - (float) $stu['paid_this_month'];
						?>
					<tr>
						<td><?php echo esc_html( $i + 1 ); ?></td>
						<td>
							<div style="font-weight:600"><?php echo esc_html( $stu['first_name'] . ' ' . $stu['last_name'] ); ?></div>
							<div style="font-size:11px;color:var(--text-muted)"><?php echo esc_html( $stu['student_id'] ); ?></div>
						</td>
						<td><?php echo esc_html( $stu['class_name'] ?: '—' ); ?></td>
						<td><?php echo esc_html( $stu['mobile'] ?: '—' ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_currency( (float) $stu['total_due'] ) ); ?></td>
						<td style="color:var(--iserp-success)"><?php echo esc_html( ERP_Helper::format_currency( (float) $stu['paid_this_month'] ) ); ?></td>
						<td style="color:var(--iserp-danger);font-weight:700"><?php echo esc_html( ERP_Helper::format_currency( $pending ) ); ?></td>
						<td>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-fees&tab=collect&student_id=' . $stu['id'] ) ); ?>" class="iserp-btn btn-sm btn-primary">💰 Collect</a>
						</td>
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
	 * Render fee structure management.
	 */
	private function render_structure(): void {
		ERP_Security::check_capability( 'iserp_manage_fees' );

		global $wpdb;

		$classes     = ERP_Helper::get_classes();
		$categories  = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}erp_fee_categories WHERE is_active=1 ORDER BY name", ARRAY_A ) ?: [];
		$sessions    = ERP_Helper::get_sessions();
		$session_id  = isset( $_GET['session_id'] ) ? (int) $_GET['session_id'] : ERP_Helper::get_current_session_id();
		$class_id    = isset( $_GET['class_id'] ) ? (int) $_GET['class_id'] : 0;

		$structures = [];
		if ( $class_id ) {
			$structures = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT fs.*, fc.name AS cat_name FROM {$wpdb->prefix}erp_fee_structures fs
					 LEFT JOIN {$wpdb->prefix}erp_fee_categories fc ON fs.category_id = fc.id
					 WHERE fs.class_id = %d AND fs.session_id = %d ORDER BY fc.name",
					$class_id,
					$session_id
				),
				ARRAY_A
			) ?: [];
		}

		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">📐 Fee Structure</h3></div>
			<div class="iserp-card-body">
				<form method="GET" style="margin-bottom:20px">
					<input type="hidden" name="page" value="iserp-fees">
					<input type="hidden" name="tab" value="structure">
					<div style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
						<div class="form-group">
							<label class="form-label">Session</label>
							<select class="form-control" name="session_id">
								<?php foreach ( $sessions as $s ) : ?>
								<option value="<?php echo esc_attr( $s['id'] ); ?>" <?php selected( $session_id, $s['id'] ); ?>><?php echo esc_html( $s['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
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
						<button type="submit" class="iserp-btn btn-primary">Load</button>
					</div>
				</form>

				<?php if ( $class_id ) : ?>
				<form id="fee-structure-form">
					<input type="hidden" name="action" value="iserp_save_fee_structure">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
					<input type="hidden" name="class_id" value="<?php echo esc_attr( $class_id ); ?>">
					<input type="hidden" name="session_id" value="<?php echo esc_attr( $session_id ); ?>">

					<table class="iserp-table" style="margin-bottom:16px">
						<thead><tr><th>Fee Category</th><th>Amount (₹)</th><th>Frequency</th><th>Late Fee/Day (₹)</th><th>Grace Days</th><th>Due Date</th></tr></thead>
						<tbody>
						<?php foreach ( $categories as $cat ) :
							$existing = null;
							foreach ( $structures as $st ) {
								if ( (int) $st['category_id'] === (int) $cat['id'] ) { $existing = $st; break; }
							}
							?>
						<tr>
							<td style="font-weight:600"><?php echo esc_html( $cat['name'] ); ?></td>
							<td><input type="number" step="0.01" name="fees[<?php echo esc_attr( $cat['id'] ); ?>][amount]" class="form-control" style="width:120px" value="<?php echo esc_attr( $existing['amount'] ?? '' ); ?>"></td>
							<td>
								<select name="fees[<?php echo esc_attr( $cat['id'] ); ?>][frequency]" class="form-control" style="width:140px">
									<?php foreach ( [ 'monthly', 'quarterly', 'half_yearly', 'annually', 'one_time' ] as $freq ) : ?>
									<option value="<?php echo esc_attr( $freq ); ?>" <?php selected( $existing['frequency'] ?? 'monthly', $freq ); ?>><?php echo esc_html( ucwords( str_replace( '_', ' ', $freq ) ) ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
							<td><input type="number" step="0.01" name="fees[<?php echo esc_attr( $cat['id'] ); ?>][late_fee_amount]" class="form-control" style="width:100px" value="<?php echo esc_attr( $existing['late_fee_amount'] ?? '0' ); ?>"></td>
							<td><input type="number" name="fees[<?php echo esc_attr( $cat['id'] ); ?>][grace_days]" class="form-control" style="width:80px" value="<?php echo esc_attr( $existing['grace_days'] ?? '0' ); ?>"></td>
							<td><input type="date" name="fees[<?php echo esc_attr( $cat['id'] ); ?>][due_date]" class="form-control" style="width:140px" value="<?php echo esc_attr( $existing['due_date'] ?? '' ); ?>"></td>
						</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<button type="button" class="iserp-btn btn-primary" onclick="saveFeeStructure()">💾 Save Fee Structure</button>
				</form>

				<script>
				function saveFeeStructure() {
					var data = new FormData(document.getElementById('fee-structure-form'));
					fetch(window.iserpData.ajaxUrl, { method: 'POST', body: data })
						.then(r => r.json())
						.then(res => {
							if (res.success) ISERP.toast(res.data.message, 'success');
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
	 * Render fee categories.
	 */
	private function render_categories(): void {
		ERP_Security::check_capability( 'iserp_manage_fees' );

		global $wpdb;
		$cats = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}erp_fee_categories ORDER BY name", ARRAY_A ) ?: [];

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">🏷️ Fee Categories</h3>
				<button class="iserp-btn btn-primary" onclick="showAddCatModal()">➕ Add Category</button>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Name</th><th>Code</th><th>Description</th><th>Status</th><th>Actions</th></tr></thead>
					<tbody>
					<?php foreach ( $cats as $cat ) : ?>
					<tr>
						<td style="font-weight:600"><?php echo esc_html( $cat['name'] ); ?></td>
						<td><code><?php echo esc_html( $cat['code'] ); ?></code></td>
						<td><?php echo esc_html( $cat['description'] ?: '—' ); ?></td>
						<td><span class="iserp-badge <?php echo $cat['is_active'] ? 'badge-success' : 'badge-muted'; ?>"><?php echo $cat['is_active'] ? 'Active' : 'Inactive'; ?></span></td>
						<td>
							<button class="iserp-btn btn-sm btn-danger iserp-delete-btn" data-action="iserp_delete_fee_category" data-id="<?php echo esc_attr( $cat['id'] ); ?>" data-label="<?php echo esc_attr( $cat['name'] ); ?>">🗑️</button>
						</td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- Add Category Modal -->
		<div id="add-cat-modal" class="iserp-modal-overlay" style="display:none">
			<div class="iserp-modal" style="max-width:480px">
				<div class="iserp-modal-header">
					<h3>➕ Add Fee Category</h3>
					<button class="modal-close" onclick="closeAddCatModal()">✕</button>
				</div>
				<div class="iserp-modal-body">
					<form id="add-cat-form">
						<input type="hidden" name="action" value="iserp_add_fee_category">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
						<div class="form-group" style="margin-bottom:16px">
							<label class="form-label">Name <span class="required">*</span></label>
							<input type="text" class="form-control" name="name" required>
						</div>
						<div class="form-group" style="margin-bottom:16px">
							<label class="form-label">Code <span class="required">*</span></label>
							<input type="text" class="form-control" name="code" required placeholder="e.g. TUITION">
						</div>
						<div class="form-group">
							<label class="form-label">Description</label>
							<textarea class="form-control" name="description" rows="2"></textarea>
						</div>
					</form>
				</div>
				<div class="iserp-modal-footer">
					<button class="iserp-btn btn-secondary" onclick="closeAddCatModal()">Cancel</button>
					<button class="iserp-btn btn-primary" onclick="submitAddCat()">Save</button>
				</div>
			</div>
		</div>
		<script>
		function showAddCatModal() { document.getElementById('add-cat-modal').style.display = 'flex'; }
		function closeAddCatModal() { document.getElementById('add-cat-modal').style.display = 'none'; }
		function submitAddCat() {
			var data = new FormData(document.getElementById('add-cat-form'));
			fetch(window.iserpData.ajaxUrl, { method: 'POST', body: data })
				.then(r => r.json())
				.then(res => {
					if (res.success) { ISERP.toast(res.data.message, 'success'); setTimeout(() => location.reload(), 800); }
					else ISERP.toast(res.data?.message || 'Error', 'error');
				});
		}
		</script>
		<?php
	}

	/**
	 * Render discounts/scholarships.
	 */
	private function render_discounts(): void {
		global $wpdb;
		$discounts = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}erp_fee_discounts ORDER BY name", ARRAY_A ) ?: [];

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">🎁 Discounts & Scholarships</h3>
				<a href="#" class="iserp-btn btn-primary" onclick="document.getElementById('add-disc-modal').style.display='flex';return false">➕ Add</a>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Name</th><th>Type</th><th>Value</th><th>Applicable To</th><th>Scholarship</th><th>Status</th><th>Del</th></tr></thead>
					<tbody>
					<?php if ( empty( $discounts ) ) : ?>
					<tr><td colspan="7" class="text-center text-muted" style="padding:24px">No discounts configured.</td></tr>
					<?php else : ?>
					<?php foreach ( $discounts as $d ) : ?>
					<tr>
						<td style="font-weight:600"><?php echo esc_html( $d['name'] ); ?></td>
						<td><?php echo esc_html( ucfirst( $d['discount_type'] ) ); ?></td>
						<td><?php echo $d['discount_type'] === 'percentage' ? esc_html( $d['value'] . '%' ) : esc_html( ERP_Helper::format_currency( (float) $d['value'] ) ); ?></td>
						<td><?php echo esc_html( ucfirst( $d['applicable_to'] ) ); ?></td>
						<td><?php echo $d['is_scholarship'] ? '<span class="iserp-badge badge-purple">Yes</span>' : '—'; ?></td>
						<td><span class="iserp-badge <?php echo $d['is_active'] ? 'badge-success' : 'badge-muted'; ?>"><?php echo $d['is_active'] ? 'Active' : 'Inactive'; ?></span></td>
						<td><button class="iserp-btn btn-sm btn-danger iserp-delete-btn" data-action="iserp_delete_fee_discount" data-id="<?php echo esc_attr( $d['id'] ); ?>" data-label="<?php echo esc_attr( $d['name'] ); ?>">🗑️</button></td>
					</tr>
					<?php endforeach; ?>
					<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div id="add-disc-modal" class="iserp-modal-overlay" style="display:none">
			<div class="iserp-modal" style="max-width:520px">
				<div class="iserp-modal-header"><h3>Add Discount</h3><button class="modal-close" onclick="document.getElementById('add-disc-modal').style.display='none'">✕</button></div>
				<div class="iserp-modal-body">
					<form id="add-disc-form">
						<input type="hidden" name="action" value="iserp_add_fee_discount">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
						<div class="iserp-form-grid">
							<div class="form-group"><label class="form-label">Name</label><input type="text" class="form-control" name="name" required></div>
							<div class="form-group"><label class="form-label">Type</label>
								<select class="form-control" name="discount_type">
									<option value="percentage">Percentage</option>
									<option value="fixed">Fixed Amount</option>
								</select>
							</div>
							<div class="form-group"><label class="form-label">Value</label><input type="number" step="0.01" class="form-control" name="value" required></div>
							<div class="form-group"><label class="form-label">Is Scholarship?</label>
								<select class="form-control" name="is_scholarship">
									<option value="0">No</option>
									<option value="1">Yes</option>
								</select>
							</div>
						</div>
					</form>
				</div>
				<div class="iserp-modal-footer">
					<button class="iserp-btn btn-secondary" onclick="document.getElementById('add-disc-modal').style.display='none'">Cancel</button>
					<button class="iserp-btn btn-primary" onclick="submitDiscount()">Save</button>
				</div>
			</div>
		</div>
		<script>
		function submitDiscount() {
			var data = new FormData(document.getElementById('add-disc-form'));
			fetch(window.iserpData.ajaxUrl, { method: 'POST', body: data })
				.then(r => r.json())
				.then(res => {
					if (res.success) { ISERP.toast(res.data.message, 'success'); setTimeout(() => location.reload(), 800); }
					else ISERP.toast(res.data?.message || 'Error', 'error');
				});
		}
		</script>
		<?php
	}

	// ── Static CRUD methods (called by AJAX handler) ────────────

	/**
	 * Collect fee payment.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string, receipt_id?: int}
	 */
	public static function collect( array $data ): array {
		global $wpdb;

		$student_id = ERP_Security::sanitize_int( $data['student_id'] ?? 0 );
		if ( ! $student_id ) {
			return [ 'success' => false, 'message' => 'Invalid student.' ];
		}

		$receipt_number = ERP_Helper::generate_receipt_number();
		$amount_paid    = ERP_Security::sanitize_decimal( $data['amount_paid'] ?? 0 );
		$discount       = ERP_Security::sanitize_decimal( $data['discount_amount'] ?? 0 );
		$late_fee       = ERP_Security::sanitize_decimal( $data['late_fee'] ?? 0 );
		$total          = $amount_paid - $discount + $late_fee;

		$insert = [
			'receipt_number'  => $receipt_number,
			'student_id'      => $student_id,
			'session_id'      => ERP_Helper::get_current_session_id(),
			'amount_paid'     => $amount_paid,
			'discount_amount' => $discount,
			'late_fee'        => $late_fee,
			'total_amount'    => max( 0, $total ),
			'payment_date'    => ERP_Security::sanitize_date( $data['payment_date'] ?? gmdate( 'Y-m-d' ) ),
			'payment_method'  => ERP_Security::sanitize_text( $data['payment_method'] ?? 'cash' ),
			'transaction_id'  => ERP_Security::sanitize_text( $data['transaction_id'] ?? '' ),
			'payment_for'     => isset( $data['categories'] ) ? wp_json_encode( $data['categories'] ) : null,
			'months_covered'  => ERP_Security::sanitize_text( $data['months_covered'] ?? '' ),
			'remark'          => ERP_Security::sanitize_textarea( $data['remark'] ?? '' ),
			'collected_by'    => get_current_user_id(),
			'status'          => 'paid',
		];

		$result = $wpdb->insert( $wpdb->prefix . 'erp_fee_collections', $insert );

		if ( false === $result ) {
			return [ 'success' => false, 'message' => 'DB error: ' . $wpdb->last_error ];
		}

		$id = $wpdb->insert_id;
		ERP_Audit_Log::log( 'fee_collected', 'student', $student_id, "Receipt {$receipt_number} — " . ERP_Helper::format_currency( $amount_paid ) );

		return [
			'success'    => true,
			'message'    => "Fee collected! Receipt: {$receipt_number}",
			'receipt_id' => $id,
		];
	}

	/**
	 * Save fee structure for a class.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	public static function save_structure( array $data ): array {
		global $wpdb;

		$class_id   = ERP_Security::sanitize_int( $data['class_id'] ?? 0 );
		$session_id = ERP_Security::sanitize_int( $data['session_id'] ?? 0 );
		$fees       = $data['fees'] ?? [];

		if ( ! $class_id || ! $session_id ) {
			return [ 'success' => false, 'message' => 'Invalid class or session.' ];
		}

		foreach ( $fees as $cat_id => $fee_data ) {
			$cat_id = (int) $cat_id;
			$amount = ERP_Security::sanitize_decimal( $fee_data['amount'] ?? 0 );

			if ( $amount <= 0 ) continue;

			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$wpdb->prefix}erp_fee_structures (category_id, class_id, session_id, amount, frequency, late_fee_amount, grace_days, due_date)
					 VALUES (%d, %d, %d, %f, %s, %f, %d, %s)
					 ON DUPLICATE KEY UPDATE amount = VALUES(amount), frequency = VALUES(frequency),
					 late_fee_amount = VALUES(late_fee_amount), grace_days = VALUES(grace_days), due_date = VALUES(due_date)",
					$cat_id,
					$class_id,
					$session_id,
					$amount,
					ERP_Security::sanitize_text( $fee_data['frequency'] ?? 'monthly' ),
					ERP_Security::sanitize_decimal( $fee_data['late_fee_amount'] ?? 0 ),
					ERP_Security::sanitize_int( $fee_data['grace_days'] ?? 0 ),
					ERP_Security::sanitize_date( $fee_data['due_date'] ?? '' ) ?: null
				)
			);
		}

		return [ 'success' => true, 'message' => 'Fee structure saved!' ];
	}
}
