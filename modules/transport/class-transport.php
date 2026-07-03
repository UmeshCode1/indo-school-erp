<?php
/**
 * Transport module.
 *
 * @package IndoSchoolERP\Modules\Transport
 */

namespace IndoSchoolERP\Modules\Transport;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use IndoSchoolERP\Core\ERP_Security;
use IndoSchoolERP\Core\ERP_Helper;
use IndoSchoolERP\Core\ERP_Audit_Log;

/**
 * Class Transport
 */
class Transport {

	/**
	 * Render transport page.
	 *
	 * @param string $tab Active tab.
	 */
	public function render( string $tab = '' ): void {
		ERP_Security::check_capability( 'iserp_view_transport' );

		$tab = $tab ?: 'routes';

		?>
		<div class="iserp-page-header">
			<h1 class="iserp-page-title">🚌 Transport</h1>
		</div>

		<div class="iserp-tabs">
			<?php
			$tabs = [ 'routes' => '🗺️ Routes', 'vehicles' => '🚌 Vehicles', 'students' => '👤 Student Assignment' ];
			foreach ( $tabs as $key => $label ) :
				$url = admin_url( 'admin.php?page=iserp-transport&tab=' . $key );
				?>
			<a class="iserp-tab <?php echo $tab === $key ? 'active' : ''; ?>" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</div>

		<?php
		switch ( $tab ) {
			case 'vehicles': $this->render_vehicles(); break;
			case 'students': $this->render_student_assignment(); break;
			default:         $this->render_routes();
		}
	}

	/**
	 * Render routes tab.
	 */
	private function render_routes(): void {
		global $wpdb;
		$routes = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}erp_transport_routes ORDER BY name", ARRAY_A ) ?: [];

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">🗺️ Transport Routes</h3>
				<button class="iserp-btn btn-primary" onclick="document.getElementById('add-route-modal').style.display='flex'">➕ Add Route</button>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Route Name</th><th>Stops</th><th>Distance (km)</th><th>Monthly Fee (₹)</th><th>Status</th><th>Del</th></tr></thead>
					<tbody>
					<?php if ( empty( $routes ) ) : ?>
					<tr><td colspan="6" class="text-center text-muted" style="padding:24px">No routes configured.</td></tr>
					<?php else : ?>
					<?php foreach ( $routes as $r ) : ?>
					<tr>
						<td style="font-weight:600"><?php echo esc_html( $r['name'] ); ?></td>
						<td><?php echo esc_html( $r['stops'] ?: '—' ); ?></td>
						<td><?php echo esc_html( $r['distance_km'] ?: '—' ); ?></td>
						<td style="font-weight:600"><?php echo esc_html( ERP_Helper::format_currency( (float) $r['monthly_fee'] ) ); ?></td>
						<td><span class="iserp-badge <?php echo $r['is_active'] ? 'badge-success' : 'badge-muted'; ?>"><?php echo $r['is_active'] ? 'Active' : 'Inactive'; ?></span></td>
						<td><button class="iserp-btn btn-sm btn-danger iserp-delete-btn" data-action="iserp_delete_route" data-id="<?php echo esc_attr( $r['id'] ); ?>" data-label="<?php echo esc_attr( $r['name'] ); ?>">🗑️</button></td>
					</tr>
					<?php endforeach; ?>
					<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div id="add-route-modal" class="iserp-modal-overlay" style="display:none">
			<div class="iserp-modal" style="max-width:500px">
				<div class="iserp-modal-header"><h3>Add Route</h3><button class="modal-close" onclick="document.getElementById('add-route-modal').style.display='none'">✕</button></div>
				<div class="iserp-modal-body">
					<form id="add-route-form">
						<input type="hidden" name="action" value="iserp_add_route">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
						<div class="iserp-form-grid">
							<div class="form-group"><label class="form-label">Route Name</label><input type="text" class="form-control" name="name" required></div>
							<div class="form-group"><label class="form-label">Distance (km)</label><input type="number" step="0.1" class="form-control" name="distance_km" value="0"></div>
							<div class="form-group"><label class="form-label">Monthly Fee (₹)</label><input type="number" step="0.01" class="form-control" name="monthly_fee" value="0"></div>
						</div>
						<div class="form-group" style="margin-top:10px"><label class="form-label">Stops (comma-separated)</label><input type="text" class="form-control" name="stops" placeholder="Stop 1, Stop 2, Stop 3…"></div>
					</form>
				</div>
				<div class="iserp-modal-footer">
					<button class="iserp-btn btn-secondary" onclick="document.getElementById('add-route-modal').style.display='none'">Cancel</button>
					<button class="iserp-btn btn-primary" onclick="submitModal('add-route-form')">Save</button>
				</div>
			</div>
		</div>
		<script>function submitModal(formId){var data=new FormData(document.getElementById(formId));fetch(window.iserpData.ajaxUrl,{method:'POST',body:data}).then(r=>r.json()).then(res=>{if(res.success){ISERP.toast(res.data.message,'success');setTimeout(()=>location.reload(),600);}else ISERP.toast(res.data?.message||'Error','error');});}</script>
		<?php
	}

	/**
	 * Render vehicles tab.
	 */
	private function render_vehicles(): void {
		global $wpdb;
		$vehicles = $wpdb->get_results(
			"SELECT v.*, r.name AS route_name FROM {$wpdb->prefix}erp_transport_vehicles v LEFT JOIN {$wpdb->prefix}erp_transport_routes r ON v.route_id = r.id ORDER BY v.vehicle_number",
			ARRAY_A
		) ?: [];

		$routes = $wpdb->get_results( "SELECT id, name FROM {$wpdb->prefix}erp_transport_routes WHERE is_active=1 ORDER BY name", ARRAY_A ) ?: [];

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">🚌 Vehicles</h3>
				<button class="iserp-btn btn-primary" onclick="document.getElementById('add-vehicle-modal').style.display='flex'">➕ Add Vehicle</button>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Vehicle No.</th><th>Type</th><th>Capacity</th><th>Driver</th><th>Driver Mobile</th><th>Route</th><th>Del</th></tr></thead>
					<tbody>
					<?php if ( empty( $vehicles ) ) : ?>
					<tr><td colspan="7" class="text-center text-muted" style="padding:24px">No vehicles added.</td></tr>
					<?php else : ?>
					<?php foreach ( $vehicles as $v ) : ?>
					<tr>
						<td style="font-weight:700"><code><?php echo esc_html( $v['vehicle_number'] ); ?></code></td>
						<td><?php echo esc_html( ucfirst( $v['vehicle_type'] ) ); ?></td>
						<td><?php echo esc_html( $v['capacity'] ); ?></td>
						<td><?php echo esc_html( $v['driver_name'] ?: '—' ); ?></td>
						<td><?php echo esc_html( $v['driver_mobile'] ?: '—' ); ?></td>
						<td><?php echo esc_html( $v['route_name'] ?: '—' ); ?></td>
						<td><button class="iserp-btn btn-sm btn-danger iserp-delete-btn" data-action="iserp_delete_vehicle" data-id="<?php echo esc_attr( $v['id'] ); ?>" data-label="<?php echo esc_attr( $v['vehicle_number'] ); ?>">🗑️</button></td>
					</tr>
					<?php endforeach; ?>
					<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div id="add-vehicle-modal" class="iserp-modal-overlay" style="display:none">
			<div class="iserp-modal">
				<div class="iserp-modal-header"><h3>Add Vehicle</h3><button class="modal-close" onclick="document.getElementById('add-vehicle-modal').style.display='none'">✕</button></div>
				<div class="iserp-modal-body">
					<form id="add-vehicle-form">
						<input type="hidden" name="action" value="iserp_add_vehicle">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
						<div class="iserp-form-grid">
							<div class="form-group"><label class="form-label">Vehicle Number</label><input type="text" class="form-control" name="vehicle_number" required placeholder="UP 45 AB 1234"></div>
							<div class="form-group"><label class="form-label">Type</label>
								<select class="form-control" name="vehicle_type">
									<option value="bus">Bus</option>
									<option value="van">Van</option>
									<option value="tempo">Tempo</option>
								</select>
							</div>
							<div class="form-group"><label class="form-label">Capacity</label><input type="number" class="form-control" name="capacity" value="40"></div>
							<div class="form-group"><label class="form-label">Route</label>
								<select class="form-control" name="route_id">
									<option value="">— None —</option>
									<?php foreach ( $routes as $r ) : ?><option value="<?php echo esc_attr( $r['id'] ); ?>"><?php echo esc_html( $r['name'] ); ?></option><?php endforeach; ?>
								</select>
							</div>
							<div class="form-group"><label class="form-label">Driver Name</label><input type="text" class="form-control" name="driver_name"></div>
							<div class="form-group"><label class="form-label">Driver Mobile</label><input type="tel" class="form-control" name="driver_mobile"></div>
						</div>
					</form>
				</div>
				<div class="iserp-modal-footer">
					<button class="iserp-btn btn-secondary" onclick="document.getElementById('add-vehicle-modal').style.display='none'">Cancel</button>
					<button class="iserp-btn btn-primary" onclick="submitModal('add-vehicle-form')">Save</button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render student assignment.
	 */
	private function render_student_assignment(): void {
		global $wpdb;

		$routes   = $wpdb->get_results( "SELECT id, name FROM {$wpdb->prefix}erp_transport_routes WHERE is_active=1 ORDER BY name", ARRAY_A ) ?: [];
		$classes  = ERP_Helper::get_classes();

		$assigned = $wpdb->get_results(
			"SELECT ta.*, s.first_name, s.last_name, s.student_id AS student_no, r.name AS route_name
			 FROM {$wpdb->prefix}erp_transport_assignments ta
			 LEFT JOIN {$wpdb->prefix}erp_students s ON ta.student_id = s.id
			 LEFT JOIN {$wpdb->prefix}erp_transport_routes r ON ta.route_id = r.id
			 ORDER BY s.first_name",
			ARRAY_A
		) ?: [];

		?>
		<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
			<div class="iserp-card">
				<div class="iserp-card-header"><h3 class="iserp-card-title">Assign Transport</h3></div>
				<div class="iserp-card-body">
					<form id="assign-form">
						<input type="hidden" name="action" value="iserp_assign_transport">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
						<div class="form-group" style="margin-bottom:12px">
							<label class="form-label">Student ID</label>
							<input type="text" class="form-control" name="student_code" required placeholder="Enter student ID">
						</div>
						<div class="form-group" style="margin-bottom:12px">
							<label class="form-label">Route</label>
							<select class="form-control" name="route_id" required>
								<option value="">— Select Route —</option>
								<?php foreach ( $routes as $r ) : ?><option value="<?php echo esc_attr( $r['id'] ); ?>"><?php echo esc_html( $r['name'] ); ?></option><?php endforeach; ?>
							</select>
						</div>
						<div class="form-group" style="margin-bottom:16px">
							<label class="form-label">Pickup Stop</label>
							<input type="text" class="form-control" name="pickup_stop" placeholder="Stop name">
						</div>
						<button type="button" class="iserp-btn btn-primary" onclick="submitAssign()">🚌 Assign</button>
					</form>
					<script>
					function submitAssign() {
						var data = new FormData(document.getElementById('assign-form'));
						fetch(window.iserpData.ajaxUrl, { method: 'POST', body: data })
							.then(r => r.json())
							.then(res => {
								if (res.success) { ISERP.toast(res.data.message, 'success'); setTimeout(() => location.reload(), 600); }
								else ISERP.toast(res.data?.message || 'Error', 'error');
							});
					}
					</script>
				</div>
			</div>

			<div class="iserp-card">
				<div class="iserp-card-header"><h3 class="iserp-card-title">Assigned Students <span class="iserp-badge badge-info" style="margin-left:8px"><?php echo esc_html( count( $assigned ) ); ?></span></h3></div>
				<div class="iserp-table-wrapper">
					<table class="iserp-table">
						<thead><tr><th>Student</th><th>Route</th><th>Stop</th><th>Del</th></tr></thead>
						<tbody>
						<?php foreach ( $assigned as $a ) : ?>
						<tr>
							<td><?php echo esc_html( $a['first_name'] . ' ' . $a['last_name'] ); ?><div style="font-size:11px;color:var(--text-muted)"><?php echo esc_html( $a['student_no'] ); ?></div></td>
							<td><?php echo esc_html( $a['route_name'] ?: '—' ); ?></td>
							<td><?php echo esc_html( $a['pickup_stop'] ?: '—' ); ?></td>
							<td><button class="iserp-btn btn-sm btn-danger iserp-delete-btn" data-action="iserp_delete_transport_assignment" data-id="<?php echo esc_attr( $a['id'] ); ?>" data-label="assignment">🗑️</button></td>
						</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
		<?php
	}

	// ── Static CRUD ─────────────────────────────────────────────

	/**
	 * Add route.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	public static function add_route( array $data ): array {
		global $wpdb;
		$name = ERP_Security::sanitize_text( $data['name'] ?? '' );
		if ( ! $name ) return [ 'success' => false, 'message' => 'Name required.' ];
		$wpdb->insert( $wpdb->prefix . 'erp_transport_routes', [
			'name'         => $name,
			'stops'        => ERP_Security::sanitize_text( $data['stops'] ?? '' ),
			'distance_km'  => ERP_Security::sanitize_decimal( $data['distance_km'] ?? 0 ),
			'monthly_fee'  => ERP_Security::sanitize_decimal( $data['monthly_fee'] ?? 0 ),
			'is_active'    => 1,
		] );
		return [ 'success' => true, 'message' => "Route '{$name}' added!" ];
	}

	/**
	 * Add vehicle.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	public static function add_vehicle( array $data ): array {
		global $wpdb;
		$num = ERP_Security::sanitize_text( $data['vehicle_number'] ?? '' );
		if ( ! $num ) return [ 'success' => false, 'message' => 'Vehicle number required.' ];
		$wpdb->insert( $wpdb->prefix . 'erp_transport_vehicles', [
			'vehicle_number' => $num,
			'vehicle_type'   => ERP_Security::sanitize_text( $data['vehicle_type'] ?? 'bus' ),
			'capacity'       => ERP_Security::sanitize_int( $data['capacity'] ?? 40 ),
			'route_id'       => ERP_Security::sanitize_int( $data['route_id'] ?? 0 ) ?: null,
			'driver_name'    => ERP_Security::sanitize_text( $data['driver_name'] ?? '' ),
			'driver_mobile'  => ERP_Security::sanitize_text( $data['driver_mobile'] ?? '' ),
		] );
		return [ 'success' => true, 'message' => "Vehicle {$num} added!" ];
	}

	/**
	 * Assign transport to student.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	public static function assign( array $data ): array {
		global $wpdb;

		$student_code = ERP_Security::sanitize_text( $data['student_code'] ?? '' );
		$route_id     = ERP_Security::sanitize_int( $data['route_id'] ?? 0 );

		$student = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}erp_students WHERE student_id=%s", $student_code ), ARRAY_A );
		if ( ! $student ) return [ 'success' => false, 'message' => 'Student not found: ' . $student_code ];

		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$wpdb->prefix}erp_transport_assignments (student_id, route_id, pickup_stop)
				 VALUES (%d, %d, %s)
				 ON DUPLICATE KEY UPDATE route_id=VALUES(route_id), pickup_stop=VALUES(pickup_stop)",
				$student['id'],
				$route_id,
				ERP_Security::sanitize_text( $data['pickup_stop'] ?? '' )
			)
		);

		// Update student transport flag.
		$wpdb->update( $wpdb->prefix . 'erp_students', [ 'transport' => 1 ], [ 'id' => $student['id'] ] );

		return [ 'success' => true, 'message' => 'Transport assigned!' ];
	}
}
