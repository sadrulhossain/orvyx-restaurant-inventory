<?php

namespace Database\Seeders;

/** Menu rows for the payments register. */
class PaymentsModuleSeeder extends ModuleSeeder
{
    protected function menus(): array
    {
        return [
            ['title' => 'Payments', 'sort' => 50, 'children' => [
                ['title' => 'Payment register', 'permission' => 'payments.view', 'path' => '/payments', 'icon' => 'list', 'sort' => 10],
                ['title' => 'Supplier ageing', 'permission' => 'payment_reports.view', 'path' => '/ageing', 'icon' => 'list', 'sort' => 20],
            ]],
        ];
    }
}
