<?php

namespace Database\Seeders;

/** Menu rows for the reports. */
class ReportsModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Reports', 'sort' => 70, 'children' => [
                ['title' => 'Stock movement', 'permission' => 'movement_reports.view', 'path' => '/reports/movement', 'icon' => 'list', 'sort' => 10],
                ['title' => 'Stock valuation', 'permission' => 'valuation_reports.view', 'path' => '/reports/valuation', 'icon' => 'list', 'sort' => 20],
                ['title' => 'Wastage', 'permission' => 'wastage_reports.view', 'path' => '/reports/wastage', 'icon' => 'list', 'sort' => 30],
            ]],
        ];
    }
}
