<?php

use App\Models\AuditLog;
use App\Models\Outlet;
use App\Models\StationPin;
use App\Models\StockEntry;
use App\Models\User;
use App\Models\WastageEntry;
use App\Support\Purchasing;
use App\Support\StationPins;
use App\Support\Stock;
use Database\Seeders\DemoSeeder;
use Database\Seeders\MasterDataModuleSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(fn () => $this->seed(MasterDataModuleSeeder::class));

it('requires authentication and the permission', function (string $path) {
    $this->getJson("/api/v1/{$path}")->assertUnauthorized();
    actingAsRole('nobody');
    $this->getJson("/api/v1/{$path}")->assertForbidden();
})->with(['reports/movement', 'reports/valuation', 'reports/wastage', 'station/staff', 'station-pins']);

it('sets a PIN, names the typist on entries and never signs anyone in', function () {
    $staff = User::factory()->create(['name' => 'Rina']);
    actingAsRole('admin2', ['station_pins.view', 'station_pins.create', 'station_pins.update', 'station_pins.delete']);
    $this->postJson('/api/v1/station-pins', ['user_id' => $staff->id, 'pin' => '12'])->assertUnprocessable();
    $this->postJson('/api/v1/station-pins', ['user_id' => $staff->id, 'pin' => '4821'])->assertCreated()->assertJsonPath('data.user', 'Rina')->assertJsonMissingPath('data.pin_hash');
    expect(StationPin::query()->first()->pin_hash)->not->toBe('4821');
    $change = AuditLog::query()->where('auditable_type', 'StationPin')->latest('id')->first();
    expect(json_encode($change->new_values))->not->toContain('$2y');

    $station = actingAsRole('station2', [...STOCK_ALL, 'station_pins.identify']);
    $this->getJson('/api/v1/station/staff')->assertOk()->assertJsonPath('data.0.name', 'Rina');
    $this->postJson('/api/v1/station/identify', ['user_id' => $staff->id, 'pin' => '0000'])->assertUnprocessable();
    $token = $this->postJson('/api/v1/station/identify', ['user_id' => $staff->id, 'pin' => '4821'])->assertOk()->json('data.token');

    $item = stockItem('MILK');
    $area = stockArea();
    shelve($item, $area, '10');
    $body = ['storage_area_id' => $area->id, 'item_id' => $item->id, 'quantity' => '1', 'reason' => 'spoiled', 'wasted_on' => Purchasing::today()];
    $this->postJson('/api/v1/wastage', $body)->assertCreated();
    $this->postJson('/api/v1/wastage', $body, ['X-Staff-Token' => $token])->assertCreated();
    $this->postJson('/api/v1/wastage', $body, ['X-Staff-Token' => 'forged'])->assertCreated();

    expect(WastageEntry::query()->orderBy('id')->pluck('created_by')->all())->toBe([$station->id, $staff->id, $station->id]);
    expect(AuditLog::query()->where('auditable_type', 'WastageEntry')->where('event', 'created')->orderBy('id')->get()->pluck('user_label')->all()[1])->toContain(' as '.$staff->email);

    // A token carries no permissions of its own: someone without the station permission gets no attribution.
    actingAsRole('plain', ['wastage_entries.create', 'stock_entries.view', ...STOCK_ALL]);
    $this->postJson('/api/v1/wastage', $body, ['X-Staff-Token' => $token])->assertCreated();
    expect(WastageEntry::query()->latest('id')->first()->created_by)->not->toBe($staff->id);
});

it('locks a PIN after five wrong tries and says so in the audit log', function () {
    $staff = User::factory()->create();
    StationPins::set($staff, '4821');
    actingAsRole('station3', ['station_pins.identify']);

    foreach (range(1, 5) as $_) {
        $this->postJson('/api/v1/station/identify', ['user_id' => $staff->id, 'pin' => '1111'])->assertUnprocessable();
    }

    $this->postJson('/api/v1/station/identify', ['user_id' => $staff->id, 'pin' => '4821'])->assertStatus(423);
    expect(AuditLog::query()->whereIn('event', ['pin_failed', 'pin_locked', 'pin_refused'])->pluck('event')->unique()->sort()->values()->all())->toBe(['pin_failed', 'pin_locked', 'pin_refused']);

    $this->travel(16)->minutes();
    $this->postJson('/api/v1/station/identify', ['user_id' => $staff->id, 'pin' => '4821'])->assertOk();
});

it('reports stock movement, valuation and wastage', function () {
    actingAsRole('owner2', ['movement_reports.view', 'valuation_reports.view', 'wastage_reports.view', 'wastage_entries.create', ...STOCK_ALL]);
    $area = stockArea();
    $flour = stockItem('FLOUR');
    Stock::receive('receipt', $flour->id, $area->id, '20', '400', '2026-12-01', null, 'F1', null);
    Stock::take('issue', $flour->id, $area->id, '5', '2026-12-05', null);
    $this->postJson('/api/v1/wastage', ['storage_area_id' => $area->id, 'item_id' => $flour->id, 'quantity' => '2', 'reason' => 'spoiled', 'wasted_on' => '2026-12-06'])->assertCreated();

    $this->getJson('/api/v1/reports/movement?from=2026-12-02&to=2026-12-09')->assertOk()
        ->assertJsonPath('data.0.opening', '20')->assertJsonPath('data.0.in', '0')->assertJsonPath('data.0.out', '7')->assertJsonPath('data.0.closing', '13')->assertJsonPath('data.0.value_paisa', 5200);
    $this->getJson('/api/v1/reports/valuation')->assertOk()->assertJsonPath('data.0.quantity', '13')->assertJsonPath('data.0.average_cost', '400')->assertJsonPath('total_paisa', 5200);
    $this->getJson('/api/v1/reports/wastage?from=2026-12-01&to=2026-12-09')->assertOk()->assertJsonPath('data.0.reason', 'spoiled')->assertJsonPath('data.0.quantity', '2')->assertJsonPath('total_paisa', 800);
    $this->getJson('/api/v1/reports/wastage?from=2026-12-07&to=2026-12-09')->assertOk()->assertJsonPath('data', []);
});

it('counts expiring lots and low stock on the dashboard', function () {
    actingAsRole('keeper3', ['stock_alerts.view', 'dashboard.view']);
    $area = stockArea();
    $item = stockItem('MILK');
    shelve($item, $area, '4', Purchasing::today());
    $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('data.expiring_lots', 1)->assertJsonPath('data.low_stock', 0);
});

it('installs the demo data once and never in production', function () {
    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);
    expect(Outlet::query()->where('code', 'DEMO')->count())->toBe(1)
        ->and(StockEntry::query()->count())->toBe(2)
        ->and(StationPin::query()->count())->toBe(1);
});

it('lists, changes, unlocks and removes staff PINs without showing them', function () {
    $staff = User::factory()->create(['name' => 'Rina']);
    $other = User::factory()->create(['suspended_at' => now()]);
    actingAsRole('admin3', ['station_pins.view', 'station_pins.create', 'station_pins.update', 'station_pins.delete']);
    $this->getJson('/api/v1/station-pins')->assertOk()->assertJsonCount(0, 'data');
    $this->postJson('/api/v1/station-pins', ['user_id' => $other->id, 'pin' => '4821'])->assertUnprocessable();
    $id = $this->postJson('/api/v1/station-pins', ['user_id' => $staff->id, 'pin' => '4821'])->assertCreated()->json('data.id');
    $this->postJson('/api/v1/station-pins', ['user_id' => $staff->id, 'pin' => '1111'])->assertUnprocessable();

    foreach (range(1, 5) as $_) {
        try {
            StationPins::identify($staff, '0000');
        } catch (ValidationException) {
        }
    }

    $this->getJson('/api/v1/station-pins?search=rina')->assertOk()->assertJsonPath('data.0.locked', true)->assertJsonMissingPath('data.0.pin_hash');
    $this->patchJson("/api/v1/station-pins/{$id}", ['pin' => '99'])->assertUnprocessable();
    $this->patchJson("/api/v1/station-pins/{$id}", ['pin' => '990011'])->assertOk()->assertJsonPath('data.locked', false);
    StationPins::identify($staff, '990011');
    $this->deleteJson("/api/v1/station-pins/{$id}")->assertNoContent();
    expect(StationPin::query()->count())->toBe(0);
});
