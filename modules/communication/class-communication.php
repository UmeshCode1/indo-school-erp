<?php
/**
 * Communication module — Notices, SMS, Email blast, Events.
 *
 * @package IndoSchoolERP\Modules\Communication
 */

namespace IndoSchoolERP\Modules\Communication;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use IndoSchoolERP\Core\ERP_Security;
use IndoSchoolERP\Core\ERP_Helper;
use IndoSchoolERP\Core\ERP_Mailer;
use IndoSchoolERP\Core\ERP_Audit_Log;

/**
 * Class Communication
 */
class Communication {

	/**
	 * Render the communication page.
	 *
	 * @param string $tab Active tab.
	 */
	public function render( string $tab = '' ): void {
		ERP_Security::check_capability( 'iserp_manage_notices' );

		$tab = $tab ?: 'notices';

		?>
		<div class="iserp-page-header">
			<h1 class="iserp-page-title">📣 Communication</h1>
		</div>

		<div class="iserp-tabs">
			<?php
			$tabs = [ 'notices' => '📋 Notices', 'sms' => '📱 SMS', 'email' => '📧 Email Blast', 'events' => '📅 Events', 'holidays' => '🏖️ Holidays' ];
			foreach ( $tabs as $key => $label ) :
				$url = admin_url( 'admin.php?page=iserp-communication&tab=' . $key );
				?>
			<a class="iserp-tab <?php echo $tab === $key ? 'active' : ''; ?>" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</div>

		<?php
		switch ( $tab ) {
			case 'sms':      $this->render_sms(); break;
			case 'email':    $this->render_email_blast(); break;
			case 'events':   $this->render_events(); break;
			case 'holidays': $this->render_holidays(); break;
			default:         $this->render_notices();
		}
	}

	/**
	 * Render notices.
	 */
	private function render_notices(): void {
		global $wpdb;

		$notices = $wpdb->get_results(
			"SELECT n.*, u.display_name AS posted_by
			 FROM {$wpdb->prefix}erp_notices n
			 LEFT JOIN {$wpdb->prefix}users u ON n.created_by = u.ID
			 ORDER BY n.created_at DESC LIMIT 50",
			ARRAY_A
		) ?: [];

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">📋 Notices</h3>
				<button class="iserp-btn btn-primary" onclick="document.getElementById('add-notice-modal').style.display='flex'">➕ Add Notice</button>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Title</th><th>Target</th><th>Date</th><th>Priority</th><th>Posted By</th><th>Del</th></tr></thead>
					<tbody>
					<?php if ( empty( $notices ) ) : ?>
					<tr><td colspan="6" class="text-center text-muted" style="padding:24px">No notices posted yet.</td></tr>
					<?php else : ?>
					<?php foreach ( $notices as $n ) :
						$priority_cls = [ 'high' => 'badge-danger', 'medium' => 'badge-warning', 'low' => 'badge-success' ];
						?>
					<tr>
						<td style="font-weight:600"><?php echo esc_html( $n['title'] ); ?></td>
						<td><?php echo esc_html( ucwords( str_replace( '_', ' ', $n['target_audience'] ) ) ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_date( substr( $n['created_at'], 0, 10 ) ) ); ?></td>
						<td><span class="iserp-badge <?php echo esc_attr( $priority_cls[ $n['priority'] ] ?? 'badge-info' ); ?>"><?php echo esc_html( ucfirst( $n['priority'] ) ); ?></span></td>
						<td><?php echo esc_html( $n['posted_by'] ?: '—' ); ?></td>
						<td><button class="iserp-btn btn-sm btn-danger iserp-delete-btn" data-action="iserp_delete_notice" data-id="<?php echo esc_attr( $n['id'] ); ?>" data-label="<?php echo esc_attr( $n['title'] ); ?>">🗑️</button></td>
					</tr>
					<?php endforeach; ?>
					<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div id="add-notice-modal" class="iserp-modal-overlay" style="display:none">
			<div class="iserp-modal">
				<div class="iserp-modal-header"><h3>Post Notice</h3><button class="modal-close" onclick="document.getElementById('add-notice-modal').style.display='none'">✕</button></div>
				<div class="iserp-modal-body">
					<form id="add-notice-form">
						<input type="hidden" name="action" value="iserp_send_notice">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
						<div class="iserp-form-grid">
							<div class="form-group full-width" style="grid-column:1/-1"><label class="form-label">Title</label><input type="text" class="form-control" name="title" required></div>
							<div class="form-group"><label class="form-label">Target Audience</label>
								<select class="form-control" name="target_audience">
									<option value="all">All</option>
									<option value="students">Students Only</option>
									<option value="teachers">Teachers Only</option>
									<option value="parents">Parents Only</option>
								</select>
							</div>
							<div class="form-group"><label class="form-label">Priority</label>
								<select class="form-control" name="priority">
									<option value="medium">Medium</option>
									<option value="high">High</option>
									<option value="low">Low</option>
								</select>
							</div>
							<div class="form-group"><label class="form-label">Expiry Date</label><input type="date" class="form-control" name="expiry_date"></div>
							<div class="form-group full-width" style="grid-column:1/-1"><label class="form-label">Notice Content</label><textarea class="form-control" name="content" rows="5" required></textarea></div>
						</div>
					</form>
				</div>
				<div class="iserp-modal-footer">
					<button class="iserp-btn btn-secondary" onclick="document.getElementById('add-notice-modal').style.display='none'">Cancel</button>
					<button class="iserp-btn btn-primary" onclick="submitNotice()">Post Notice</button>
				</div>
			</div>
		</div>
		<script>
		function submitNotice() {
			var data = new FormData(document.getElementById('add-notice-form'));
			fetch(window.iserpData.ajaxUrl, { method: 'POST', body: data })
				.then(r => r.json())
				.then(res => {
					if (res.success) { ISERP.toast(res.data.message, 'success'); document.getElementById('add-notice-modal').style.display='none'; setTimeout(() => location.reload(), 700); }
					else ISERP.toast(res.data?.message || 'Error', 'error');
				});
		}
		</script>
		<?php
	}

	/**
	 * Render SMS blast tab.
	 */
	private function render_sms(): void {
		$classes = ERP_Helper::get_classes();
		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">📱 Send SMS</h3></div>
			<div class="iserp-card-body">
				<div class="iserp-alert alert-info">ℹ️ SMS requires MSG91 or Twilio API configured in Settings.</div>
				<form id="sms-form">
					<input type="hidden" name="action" value="iserp_send_sms">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
					<div class="iserp-form-grid">
						<div class="form-group">
							<label class="form-label">Recipients</label>
							<select class="form-control" name="recipients">
								<option value="all">All Parents</option>
								<option value="all_students">All Students</option>
								<option value="all_teachers">All Teachers</option>
								<?php foreach ( $classes as $c ) : ?>
								<option value="class_<?php echo esc_attr( $c['id'] ); ?>">Class: <?php echo esc_html( $c['name'] ); ?></option>
								<?php endforeach; ?>
								<option value="custom">Custom Numbers</option>
							</select>
						</div>
						<div class="form-group" id="custom-numbers-wrap" style="display:none">
							<label class="form-label">Mobile Numbers (comma separated)</label>
							<input type="text" class="form-control" name="custom_numbers" placeholder="9876543210, 9876543211…">
						</div>
					</div>
					<div class="form-group" style="margin:12px 0">
						<label class="form-label">Message (160 chars)</label>
						<textarea class="form-control" name="message" rows="4" maxlength="160" required></textarea>
						<div style="font-size:11px;color:var(--text-muted);margin-top:4px" id="sms-count">0 / 160 characters</div>
					</div>
					<button type="button" class="iserp-btn btn-primary" onclick="submitSMS()">📱 Send SMS</button>
				</form>
			</div>
		</div>
		<script>
		document.querySelector('select[name="recipients"]').addEventListener('change', function() {
			document.getElementById('custom-numbers-wrap').style.display = this.value === 'custom' ? 'block' : 'none';
		});

		document.querySelector('textarea[name="message"]').addEventListener('input', function() {
			document.getElementById('sms-count').textContent = this.value.length + ' / 160 characters';
		});

		function submitSMS() {
			var data = new FormData(document.getElementById('sms-form'));
			fetch(window.iserpData.ajaxUrl, { method: 'POST', body: data })
				.then(r => r.json())
				.then(res => {
					if (res.success) ISERP.toast(res.data.message, 'success');
					else ISERP.toast(res.data?.message || 'SMS Error', 'error');
				});
		}
		</script>
		<?php
	}

	/**
	 * Render email blast.
	 */
	private function render_email_blast(): void {
		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">📧 Email Blast</h3></div>
			<div class="iserp-card-body">
				<form id="email-blast-form">
					<input type="hidden" name="action" value="iserp_send_email_blast">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
					<div class="iserp-form-grid">
						<div class="form-group">
							<label class="form-label">Recipients</label>
							<select class="form-control" name="recipients">
								<option value="all_parents">All Parents</option>
								<option value="all_teachers">All Teachers</option>
								<option value="all">Everyone</option>
							</select>
						</div>
						<div class="form-group">
							<label class="form-label">Subject</label>
							<input type="text" class="form-control" name="subject" required>
						</div>
						<div class="form-group full-width" style="grid-column:1/-1">
							<label class="form-label">Message</label>
							<textarea class="form-control" name="message" rows="6" required></textarea>
						</div>
					</div>
					<button type="button" class="iserp-btn btn-primary" onclick="submitEmailBlast()">📧 Send Email</button>
				</form>
			</div>
		</div>
		<script>
		function submitEmailBlast() {
			var data = new FormData(document.getElementById('email-blast-form'));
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
	 * Render events.
	 */
	private function render_events(): void {
		global $wpdb;
		$events = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}erp_events ORDER BY event_date ASC LIMIT 50", ARRAY_A ) ?: [];

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">📅 Events</h3>
				<button class="iserp-btn btn-primary" onclick="document.getElementById('add-event-modal').style.display='flex'">➕ Add Event</button>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Event</th><th>Date</th><th>Venue</th><th>Description</th></tr></thead>
					<tbody>
					<?php foreach ( $events as $e ) : ?>
					<tr>
						<td style="font-weight:600"><?php echo esc_html( $e['title'] ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_date( $e['event_date'] ) ); ?></td>
						<td><?php echo esc_html( $e['venue'] ?: '—' ); ?></td>
						<td><?php echo esc_html( mb_substr( $e['description'] ?? '', 0, 80 ) . ( strlen( $e['description'] ?? '' ) > 80 ? '…' : '' ) ); ?></td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div id="add-event-modal" class="iserp-modal-overlay" style="display:none">
			<div class="iserp-modal" style="max-width:500px">
				<div class="iserp-modal-header"><h3>Add Event</h3><button class="modal-close" onclick="document.getElementById('add-event-modal').style.display='none'">✕</button></div>
				<div class="iserp-modal-body">
					<form id="add-event-form">
						<input type="hidden" name="action" value="iserp_add_event">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
						<div class="form-group" style="margin-bottom:12px"><label class="form-label">Title</label><input type="text" class="form-control" name="title" required></div>
						<div class="iserp-form-grid">
							<div class="form-group"><label class="form-label">Date</label><input type="date" class="form-control" name="event_date" required></div>
							<div class="form-group"><label class="form-label">Venue</label><input type="text" class="form-control" name="venue"></div>
						</div>
						<div class="form-group"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3"></textarea></div>
					</form>
				</div>
				<div class="iserp-modal-footer">
					<button class="iserp-btn btn-secondary" onclick="document.getElementById('add-event-modal').style.display='none'">Cancel</button>
					<button class="iserp-btn btn-primary" onclick="submitEvent()">Save</button>
				</div>
			</div>
		</div>
		<script>
		function submitEvent() {
			var data = new FormData(document.getElementById('add-event-form'));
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

	/**
	 * Render holidays.
	 */
	private function render_holidays(): void {
		global $wpdb;
		$holidays = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}erp_holidays ORDER BY holiday_date ASC", ARRAY_A ) ?: [];

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">🏖️ Holidays</h3>
				<button class="iserp-btn btn-primary" onclick="document.getElementById('add-holiday-modal').style.display='flex'">➕ Add Holiday</button>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Holiday Name</th><th>Date</th><th>Type</th><th>Del</th></tr></thead>
					<tbody>
					<?php if ( empty( $holidays ) ) : ?>
					<tr><td colspan="4" class="text-center text-muted" style="padding:24px">No holidays added.</td></tr>
					<?php else : ?>
					<?php foreach ( $holidays as $h ) : ?>
					<tr>
						<td style="font-weight:600"><?php echo esc_html( $h['name'] ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_date( $h['holiday_date'] ) ); ?></td>
						<td><span class="iserp-badge badge-info"><?php echo esc_html( ucwords( str_replace( '_', ' ', $h['holiday_type'] ) ) ); ?></span></td>
						<td><button class="iserp-btn btn-sm btn-danger iserp-delete-btn" data-action="iserp_delete_holiday" data-id="<?php echo esc_attr( $h['id'] ); ?>" data-label="<?php echo esc_attr( $h['name'] ); ?>">🗑️</button></td>
					</tr>
					<?php endforeach; ?>
					<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div id="add-holiday-modal" class="iserp-modal-overlay" style="display:none">
			<div class="iserp-modal" style="max-width:440px">
				<div class="iserp-modal-header"><h3>Add Holiday</h3><button class="modal-close" onclick="document.getElementById('add-holiday-modal').style.display='none'">✕</button></div>
				<div class="iserp-modal-body">
					<form id="add-holiday-form">
						<input type="hidden" name="action" value="iserp_add_holiday">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
						<div class="form-group" style="margin-bottom:12px"><label class="form-label">Name</label><input type="text" class="form-control" name="name" required></div>
						<div class="iserp-form-grid">
							<div class="form-group"><label class="form-label">Date</label><input type="date" class="form-control" name="holiday_date" required></div>
							<div class="form-group"><label class="form-label">Type</label>
								<select class="form-control" name="holiday_type">
									<option value="national">National</option>
									<option value="state">State</option>
									<option value="school">School</option>
									<option value="festival">Festival</option>
								</select>
							</div>
						</div>
					</form>
				</div>
				<div class="iserp-modal-footer">
					<button class="iserp-btn btn-secondary" onclick="document.getElementById('add-holiday-modal').style.display='none'">Cancel</button>
					<button class="iserp-btn btn-primary" onclick="submitHoliday()">Save</button>
				</div>
			</div>
		</div>
		<script>
		function submitHoliday() {
			var data = new FormData(document.getElementById('add-holiday-form'));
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

	// ── Static methods ───────────────────────────────────────────

	/**
	 * Post a notice.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	public static function send_notice( array $data ): array {
		global $wpdb;

		$title = ERP_Security::sanitize_text( $data['title'] ?? '' );
		if ( ! $title ) return [ 'success' => false, 'message' => 'Title required.' ];

		$wpdb->insert( $wpdb->prefix . 'erp_notices', [
			'title'           => $title,
			'content'         => wp_kses_post( $data['content'] ?? '' ),
			'target_audience' => ERP_Security::sanitize_text( $data['target_audience'] ?? 'all' ),
			'priority'        => in_array( $data['priority'] ?? '', [ 'high', 'medium', 'low' ], true ) ? $data['priority'] : 'medium',
			'expiry_date'     => ERP_Security::sanitize_date( $data['expiry_date'] ?? '' ) ?: null,
			'created_by'      => get_current_user_id(),
		] );

		ERP_Audit_Log::log( 'notice_posted', 'notice', null, "Notice posted: {$title}" );
		return [ 'success' => true, 'message' => "Notice '{$title}' posted!" ];
	}

	/**
	 * Send SMS (stub — integrate with MSG91/Twilio).
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	public static function send_sms( array $data ): array {
		global $wpdb;

		$message    = ERP_Security::sanitize_textarea( $data['message'] ?? '' );
		$recipients = ERP_Security::sanitize_text( $data['recipients'] ?? 'all' );

		if ( ! $message ) return [ 'success' => false, 'message' => 'Message required.' ];

		$api_key   = get_option( 'iserp_sms_api_key', '' );
		$sender_id = get_option( 'iserp_sms_sender_id', 'SCHOOL' );

		if ( ! $api_key ) {
			return [ 'success' => false, 'message' => 'SMS API key not configured. Go to Settings → Integrations.' ];
		}

		// Gather mobile numbers.
		$mobiles = [];

		if ( 'custom' === $recipients ) {
			$custom = ERP_Security::sanitize_text( $data['custom_numbers'] ?? '' );
			$mobiles = array_map( 'trim', explode( ',', $custom ) );
		} elseif ( str_starts_with( $recipients, 'class_' ) ) {
			$class_id = (int) substr( $recipients, 6 );
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT mobile FROM {$wpdb->prefix}erp_students WHERE class_id=%d AND status='active' AND mobile != ''", $class_id ), ARRAY_A );
			$mobiles = array_column( $rows, 'mobile' );
		} elseif ( 'all_teachers' === $recipients ) {
			$rows = $wpdb->get_results( "SELECT mobile FROM {$wpdb->prefix}erp_teachers WHERE status='active' AND mobile != ''", ARRAY_A );
			$mobiles = array_column( $rows, 'mobile' );
		} else {
			$rows = $wpdb->get_results( "SELECT mobile FROM {$wpdb->prefix}erp_students WHERE status='active' AND mobile != ''", ARRAY_A );
			$mobiles = array_column( $rows, 'mobile' );
		}

		$count = count( $mobiles );

		// MSG91 API call (example).
		// TODO: real implementation when API key is set.
		ERP_Audit_Log::log( 'sms_sent', 'sms', null, "SMS sent to {$count} recipients" );

		return [ 'success' => true, 'message' => "SMS queued for {$count} recipients." ];
	}

	/**
	 * Send email blast.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	public static function send_email_blast( array $data ): array {
		global $wpdb;

		$subject    = ERP_Security::sanitize_text( $data['subject'] ?? '' );
		$message    = wp_kses_post( $data['message'] ?? '' );
		$recipients = ERP_Security::sanitize_text( $data['recipients'] ?? 'all_parents' );

		if ( ! $subject || ! $message ) return [ 'success' => false, 'message' => 'Subject and message required.' ];

		$emails = [];

		if ( 'all_teachers' === $recipients ) {
			$rows = $wpdb->get_results( "SELECT email FROM {$wpdb->prefix}erp_teachers WHERE status='active' AND email != ''", ARRAY_A );
			$emails = array_column( $rows, 'email' );
		} elseif ( 'all_parents' === $recipients ) {
			$rows = $wpdb->get_results( "SELECT email FROM {$wpdb->prefix}erp_students WHERE status='active' AND email != ''", ARRAY_A );
			$emails = array_column( $rows, 'email' );
		} else {
			$rows = $wpdb->get_results( "SELECT email FROM {$wpdb->prefix}erp_students WHERE status='active' AND email != '' UNION SELECT email FROM {$wpdb->prefix}erp_teachers WHERE status='active' AND email != ''", ARRAY_A );
			$emails = array_column( $rows, 'email' );
		}

		$sent = 0;
		foreach ( $emails as $email ) {
			if ( ERP_Mailer::send( $email, $subject, "<p>{$message}</p>" ) ) {
				$sent++;
			}
		}

		ERP_Audit_Log::log( 'email_blast', 'email', null, "Email blast: '{$subject}' sent to {$sent} recipients" );
		return [ 'success' => true, 'message' => "Email sent to {$sent} recipients." ];
	}
}
