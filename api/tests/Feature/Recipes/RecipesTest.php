<?php

use App\Models\AuditLog;
use App\Models\Item;
use App\Models\MenuItem;
use App\Models\Recipe;
use App\Models\Supplier;
use App\Models\SupplierItem;
use App\Models\Unit;
use Database\Seeders\MasterDataModuleSeeder;
use Database\Seeders\RecipesModuleSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => $this->seed(MasterDataModuleSeeder::class));

function unitOf(string $symbol): int
{
    return Unit::query()->where('symbol', $symbol)->value('id');
}

/** An item bought in bags of 25 kg, used in grams; priced in taka per bag when given. */
function stocked(string $code, ?int $bagPaisa = null, string $type = 'ingredient'): Item
{
    $item = Item::create(['code' => $code, 'name' => $code, 'type' => $type]);
    $item->units()->create([
        'purchase_unit_id' => unitOf('bag'), 'stock_unit_id' => unitOf('kg'), 'recipe_unit_id' => unitOf('g'),
        'stock_per_purchase' => 25, 'recipe_per_stock' => 1000,
    ]);

    if ($bagPaisa !== null) {
        SupplierItem::create(['supplier_id' => (Supplier::query()->first() ?? Supplier::create(['name' => 'S']))->id, 'item_id' => $item->id, 'last_price_paisa' => $bagPaisa]);
    }

    return $item;
}

it('requires authentication and the permission', function (string $path) {
    $this->getJson("/api/v1/{$path}")->assertUnauthorized();
    actingAsRole('nobody');
    $this->getJson("/api/v1/{$path}")->assertForbidden();
    $this->postJson("/api/v1/{$path}", [])->assertForbidden();
})->with(['recipes', 'menu-items']);

it('guards the lines of a recipe', function () {
    $recipe = Recipe::create(['name' => 'Pilaf', 'yield_quantity' => 4]);
    $this->getJson("/api/v1/recipes/{$recipe->id}/lines")->assertUnauthorized();
    actingAsRole('nobody', ['recipes.view']);

    $this->getJson("/api/v1/recipes/{$recipe->id}/lines")->assertForbidden();
    $this->postJson("/api/v1/recipes/{$recipe->id}/lines", [])->assertForbidden();
});

it('seeds its menu rows once', function () {
    $this->seed(RecipesModuleSeeder::class);
    $this->seed(RecipesModuleSeeder::class);

    expect(DB::table('menus')->whereIn('permission_name', ['recipes.view', 'menu_items.view'])->count())->toBe(2);
});

it('costs a portion from the cheapest supplier price, trim loss and yield', function () {
    actingAsRole('chef', ['recipes.create', 'recipes.view', 'recipe_lines.create', 'recipe_lines.view', 'menu_items.create', 'menu_items.view']);
    // 25 kg bag at 2500.00 taka = 10 paisa a gram; a dearer supplier is ignored.
    $rice = stocked('RICE', 250000);
    SupplierItem::create(['supplier_id' => Supplier::create(['name' => 'Dear'])->id, 'item_id' => $rice->id, 'last_price_paisa' => 900000]);

    $recipe = $this->postJson('/api/v1/recipes', ['name' => 'Pilaf', 'yield_quantity' => '4'])->assertSuccessful()->json('data.id');
    // 200 g usable after 20% trim loss is 250 g bought: 2500 paisa for 4 portions.
    $this->postJson("/api/v1/recipes/{$recipe}/lines", ['item_id' => $rice->id, 'quantity' => '200', 'trim_loss_percent' => '20'])
        ->assertSuccessful()->assertJsonPath('data.unit', 'g')->assertJsonPath('data.trim_loss_percent', '20');

    $this->getJson("/api/v1/recipes/{$recipe}")->assertOk()
        ->assertJsonPath('data.cost_paisa', 2500)->assertJsonPath('data.cost_per_portion_paisa', 625)->assertJsonPath('data.cost_complete', true);

    $this->postJson('/api/v1/menu-items', ['code' => 'P1', 'name' => 'Pilaf', 'recipe_id' => $recipe, 'selling_price_paisa' => 25000])
        ->assertSuccessful()->assertJsonPath('data.cost_per_portion_paisa', 625)->assertJsonPath('data.food_cost_percent', '2.50')->assertJsonPath('data.margin_paisa', 24375);
});

it('does not guess a cost while an item has no price', function () {
    actingAsRole('chef', ['recipes.view', 'recipe_lines.create', 'menu_items.view']);
    $priced = stocked('RICE', 250000);
    $unpriced = stocked('SALT');
    $recipe = Recipe::create(['name' => 'Pilaf', 'yield_quantity' => 2]);
    $dish = MenuItem::create(['code' => 'P1', 'name' => 'Pilaf', 'recipe_id' => $recipe->id, 'selling_price_paisa' => 10000]);
    $this->postJson("/api/v1/recipes/{$recipe->id}/lines", ['item_id' => $priced->id, 'quantity' => '100'])->assertSuccessful();
    $this->postJson("/api/v1/recipes/{$recipe->id}/lines", ['item_id' => $unpriced->id, 'quantity' => '5'])->assertSuccessful();

    $this->getJson("/api/v1/menu-items/{$dish->id}")->assertOk()
        ->assertJsonPath('data.cost_per_portion_paisa', null)->assertJsonPath('data.food_cost_percent', null)
        ->assertJsonPath('data.cost_complete', false)->assertJsonPath('data.missing_items', ['SALT']);
});

it('costs a sub-recipe per unit of yield and uses it as an ingredient', function () {
    actingAsRole('chef', ['recipes.view', 'recipe_lines.create', 'menu_items.view']);
    $rice = stocked('RICE', 250000);
    $stock = stocked('STOCK', null, 'prepared');
    // 500 g of rice (5000 paisa) makes 1000 g of stock: 5 paisa a gram.
    $base = Recipe::create(['name' => 'Stock', 'output_item_id' => $stock->id, 'yield_quantity' => 1000]);
    $this->postJson("/api/v1/recipes/{$base->id}/lines", ['item_id' => $rice->id, 'quantity' => '500'])->assertSuccessful();
    $dish = Recipe::create(['name' => 'Soup', 'yield_quantity' => 1]);
    // 300 g of stock is 1500 paisa.
    $this->postJson("/api/v1/recipes/{$dish->id}/lines", ['item_id' => $stock->id, 'quantity' => '300'])->assertSuccessful();

    $this->getJson("/api/v1/recipes/{$base->id}")->assertJsonPath('data.cost_paisa', 5000)->assertJsonPath('data.cost_per_portion_paisa', null)->assertJsonPath('data.yield_unit', 'g');
    $this->getJson("/api/v1/recipes/{$dish->id}")->assertJsonPath('data.cost_per_portion_paisa', 1500);
});

it('refuses recipes that use themselves', function () {
    actingAsRole('chef', ['recipes.update', 'recipe_lines.create']);
    $a = stocked('A', null, 'prepared');
    $b = stocked('B', null, 'prepared');
    $makesA = Recipe::create(['name' => 'Make A', 'output_item_id' => $a->id, 'yield_quantity' => 1]);
    $makesB = Recipe::create(['name' => 'Make B', 'output_item_id' => $b->id, 'yield_quantity' => 1]);

    $this->postJson("/api/v1/recipes/{$makesA->id}/lines", ['item_id' => $a->id, 'quantity' => '1'])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['item_id']]]);
    $this->postJson("/api/v1/recipes/{$makesA->id}/lines", ['item_id' => $b->id, 'quantity' => '1'])->assertSuccessful();
    // B now needs A, which needs B.
    $this->postJson("/api/v1/recipes/{$makesB->id}/lines", ['item_id' => $a->id, 'quantity' => '1'])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['item_id']]]);
    // A dish gets no output item through the back door either.
    $dish = Recipe::create(['name' => 'Dish', 'yield_quantity' => 1]);
    $this->postJson("/api/v1/recipes/{$dish->id}/lines", ['item_id' => $a->id, 'quantity' => '1'])->assertSuccessful();
    $this->patchJson("/api/v1/recipes/{$dish->id}", ['output_item_id' => $a->id])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['output_item_id']]]);
});

it('validates recipes, lines and menu items with the field keys', function () {
    actingAsRole('chef', ['recipes.create', 'recipe_lines.create', 'menu_items.create']);
    $plain = stocked('RICE');
    $recipe = Recipe::create(['name' => 'Pilaf', 'yield_quantity' => 1]);
    $subRecipe = Recipe::create(['name' => 'Stock', 'output_item_id' => stocked('STOCK', null, 'prepared')->id, 'yield_quantity' => 1]);

    $this->postJson('/api/v1/recipes', ['name' => 'Pilaf', 'yield_quantity' => '0', 'output_item_id' => $plain->id])
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['name', 'yield_quantity', 'output_item_id']]]);
    $this->postJson("/api/v1/recipes/{$recipe->id}/lines", ['item_id' => $plain->id, 'quantity' => '1', 'trim_loss_percent' => '100'])
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['trim_loss_percent']]]);
    $this->postJson("/api/v1/recipes/{$recipe->id}/lines", ['item_id' => $plain->id, 'quantity' => '1.00001'])->assertUnprocessable();
    $this->postJson("/api/v1/recipes/{$recipe->id}/lines", ['item_id' => $plain->id, 'quantity' => '1'])->assertSuccessful();
    $this->postJson("/api/v1/recipes/{$recipe->id}/lines", ['item_id' => $plain->id, 'quantity' => '2'])->assertUnprocessable();
    $this->postJson('/api/v1/menu-items', ['code' => 'X', 'name' => 'X', 'recipe_id' => $subRecipe->id, 'selling_price_paisa' => 10.5])
        ->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['recipe_id', 'selling_price_paisa']]]);
});

it('keeps a line under its own recipe', function () {
    actingAsRole('chef', ['recipe_lines.update', 'recipe_lines.delete']);
    $one = Recipe::create(['name' => 'One', 'yield_quantity' => 1]);
    $two = Recipe::create(['name' => 'Two', 'yield_quantity' => 1]);
    $line = $one->lines()->create(['item_id' => stocked('RICE')->id, 'quantity' => 5]);

    $this->patchJson("/api/v1/recipes/{$two->id}/lines/{$line->id}", ['quantity' => '9'])->assertNotFound();
    $this->patchJson("/api/v1/recipes/{$one->id}/lines/{$line->id}", ['quantity' => '9'])->assertOk()->assertJsonPath('data.quantity', '9');
    $this->deleteJson("/api/v1/recipes/{$one->id}/lines/{$line->id}")->assertNoContent();
    expect(AuditLog::query()->where('auditable_type', 'RecipeLine')->pluck('event')->all())->toBe(['created', 'updated', 'deleted']);
});

it('refuses to delete what is in use and locks an item used in a recipe', function () {
    actingAsRole('chef', ['recipes.delete', 'items.update', 'items.delete']);
    $rice = stocked('RICE');
    $recipe = Recipe::create(['name' => 'Pilaf', 'yield_quantity' => 1]);
    $recipe->lines()->create(['item_id' => $rice->id, 'quantity' => 5]);
    $dish = MenuItem::create(['code' => 'P1', 'name' => 'Pilaf', 'recipe_id' => $recipe->id, 'selling_price_paisa' => 1000]);

    $this->deleteJson("/api/v1/recipes/{$recipe->id}")->assertStatus(409);
    $this->deleteJson("/api/v1/items/{$rice->id}")->assertStatus(409);
    $this->patchJson("/api/v1/items/{$rice->id}", ['stock_per_purchase' => '30'])->assertUnprocessable();

    $dish->delete();
    $this->deleteJson("/api/v1/recipes/{$recipe->id}")->assertNoContent();
    expect(Recipe::query()->count() + DB::table('recipe_lines')->count())->toBe(0);
});
