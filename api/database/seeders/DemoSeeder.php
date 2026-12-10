<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\MenuItem;
use App\Models\Outlet;
use App\Models\ParLevel;
use App\Models\Recipe;
use App\Models\SalesImport;
use App\Models\StorageArea;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Support\Purchasing;
use App\Support\StationPins;
use App\Support\Stock;
use Illuminate\Database\Seeder;

/**
 * Sample data for a demo or training install: one outlet, a few items with stock, a recipe, a week of sales and a staff PIN.
 * Run by hand (`php artisan db:seed --class=DemoSeeder`), never part of the default seed. Safe to run twice; refuses production.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction() || Outlet::query()->where('code', 'DEMO')->exists()) {
            $this->command?->warn('Demo data skipped (production, or already installed).');

            return;
        }

        $this->call(MasterDataModuleSeeder::class);
        $unit = fn (string $symbol): int => (int) Unit::query()->where('symbol', $symbol)->value('id');

        $outlet = Outlet::query()->create(['code' => 'DEMO', 'name' => 'Demo Café']);
        $area = StorageArea::query()->create(['outlet_id' => $outlet->id, 'name' => 'Dry store', 'type' => 'dry_store']);
        Supplier::query()->create(['name' => 'Demo Traders', 'phone' => '01700000000']);

        $items = [];

        foreach ([['FLOUR', 'Flour', 'bag', 'kg', 25, '1100', 80, 20], ['SUGAR', 'Sugar', 'bag', 'kg', 50, '1300', 70, 10], ['MILK', 'Milk', 'case', 'L', 12, '1000', 0, 0]] as [$code, $name, $buy, $stock, $per, $cost, $qty, $min]) {
            $item = Item::query()->create(['code' => $code, 'name' => $name, 'type' => 'ingredient']);
            $item->units()->create(['purchase_unit_id' => $unit($buy), 'stock_unit_id' => $unit($stock), 'recipe_unit_id' => $unit($stock), 'stock_per_purchase' => $per, 'recipe_per_stock' => 1]);
            $items[$code] = $item;

            if ($qty > 0) {
                Stock::receive('receipt', $item->id, $area->id, (string) $qty, $cost, Purchasing::today(), null, 'DEMO-'.$code, null);
                ParLevel::query()->create(['outlet_id' => $outlet->id, 'item_id' => $item->id, 'min_quantity' => $min, 'par_quantity' => $min * 3]);
            }
        }

        $recipe = Recipe::query()->create(['name' => 'Sponge cake', 'yield_quantity' => 8]);
        $recipe->lines()->create(['item_id' => $items['FLOUR']->id, 'quantity' => '0.5', 'trim_loss_percent' => 0]);
        $recipe->lines()->create(['item_id' => $items['SUGAR']->id, 'quantity' => '0.3', 'trim_loss_percent' => 0]);
        $cake = MenuItem::query()->create(['code' => 'CAKE', 'name' => 'Cake slice', 'recipe_id' => $recipe->id, 'selling_price_paisa' => 18000]);

        $import = new SalesImport(['outlet_id' => $outlet->id, 'sales_on' => date('Y-m-d', strtotime(Purchasing::today().' -1 day'))]);
        $import->save();
        Purchasing::number($import, 'SAL');
        $import->lines()->create(['menu_item_id' => $cake->id, 'quantity' => 24]);

        $staff = User::query()->create(['name' => 'Demo Staff', 'email' => 'staff@demo.test', 'password' => bin2hex(random_bytes(12))]);
        StationPins::set($staff, '1234');
    }
}
