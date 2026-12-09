<?php

use App\Models\AuditLog;
use App\Models\CatalogEntry;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Outlet;
use App\Models\StorageArea;
use App\Models\Supplier;
use App\Models\SupplierItem;
use App\Models\Unit;
use App\Models\UnitConversion;
use App\Models\User;
use Database\Seeders\MasterDataModuleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

const RESOURCES = ['units', 'unit-conversions', 'item-categories', 'items', 'suppliers', 'supplier-items', 'outlets', 'storage-areas', 'catalog-entries'];

beforeEach(fn () => $this->seed(MasterDataModuleSeeder::class));

function unitId(string $symbol): int
{
    return Unit::query()->where('symbol', $symbol)->value('id');
}

/** @param  array<string, mixed>  $over */
function itemPayload(array $over = []): array
{
    return [
        'code' => 'RICE', 'name' => 'Rice', 'type' => 'ingredient',
        'purchase_unit_id' => unitId('bag'), 'stock_unit_id' => unitId('kg'), 'recipe_unit_id' => unitId('g'),
        'stock_per_purchase' => '25', ...$over,
    ];
}

/** Limits the user to the given outlets. */
function limitTo(User $user, Outlet ...$outlets): User
{
    $user->update(['all_outlets' => false]);
    $user->outlets()->sync(array_map(fn (Outlet $o) => $o->id, $outlets));

    return $user;
}

function csv(string ...$lines): UploadedFile
{
    return UploadedFile::fake()->createWithContent('data.csv', implode("\n", $lines));
}

it('requires authentication', function (string $resource) {
    $this->getJson("/api/v1/{$resource}")->assertUnauthorized();
    $this->postJson("/api/v1/{$resource}", [])->assertUnauthorized();
})->with(RESOURCES);

it('forbids a user without permission', function (string $resource) {
    actingAsRole('nobody');

    $this->getJson("/api/v1/{$resource}")->assertForbidden();
    $this->postJson("/api/v1/{$resource}", [])->assertForbidden();
})->with(RESOURCES);

it('lists each resource for its viewer', function (string $resource) {
    actingAsRole('reader', [str_replace('-', '_', $resource).'.view']);

    $this->getJson("/api/v1/{$resource}")->assertOk()->assertJsonStructure(['data', 'meta']);
})->with(RESOURCES);

it('seeds menus, lists and units once and keeps what the client changed', function () {
    CatalogEntry::query()->where('key', 'chiller')->first()->update(['label' => 'Walk-in']);
    Unit::query()->where('symbol', 'case')->first()->delete();
    $menus = DB::table('menus')->count();

    $this->seed(MasterDataModuleSeeder::class);

    expect(DB::table('menus')->count())->toBe($menus)
        ->and(CatalogEntry::query()->where('key', 'chiller')->value('label'))->toBe('Walk-in')
        ->and(Unit::query()->where('symbol', 'case')->exists())->toBeFalse();
});

it('creates an item, takes a missing factor from the unit conversions and audits it', function () {
    actingAsRole('chef', ['items.create', 'items.view']);

    $this->postJson('/api/v1/items', itemPayload())->assertSuccessful()
        ->assertJsonPath('data.stock_per_purchase', '25')
        ->assertJsonPath('data.recipe_per_stock', '1000');

    expect(AuditLog::query()->whereIn('auditable_type', ['Item', 'ItemUnitSetting'])->count())->toBe(2);
});

it('uses an exact reciprocal of a conversion only', function () {
    actingAsRole('chef', ['items.create']);

    $this->postJson('/api/v1/items', itemPayload(['purchase_unit_id' => unitId('g'), 'recipe_unit_id' => unitId('kg'), 'stock_unit_id' => unitId('kg'), 'stock_per_purchase' => null]))
        ->assertSuccessful()->assertJsonPath('data.stock_per_purchase', '0.001');
    // 1 piece is 1/12 dozen: not exact, so it has to be typed.
    $this->postJson('/api/v1/items', itemPayload(['code' => 'EGG', 'purchase_unit_id' => unitId('pc'), 'stock_unit_id' => unitId('dozen'), 'recipe_unit_id' => unitId('dozen'), 'stock_per_purchase' => null]))
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['stock_per_purchase']]]);
});

it('rejects invalid items with the field keys', function () {
    actingAsRole('chef', ['items.create']);

    $this->postJson('/api/v1/items', itemPayload(['type' => 'nonsense', 'stock_per_purchase' => null, 'recipe_unit_id' => unitId('kg'), 'recipe_per_stock' => '2']))
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['type', 'stock_per_purchase', 'recipe_per_stock']]]);
    $this->postJson('/api/v1/items', itemPayload(['stock_per_purchase' => '0']))
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['stock_per_purchase']]]);
});

it('locks units and factors once a supplier lists the item', function () {
    actingAsRole('chef', ['items.create', 'items.update', 'items.delete', 'units.update', 'units.delete']);
    $id = $this->postJson('/api/v1/items', itemPayload())->json('data.id');
    $this->patchJson("/api/v1/items/{$id}", ['stock_per_purchase' => '50'])->assertOk()->assertJsonPath('data.stock_per_purchase', '50');

    SupplierItem::create(['supplier_id' => Supplier::create(['name' => 'S'])->id, 'item_id' => $id]);

    $this->patchJson("/api/v1/items/{$id}", ['stock_per_purchase' => '25'])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['stock_per_purchase']]]);
    $this->patchJson("/api/v1/items/{$id}", ['stock_unit_id' => unitId('g')])->assertUnprocessable();
    // Sending the stored values back, as the edit form does, is fine.
    $this->patchJson("/api/v1/items/{$id}", itemPayload(['name' => 'Miniket', 'stock_per_purchase' => '50', 'recipe_per_stock' => '1000']))->assertOk();
    $this->deleteJson("/api/v1/items/{$id}")->assertStatus(409);

    // The unit is in use too.
    $this->patchJson('/api/v1/units/'.unitId('kg'), ['symbol' => 'KG'])->assertUnprocessable();
    $this->deleteJson('/api/v1/units/'.unitId('kg'))->assertStatus(409);
});

it('keeps one conversion per pair of units', function () {
    actingAsRole('admin2', ['unit_conversions.create', 'unit_conversions.update']);

    $this->postJson('/api/v1/unit-conversions', ['from_unit_id' => unitId('g'), 'to_unit_id' => unitId('kg'), 'factor' => '0.001'])
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['to_unit_id']]]);
    $this->postJson('/api/v1/unit-conversions', ['from_unit_id' => unitId('kg'), 'to_unit_id' => unitId('kg'), 'factor' => '1'])->assertUnprocessable();
    $this->patchJson('/api/v1/unit-conversions/'.UnitConversion::query()->value('id'), ['factor' => '1000.5'])->assertOk()->assertJsonPath('data.factor', '1000.5');
});

it('stores a supplier price as whole paisa, once per supplier and item', function () {
    actingAsRole('buyer', ['items.create', 'supplier_items.create', 'supplier_items.view']);
    $item = $this->postJson('/api/v1/items', itemPayload())->json('data.id');
    $supplier = Supplier::create(['name' => 'S'])->id;
    $row = ['supplier_id' => $supplier, 'item_id' => $item, 'last_price_paisa' => 185050];

    $this->postJson('/api/v1/supplier-items', $row)->assertSuccessful()->assertJsonPath('data.last_price_paisa', 185050)->assertJsonPath('data.purchase_unit', 'bag');
    $this->postJson('/api/v1/supplier-items', $row)->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['item_id']]]);
    $this->postJson('/api/v1/supplier-items', [...$row, 'last_price_paisa' => 10.5])->assertUnprocessable();
    $this->getJson('/api/v1/supplier-items?search=ric')->assertOk()->assertJsonCount(1, 'data');
});

it('limits a user to their outlets', function () {
    $mine = Outlet::create(['code' => 'A', 'name' => 'A']);
    $other = Outlet::create(['code' => 'B', 'name' => 'B']);
    $hidden = StorageArea::create(['outlet_id' => $other->id, 'name' => 'Store', 'type' => 'dry_store']);
    limitTo(actingAsRole('outlet', ['outlets.view', 'outlets.create', 'outlets.update', 'storage_areas.view', 'storage_areas.create', 'storage_areas.update']), $mine);

    $this->getJson('/api/v1/outlets')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'A');
    $this->getJson("/api/v1/outlets/{$other->id}")->assertForbidden();
    $this->patchJson("/api/v1/outlets/{$other->id}", ['name' => 'X'])->assertForbidden();
    $this->postJson('/api/v1/outlets', ['code' => 'C', 'name' => 'C'])->assertForbidden();
    $this->getJson('/api/v1/storage-areas')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson("/api/v1/storage-areas/{$hidden->id}")->assertForbidden();
    $this->patchJson("/api/v1/storage-areas/{$hidden->id}", ['name' => 'X'])->assertForbidden();
    $this->postJson('/api/v1/storage-areas', ['outlet_id' => $other->id, 'name' => 'Cold', 'type' => 'chiller'])->assertUnprocessable();
    $this->postJson('/api/v1/storage-areas', ['outlet_id' => $mine->id, 'name' => 'Cold', 'type' => 'chiller'])->assertSuccessful();
});

it('never lets a limited user widen outlet access', function () {
    $mine = Outlet::create(['code' => 'A', 'name' => 'A']);
    $other = Outlet::create(['code' => 'B', 'name' => 'B']);
    $everywhere = User::factory()->create();
    limitTo(actingAsRole('lead', ['users.view', 'users.create', 'users.update', 'users.delete']), $mine);
    $new = ['name' => 'N', 'email' => 'n@example.com', 'password' => 'a-long-password-1'];

    $this->postJson('/api/v1/users', [...$new, 'all_outlets' => true])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['all_outlets']]]);
    $this->postJson('/api/v1/users', [...$new, 'outlets' => [$other->id]])->assertUnprocessable();
    $this->postJson('/api/v1/users', $new)->assertSuccessful()->assertJsonPath('data.all_outlets', false);
    $id = User::query()->where('email', 'n@example.com')->value('id');
    $this->patchJson("/api/v1/users/{$id}", ['outlets' => [(string) $mine->id]])->assertOk()->assertJsonPath('data.outlets', [(string) $mine->id]);

    $this->patchJson("/api/v1/users/{$everywhere->id}", ['password' => 'a-long-password-2'])->assertForbidden();
    $this->patchJson("/api/v1/users/{$everywhere->id}/status", ['status' => 'suspended'])->assertForbidden();
    $this->deleteJson("/api/v1/users/{$everywhere->id}")->assertForbidden();

    $this->post('/api/v1/users/import', ['file' => csv('name,email,password', 'I,i@example.com,a-long-password-3')], ['Accept' => 'application/json'])->assertOk();
    expect(User::query()->where('email', 'i@example.com')->first()->all_outlets)->toBeFalse();
});

it('imports items all or nothing and exports the same columns', function () {
    actingAsRole('chef', ['items.create', 'items.view']);
    ItemCategory::create(['name' => 'Dry']);
    $header = 'code,name,category,type,purchase_unit,stock_unit,recipe_unit,stock_per_purchase,recipe_per_stock';

    $this->post('/api/v1/items/import', ['file' => csv($header, 'RICE,Rice,Dry,ingredient,bag,kg,g,25,', 'OIL,Oil,Wet,ingredient,can,L,ml,,')], ['Accept' => 'application/json'])
        ->assertUnprocessable()->assertJsonPath('data.errors.0.line', 3);
    expect(Item::query()->count())->toBe(0);

    $this->post('/api/v1/items/import', ['file' => csv($header, 'RICE,Rice,Dry,ingredient,bag,kg,g,25,')], ['Accept' => 'application/json'])
        ->assertOk()->assertJsonPath('data.imported', 1);
    expect($this->get('/api/v1/items/export')->assertOk()->streamedContent())->toContain($header, 'RICE,Rice,Dry,ingredient,bag,kg,g,25,1000');
});

it('imports categories, suppliers and their prices', function () {
    actingAsRole('buyer', ['items.create', 'item_categories.create', 'suppliers.create', 'supplier_items.create', 'supplier_items.view']);
    $send = fn (string $resource, UploadedFile $file) => $this->post("/api/v1/{$resource}/import", ['file' => $file], ['Accept' => 'application/json']);
    $this->postJson('/api/v1/items', itemPayload())->assertSuccessful();

    $send('item-categories', csv('name', 'Dry', 'Dairy'))->assertOk()->assertJsonPath('data.imported', 2);
    $send('suppliers', csv('name,contact_person,phone,email,address', 'S,,,,'))->assertOk();
    $send('supplier-items', csv('supplier,item_code,supplier_code,last_price', 'S,RICE,,10', 'S,RICE,,11'))
        ->assertUnprocessable()->assertJsonPath('data.errors.0.line', 3);
    $send('supplier-items', csv('supplier,item_code,supplier_code,last_price', 'S,RICE,R-1,1850.05'))->assertOk();

    expect(SupplierItem::query()->value('last_price_paisa'))->toBe(185005)
        ->and($this->get('/api/v1/supplier-items/export')->assertOk()->streamedContent())->toContain('S,RICE,R-1,1850.05');
});

it('refuses to delete what is still referred to', function () {
    actingAsRole('boss', ['item_categories.delete', 'suppliers.delete', 'outlets.delete', 'items.create']);
    $category = ItemCategory::create(['name' => 'Dry']);
    $item = $this->postJson('/api/v1/items', itemPayload(['item_category_id' => $category->id]))->json('data.id');
    $supplier = Supplier::create(['name' => 'S']);
    SupplierItem::create(['supplier_id' => $supplier->id, 'item_id' => $item]);
    $outlet = Outlet::create(['code' => 'A', 'name' => 'A']);
    StorageArea::create(['outlet_id' => $outlet->id, 'name' => 'Store', 'type' => 'dry_store']);

    $this->deleteJson("/api/v1/item-categories/{$category->id}")->assertStatus(409);
    $this->deleteJson("/api/v1/suppliers/{$supplier->id}")->assertStatus(409);
    $this->deleteJson("/api/v1/outlets/{$outlet->id}")->assertStatus(409);
});

it('changes only the label and switch of a list entry', function () {
    actingAsRole('boss', ['catalog_entries.create', 'catalog_entries.update', 'items.create']);
    $entry = CatalogEntry::query()->where('key', 'ingredient')->first();

    $this->patchJson("/api/v1/catalog-entries/{$entry->id}", ['key' => 'x', 'label' => 'Raw', 'active' => false])
        ->assertOk()->assertJsonPath('data.key', 'ingredient')->assertJsonPath('data.label', 'Raw');
    $this->postJson('/api/v1/items', itemPayload())->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['type']]]);
    $this->postJson('/api/v1/catalog-entries', ['catalog' => 'item_type', 'key' => 'spice', 'label' => 'Spice'])->assertSuccessful();
    $this->postJson('/api/v1/items', itemPayload(['type' => 'spice']))->assertSuccessful();
});
