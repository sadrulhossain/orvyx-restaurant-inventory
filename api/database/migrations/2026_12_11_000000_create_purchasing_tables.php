<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Quantities on requisition and PO lines are in the item's purchase unit; prices are paisa per purchase unit.
        Schema::create('requisitions', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            $table->foreignId('outlet_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('draft')->index();
            $table->date('needed_on')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('requisition_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requisition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->timestamps();
            $table->unique(['requisition_id', 'item_id']);
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('outlet_id')->constrained()->restrictOnDelete();
            $table->foreignId('requisition_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('draft')->index();
            $table->date('ordered_on');
            $table->date('expected_on')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('po_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->unsignedBigInteger('unit_price_paisa');
            $table->timestamps();
            $table->unique(['purchase_order_id', 'item_id']);
        });

        // A delivery is one receiving of a PO; a PO line can be delivered many times.
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            $table->foreignId('purchase_order_id')->constrained()->restrictOnDelete();
            $table->date('received_on');
            $table->text('notes')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Accepted stock is what counts against the order; rejected stock goes back to the supplier.
        Schema::create('delivery_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('po_line_id')->constrained('po_lines')->restrictOnDelete();
            $table->decimal('quantity_accepted', 18, 4)->default(0);
            $table->decimal('quantity_rejected', 18, 4)->default(0);
            $table->string('reject_reason', 255)->nullable();
            $table->unsignedBigInteger('unit_price_paisa');
            $table->string('lot_code', 60)->nullable();
            $table->date('expiry_on')->nullable();
            $table->timestamps();
            $table->unique(['delivery_id', 'po_line_id']);
        });

        // The supplier's invoice for one delivery. Payment status is calculated from allocations in a later phase.
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('delivery_id')->unique()->constrained()->restrictOnDelete();
            $table->string('number', 60);
            $table->date('invoice_date');
            $table->unsignedBigInteger('total_paisa');
            $table->timestamps();
            $table->unique(['supplier_id', 'number']);
        });

        Schema::create('price_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('delivery_line_id')->nullable()->constrained('delivery_lines')->nullOnDelete();
            $table->unsignedBigInteger('price_paisa');
            $table->unsignedBigInteger('previous_paisa')->nullable();
            $table->date('recorded_on');
            $table->timestamps();
            $table->index(['item_id', 'supplier_id', 'recorded_on']);
        });
    }

    public function down(): void
    {
        foreach (['price_history', 'invoices', 'delivery_lines', 'deliveries', 'po_lines', 'purchase_orders', 'requisition_lines', 'requisitions'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
