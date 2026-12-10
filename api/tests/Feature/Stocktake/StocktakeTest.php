<?php

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Outlet;
use App\Models\Recipe;
use App\Models\SalesImport;
use App\Models\StockEntry;
use App\Support\Purchasing;
use App\Support\Settings;
use App\Support\Stock;
use Database\Seeders\MasterDataModuleSeeder;
use Database\Seeders\StocktakeModuleSeeder;

beforeEach(fn () => $this->seed(MasterDataModuleSeeder::class));

const COUNT_ALL = ['stocktakes.view', 'stocktakes.create', 'stocktakes.update', 'stocktakes.approve', 'sales_imports.view', 'sales_imports.create', 'sales_imports.delete', 'variance_reports.view'];

it('requires authentication and the permission', function (string $path) {
    $this->getJson("/api/v1/{$path}")->assertUnauthorized();
    actingAsRole('nobody');
    $this->getJson("/api/v1/{$path}")->assertForbidden();
})->with(['stocktakes', 'sales-imports', 'usage-variance']);

it('counts blind, refuses an uncounted line and posts only the difference when approved', function () {
    actingAsRole('counter', COUNT_ALL);
    $area = stockArea();
    $flour = stockItem('FLOUR');
    $rice = stockItem('RICE');
    shelve($flour, $area, '10', null, '400');
    shelve($rice, $area, '5', null, '200');

    $id = $this->postJson('/api/v1/stocktakes', ['storage_area_id' => $area->id, 'counted_on' => Purchasing::today()])->assertCreated()->assertJsonPath('data.lines_count', 2)->json('data.id');
    $this->postJson('/api/v1/stocktakes', ['storage_area_id' => $area->id, 'counted_on' => Purchasing::today()])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['storage_area_id']]]);

    $lines = $this->getJson("/api/v1/stocktakes/{$id}/lines")->assertOk()->assertJsonPath('data.0.system_quantity', null)->json('data');
    $this->postJson("/api/v1/stocktakes/{$id}/move", ['status' => 'submitted'])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['lines']]]);

    $byItem = collect($lines)->keyBy('code');
    $this->patchJson("/api/v1/stocktakes/{$id}/lines/{$byItem['FLOUR']['id']}", ['counted_quantity' => '8'])->assertOk()->assertJsonPath('data.counted_quantity', '8');
    $this->patchJson("/api/v1/stocktakes/{$id}/lines/{$byItem['RICE']['id']}", ['counted_quantity' => '6.5'])->assertOk();
    $this->patchJson("/api/v1/stocktakes/{$id}/lines/{$byItem['RICE']['id']}", ['counted_quantity' => '-1'])->assertUnprocessable();
    $this->postJson("/api/v1/stocktakes/{$id}/move", ['status' => 'approved'])->assertConflict();
    $this->postJson("/api/v1/stocktakes/{$id}/move", ['status' => 'submitted'])->assertOk();
    $this->patchJson("/api/v1/stocktakes/{$id}/lines/{$byItem['RICE']['id']}", ['counted_quantity' => '5'])->assertConflict();

    $seen = collect($this->getJson("/api/v1/stocktakes/{$id}/lines")->json('data'))->keyBy('code');
    expect($seen['FLOUR']['system_quantity'])->toBe('10')->and($seen['FLOUR']['variance_quantity'])->toBe('-2')->and($seen['RICE']['variance_quantity'])->toBe('1.5');
    expect(onHand($flour, $area))->toBe('10');

    $this->postJson("/api/v1/stocktakes/{$id}/move", ['status' => 'approved'])->assertOk()->assertJsonPath('data.status', 'approved')->assertJsonPath('data.variance_value_paisa', -800 + 300);
    expect(onHand($flour, $area))->toBe('8')->and(onHand($rice, $area))->toBe('6.5')
        ->and(StockEntry::query()->where('type', 'adjustment')->count())->toBe(2);
    $this->postJson("/api/v1/stocktakes/{$id}/move", ['status' => 'cancelled'])->assertConflict();
});

it('lets only an approver approve or send a count back, and adds an item the area did not list', function () {
    $area = stockArea();
    $oats = stockItem('OATS');
    shelve($oats, $area, '3');
    actingAsRole('keeper', ['stocktakes.view', 'stocktakes.create', 'stocktakes.update']);
    $id = $this->postJson('/api/v1/stocktakes', ['storage_area_id' => $area->id, 'counted_on' => Purchasing::today()])->assertCreated()->json('data.id');
    $extra = stockItem('SALT');
    $this->postJson("/api/v1/stocktakes/{$id}/lines", ['item_id' => $extra->id, 'counted_quantity' => '2'])->assertCreated()->assertJsonPath('data.item', 'SALT');
    $line = $this->getJson("/api/v1/stocktakes/{$id}/lines")->json('data.0.id');
    $this->patchJson("/api/v1/stocktakes/{$id}/lines/{$line}", ['counted_quantity' => '3'])->assertOk();
    $this->postJson("/api/v1/stocktakes/{$id}/move", ['status' => 'submitted'])->assertOk();
    $this->postJson("/api/v1/stocktakes/{$id}/move", ['status' => 'approved'])->assertForbidden();
    $this->postJson("/api/v1/stocktakes/{$id}/move", ['status' => 'counting'])->assertForbidden();

    actingAsRole('approver', ['stocktakes.view', 'stocktakes.approve']);
    $this->postJson("/api/v1/stocktakes/{$id}/move", ['status' => 'counting'])->assertOk();
    $this->postJson("/api/v1/stocktakes/{$id}/move", ['status' => 'cancelled'])->assertForbidden();

    actingAsRole('keeper2', ['stocktakes.update']);
    $this->postJson("/api/v1/stocktakes/{$id}/move", ['status' => 'submitted'])->assertOk();
    actingAsRole('approver2', ['stocktakes.approve']);
    $this->postJson("/api/v1/stocktakes/{$id}/move", ['status' => 'approved'])->assertOk();
    expect(onHand($extra, $area))->toBe('2')->and(StockEntry::query()->where('item_id', $extra->id)->first()->lot->code)->toStartWith('STK-');
});

it('imports a day of sales all or nothing, once per outlet and day', function () {
    actingAsRole('manager', COUNT_ALL);
    $outlet = Outlet::query()->first() ?? Outlet::create(['code' => 'MAIN', 'name' => 'Main']);
    $dish = MenuItem::create(['code' => 'PIZZA', 'name' => 'Pizza', 'recipe_id' => Recipe::create(['name' => 'Pizza', 'yield_quantity' => 1])->id, 'selling_price_paisa' => 50000]);
    $body = ['outlet_id' => $outlet->id, 'sales_on' => '2026-12-05'];

    $this->postJson('/api/v1/sales-imports', [...$body, 'csv' => "menu_item,quantity\nPIZZA,12\nNOPE,3\n"])->assertUnprocessable()->assertJsonPath('data.errors.0.line', 3);
    expect(SalesImport::query()->count())->toBe(0);

    $id = $this->postJson('/api/v1/sales-imports', [...$body, 'csv' => "menu_item,quantity\nPIZZA,12.5\n"])->assertCreated()->assertJsonPath('data.imported', 1)->json('data.id');
    $this->getJson("/api/v1/sales-imports/{$id}")->assertOk()->assertJsonPath('data.lines.0.menu_item', 'Pizza')->assertJsonPath('data.lines.0.quantity', '12.5');
    $this->postJson('/api/v1/sales-imports', [...$body, 'csv' => "menu_item,quantity\nPIZZA,1\n"])->assertUnprocessable();
    $this->deleteJson("/api/v1/sales-imports/{$id}")->assertNoContent();
    $this->postJson('/api/v1/sales-imports', [...$body, 'csv' => "menu_item,quantity\nPIZZA,1\n"])->assertCreated();
    expect($dish->id)->toBeInt();
});

it('compares actual usage with what the sales should have used and flags what wastage does not explain', function () {
    actingAsRole('owner', COUNT_ALL);
    $area = stockArea();
    $outlet = Outlet::query()->first();
    $flour = stockItem('FLOUR');
    $salt = stockItem('SALT');
    $recipe = Recipe::create(['name' => 'Pizza', 'yield_quantity' => 1]);
    $recipe->lines()->create(['item_id' => $flour->id, 'quantity' => '0.2', 'trim_loss_percent' => 0]);
    $recipe->lines()->create(['item_id' => $salt->id, 'quantity' => '0.01', 'trim_loss_percent' => 0]);
    MenuItem::create(['code' => 'PIZZA', 'name' => 'Pizza', 'recipe_id' => $recipe->id, 'selling_price_paisa' => 50000]);

    Stock::receive('receipt', $flour->id, $area->id, '100', '400', '2026-12-01', null, 'F1', null);
    Stock::receive('receipt', $salt->id, $area->id, '10', '50', '2026-12-01', null, 'S1', null);
    Stock::take('issue', $flour->id, $area->id, '30', '2026-12-03', null);
    Stock::take('wastage', $flour->id, $area->id, '5', '2026-12-04', null);
    Stock::take('issue', $salt->id, $area->id, '1', '2026-12-03', null);
    $this->postJson('/api/v1/sales-imports', ['outlet_id' => $outlet->id, 'sales_on' => '2026-12-05', 'csv' => "menu_item,quantity\nPIZZA,100\n"])->assertCreated();
    $this->postJson('/api/v1/sales-imports', ['outlet_id' => $outlet->id, 'sales_on' => '2026-12-09', 'csv' => "menu_item,quantity\nPIZZA,100\n"])->assertCreated();

    $rows = collect($this->getJson("/api/v1/usage-variance?outlet_id={$outlet->id}&from=2026-12-02&to=2026-12-07")->assertOk()->json('data'))->keyBy('item');
    expect($rows['FLOUR'])->toMatchArray(['opening' => '100', 'closing' => '65', 'actual' => '35', 'expected' => '20', 'gap' => '15', 'wastage' => '5', 'unexplained' => '10', 'unexplained_percent' => '50', 'flagged' => true])
        ->and($rows['SALT'])->toMatchArray(['actual' => '1', 'expected' => '1', 'unexplained' => '0', 'flagged' => false]);
    expect($rows['FLOUR']['unexplained_value_paisa'])->toBe(4000);

    Settings::set(['usage_variance_percent' => 60]);
    $this->getJson("/api/v1/usage-variance?outlet_id={$outlet->id}&from=2026-12-02&to=2026-12-07")->assertJsonPath('data.threshold_percent', 60)->assertJsonPath('data.0.flagged', false);
    $this->getJson("/api/v1/usage-variance?outlet_id={$outlet->id}")->assertOk()->assertJsonPath('data', [])->assertJsonPath('message', 'No stocktake has been approved for this outlet yet.');
});

it('adds the stocktake menu rows', function () {
    $this->seed(StocktakeModuleSeeder::class);
    expect(Menu::query()->where('path', '/usage-variance')->exists())->toBeTrue();
});
