<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Client-editable lists seeded from config/inventory.php. Records store the key.
        Schema::create('catalog_entries', function (Blueprint $table) {
            $table->id();
            $table->string('catalog', 40);
            $table->string('key', 60);
            $table->string('label', 120);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['catalog', 'key']);
        });

        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('symbol', 20)->unique();
            $table->timestamps();
        });

        // 1 from_unit = factor to_unit. Used to fill an item's factors, which are then the item's own.
        Schema::create('unit_conversions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_unit_id')->constrained('units')->restrictOnDelete();
            $table->foreignId('to_unit_id')->constrained('units')->restrictOnDelete();
            $table->decimal('factor', 18, 6);
            $table->timestamps();
            $table->unique(['from_unit_id', 'to_unit_id']);
        });

        Schema::create('item_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->timestamps();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 160);
            $table->foreignId('item_category_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 60);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('item_unit_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('purchase_unit_id')->constrained('units')->restrictOnDelete();
            $table->foreignId('stock_unit_id')->constrained('units')->restrictOnDelete();
            $table->foreignId('recipe_unit_id')->constrained('units')->restrictOnDelete();
            $table->decimal('stock_per_purchase', 18, 6);
            $table->decimal('recipe_per_stock', 18, 6);
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160)->unique();
            $table->string('contact_person', 120)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('address', 500)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('supplier_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->string('supplier_code', 60)->nullable();
            // Price of one purchase unit.
            $table->unsignedBigInteger('last_price_paisa')->nullable();
            $table->timestamps();
            $table->unique(['supplier_id', 'item_id']);
        });

        Schema::create('outlets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 160)->unique();
            $table->boolean('is_central_kitchen')->default(false);
            $table->string('address', 500)->nullable();
            $table->string('phone', 40)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('storage_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('type', 60);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['outlet_id', 'name']);
        });

        // A user with all_outlets = false sees only the outlets listed in outlet_user (none = none).
        Schema::table('users', fn (Blueprint $table) => $table->boolean('all_outlets')->default(true));

        Schema::create('outlet_user', function (Blueprint $table) {
            $table->foreignId('outlet_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['outlet_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outlet_user');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('all_outlets'));

        foreach (['storage_areas', 'outlets', 'supplier_items', 'suppliers', 'item_unit_settings', 'items', 'item_categories', 'unit_conversions', 'units', 'catalog_entries'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
