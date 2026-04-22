<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('print_orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('print_orders', 'tax')) {
                $table->decimal('tax', 8, 2)->default(0)->after('shipping_cost');
            }
            if (! Schema::hasColumn('print_orders', 'design_cost')) {
                $table->decimal('design_cost', 15, 2)->default(0)->after('shipping_cost');
            }
            if (! Schema::hasColumn('print_orders', 'extra_cost')) {
                $table->decimal('extra_cost', 15, 2)->default(0)->after('design_cost');
            }
            if (! Schema::hasColumn('print_orders', 'revision_cost')) {
                $table->decimal('revision_cost', 15, 2)->default(0)->after('extra_cost');
            }
            if (! Schema::hasColumn('print_orders', 'additional_notes')) {
                $table->text('additional_notes')->nullable()->after('notes');
            }
        });

        Schema::table('print_order_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('print_order_items', 'category_id')) {
                $table->unsignedBigInteger('category_id')->nullable()->after('print_order_id');
            }
            if (! Schema::hasColumn('print_order_items', 'priority')) {
                $table->string('priority', 20)->default('normal')->after('finishing_id');
            }
            if (! Schema::hasColumn('print_order_items', 'ukuran_text')) {
                $table->string('ukuran_text')->nullable()->after('size_id');
            }
            if (! Schema::hasColumn('print_order_items', 'order_name')) {
                $table->string('order_name')->nullable()->after('ukuran_text');
            }
            if (! Schema::hasColumn('print_order_items', 'due_date')) {
                $table->date('due_date')->nullable()->after('order_name');
            }
            if (! Schema::hasColumn('print_order_items', 'due_time')) {
                $table->time('due_time')->nullable()->after('due_date');
            }
            if (! Schema::hasColumn('print_order_items', 'cutting_type')) {
                $table->string('cutting_type', 50)->nullable()->after('priority');
            }
            if (! Schema::hasColumn('print_order_items', 'division_id')) {
                $table->unsignedBigInteger('division_id')->nullable()->after('cutting_type');
            }
            if (! Schema::hasColumn('print_order_items', 'unit_price')) {
                $table->decimal('unit_price', 15, 2)->default(0)->after('qty');
            }
            if (! Schema::hasColumn('print_order_items', 'design_file')) {
                $table->string('design_file')->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('print_order_items', function (Blueprint $table): void {
            $table->dropColumn([
                'category_id',
                'priority',
                'ukuran_text',
                'order_name',
                'due_date',
                'due_time',
                'cutting_type',
                'division_id',
                'unit_price',
                'design_file',
            ]);
        });

        Schema::table('print_orders', function (Blueprint $table): void {
            $table->dropColumn(['tax', 'design_cost', 'extra_cost', 'revision_cost', 'additional_notes']);
        });
    }
};
