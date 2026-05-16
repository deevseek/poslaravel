<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('photobook_products', function (Blueprint $table): void {
      foreach ([
        'size' => fn() => $table->string('size')->nullable(),
        'base_price' => fn() => $table->decimal('base_price',14,2)->default(0),
        'default_pages' => fn() => $table->unsignedInteger('default_pages')->default(20),
        'additional_page_price' => fn() => $table->decimal('additional_page_price',14,2)->default(0),
        'cover_type' => fn() => $table->string('cover_type')->nullable(),
        'paper_type' => fn() => $table->string('paper_type')->nullable(),
        'estimation_days' => fn() => $table->unsignedInteger('estimation_days')->default(3),
      ] as $col => $def) { if(!Schema::hasColumn('photobook_products',$col)){$def();}}
    });

    Schema::table('photobook_contributor_designs', function (Blueprint $table): void {
      foreach ([
        'idml_file' => fn() => $table->string('idml_file')->nullable()->after('thumbnail'),
        'total_pages' => fn() => $table->unsignedInteger('total_pages')->default(20),
        'page_size' => fn() => $table->string('page_size')->nullable(),
        'design_schema' => fn() => $table->json('design_schema')->nullable(),
      ] as $col => $def) { if(!Schema::hasColumn('photobook_contributor_designs',$col)){$def();}}
    });

    Schema::table('photobook_orders', function (Blueprint $table): void {
      if (!Schema::hasColumn('photobook_orders','photobook_product_id')) $table->foreignId('photobook_product_id')->nullable()->after('customer_id')->constrained('photobook_products')->nullOnDelete();
      if (!Schema::hasColumn('photobook_orders','page_count')) $table->unsignedInteger('page_count')->default(20);
      if (!Schema::hasColumn('photobook_orders','print_quantity')) $table->unsignedInteger('print_quantity')->default(1);
      if (!Schema::hasColumn('photobook_orders','midtrans_order_id')) $table->string('midtrans_order_id')->nullable()->unique();
      if (!Schema::hasColumn('photobook_orders','midtrans_transaction_id')) $table->string('midtrans_transaction_id')->nullable();
      if (!Schema::hasColumn('photobook_orders','jnt_order_id')) $table->string('jnt_order_id')->nullable();
      if (!Schema::hasColumn('photobook_orders','jnt_awb')) $table->string('jnt_awb')->nullable();
      if (!Schema::hasColumn('photobook_orders','shipping_receiver_name')) $table->string('shipping_receiver_name')->nullable();
      if (!Schema::hasColumn('photobook_orders','shipping_receiver_phone')) $table->string('shipping_receiver_phone')->nullable();
      if (!Schema::hasColumn('photobook_orders','shipping_origin')) $table->string('shipping_origin')->nullable();
      if (!Schema::hasColumn('photobook_orders','shipping_destination')) $table->string('shipping_destination')->nullable();
      if (!Schema::hasColumn('photobook_orders','accepted_at')) $table->timestamp('accepted_at')->nullable();
      if (!Schema::hasColumn('photobook_orders','produced_at')) $table->timestamp('produced_at')->nullable();
      if (!Schema::hasColumn('photobook_orders','shipped_at')) $table->timestamp('shipped_at')->nullable();
      if (!Schema::hasColumn('photobook_orders','delivered_at')) $table->timestamp('delivered_at')->nullable();
      if (!Schema::hasColumn('photobook_orders','completed_at')) $table->timestamp('completed_at')->nullable();
    });
  }
  public function down(): void {}
};
