<?php

use App\Models\Delivery;
use App\Models\Invoice;
use App\Models\Menu;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Support\Purchasing;
use Database\Seeders\MasterDataModuleSeeder;
use Database\Seeders\PaymentsModuleSeeder;

beforeEach(fn () => $this->seed(MasterDataModuleSeeder::class));

const PAY = ['payments.view', 'payment_reports.view', 'payments.create', 'payments.reverse', 'invoices.view'];

function billed(Supplier $supplier, string $number, int $total, string $date = '2026-12-01'): Invoice
{
    $order = PurchaseOrder::create(['supplier_id' => $supplier->id, 'outlet_id' => (Outlet::query()->first() ?? Outlet::create(['code' => 'M', 'name' => 'Main']))->id, 'ordered_on' => $date]);
    $delivery = new Delivery(['received_on' => $date]);
    $delivery->purchase_order_id = $order->id;
    $delivery->save();

    return Invoice::create(['supplier_id' => $supplier->id, 'delivery_id' => $delivery->id, 'number' => $number, 'invoice_date' => $date, 'total_paisa' => $total]);
}

function pay(array $extra = []): array
{
    return ['method' => 'bank', 'paid_on' => '2026-12-05', 'amount_paisa' => 10000, ...$extra];
}

it('requires authentication and the permission', function (string $path) {
    $this->getJson("/api/v1/{$path}")->assertUnauthorized();
    actingAsRole('nobody', $path === 'payments' ? ['payment_reports.view'] : ['payments.view']);
    $this->getJson("/api/v1/{$path}")->assertForbidden();
})->with(['payments', 'payments/ageing']);

it('allocates a payment to invoices and calculates their status', function () {
    actingAsRole('acct', PAY);
    $supplier = Supplier::create(['name' => 'Fresh Co']);
    $a = billed($supplier, 'A1', 6000);
    $b = billed($supplier, 'B1', 8000);

    $this->postJson('/api/v1/payments', pay(['supplier_id' => $supplier->id, 'allocations' => [['invoice_id' => $a->id, 'amount_paisa' => 6000], ['invoice_id' => $b->id, 'amount_paisa' => 3000]]]))
        ->assertCreated()->assertJsonPath('data.advance_paisa', 1000)->assertJsonPath('data.allocated_paisa', 9000)->assertJsonPath('data.number', fn ($n) => str_starts_with($n, 'PAY-'));

    $this->getJson('/api/v1/invoices?sort=number')->assertOk()
        ->assertJsonPath('data.0.payment_status', 'paid')->assertJsonPath('data.1.payment_status', 'partly_paid')->assertJsonPath('data.1.outstanding_paisa', 5000);
    $this->getJson('/api/v1/invoices?payment_status=partly_paid')->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/invoices?payment_status=unpaid')->assertJsonCount(0, 'data');
});

it('refuses allocations beyond the invoice, the payment or the supplier', function () {
    actingAsRole('acct', PAY);
    $supplier = Supplier::create(['name' => 'Fresh Co']);
    $other = Supplier::create(['name' => 'Other']);
    $a = billed($supplier, 'A1', 6000);
    $x = billed($other, 'X1', 6000);
    $base = pay(['supplier_id' => $supplier->id]);

    $this->postJson('/api/v1/payments', [...$base, 'allocations' => [['invoice_id' => $a->id, 'amount_paisa' => 6001]]])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['allocations.0.amount_paisa']]]);
    $this->postJson('/api/v1/payments', [...$base, 'allocations' => [['invoice_id' => $x->id, 'amount_paisa' => 100]]])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['allocations.0.invoice_id']]]);
    $this->postJson('/api/v1/payments', [...$base, 'amount_paisa' => 5000, 'allocations' => [['invoice_id' => $a->id, 'amount_paisa' => 5001]]])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['allocations']]]);
    $this->postJson('/api/v1/payments', [...$base, 'method' => 'barter'])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['method']]]);
    $this->postJson('/api/v1/payments', [...$base, 'amount_paisa' => 0])->assertUnprocessable();
    expect(Payment::query()->count())->toBe(0);
});

it('keeps an advance and allocates it later', function () {
    actingAsRole('acct', PAY);
    $supplier = Supplier::create(['name' => 'Fresh Co']);
    $id = $this->postJson('/api/v1/payments', pay(['supplier_id' => $supplier->id]))->assertCreated()->assertJsonPath('data.advance_paisa', 10000)->json('data.id');
    $a = billed($supplier, 'A1', 4000);

    $this->postJson("/api/v1/payments/{$id}/allocations", ['allocations' => [['invoice_id' => $a->id, 'amount_paisa' => 4000]]])->assertOk()->assertJsonPath('data.advance_paisa', 6000);
    $this->postJson("/api/v1/payments/{$id}/allocations", ['allocations' => [['invoice_id' => $a->id, 'amount_paisa' => 1]]])->assertUnprocessable();
});

it('reverses a payment once and frees its invoices', function () {
    actingAsRole('acct', PAY);
    $supplier = Supplier::create(['name' => 'Fresh Co']);
    $a = billed($supplier, 'A1', 6000);
    $id = $this->postJson('/api/v1/payments', pay(['supplier_id' => $supplier->id, 'amount_paisa' => 6000, 'allocations' => [['invoice_id' => $a->id, 'amount_paisa' => 6000]]]))->json('data.id');

    $this->postJson("/api/v1/payments/{$id}/reverse", [])->assertUnprocessable();
    $this->postJson("/api/v1/payments/{$id}/reverse", ['reason' => 'Wrong supplier'])->assertCreated()->assertJsonPath('data.amount_paisa', -6000)->assertJsonPath('data.is_reversal', true);
    $this->getJson('/api/v1/invoices')->assertJsonPath('data.0.payment_status', 'unpaid');
    $this->getJson("/api/v1/payments/{$id}")->assertJsonPath('data.reversed', true);
    $this->postJson("/api/v1/payments/{$id}/reverse", ['reason' => 'Again'])->assertUnprocessable();
    $this->postJson("/api/v1/payments/{$id}/allocations", ['allocations' => [['invoice_id' => $a->id, 'amount_paisa' => 1]]])->assertUnprocessable();
});

it('needs its own permission to record and to reverse', function () {
    $payment = Payment::create(['supplier_id' => Supplier::create(['name' => 'S'])->id, 'method' => 'cash', 'paid_on' => '2026-12-01', 'amount_paisa' => 100]);
    actingAsRole('viewer', ['payments.view']);
    $this->postJson('/api/v1/payments', [])->assertForbidden();
    $this->postJson("/api/v1/payments/{$payment->id}/reverse", [])->assertForbidden();
});

it('shows a statement with a running balance and the ageing by supplier', function () {
    actingAsRole('acct', PAY);
    $supplier = Supplier::create(['name' => 'Fresh Co']);
    $old = billed($supplier, 'OLD', 5000, '2026-08-01');
    billed($supplier, 'NEW', 3000, Carbon\Carbon::parse(Purchasing::today())->subDays(5)->toDateString());
    $this->postJson('/api/v1/payments', pay(['supplier_id' => $supplier->id, 'amount_paisa' => 2000, 'allocations' => [['invoice_id' => $old->id, 'amount_paisa' => 2000]]]))->assertCreated();
    $this->postJson('/api/v1/payments', pay(['supplier_id' => $supplier->id, 'amount_paisa' => 500]))->assertCreated();

    $this->getJson("/api/v1/suppliers/{$supplier->id}/statement")->assertOk()
        ->assertJsonPath('data.billed_paisa', 8000)->assertJsonPath('data.paid_paisa', 2500)->assertJsonPath('data.balance_paisa', 5500)
        ->assertJsonPath('data.outstanding_paisa', 6000)->assertJsonPath('data.advance_paisa', 500)
        ->assertJsonPath('data.rows.0.number', 'OLD')->assertJsonPath('data.rows.0.balance_paisa', 5000);
    $this->getJson('/api/v1/payments/ageing')->assertOk()
        ->assertJsonPath('data.0.days_over_90', 3000)->assertJsonPath('data.0.days_0_30', 3000)->assertJsonPath('data.0.outstanding_paisa', 6000)->assertJsonPath('data.0.advance_paisa', 500);
});

it('attaches proof of payment', function () {
    actingAsRole('acct', PAY);
    $supplier = Supplier::create(['name' => 'Fresh Co']);
    $id = $this->postJson('/api/v1/payments', pay(['supplier_id' => $supplier->id]))->json('data.id');
    $routes = collect(app('router')->getRoutes()->getRoutes())->map->uri()->filter(fn ($u) => str_contains($u, 'attachments'))->values();

    expect($routes)->not->toBeEmpty()->and(config('attachments.types.payment'))->toBe(Payment::class)->and($id)->toBeInt();
});

it('seeds the payments menu without overwriting edits', function () {
    $this->seed(PaymentsModuleSeeder::class);
    $count = Menu::query()->count();
    Menu::query()->where('path', '/payments')->update(['title' => 'Paid']);
    $this->seed(PaymentsModuleSeeder::class);

    expect(Menu::query()->count())->toBe($count)->and(Menu::query()->where('path', '/payments')->value('title'))->toBe('Paid');
});
