<?php

namespace Database\Seeders;

/** Menu rows for purchasing and receiving. */
class PurchasingModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Purchasing', 'sort' => 30, 'children' => [
                ['title' => 'Requisitions', 'permission' => 'requisitions.view', 'path' => '/requisitions', 'icon' => 'list', 'sort' => 10],
                ['title' => 'Purchase orders', 'permission' => 'purchase_orders.view', 'path' => '/purchase-orders', 'icon' => 'list', 'sort' => 20],
                ['title' => 'Deliveries', 'permission' => 'deliveries.view', 'path' => '/deliveries', 'icon' => 'list', 'sort' => 30],
                ['title' => 'Invoices', 'permission' => 'invoices.view', 'path' => '/invoices', 'icon' => 'list', 'sort' => 40],
                ['title' => 'Price history', 'permission' => 'price_history.view', 'path' => '/price-history', 'icon' => 'list', 'sort' => 50],
            ]],
        ];
    }
}
