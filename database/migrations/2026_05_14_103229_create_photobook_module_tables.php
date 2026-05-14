<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('photobook_products', function (Blueprint $table) {
            $table->id();$table->string('name');$table->string('category')->nullable();$table->string('size');$table->unsignedInteger('default_pages')->default(20);
            $table->decimal('base_price', 14, 2)->default(0);$table->decimal('additional_page_price', 14, 2)->default(0);$table->string('cover_type')->nullable();$table->string('paper_type')->nullable();$table->unsignedInteger('production_estimate_days')->default(3);
            $table->text('description')->nullable();$table->string('image')->nullable();$table->boolean('is_active')->default(true);$table->timestamps();
        });
        Schema::create('photobook_orders', function (Blueprint $table) {
            $table->id();$table->string('order_number')->unique();$table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();$table->string('customer_name');$table->string('customer_phone');$table->string('customer_email')->nullable();$table->text('customer_address')->nullable();
            $table->foreignId('product_id')->constrained('photobook_products')->restrictOnDelete();$table->string('size');$table->unsignedInteger('pages');$table->string('cover_type');$table->string('paper_type');$table->unsignedInteger('quantity')->default(1);
            $table->decimal('base_price',14,2)->default(0);$table->decimal('additional_page_total',14,2)->default(0);$table->decimal('shipping_cost',14,2)->default(0);$table->decimal('discount',14,2)->default(0);$table->decimal('total_price',14,2)->default(0);
            $table->string('payment_status')->default('unpaid');$table->string('production_status')->default('waiting_confirmation');$table->string('order_status')->default('active');$table->string('delivery_method')->default('pickup');
            $table->text('notes')->nullable();$table->text('admin_notes')->nullable();$table->date('estimated_finish_date')->nullable();$table->timestamp('finished_at')->nullable();$table->timestamps();
            $table->index(['customer_phone','order_number']);
        });
        Schema::create('photobook_order_files', function (Blueprint $table) {
            $table->id();$table->foreignId('photobook_order_id')->constrained('photobook_orders')->cascadeOnDelete();$table->string('file_name');$table->string('file_path');$table->string('file_type');$table->unsignedBigInteger('file_size')->default(0);$table->string('uploaded_by')->default('customer');$table->timestamps();
        });
        Schema::create('photobook_design_reviews', function (Blueprint $table) {
            $table->id();$table->foreignId('photobook_order_id')->constrained('photobook_orders')->cascadeOnDelete();$table->string('preview_file');$table->string('revision_file')->nullable();$table->string('status')->default('uploaded');$table->text('admin_note')->nullable();$table->text('customer_note')->nullable();$table->timestamp('approved_at')->nullable();$table->timestamps();
        });
        Schema::create('photobook_status_histories', function (Blueprint $table) {
            $table->id();$table->foreignId('photobook_order_id')->constrained('photobook_orders')->cascadeOnDelete();$table->string('old_status')->nullable();$table->string('new_status');$table->text('note')->nullable();$table->unsignedBigInteger('changed_by')->nullable();$table->timestamps();
        });
        Schema::create('photobook_shipping', function (Blueprint $table) {
            $table->id();$table->foreignId('photobook_order_id')->constrained('photobook_orders')->cascadeOnDelete();$table->string('courier');$table->string('service')->nullable();$table->string('tracking_number')->nullable();$table->decimal('shipping_cost',14,2)->default(0);$table->text('shipping_address');$table->timestamp('shipped_at')->nullable();$table->timestamp('delivered_at')->nullable();$table->timestamps();
        });
        Schema::create('photobook_settings', function (Blueprint $table) {
            $table->id();$table->string('key')->unique();$table->longText('value')->nullable();$table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('photobook_settings');Schema::dropIfExists('photobook_shipping');Schema::dropIfExists('photobook_status_histories');Schema::dropIfExists('photobook_design_reviews');Schema::dropIfExists('photobook_order_files');Schema::dropIfExists('photobook_orders');Schema::dropIfExists('photobook_products');
    }
};
