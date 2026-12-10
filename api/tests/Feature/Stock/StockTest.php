<?php

use App\Models\Item;
use App\Models\Lot;
use App\Models\Menu;
use App\Models\Outlet;
use App\Models\PurchaseOrder;
use App\Models\Recipe;
use App\Models\StockEntry;
use App\Models\StorageArea;
use App\Models\Supplier;
use App\Models\Unit;
use App\Support\Purchasing;
use App\Support\RecipeCosting;
use App\Support\Stock;
use Database\Seeders\MasterDataModuleSeeder;
use Database\Seeders\StockModuleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => $this->seed(MasterDataModuleSeeder::class));

const STOCK_ALL = [
    'lots.view', 'stock_entries.view', 'stock_alerts.view', 'par_levels.view', 'par_levels.create', 'par_levels.update', 'par_levels.delete',
    'transfers.view', 'transfers.create', 'transfers.update', 'transfers.delete', 'transfers.receive',
    'issue_requests.view', 'issue_requests.create', 'issue_requests.update', 'issue_requests.delete', 'issue_requests.approve', 'issue_requests.issue',
    'prep_runs.view', 'prep_runs.create', 'wastage_entries.view', 'wastage_entries.create',
    'adjustments.view', 'adjustments.create', 'adjustments.approve', 'supplier_returns.view', 'supplier_returns.create',
];

function stockArea(string $name = 'Dry store', ?Outlet $outlet = null): StorageArea
{
    $outlet ??= Outlet::query()->first() ?? Outlet::create(['code' => 'MAIN', 'name' => 'Main']);

    return StorageArea::query()->firstOrCreate(['outlet_id' => $outlet->id, 'name' => $name], ['type' => 'dry_store']);
}

function stockItem(string $code): Item
{
    $item = Item::create(['code' => $code, 'name' => $code, 'type' => 'ingredient']);
    $kg = Unit::query()->where('symbol', 'kg')->value('id');
    $item->units()->create(['purchase_unit_id' => Unit::query()->where('symbol', 'bag')->value('id'), 'stock_unit_id' => $kg, 'recipe_unit_id' => $kg, 'stock_per_purchase' => 25, 'recipe_per_stock' => 1]);

    return $item;
}

/** Put stock on the shelf as a lot of its own (cost paisa per kg). */
function shelve(Item $item, StorageArea $area, string $quantity, ?string $expiry = null, string $cost = '400', ?string $code = null): Lot
{
    $code ??= 'L'.(Lot::query()->count() + 1);
    $entry = Stock::receive('receipt', $item->id, $area->id, $quantity, $cost, Purchasing::today(), null, $code, $expiry);

    return $entry->lot;
}

function onHand(Item $item, StorageArea $area): string
{
    return rtrim(rtrim(Stock::balance($item->id, $area->id), '0'), '.');
}

it('requires authentication and the permission', function (string $path) {
    $this->getJson("/api/v1/{$path}")->assertUnauthorized();
    actingAsRole('nobody');
    $this->getJson("/api/v1/{$path}")->assertForbidden();
})->with(['stock', 'stock/expiring', 'stock/reorder', 'stock-entries', 'lots', 'transfers', 'issue-requests', 'prep-runs', 'wastage', 'adjustments', 'supplier-returns', 'par-levels']);

it('puts received goods into the ledger as a lot costed per stock unit', function () {
    actingAsRole('keeper', [...STOCK_ALL, 'purchase_orders.view', 'deliveries.view', 'deliveries.create']);
    $item = stockItem('FLOUR');
    $area = stockArea();
    $order = PurchaseOrder::create(['supplier_id' => Supplier::create(['name' => 'Fresh Co'])->id, 'outlet_id' => $area->outlet_id, 'ordered_on' => '2026-12-09']);
    $order->lines()->create(['item_id' => $item->id, 'quantity' => 10, 'unit_price_paisa' => 10000]);
    $order->update(['status' => 'approved']);

    $this->postJson("/api/v1/purchase-orders/{$order->id}/deliveries", [
        'received_on' => '2026-12-09', 'storage_area_id' => $area->id,
        'lines' => [['po_line_id' => $order->lines()->first()->id, 'quantity_accepted' => '4', 'lot_code' => 'B-77', 'expiry_on' => '2027-01-10']],
    ])->assertCreated();

    $lot = Lot::query()->where('code', 'B-77')->firstOrFail();
    expect($lot->expiry_on)->toBe('2027-01-10')->and((string) $lot->unit_cost)->toBe('400.00000000')
        ->and(onHand($item, $area))->toBe('100');
    $this->getJson('/api/v1/stock')->assertOk()->assertJsonPath('data.0.quantity', '100')->assertJsonPath('data.0.value_paisa', 40000)->assertJsonPath('data.0.unit', 'kg');
    $this->getJson("/api/v1/stock-entries?item_id={$item->id}")->assertOk()->assertJsonPath('data.0.type', 'receipt')->assertJsonPath('data.0.quantity', '100');
    $this->postJson("/api/v1/purchase-orders/{$order->id}/deliveries", ['received_on' => '2026-12-09', 'lines' => [['po_line_id' => 1, 'quantity_accepted' => '1']]])
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['storage_area_id']]]);
});

it('issues to the kitchen oldest expiry first and refuses what is not there', function () {
    $user = actingAsRole('keeper', STOCK_ALL);
    $item = stockItem('MILK');
    $area = stockArea();
    $late = shelve($item, $area, '10', '2027-03-01');
    $soon = shelve($item, $area, '5', '2027-01-01');
    $none = shelve($item, $area, '5');

    $id = $this->postJson('/api/v1/issue-requests', ['storage_area_id' => $area->id, 'lines' => [['item_id' => $item->id, 'quantity' => '12']]])->assertCreated()->json('data.id');
    $this->postJson("/api/v1/issue-requests/{$id}/move", ['status' => 'issued'])->assertConflict();
    $this->postJson("/api/v1/issue-requests/{$id}/move", ['status' => 'submitted'])->assertOk();
    $this->postJson("/api/v1/issue-requests/{$id}/move", ['status' => 'approved'])->assertOk();
    $this->postJson("/api/v1/issue-requests/{$id}/move", ['status' => 'issued'])->assertOk()->assertJsonPath('data.status', 'issued');

    $taken = StockEntry::query()->where('type', 'issue')->orderBy('id')->get();
    expect($taken->pluck('lot_id')->all())->toBe([$soon->id, $late->id])
        ->and($taken->pluck('quantity')->map(fn ($q) => (string) $q)->all())->toBe(['-5.0000', '-7.0000'])
        ->and(onHand($item, $area))->toBe('8');

    $short = $this->postJson('/api/v1/issue-requests', ['storage_area_id' => $area->id, 'lines' => [['item_id' => $item->id, 'quantity' => '50']]])->json('data.id');
    $this->postJson("/api/v1/issue-requests/{$short}/move", ['status' => 'submitted']);
    $this->postJson("/api/v1/issue-requests/{$short}/move", ['status' => 'approved']);
    $this->postJson("/api/v1/issue-requests/{$short}/move", ['status' => 'issued'])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['lines']]]);
    expect(onHand($item, $area))->toBe('8')->and($none->exists)->toBeTrue();
});

it('needs the right permission for each move', function () {
    actingAsRole('cook', ['issue_requests.view', 'issue_requests.create', 'issue_requests.update']);
    $item = stockItem('EGG');
    $area = stockArea();
    $id = $this->postJson('/api/v1/issue-requests', ['storage_area_id' => $area->id, 'lines' => [['item_id' => $item->id, 'quantity' => '1']]])->assertCreated()->json('data.id');
    $this->postJson("/api/v1/issue-requests/{$id}/move", ['status' => 'submitted'])->assertOk();
    $this->postJson("/api/v1/issue-requests/{$id}/move", ['status' => 'approved'])->assertForbidden();
    $this->postJson('/api/v1/transfers', [])->assertForbidden();
});

it('moves stock between areas with the same lots and costs', function () {
    actingAsRole('keeper', STOCK_ALL);
    $item = stockItem('RICE');
    $store = stockArea();
    $bar = stockArea('Kitchen', Outlet::create(['code' => 'BR2', 'name' => 'Branch']));
    $lot = shelve($item, $store, '30', '2027-02-01', '500');

    $id = $this->postJson('/api/v1/transfers', ['from_area_id' => $store->id, 'to_area_id' => $bar->id, 'lines' => [['item_id' => $item->id, 'quantity' => '12.5']]])->assertCreated()->json('data.id');
    $this->postJson('/api/v1/transfers', ['from_area_id' => $store->id, 'to_area_id' => $store->id, 'lines' => [['item_id' => $item->id, 'quantity' => '1']]])->assertUnprocessable();
    $this->postJson("/api/v1/transfers/{$id}/move", ['status' => 'received'])->assertConflict();
    $this->postJson("/api/v1/transfers/{$id}/move", ['status' => 'sent'])->assertOk()->assertJsonPath('data.status', 'sent');
    expect(onHand($item, $store))->toBe('17.5')->and(onHand($item, $bar))->toBe('0');
    $this->putJson("/api/v1/transfers/{$id}", ['notes' => 'late'])->assertConflict();
    $this->postJson("/api/v1/transfers/{$id}/move", ['status' => 'received'])->assertOk()->assertJsonPath('data.status', 'received');

    $in = StockEntry::query()->where('storage_area_id', $bar->id)->firstOrFail();
    expect(onHand($item, $bar))->toBe('12.5')->and($in->lot_id)->toBe($lot->id)->and((string) $in->unit_cost)->toBe('500.00000000')
        ->and(StockEntry::query()->where('transfer_id', $id)->count())->toBe(2);
});

it('makes a sub-recipe from its ingredients and costs the new lot', function () {
    actingAsRole('chef', STOCK_ALL);
    $flour = stockItem('FLOUR2');
    $dough = stockItem('DOUGH');
    $area = stockArea();
    shelve($flour, $area, '40', null, '400');
    $recipe = Recipe::create(['name' => 'Dough', 'output_item_id' => $dough->id, 'yield_quantity' => 10]);
    $recipe->lines()->create(['item_id' => $flour->id, 'quantity' => 5, 'trim_loss_percent' => 0]);

    $this->postJson('/api/v1/prep-runs', ['recipe_id' => $recipe->id, 'storage_area_id' => $area->id, 'batches' => '2', 'prepared_on' => Purchasing::today(), 'expiry_on' => '2027-01-05'])
        ->assertCreated()->assertJsonPath('data.output_quantity', '20')->assertJsonPath('data.lot', fn ($c) => str_starts_with($c, 'PRP-'));

    expect(onHand($flour, $area))->toBe('30')->and(onHand($dough, $area))->toBe('20')
        ->and((string) Lot::query()->where('item_id', $dough->id)->value('unit_cost'))->toBe('200.00000000');
    $this->postJson('/api/v1/prep-runs', ['recipe_id' => $recipe->id, 'storage_area_id' => $area->id, 'batches' => '10', 'prepared_on' => Purchasing::today()])
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['batches']]]);
    expect(onHand($dough, $area))->toBe('20');
});

it('records wastage with its cost and checks the reason and the stock', function () {
    actingAsRole('chef', STOCK_ALL);
    $item = stockItem('FISH');
    $area = stockArea();
    shelve($item, $area, '3', null, '1250');
    $base = ['storage_area_id' => $area->id, 'item_id' => $item->id, 'wasted_on' => Purchasing::today()];

    $this->postJson('/api/v1/wastage', [...$base, 'quantity' => '2', 'reason' => 'spoiled'])->assertCreated()->assertJsonPath('data.value_paisa', 2500);
    $this->postJson('/api/v1/wastage', [...$base, 'quantity' => '2', 'reason' => 'spoiled'])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['quantity']]]);
    $this->postJson('/api/v1/wastage', [...$base, 'quantity' => '1', 'reason' => 'nonsense'])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['reason']]]);
    expect(onHand($item, $area))->toBe('1');
});

it('applies an adjustment only when approved', function () {
    actingAsRole('keeper', STOCK_ALL);
    $item = stockItem('OIL');
    $area = stockArea();
    $lot = shelve($item, $area, '10', null, '300');
    $base = ['storage_area_id' => $area->id, 'item_id' => $item->id, 'adjusted_on' => Purchasing::today(), 'reason' => 'Count'];

    $loss = $this->postJson('/api/v1/adjustments', [...$base, 'quantity' => '-4', 'lot_id' => $lot->id])->assertCreated()->json('data.id');
    $gain = $this->postJson('/api/v1/adjustments', [...$base, 'quantity' => '2.5'])->assertCreated()->json('data.id');
    $this->postJson('/api/v1/adjustments', [...$base, 'quantity' => '0'])->assertUnprocessable();
    expect(onHand($item, $area))->toBe('10');

    $this->postJson("/api/v1/adjustments/{$loss}/move", ['status' => 'approved'])->assertOk();
    $this->postJson("/api/v1/adjustments/{$gain}/move", ['status' => 'approved'])->assertOk();
    $this->postJson("/api/v1/adjustments/{$gain}/move", ['status' => 'rejected'])->assertConflict();
    expect(onHand($item, $area))->toBe('8.5')->and(Lot::query()->where('item_id', $item->id)->where('code', 'like', 'ADJ-%')->exists())->toBeTrue();

    $big = $this->postJson('/api/v1/adjustments', [...$base, 'quantity' => '-99'])->json('data.id');
    $this->postJson("/api/v1/adjustments/{$big}/move", ['status' => 'approved'])->assertUnprocessable();
    expect(onHand($item, $area))->toBe('8.5');
});

it('returns a lot to its supplier', function () {
    actingAsRole('keeper', STOCK_ALL);
    $item = stockItem('CREAM');
    $area = stockArea();
    $lot = shelve($item, $area, '6', null, '800');
    $supplier = Supplier::create(['name' => 'Dairy']);

    $this->postJson('/api/v1/supplier-returns', ['supplier_id' => $supplier->id, 'storage_area_id' => $area->id, 'item_id' => $item->id, 'lot_id' => $lot->id, 'quantity' => '2', 'reason' => 'Sour', 'returned_on' => Purchasing::today()])
        ->assertCreated()->assertJsonPath('data.value_paisa', 1600);
    expect(onHand($item, $area))->toBe('4');
});

it('never changes or removes a ledger entry', function () {
    $item = stockItem('SALT');
    $area = stockArea();
    $entry = shelve($item, $area, '1')->entries()->firstOrFail();

    expect(fn () => $entry->update(['notes' => 'x']))->toThrow(LogicException::class);
    expect(fn () => $entry->delete())->toThrow(LogicException::class);
    expect(fn () => DB::table('stock_entries')->where('id', $entry->id)->update(['quantity' => 99]))->toThrow(QueryException::class);
    expect(fn () => DB::table('stock_entries')->where('id', $entry->id)->delete())->toThrow(QueryException::class);
    expect(fn () => Stock::post('adjustment', $item->id, $area->id, '0', null, '0', Purchasing::today(), null))->toThrow(QueryException::class);
});

it('suggests orders for items at or under their reorder point and lists expiring lots', function () {
    actingAsRole('keeper', STOCK_ALL);
    $item = stockItem('SUGAR2');
    $area = stockArea();
    shelve($item, $area, '8', Carbon\Carbon::parse(Purchasing::today())->addDays(3)->toDateString());
    shelve($item, $area, '2', '2020-01-01', '400', 'OLD');

    $this->postJson('/api/v1/par-levels', ['outlet_id' => $area->outlet_id, 'item_id' => $item->id, 'min_quantity' => '10', 'par_quantity' => '60'])->assertCreated();
    $this->postJson('/api/v1/par-levels', ['outlet_id' => $area->outlet_id, 'item_id' => $item->id, 'min_quantity' => '10', 'par_quantity' => '60'])->assertUnprocessable();
    $this->postJson('/api/v1/par-levels', ['outlet_id' => $area->outlet_id, 'item_id' => stockItem('X')->id, 'min_quantity' => '10', 'par_quantity' => '5'])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['par_quantity']]]);

    $this->getJson('/api/v1/stock/reorder')->assertOk()->assertJsonPath('data.0.on_hand', '10')->assertJsonPath('data.0.suggested_quantity', '50')->assertJsonPath('data.0.suggested_purchase_quantity', '2');
    $this->getJson('/api/v1/stock/expiring')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.lot', 'OLD')->assertJsonPath('data.0.expired', true)->assertJsonPath('data.1.days_left', 3);
    $this->getJson('/api/v1/stock/expiring?days=1')->assertOk()->assertJsonCount(1, 'data');
});

it('costs recipes from the average cost on hand when there is stock', function () {
    $item = stockItem('BUTTER');
    $area = stockArea();
    expect((new RecipeCosting)->item($item->fresh())['cost'])->toBeNull();
    shelve($item, $area, '10', null, '300');
    shelve($item, $area, '10', null, '500');

    expect((string) (new RecipeCosting)->item($item->fresh())['cost'])->toBe('400.00000000');
});

it('keeps stock of other outlets from a user limited to one outlet', function () {
    $user = actingAsRole('limited', STOCK_ALL);
    $mine = stockArea();
    $other = stockArea('Cellar', Outlet::create(['code' => 'BR2', 'name' => 'Branch']));
    $item = stockItem('TEA');
    shelve($item, $mine, '1');
    shelve($item, $other, '2');
    $user->forceFill(['all_outlets' => false])->save();
    $user->outlets()->attach($mine->outlet_id);

    $this->getJson('/api/v1/stock')->assertOk()->assertJsonCount(1, 'data');
    $this->postJson('/api/v1/wastage', ['storage_area_id' => $other->id, 'item_id' => $item->id, 'quantity' => '1', 'reason' => 'spoiled', 'wasted_on' => Purchasing::today()])
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['storage_area_id']]]);
});

it('seeds the store menu without overwriting edits', function () {
    $this->seed(StockModuleSeeder::class);
    $count = Menu::query()->count();
    Menu::query()->where('path', '/lots')->update(['title' => 'Batches']);
    $this->seed(StockModuleSeeder::class);

    expect(Menu::query()->count())->toBe($count)->and(Menu::query()->where('path', '/lots')->value('title'))->toBe('Batches');
});
