<?php
/**
 * Inventory module.
 *
 * @package IndoSchoolERP\Modules\Inventory
 */

namespace IndoSchoolERP\Modules\Inventory;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use IndoSchoolERP\Core\ERP_Security;
use IndoSchoolERP\Core\ERP_Helper;
use IndoSchoolERP\Core\ERP_Audit_Log;

/**
 * Class Inventory
 */
class Inventory {

	/**
	 * Render the inventory page.
	 *
	 * @param string $tab Active tab.
	 */
	public function render( string $tab = '' ): void {
		// Capability check. Use transport cap as a fallback if specific cap missing, or just generic ERP access.
		ERP_Security::check_capability( 'iserp_access_erp' );

		$tab = $tab ?: 'items';

		?>
		<div class="iserp-page-header">
			<h1 class="iserp-page-title">📦 Inventory</h1>
		</div>

		<div class="iserp-tabs">
			<?php
			$tabs = [ 'items' => '📦 Items', 'add' => '➕ Add Item' ];
			foreach ( $tabs as $key => $label ) :
				$url = admin_url( 'admin.php?page=iserp-inventory&tab=' . $key );
				?>
			<a class="iserp-tab <?php echo $tab === $key ? 'active' : ''; ?>" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</div>

		<?php
		switch ( $tab ) {
			case 'add': $this->render_add_item(); break;
			default:    $this->render_items();
		}
	}

	/**
	 * Render items tab.
	 */
	private function render_items(): void {
		global $wpdb;

		$items = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}erp_inventory ORDER BY name ASC", ARRAY_A ) ?: [];

		$total_value = 0;
		foreach ( $items as $item ) {
			$total_value += (float) $item['purchase_price'] * (int) $item['quantity'];
		}

		?>
		<div class="iserp-card">
			<div class="iserp-card-header">
				<h3 class="iserp-card-title">📦 Inventory Items <span class="iserp-badge badge-success" style="margin-left:8px">Value: <?php echo esc_html( ERP_Helper::format_currency( $total_value ) ); ?></span></h3>
			</div>
			<div class="iserp-table-wrapper">
				<table class="iserp-table">
					<thead><tr><th>Item Name</th><th>Category</th><th>Qty</th><th>Unit</th><th>Price/Unit</th><th>Total Value</th><th>Location</th><th>Actions</th></tr></thead>
					<tbody>
					<?php if ( empty( $items ) ) : ?>
					<tr><td colspan="8" class="text-center text-muted" style="padding:24px">No items in inventory.</td></tr>
					<?php else : ?>
					<?php foreach ( $items as $item ) :
						$qty = (int) $item['quantity'];
						$val = (float) $item['purchase_price'] * $qty;
						?>
					<tr>
						<td style="font-weight:600"><?php echo esc_html( $item['name'] ); ?></td>
						<td><?php echo esc_html( $item['category'] ?: '—' ); ?></td>
						<td>
							<span class="iserp-badge <?php echo $qty <= 5 ? 'badge-danger' : 'badge-success'; ?>">
								<?php echo esc_html( $qty ); ?>
							</span>
						</td>
						<td><?php echo esc_html( $item['unit'] ); ?></td>
						<td><?php echo esc_html( ERP_Helper::format_currency( (float) $item['purchase_price'] ) ); ?></td>
						<td style="font-weight:700"><?php echo esc_html( ERP_Helper::format_currency( $val ) ); ?></td>
						<td><?php echo esc_html( $item['location'] ?: '—' ); ?></td>
						<td>
							<button class="iserp-btn btn-sm btn-danger iserp-delete-btn" data-action="iserp_delete_inventory" data-id="<?php echo esc_attr( $item['id'] ); ?>" data-label="<?php echo esc_attr( $item['name'] ); ?>">🗑️</button>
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
	 * Render add item tab.
	 */
	private function render_add_item(): void {
		?>
		<div class="iserp-card">
			<div class="iserp-card-header"><h3 class="iserp-card-title">➕ Add Inventory Item</h3></div>
			<div class="iserp-card-body">
				<form id="add-inventory-form">
					<input type="hidden" name="action" value="iserp_add_inventory">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'iserp_ajax' ) ); ?>">
					<div class="iserp-form-grid">
						<div class="form-group"><label class="form-label">Item Name <span class="required">*</span></label><input type="text" class="form-control" name="name" required></div>
						<div class="form-group"><label class="form-label">Category</label><input type="text" class="form-control" name="category" placeholder="Stationery, Electronics..."></div>
						<div class="form-group"><label class="form-label">Quantity <span class="required">*</span></label><input type="number" class="form-control" name="quantity" required value="1"></div>
						<div class="form-group"><label class="form-label">Unit</label><input type="text" class="form-control" name="unit" placeholder="pcs, boxes, kg" value="pcs"></div>
						<div class="form-group"><label class="form-label">Purchase Price / Unit (₹)</label><input type="number" step="0.01" class="form-control" name="purchase_price" value="0"></div>
						<div class="form-group"><label class="form-label">Supplier</label><input type="text" class="form-control" name="supplier"></div>
						<div class="form-group"><label class="form-label">Purchase Date</label><input type="date" class="form-control" name="purchase_date"></div>
						<div class="form-group"><label class="form-label">Location / Room</label><input type="text" class="form-control" name="location"></div>
						<div class="form-group full-width" style="grid-column:1/-1"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"></textarea></div>
					</div>
					<div style="margin-top:16px">
						<button type="button" class="iserp-btn btn-primary" onclick="submitInventory()">💾 Save Item</button>
					</div>
				</form>
			</div>
		</div>
		<script>
		function submitInventory() {
			var data = new FormData(document.getElementById('add-inventory-form'));
			fetch(window.iserpData.ajaxUrl, { method: 'POST', body: data })
				.then(r => r.json())
				.then(res => {
					if (res.success) { ISERP.toast(res.data.message, 'success'); setTimeout(() => window.location.href = '?page=iserp-inventory', 700); }
					else ISERP.toast(res.data?.message || 'Error', 'error');
				});
		}
		</script>
		<?php
	}

	// ── Static methods ───────────────────────────────────────────

	/**
	 * Add inventory item.
	 *
	 * @param array<string, mixed> $data POST data.
	 * @return array{success: bool, message: string}
	 */
	public static function add_inventory( array $data ): array {
		global $wpdb;

		$name = ERP_Security::sanitize_text( $data['name'] ?? '' );
		if ( ! $name ) return [ 'success' => false, 'message' => 'Item name required.' ];

		$wpdb->insert( $wpdb->prefix . 'erp_inventory', [
			'name'           => $name,
			'category'       => ERP_Security::sanitize_text( $data['category'] ?? '' ),
			'quantity'       => ERP_Security::sanitize_int( $data['quantity'] ?? 0 ),
			'unit'           => ERP_Security::sanitize_text( $data['unit'] ?? 'pcs' ),
			'purchase_price' => ERP_Security::sanitize_decimal( $data['purchase_price'] ?? 0 ),
			'supplier'       => ERP_Security::sanitize_text( $data['supplier'] ?? '' ),
			'purchase_date'  => ERP_Security::sanitize_date( $data['purchase_date'] ?? '' ) ?: null,
			'location'       => ERP_Security::sanitize_text( $data['location'] ?? '' ),
			'description'    => ERP_Security::sanitize_textarea( $data['description'] ?? '' ),
		] );

		ERP_Audit_Log::log( 'inventory_added', 'inventory', $wpdb->insert_id, "Added inventory item: {$name}" );

		return [ 'success' => true, 'message' => "Item '{$name}' added to inventory." ];
	}
}
