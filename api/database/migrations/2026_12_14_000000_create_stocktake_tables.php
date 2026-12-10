<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A count of one storage area. Lines are counted blind; the system quantity is taken when the count is submitted
        // and again when it is approved, and the difference is what reaches the ledger.
        Schema::create('stocktakes', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            $table->foreignId('outlet_id')->constrained()->restrictOnDelete();
            $table->foreignId('storage_area_id')->constrained()->restrictOnDelete();
            $table->date('counted_on');
            $table->string('status', 20)->default('counting')->index();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('stocktake_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stocktake_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->decimal('counted_quantity', 18, 4)->nullable();
            $table->decimal('system_quantity', 18, 4)->nullable();
            $table->decimal('variance_quantity', 18, 4)->nullable();
            $table->bigInteger('variance_value_paisa')->nullable();
            $table->timestamps();
            $table->unique(['stocktake_id', 'item_id']);
        });

        // Quantity sold per menu item for one outlet and one day.
        Schema::create('sales_imports', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            $table->foreignId('outlet_id')->constrained()->restrictOnDelete();
            $table->date('sales_on');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['outlet_id', 'sales_on']);
        });

        Schema::create('sales_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_import_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_item_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->timestamps();
            $table->unique(['sales_import_id', 'menu_item_id']);
        });
    }

    public function down(): void
    {
        foreach (['sales_lines', 'sales_imports', 'stocktake_lines', 'stocktakes'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
