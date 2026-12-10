<?php

use App\Models\Item;
use App\Models\Outlet;
use App\Models\PriceHistory;
use App\Models\PurchaseOrder;
use App\Models\StorageArea;
use App\Models\Supplier;
use App\Models\SupplierItem;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\MasterDataModuleSeeder;
use Database\Seeders\PurchasingModuleSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => $this->seed(MasterDataModuleSeeder::class));

const ALL = [
    'requisitions.view', 'requisitions.create', 'requisitions.update', 'requisitions.approve',
    'purchase_orders.view', 'purchase_orders.create', 'purchase_orders.update', 'purchase_orders.approve',
    'deliveries.view', 'deliveries.create', 'invoices.view', 'price_history.view',
];

function buyable(string $code, ?int $price = null): Item
{
    $item = Item::create(['code' => $code, 'name' => $code, 'type' => 'ingredient']);
    $bag = Unit::query()->where('symbol', 'bag')->value('id');
    $kg = Unit::query()->where('symbol', 'kg')->value('id');
    $item->units()->create(['purchase_unit_id' => $bag, 'stock_unit_id' => $kg, 'recipe_unit_id' => $kg, 'stock_per_purchase' => 25, 'recipe_per_stock' => 1]);

    if ($price !== null) {
        SupplierItem::create(['supplier_id' => theSupplier()->id, 'item_id' => $item->id, 'last_price_paisa' => $price]);
    }

    return $item;
}

function theSupplier(): Supplier
{
    return Supplier::query()->first() ?? Supplier::create(['name' => 'Fresh Co']);
}

function theOutlet(): Outlet
{
    return Outlet::query()->first() ?? Outlet::create(['code' => 'MAIN', 'name' => 'Main']);
}

function theArea(): StorageArea
{
    return StorageArea::query()->first() ?? StorageArea::create(['outlet_id' => theOutlet()->id, 'name' => 'Dry store', 'type' => 'dry_store']);
}

/** An approved order for 10 bags at Tk 100. */
function approvedOrder(Item $item, int $price = 10000): PurchaseOrder
{
    $order = PurchaseOrder::create(['supplier_id' => theSupplier()->id, 'outlet_id' => theOutlet()->id, 'ordered_on' => '2026-12-09']);
    $order->lines()->create(['item_id' => $item->id, 'quantity' => 10, 'unit_price_paisa' => $price]);
    $order->update(['status' => 'approved']);

    return $order;
}

it('requires authentication and the permission', function (string $path) {
    $this->getJson("/api/v1/{$path}")->assertUnauthorized();
    actingAsRole('nobody');
    $this->getJson("/api/v1/{$path}")->assertForbidden();
})->with(['requisitions', 'purchase-orders', 'deliveries', 'invoices', 'price-history']);

it('seeds its menu rows once', function () {
    $this->seed(PurchasingModuleSeeder::class);
    $this->seed(PurchasingModuleSeeder::class);

    expect(DB::table('menus')->where('permission_name', 'like', 'requisitions.%')->orWhere('permission_name', 'purchase_orders.view')->count())->toBe(2);
});

it('runs a requisition from draft to a purchase order at the supplier price', function () {
    actingAsRole('buyer', ALL);
    $item = buyable('FLOUR', 9000);

    $id = $this->postJson('/api/v1/requisitions', ['outlet_id' => theOutlet()->id, 'lines' => [['item_id' => $item->id, 'quantity' => '4.5']]])
        ->assertCreated()->assertJsonPath('data.status', 'draft')->assertJsonPath('data.lines.0.unit', 'bag')->json('data.id');

    $this->postJson("/api/v1/requisitions/{$id}/order", ['supplier_id' => theSupplier()->id])->assertStatus(409);
    $this->postJson("/api/v1/requisitions/{$id}/move", ['status' => 'approved'])->assertStatus(409);
    $this->postJson("/api/v1/requisitions/{$id}/move", ['status' => 'submitted'])->assertOk();
    $this->putJson("/api/v1/requisitions/{$id}", ['notes' => 'x'])->assertStatus(409);
    $this->postJson("/api/v1/requisitions/{$id}/move", ['status' => 'approved'])->assertOk();

    $this->postJson("/api/v1/requisitions/{$id}/order", ['supplier_id' => theSupplier()->id])
        ->assertCreated()->assertJsonPath('data.status', 'draft')->assertJsonPath('data.lines.0.unit_price_paisa', 9000)->assertJsonPath('data.total_paisa', 40500);

    $this->getJson("/api/v1/requisitions/{$id}")->assertJsonPath('data.status', 'ordered');
});

it('keeps approval for those who hold it', function () {
    actingAsRole('clerk', ['requisitions.view', 'requisitions.create', 'requisitions.update']);
    $item = buyable('RICE', 5000);
    $id = $this->postJson('/api/v1/requisitions', ['outlet_id' => theOutlet()->id, 'lines' => [['item_id' => $item->id, 'quantity' => 1]]])->json('data.id');
    $this->postJson("/api/v1/requisitions/{$id}/move", ['status' => 'submitted'])->assertOk();
    $this->postJson("/api/v1/requisitions/{$id}/move", ['status' => 'approved'])->assertForbidden();
});

it('creates a purchase order, filling a missing price and refusing when there is none', function () {
    actingAsRole('buyer', ALL);
    $priced = buyable('OIL', 7000);
    $unpriced = buyable('SALT');
    $base = ['supplier_id' => theSupplier()->id, 'outlet_id' => theOutlet()->id];

    $this->postJson('/api/v1/purchase-orders', [...$base, 'lines' => [['item_id' => $priced->id, 'quantity' => 2]]])
        ->assertCreated()->assertJsonPath('data.lines.0.unit_price_paisa', 7000)->assertJsonPath('data.number', fn ($n) => str_starts_with($n, 'PO-'));
    $this->postJson('/api/v1/purchase-orders', [...$base, 'lines' => [['item_id' => $unpriced->id, 'quantity' => 2]]])
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['lines.0.unit_price_paisa']]]);
    $this->postJson('/api/v1/purchase-orders', $base)->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['lines']]]);
});

it('receives in parts, then in full, and keeps the order status in step', function () {
    actingAsRole('keeper', ALL);
    $item = buyable('SUGAR', 10000);
    $order = approvedOrder($item);
    $line = $order->lines()->first()->id;

    $this->postJson("/api/v1/purchase-orders/{$order->id}/deliveries", [
        'received_on' => '2026-12-09', 'storage_area_id' => theArea()->id,
        'lines' => [['po_line_id' => $line, 'quantity_accepted' => '6', 'quantity_rejected' => '1', 'reject_reason' => 'Torn bags', 'lot_code' => 'L1', 'expiry_on' => '2027-06-01']],
        'invoice' => ['number' => 'INV-1', 'invoice_date' => '2026-12-09'],
    ])->assertCreated()->assertJsonPath('data.invoice_total_paisa', 60000)->assertJsonPath('data.lines.0.lot_code', 'L1');

    $this->getJson("/api/v1/purchase-orders/{$order->id}")->assertJsonPath('data.status', 'partly_received')->assertJsonPath('data.lines.0.received', '6');

    // Only 4 is left; the rejected bag does not count as received.
    $this->postJson("/api/v1/purchase-orders/{$order->id}/deliveries", ['received_on' => '2026-12-09', 'storage_area_id' => theArea()->id, 'lines' => [['po_line_id' => $line, 'quantity_accepted' => '5']]])
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['lines.0.quantity_accepted']]]);
    $this->postJson("/api/v1/purchase-orders/{$order->id}/deliveries", ['received_on' => '2026-12-09', 'storage_area_id' => theArea()->id, 'lines' => [['po_line_id' => $line, 'quantity_accepted' => '4']]])->assertCreated();

    $this->getJson("/api/v1/purchase-orders/{$order->id}")->assertJsonPath('data.status', 'received');
    $this->getJson('/api/v1/invoices')->assertJsonPath('data.0.number', 'INV-1');
    $this->postJson("/api/v1/purchase-orders/{$order->id}/move", ['status' => 'closed'])->assertOk();
});

it('refuses a delivery for an order that is not approved, or a rejection without a reason', function () {
    actingAsRole('keeper', ALL);
    $item = buyable('TEA', 100);
    $order = approvedOrder($item);
    $line = $order->lines()->first()->id;

    $this->postJson("/api/v1/purchase-orders/{$order->id}/deliveries", ['received_on' => '2026-12-09', 'storage_area_id' => theArea()->id, 'lines' => [['po_line_id' => $line, 'quantity_rejected' => '1']]])
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['lines.0.reject_reason']]]);

    $order->update(['status' => 'draft']);
    $this->postJson("/api/v1/purchase-orders/{$order->id}/deliveries", ['received_on' => '2026-12-09', 'storage_area_id' => theArea()->id, 'lines' => [['po_line_id' => $line, 'quantity_accepted' => '1']]])
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['purchase_order']]]);
    expect($order->deliveries()->count())->toBe(0);
});

it('records the price paid, updates the supplier price and alerts on a big change', function () {
    $user = actingAsRole('buyer', ALL);
    $item = buyable('BUTTER', 10000);
    $order = approvedOrder($item);
    $line = $order->lines()->first()->id;

    $this->postJson("/api/v1/purchase-orders/{$order->id}/deliveries", [
        'received_on' => '2026-12-09', 'storage_area_id' => theArea()->id, 'lines' => [['po_line_id' => $line, 'quantity_accepted' => '2', 'unit_price_paisa' => 12500]],
    ])->assertCreated();

    expect(SupplierItem::query()->where('item_id', $item->id)->value('last_price_paisa'))->toBe(12500)
        ->and(PriceHistory::query()->first()->only('price_paisa', 'previous_paisa'))->toBe(['price_paisa' => 12500, 'previous_paisa' => 10000]);

    $this->getJson('/api/v1/price-history')->assertJsonPath('data.0.change_percent', '25.00');
    expect($user->notifications()->where('data', 'like', '%Price change%')->count())->toBe(1);

    // A small change is recorded without an alert.
    $this->postJson("/api/v1/purchase-orders/{$order->id}/deliveries", ['received_on' => '2026-12-09', 'storage_area_id' => theArea()->id, 'lines' => [['po_line_id' => $line, 'quantity_accepted' => '1', 'unit_price_paisa' => 12600]]])->assertCreated();
    expect(PriceHistory::query()->count())->toBe(2)->and($user->notifications()->count())->toBe(1);
});

it('locks an item once a purchase document uses it', function () {
    actingAsRole('admin', ['items.delete']);
    $item = buyable('YEAST');
    approvedOrder($item);

    expect($item->unitsLocked())->toBeTrue();
});

it('deletes only drafts', function () {
    actingAsRole('buyer', [...ALL, 'purchase_orders.delete']);
    $item = buyable('MILK', 100);
    $draft = PurchaseOrder::create(['supplier_id' => theSupplier()->id, 'outlet_id' => theOutlet()->id, 'ordered_on' => '2026-12-09']);

    $this->deleteJson('/api/v1/purchase-orders/'.approvedOrder($item)->id)->assertStatus(409);
    $this->deleteJson("/api/v1/purchase-orders/{$draft->id}")->assertNoContent();
    expect(User::query()->count())->toBeGreaterThan(0);
});
