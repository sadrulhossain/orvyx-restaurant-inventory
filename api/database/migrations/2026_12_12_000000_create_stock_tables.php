<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A lot is one batch of one item (a supplier delivery line, a prep run or an adjustment). Cost is paisa per stock unit.
        Schema::create('lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->string('code', 60);
            $table->date('expiry_on')->nullable()->index();
            $table->decimal('unit_cost', 18, 8)->default(0);
            $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('delivery_line_id')->nullable()->unique()->constrained('delivery_lines')->restrictOnDelete();
            $table->date('received_on');
            $table->timestamps();
            $table->unique(['item_id', 'code']);
        });

        Schema::create('transfers', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            $table->foreignId('from_area_id')->constrained('storage_areas')->restrictOnDelete();
            $table->foreignId('to_area_id')->constrained('storage_areas')->restrictOnDelete();
            $table->string('status', 20)->default('draft')->index();
            $table->date('sent_on')->nullable();
            $table->date('received_on')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Quantities are in the item's stock unit. A line without a lot takes the oldest expiry first.
        Schema::create('transfer_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transfer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('lot_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->timestamps();
        });

        Schema::create('issue_requests', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            $table->foreignId('outlet_id')->constrained()->restrictOnDelete();
            $table->foreignId('storage_area_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('draft')->index();
            $table->date('needed_on')->nullable();
            $table->date('issued_on')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('issue_request_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issue_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->timestamps();
            $table->unique(['issue_request_id', 'item_id']);
        });

        Schema::create('prep_runs', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            $table->foreignId('recipe_id')->constrained()->restrictOnDelete();
            $table->foreignId('outlet_id')->constrained()->restrictOnDelete();
            $table->foreignId('storage_area_id')->constrained()->restrictOnDelete();
            $table->decimal('batches', 18, 4);
            $table->decimal('output_quantity', 18, 4);
            $table->foreignId('lot_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('prepared_on');
            $table->date('expiry_on')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('wastage_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained()->restrictOnDelete();
            $table->foreignId('storage_area_id')->constrained()->restrictOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('lot_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->string('reason', 60)->index();
            $table->unsignedBigInteger('value_paisa')->default(0);
            $table->date('wasted_on');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // A signed correction to one item in one area; it reaches the ledger only when approved.
        Schema::create('adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            $table->foreignId('outlet_id')->constrained()->restrictOnDelete();
            $table->foreignId('storage_area_id')->constrained()->restrictOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('lot_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->string('reason', 255);
            $table->string('status', 20)->default('submitted')->index();
            $table->date('adjusted_on');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('supplier_returns', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('outlet_id')->constrained()->restrictOnDelete();
            $table->foreignId('storage_area_id')->constrained()->restrictOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('lot_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->string('reason', 255);
            $table->unsignedBigInteger('value_paisa')->default(0);
            $table->date('returned_on');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // The ledger. Quantity is signed, in the stock unit; a balance is the sum of its entries.
        Schema::create('stock_entries', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('lot_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('outlet_id')->constrained()->restrictOnDelete();
            $table->foreignId('storage_area_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 4);
            $table->decimal('unit_cost', 18, 8)->default(0);
            $table->date('occurred_on')->index();
            $table->string('source_type', 30)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->foreignId('transfer_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['item_id', 'storage_area_id']);
            $table->index(['outlet_id', 'item_id']);
            $table->index(['source_type', 'source_id']);
        });

        DB::statement('alter table stock_entries add constraint stock_entries_quantity_not_zero check (quantity <> 0)');

        // Append-only, enforced by the database: a mistake is corrected by a new entry.
        DB::unprepared(<<<'SQL'
            create or replace function stock_entries_append_only() returns trigger language plpgsql as $$
            begin
                raise exception 'stock_entries is append-only';
            end;
            $$;
        SQL);
        DB::unprepared('create trigger stock_entries_no_change before update or delete on stock_entries for each row execute function stock_entries_append_only()');

        // Par level per item and outlet: at or under `min_quantity` the item is low and is suggested up to `par_quantity`.
        Schema::create('par_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained()->restrictOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->decimal('min_quantity', 18, 4);
            $table->decimal('par_quantity', 18, 4);
            $table->timestamps();
            $table->unique(['outlet_id', 'item_id']);
        });

        // Receiving puts accepted stock into one storage area.
        Schema::table('deliveries', function (Blueprint $table) {
            $table->foreignId('storage_area_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('deliveries', fn (Blueprint $table) => $table->dropConstrainedForeignId('storage_area_id'));
        DB::unprepared('drop trigger if exists stock_entries_no_change on stock_entries');

        foreach (['par_levels', 'stock_entries', 'supplier_returns', 'adjustments', 'wastage_entries', 'prep_runs', 'issue_request_lines', 'issue_requests', 'transfer_lines', 'transfers', 'lots'] as $name) {
            Schema::dropIfExists($name);
        }

        DB::unprepared('drop function if exists stock_entries_append_only()');
    }
};
