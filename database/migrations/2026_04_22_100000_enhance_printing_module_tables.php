<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('print_products', function (Blueprint $table): void {
            if (! Schema::hasColumn('print_products', 'unit')) {
                $table->string('unit')->nullable()->after('category');
            }
            if (! Schema::hasColumn('print_products', 'description')) {
                $table->text('description')->nullable()->after('base_price');
            }
        });

        Schema::table('print_materials', function (Blueprint $table): void {
            if (! Schema::hasColumn('print_materials', 'grammage')) {
                $table->string('grammage')->nullable()->after('name');
            }
            if (! Schema::hasColumn('print_materials', 'extra_price')) {
                $table->decimal('extra_price', 15, 2)->default(0)->after('cost_per_unit');
            }
            if (! Schema::hasColumn('print_materials', 'description')) {
                $table->text('description')->nullable()->after('extra_price');
            }
        });

        Schema::table('print_orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('print_orders', 'code')) {
                $table->string('code')->nullable()->after('order_number')->index();
            }
            if (! Schema::hasColumn('print_orders', 'order_date')) {
                $table->date('order_date')->nullable()->after('customer_id');
            }
            if (! Schema::hasColumn('print_orders', 'deadline')) {
                $table->date('deadline')->nullable()->after('order_date');
            }
            if (! Schema::hasColumn('print_orders', 'notes')) {
                $table->text('notes')->nullable()->after('deadline');
            }
            if (! Schema::hasColumn('print_orders', 'subtotal')) {
                $table->decimal('subtotal', 15, 2)->default(0)->after('notes');
            }
            if (! Schema::hasColumn('print_orders', 'discount')) {
                $table->decimal('discount', 15, 2)->default(0)->after('subtotal');
            }
            if (! Schema::hasColumn('print_orders', 'shipping_cost')) {
                $table->decimal('shipping_cost', 15, 2)->default(0)->after('discount');
            }
            if (! Schema::hasColumn('print_orders', 'total')) {
                $table->decimal('total', 15, 2)->default(0)->after('shipping_cost');
            }
            if (! Schema::hasColumn('print_orders', 'dp_amount')) {
                $table->decimal('dp_amount', 15, 2)->default(0)->after('total');
            }
            if (! Schema::hasColumn('print_orders', 'paid_amount')) {
                $table->decimal('paid_amount', 15, 2)->default(0)->after('dp_amount');
            }
            if (! Schema::hasColumn('print_orders', 'remaining_amount')) {
                $table->decimal('remaining_amount', 15, 2)->default(0)->after('paid_amount');
            }
            if (! Schema::hasColumn('print_orders', 'payment_status')) {
                $table->enum('payment_status', ['belum_bayar', 'dp', 'lunas', 'piutang'])->default('belum_bayar')->after('remaining_amount')->index();
            }
            if (! Schema::hasColumn('print_orders', 'production_status')) {
                $table->enum('production_status', ['draft', 'menunggu_file', 'menunggu_acc', 'diproses', 'finishing', 'selesai', 'dibatalkan'])->default('draft')->after('payment_status')->index();
            }
            if (! Schema::hasColumn('print_orders', 'delivery_status')) {
                $table->enum('delivery_status', ['menunggu_pengambilan', 'diambil', 'dikirim'])->default('menunggu_pengambilan')->after('production_status');
            }
            if (! Schema::hasColumn('print_orders', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('delivery_status')->constrained('users')->nullOnDelete();
            }
        });

        Schema::create('print_sizes', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->decimal('width', 10, 2)->nullable();
            $table->decimal('height', 10, 2)->nullable();
            $table->string('unit')->default('cm');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('print_finishings', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->decimal('extra_price', 15, 2)->default(0);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('print_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('print_order_id')->constrained('print_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('print_products')->nullOnDelete();
            $table->foreignId('material_id')->nullable()->constrained('print_materials')->nullOnDelete();
            $table->foreignId('size_id')->nullable()->constrained('print_sizes')->nullOnDelete();
            $table->foreignId('finishing_id')->nullable()->constrained('print_finishings')->nullOnDelete();
            $table->decimal('qty', 12, 2)->default(1);
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('print_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('print_order_id')->constrained('print_orders')->cascadeOnDelete();
            $table->string('file_name');
            $table->string('file_path');
            $table->unsignedInteger('version')->default(1);
            $table->enum('status', ['belum_ada_file', 'file_diterima', 'revisi', 'acc'])->default('file_diterima');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('print_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('print_order_id')->constrained('print_orders')->cascadeOnDelete();
            $table->date('payment_date');
            $table->decimal('amount', 15, 2);
            $table->string('payment_method')->default('cash');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('print_status_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('print_order_id')->constrained('print_orders')->cascadeOnDelete();
            $table->string('status');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_status_logs');
        Schema::dropIfExists('print_payments');
        Schema::dropIfExists('print_files');
        Schema::dropIfExists('print_order_items');
        Schema::dropIfExists('print_finishings');
        Schema::dropIfExists('print_sizes');
    }
};
