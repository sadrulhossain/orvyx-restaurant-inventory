<?php

namespace Database\Seeders;

use App\Models\CatalogEntry;
use App\Models\Unit;
use App\Models\UnitConversion;

/** Menu rows for master data, the default lists from config/inventory.php and a starter set of units. */
class MasterDataModuleSeeder extends ModuleSeeder
{
    private const UNITS = [
        'kg' => 'Kilogram', 'g' => 'Gram', 'L' => 'Litre', 'ml' => 'Millilitre', 'pc' => 'Piece', 'dozen' => 'Dozen',
        'pack' => 'Packet', 'bag' => 'Bag', 'box' => 'Box', 'bottle' => 'Bottle', 'can' => 'Can', 'case' => 'Case',
    ];

    private const CONVERSIONS = [['kg', 'g', 1000], ['L', 'ml', 1000], ['dozen', 'pc', 12]];

    public function run(): void
    {
        parent::run();

        foreach (CatalogEntry::CATALOGS as $catalog => $configKey) {
            foreach (config("inventory.{$configKey}") as $key => $label) {
                CatalogEntry::query()->firstOrCreate(['catalog' => $catalog, 'key' => $key], ['label' => $label]);
            }
        }

        // Units can be deleted, so the starter set goes only into an empty table.
        if (Unit::query()->exists()) {
            return;
        }

        $ids = [];

        foreach (self::UNITS as $symbol => $name) {
            $ids[$symbol] = Unit::query()->create(['name' => $name, 'symbol' => $symbol])->id;
        }

        foreach (self::CONVERSIONS as [$from, $to, $factor]) {
            UnitConversion::query()->create(['from_unit_id' => $ids[$from], 'to_unit_id' => $ids[$to], 'factor' => $factor]);
        }
    }

    protected function menus(): array
    {
        return [
            ['title' => 'Items', 'sort' => 20, 'children' => [
                ['title' => 'Items', 'permission' => 'items.view', 'path' => '/items', 'icon' => 'list', 'sort' => 10],
                ['title' => 'Categories', 'permission' => 'item_categories.view', 'path' => '/item-categories', 'icon' => 'list', 'sort' => 20],
                ['title' => 'Units', 'permission' => 'units.view', 'path' => '/units', 'icon' => 'list', 'sort' => 30],
                ['title' => 'Unit conversions', 'permission' => 'unit_conversions.view', 'path' => '/unit-conversions', 'icon' => 'list', 'sort' => 40],
                ['title' => 'Types and reasons', 'permission' => 'catalog_entries.view', 'path' => '/catalog-entries', 'icon' => 'list', 'sort' => 50],
            ]],
            ['title' => 'Suppliers', 'sort' => 30, 'children' => [
                ['title' => 'Suppliers', 'permission' => 'suppliers.view', 'path' => '/suppliers', 'icon' => 'users', 'sort' => 10],
                ['title' => 'Supplier items', 'permission' => 'supplier_items.view', 'path' => '/supplier-items', 'icon' => 'list', 'sort' => 20],
            ]],
            ['title' => 'Outlets', 'sort' => 40, 'children' => [
                ['title' => 'Outlets', 'permission' => 'outlets.view', 'path' => '/outlets', 'icon' => 'list', 'sort' => 10],
                ['title' => 'Storage areas', 'permission' => 'storage_areas.view', 'path' => '/storage-areas', 'icon' => 'list', 'sort' => 20],
            ]],
        ];
    }
}
