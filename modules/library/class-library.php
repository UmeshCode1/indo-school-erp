<?php
/**
 * Library module.
 *
 * @package IndoSchoolERP\Modules\Library
 */

namespace IndoSchoolERP\Modules\Library;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use IndoSchoolERP\Core\ERP_Security;
use IndoSchoolERP\Core\ERP_Helper;
use IndoSchoolERP\Core\ERP_Audit_Log;

/**
 * Class Library
 */
class Library {

	/**
	 * Render the library page.
	 *
	 * @param string $tab Active tab.
	 */
	public function render( string $tab = '' ): void {
		ERP_Security::check_capability( 'iserp_view_library' );

		$tab = $tab ?: 'books';

		?>
		<div class="iserp-page-header">
			<h1 class="iserp-page-title">📚 Library</h1>
		</div>

		<div class="iserp-tabs">
			<?php
			$tabs = [
				'books'   => '📖 Books Catalog',
				'issued'  => '📋 Issued Books',
				'overdue' => '⚠️ Overdue',
				'add'     => '➕ Add Book',
			];
			foreach ( $tabs as $key => $label ) :
				$url = admin_url( 'admin.php?page=iserp-library&tab=' . $key );
				?>
			<a class="iserp-tab <?php echo $tab === $key ? 'active' : ''; ?>" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</div>

		<?php
		switch ( $tab ) {
			case 'issued':  $this->render_issued(); break;
			case 'overdue': $this->render_overdue(); break;
			case 'add':     $this->render_add_form(); break;
			default:        $this->render_catalog();
		}
	}

	/**
	 * Render book catalog.
	 */
	private function render_catalog(): void {
		global $wpdb;

		$search   = isset( $_GET['search'] ) ? ERP_Security::sanitize_text( $_GET['search'] ) : '';
		$per_page = 25;
		$paged    = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;
		$offset   = ( $paged - 1 ) * $per_page;

		$where  = [ '1=1' ];
		$params = [];

		if ( $search ) {
			$like    = '%' . $wpdb->esc_like( $search ) . '%';
			$where[] = '(b.title LIKE %s OR b.author LIKE %s OR b.isbn LIKE %s OR b.category LIKE %s)';
			$params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
		}

		$where_sql = implode( ' AND ', $where );

		$total = (int) $wpdb->get_var(
			$params
				? $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}erp_library_books b WHERE {$where_sql}", ...$params )
				: "SELECT COUNT(*) FROM {$wpdb->prefix}erp_library_books b WHERE {$where_sql}"
		);

		$query = "SELECT b.*, (b.total_copies - b.issued_copies) AS available FROM {$wpdb->prefix}erp_library_books b WHERE {$where_sql} ORDER BY b.title ASC LIMIT {$per_page} OFFSET {$offset}";
		$books = $params ? $wpdb->get_results( $wpdb->prepare( $query, ...$params ), ARRAY_A ) : $wpdb->get_results( $query, ARRAY_A );

		$pagination = ERP_Helper::paginate( $total, $per_page, $paged, admin_url( 'admin.php?page=iserp-library&tab=books' ) );

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">📖 Books <span class="iserp-badge badge-info" style="margin-left:8px"><?php echo esc_html( $total ); ?></span></h3>
				<form method="GET" style="display:flex;gap:8px">
					<input type="hidden" name="page" value="iserp-library">
					<input type="hidden" name="tab" value="books">
					<input type="text" class="form-control" name="search" placeholder="Search title, author, ISBN…" value="<?php echo esc_attr( $search ); ?>">
					<button type="submit" class="iserp-btn btn-primary">🔍</button>
				</form>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Title</th><th>Author</th><th>ISBN</th><th>Category</th><th>Total</th><th>Issued</th><th>Available</th><th>Actions</th></tr></thead>
					<tbody>
					<?php if ( empty( $books ) ) : ?>
					<tr><td colspan="8" class="text-center text-muted" style="padding:32px">No books found.</td></tr>
					<?php else : ?>
					<?php foreach ( $books as $book ) : ?>
					<tr>
						<td style="font-weight:600"><?php echo esc_html( $book['title'] ); ?></td>
						<td><?php echo esc_html( $book['author'] ?: '—' ); ?></td>
						<td><code style="font-size:11px"><?php echo esc_html( $book['isbn'] ?: '—' ); ?></code></td>
						<td><?php echo esc_html( $book['category'] ?: '—' ); ?></td>
						<td><?php echo esc_html( $book['total_copies'] ); ?></td>
						<td><?php echo esc_html( $book['issued_copies'] ); ?></td>
						<td>
							<span class="iserp-badge <?php echo $book['available'] > 0 ? 'badge-success' : 'badge-danger'; ?>">
								<?php echo esc_html( $book['available'] ); ?>
							</span>
						</td>
						<td>
							<div class="btn-group">
								<?php if ( $book['available'] > 0 ) : ?>
								<button class="iserp-btn btn-sm btn-primary" onclick="showIssueModal(<?php echo esc_attr( $book['id'] ); ?>, '<?php echo esc_js( $book['title'] ); ?>')">📤 Issue</button>
								<?php endif; ?>
								<button class="iserp-btn btn-sm btn-danger iserp-delete-btn" data-action="iserp_delete_book" data-id="<?php echo esc_attr( $book['id'] ); ?>" data-label="<?php echo esc_attr( $book['title'] ); ?>">🗑️</button>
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

		<!-- Issue Book Modal -->
		<div id="issue-modal" class="iserp-modal-overlay" style="display:none">
			<div class="iserp-modal" style="max-width:500px">
				<div class="iserp-modal-header"><h3>📤 Issue Book</h3><button class="modal-close" onclick="document.getElementById('issue-modal').style.display='none'">✕</button></div>
				<div class="iserp-modal-body">
					<form id="issue-form">
						<input type="hidden" name="action" value="iserp_issue_book">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
						<input type="hidden" name="book_id" id="issue-book-id">
						<p style="margin-bottom:16px;font-weight:600" id="issue-book-title"></p>
						<div class="iserp-form-grid">
							<div class="form-group">
								<label class="form-label">Student ID</label>
								<input type="text" class="form-control" name="student_code" placeholder="Enter student ID" required>
							</div>
							<div class="form-group">
								<label class="form-label">Due Date</label>
								<input type="date" class="form-control iserp-datepicker" name="due_date" required value="<?php echo esc_attr( gmdate( 'Y-m-d', strtotime( '+14 days' ) ) ); ?>">
							</div>
						</div>
					</form>
				</div>
				<div class="iserp-modal-footer">
					<button class="iserp-btn btn-secondary" onclick="document.getElementById('issue-modal').style.display='none'">Cancel</button>
					<button class="iserp-btn btn-primary" onclick="submitIssue()">Issue Book</button>
				</div>
			</div>
		</div>
		<script>
		function showIssueModal(bookId, title) {
			document.getElementById('issue-book-id').value = bookId;
			document.getElementById('issue-book-title').textContent = '📖 ' + title;
			document.getElementById('issue-modal').style.display = 'flex';
		}

		function submitIssue() {
			var data = new FormData(document.getElementById('issue-form'));
			fetch(window.iserpData.ajaxUrl, { method: 'POST', body: data })
				.then(r => r.json())
				.then(res => {
					if (res.success) { ISERP.toast(res.data.message, 'success'); document.getElementById('issue-modal').style.display='none'; setTimeout(() => location.reload(), 600); }
					else ISERP.toast(res.data?.message || 'Error', 'error');
				});
		}
		</script>
		<?php
	}

	/**
	 * Render issued books list.
	 */
	private function render_issued(): void {
		global $wpdb;

		$issues = $wpdb->get_results(
			"SELECT li.*, b.title, b.isbn, s.first_name, s.last_name, s.student_id AS student_no
			 FROM {$wpdb->prefix}erp_library_issues li
			 LEFT JOIN {$wpdb->prefix}erp_library_books b ON li.book_id = b.id
			 LEFT JOIN {$wpdb->prefix}erp_students s ON li.student_id = s.id
			 WHERE li.status = 'issued'
			 ORDER BY li.issue_date DESC",
			ARRAY_A
		) ?: [];

		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">📋 Currently Issued Books <span class="iserp-badge badge-info" style="margin-left:8px"><?php echo esc_html( count( $issues ) ); ?></span></h3></div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>#</th><th>Book Title</th><th>Student</th><th>Issue Date</th><th>Due Date</th><th>Status</th><th>Return</th></tr></thead>
					<tbody>
					<?php foreach ( $issues as $i => $issue ) :
						$overdue = strtotime( $issue['due_date'] ) < time();
						?>
					<tr>
						<td><?php echo esc_html( $i + 1 ); ?></td>
						<td style="font-weight:600"><?php echo esc_html( $issue['title'] ); ?></td>
						<td>
							<?php echo esc_html( $issue['first_name'] . ' ' . $issue['last_name'] ); ?>
							<div style="font-size:11px;color:var(--text-muted)"><?php echo esc_html( $issue['student_no'] ); ?></div>
						</td>
						<td><?php echo esc_html( ERP_Helper::format_date( $issue['issue_date'] ) ); ?></td>
						<td><span class="iserp-badge <?php echo $overdue ? 'badge-danger' : 'badge-success'; ?>"><?php echo esc_html( ERP_Helper::format_date( $issue['due_date'] ) ); ?></span></td>
						<td><?php echo $overdue ? '<span class="iserp-badge badge-danger">Overdue</span>' : '<span class="iserp-badge badge-success">On Time</span>'; ?></td>
						<td>
							<button class="iserp-btn btn-sm btn-primary iserp-delete-btn" data-action="iserp_return_book" data-id="<?php echo esc_attr( $issue['id'] ); ?>" data-label="book return">📥 Return</button>
						</td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	/**
	 * Render overdue books.
	 */
	private function render_overdue(): void {
		global $wpdb;

		$overdue = $wpdb->get_results(
			"SELECT li.*, b.title, s.first_name, s.last_name, s.student_id AS student_no, s.mobile,
			        DATEDIFF(NOW(), li.due_date) AS days_overdue
			 FROM {$wpdb->prefix}erp_library_issues li
			 LEFT JOIN {$wpdb->prefix}erp_library_books b ON li.book_id = b.id
			 LEFT JOIN {$wpdb->prefix}erp_students s ON li.student_id = s.id
			 WHERE li.status = 'issued' AND li.due_date < CURDATE()
			 ORDER BY days_overdue DESC",
			ARRAY_A
		) ?: [];

		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">⚠️ Overdue Books <span class="iserp-badge badge-danger" style="margin-left:8px"><?php echo esc_html( count( $overdue ) ); ?></span></h3></div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Book</th><th>Student</th><th>Mobile</th><th>Due Date</th><th>Overdue (Days)</th><th>Return</th></tr></thead>
					<tbody>
					<?php if ( empty( $overdue ) ) : ?>
					<tr><td colspan="6" class="text-center text-muted" style="padding:24px">No overdue books! 🎉</td></tr>
					<?php else : ?>
					<?php foreach ( $overdue as $row ) : ?>
					<tr>
						<td style="font-weight:600"><?php echo esc_html( $row['title'] ); ?></td>
						<td><?php echo esc_html( $row['first_name'] . ' ' . $row['last_name'] ); ?><div style="font-size:11px;color:var(--text-muted)"><?php echo esc_html( $row['student_no'] ); ?></div></td>
						<td><?php echo esc_html( $row['mobile'] ?: '—' ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_date( $row['due_date'] ) ); ?></td>
						<td style="color:var(--iserp-danger);font-weight:700"><?php echo esc_html( $row['days_overdue'] . ' days' ); ?></td>
						<td><button class="iserp-btn btn-sm btn-primary iserp-delete-btn" data-action="iserp_return_book" data-id="<?php echo esc_attr( $row['id'] ); ?>" data-label="book">📥 Return</button></td>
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
	 * Render add book form.
	 */
	private function render_add_form(): void {
		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">➕ Add Book</h3></div>
			<div class="iserp-card-body">
				<form class="iserp-ajax-form" data-action="iserp_add_book">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
					<div class="iserp-form-grid">
						<div class="form-group full-width" style="grid-column:1/-1">
							<label class="form-label">Book Title <span class="required">*</span></label>
							<input type="text" class="form-control" name="title" required>
						</div>
						<div class="form-group"><label class="form-label">Author</label><input type="text" class="form-control" name="author"></div>
						<div class="form-group"><label class="form-label">ISBN</label><input type="text" class="form-control" name="isbn"></div>
						<div class="form-group"><label class="form-label">Category</label><input type="text" class="form-control" name="category" placeholder="Science, History, Fiction…"></div>
						<div class="form-group"><label class="form-label">Publisher</label><input type="text" class="form-control" name="publisher"></div>
						<div class="form-group"><label class="form-label">Publication Year</label><input type="number" class="form-control" name="pub_year" min="1900" max="<?php echo esc_attr( gmdate( 'Y' ) ); ?>"></div>
						<div class="form-group"><label class="form-label">Language</label><input type="text" class="form-control" name="language" value="English"></div>
						<div class="form-group"><label class="form-label">Total Copies</label><input type="number" class="form-control" name="total_copies" value="1" min="1" required></div>
						<div class="form-group"><label class="form-label">Price (₹)</label><input type="number" step="0.01" class="form-control" name="price" value="0"></div>
					</div>
					<div class="form-actions" style="margin-top:16px">
						<button type="submit" class="iserp-btn btn-primary">📖 Add Book</button>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=iserp-library' ) ); ?>" class="iserp-btn btn-secondary">Cancel</a>
					</div>
				</form>
			</div>
		</div>
		<?php
	}

	// ── Static CRUD ─────────────────────────────────────────────

	/**
	 * Add a book.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	public static function add_book( array $data ): array {
		global $wpdb;

		$title = ERP_Security::sanitize_text( $data['title'] ?? '' );
		if ( ! $title ) return [ 'success' => false, 'message' => 'Title required.' ];

		$wpdb->insert( $wpdb->prefix . 'erp_library_books', [
			'title'         => $title,
			'author'        => ERP_Security::sanitize_text( $data['author'] ?? '' ),
			'isbn'          => ERP_Security::sanitize_text( $data['isbn'] ?? '' ),
			'category'      => ERP_Security::sanitize_text( $data['category'] ?? '' ),
			'publisher'     => ERP_Security::sanitize_text( $data['publisher'] ?? '' ),
			'pub_year'      => ERP_Security::sanitize_int( $data['pub_year'] ?? 0 ) ?: null,
			'language'      => ERP_Security::sanitize_text( $data['language'] ?? 'English' ),
			'total_copies'  => max( 1, ERP_Security::sanitize_int( $data['total_copies'] ?? 1 ) ),
			'issued_copies' => 0,
			'price'         => ERP_Security::sanitize_decimal( $data['price'] ?? 0 ),
		] );

		return [ 'success' => true, 'message' => "Book '{$title}' added!", 'reload' => true ];
	}

	/**
	 * Issue a book to a student.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	public static function issue_book( array $data ): array {
		global $wpdb;

		$book_id      = ERP_Security::sanitize_int( $data['book_id'] ?? 0 );
		$student_code = ERP_Security::sanitize_text( $data['student_code'] ?? '' );
		$due_date     = ERP_Security::sanitize_date( $data['due_date'] ?? '' );

		$book = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}erp_library_books WHERE id=%d", $book_id ), ARRAY_A );
		if ( ! $book ) return [ 'success' => false, 'message' => 'Book not found.' ];
		if ( $book['issued_copies'] >= $book['total_copies'] ) return [ 'success' => false, 'message' => 'No copies available.' ];

		$student = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}erp_students WHERE student_id=%s", $student_code ), ARRAY_A );
		if ( ! $student ) return [ 'success' => false, 'message' => 'Student not found: ' . $student_code ];

		$wpdb->insert( $wpdb->prefix . 'erp_library_issues', [
			'book_id'    => $book_id,
			'student_id' => $student['id'],
			'issue_date' => gmdate( 'Y-m-d' ),
			'due_date'   => $due_date,
			'status'     => 'issued',
			'issued_by'  => get_current_user_id(),
		] );

		$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}erp_library_books SET issued_copies = issued_copies + 1 WHERE id = %d", $book_id ) );

		ERP_Audit_Log::log( 'book_issued', 'library', $book_id, "Issued '{$book['title']}' to student {$student_code}" );

		return [ 'success' => true, 'message' => "Book issued successfully!" ];
	}

	/**
	 * Return a book.
	 *
	 * @param int $issue_id Issue record ID.
	 * @return array{success: bool, message: string}
	 */
	public static function return_book( int $issue_id ): array {
		global $wpdb;

		$issue = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}erp_library_issues WHERE id=%d", $issue_id ), ARRAY_A );
		if ( ! $issue ) return [ 'success' => false, 'message' => 'Issue record not found.' ];

		$wpdb->update( $wpdb->prefix . 'erp_library_issues', [ 'status' => 'returned', 'return_date' => gmdate( 'Y-m-d' ) ], [ 'id' => $issue_id ] );
		$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}erp_library_books SET issued_copies = GREATEST(issued_copies - 1, 0) WHERE id = %d", $issue['book_id'] ) );

		ERP_Audit_Log::log( 'book_returned', 'library', $issue['book_id'], "Book returned, issue #{$issue_id}" );

		return [ 'success' => true, 'message' => 'Book returned.' ];
	}

	/**
	 * Search books (returns HTML).
	 *
	 * @param string $q Search query.
	 * @return string HTML.
	 */
	public static function search( string $q ): string {
		global $wpdb;

		$like  = '%' . $wpdb->esc_like( $q ) . '%';
		$books = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}erp_library_books WHERE title LIKE %s OR author LIKE %s OR isbn LIKE %s LIMIT 10",
				$like, $like, $like
			),
			ARRAY_A
		) ?: [];

		if ( empty( $books ) ) return '<p class="text-muted">No books found.</p>';

		$html = '<ul class="iserp-list" style="padding:0;margin:0;list-style:none">';
		foreach ( $books as $b ) {
			$available = $b['total_copies'] - $b['issued_copies'];
			$html .= '<li style="padding:8px 0;border-bottom:1px solid var(--border-color)">';
			$html .= '<strong>' . esc_html( $b['title'] ) . '</strong> by ' . esc_html( $b['author'] ?: '—' );
			$html .= ' <span class="iserp-badge ' . ( $available > 0 ? 'badge-success' : 'badge-danger' ) . '">' . esc_html( $available ) . ' available</span>';
			$html .= '</li>';
		}
		$html .= '</ul>';
		return $html;
	}
}
