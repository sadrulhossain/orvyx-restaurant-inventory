<?php

namespace Database\Seeders;

/** Menu rows for the store: stock, movements, and alerts. */
class StockModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Store', 'sort' => 40, 'children' => [
                ['title' => 'Stock on hand', 'permission' => 'stock_entries.view', 'path' => '/stock', 'icon' => 'list', 'sort' => 10],
                ['title' => 'Stock ledger', 'permission' => 'stock_entries.view', 'path' => '/stock-entries', 'icon' => 'list', 'sort' => 20],
                ['title' => 'Lots', 'permission' => 'lots.view', 'path' => '/lots', 'icon' => 'list', 'sort' => 30],
                ['title' => 'Transfers', 'permission' => 'transfers.view', 'path' => '/transfers', 'icon' => 'list', 'sort' => 40],
                ['title' => 'Issue requests', 'permission' => 'issue_requests.view', 'path' => '/issue-requests', 'icon' => 'list', 'sort' => 50],
                ['title' => 'Prep production', 'permission' => 'prep_runs.view', 'path' => '/prep-runs', 'icon' => 'list', 'sort' => 60],
                ['title' => 'Wastage', 'permission' => 'wastage_entries.view', 'path' => '/wastage', 'icon' => 'list', 'sort' => 70],
                ['title' => 'Adjustments', 'permission' => 'adjustments.view', 'path' => '/adjustments', 'icon' => 'list', 'sort' => 80],
                ['title' => 'Returns to suppliers', 'permission' => 'supplier_returns.view', 'path' => '/supplier-returns', 'icon' => 'list', 'sort' => 90],
                ['title' => 'Par levels', 'permission' => 'par_levels.view', 'path' => '/par-levels', 'icon' => 'list', 'sort' => 100],
                ['title' => 'Expiry alerts', 'permission' => 'stock_alerts.view', 'path' => '/expiring', 'icon' => 'list', 'sort' => 110],
                ['title' => 'Reorder suggestions', 'permission' => 'stock_alerts.view', 'path' => '/reorder', 'icon' => 'list', 'sort' => 120],
            ]],
        ];
    }
}
