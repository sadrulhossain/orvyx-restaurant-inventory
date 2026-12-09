<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A recipe with an output item is a sub-recipe (yield is in that item's recipe unit); without one it is a dish (yield is portions).
        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160)->unique();
            $table->foreignId('output_item_id')->nullable()->unique()->constrained('items')->restrictOnDelete();
            $table->decimal('yield_quantity', 18, 4);
            $table->text('notes')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        // quantity is the usable amount in the item's recipe unit; trim loss is what is lost preparing it.
        Schema::create('recipe_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->decimal('trim_loss_percent', 5, 2)->default(0);
            $table->timestamps();
            $table->unique(['recipe_id', 'item_id']);
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 160);
            $table->foreignId('recipe_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('selling_price_paisa');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['menu_items', 'recipe_lines', 'recipes'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
