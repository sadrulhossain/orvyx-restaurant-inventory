<?php

namespace Database\Seeders;

/** Menu rows for stocktake, sales import and usage variance. */
class StocktakeModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Stocktake', 'sort' => 60, 'children' => [
                ['title' => 'Stocktakes', 'permission' => 'stocktakes.view', 'path' => '/stocktakes', 'icon' => 'list', 'sort' => 10],
                ['title' => 'Sales imports', 'permission' => 'sales_imports.view', 'path' => '/sales-imports', 'icon' => 'list', 'sort' => 20],
                ['title' => 'Usage variance', 'permission' => 'variance_reports.view', 'path' => '/usage-variance', 'icon' => 'list', 'sort' => 30],
            ]],
        ];
    }
}
