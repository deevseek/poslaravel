<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete()->unique();
            $table->string('provider')->default('jnt');
            $table->string('provider_order_id')->nullable()->index();
            $table->string('awb_no')->nullable()->index();
            $table->string('service_code')->nullable();
            $table->string('service_name')->nullable();
            $table->string('product_type')->nullable()->default('EZ');
            $table->integer('service_type')->nullable()->default(1);
            $table->string('express_type')->nullable()->default('1');
            $table->string('status')->default('draft');
            $table->string('internal_status')->nullable();
            $table->string('jnt_status_code')->nullable();
            $table->decimal('shipping_cost', 15, 2)->default(0);
            $table->decimal('weight_kg', 8, 2)->default(1);
            $table->integer('qty')->default(1);
            $table->decimal('goods_value', 15, 2)->default(0);
            $table->string('goods_desc', 40)->nullable();
            $table->string('item_name', 50)->nullable();
            $table->decimal('insurance', 15, 2)->default(0);
            $table->decimal('cod', 15, 2)->default(0);
            $table->string('shipper_name')->nullable();
            $table->string('shipper_contact')->nullable();
            $table->string('shipper_phone')->nullable();
            $table->text('shipper_address')->nullable();
            $table->string('origin_code')->nullable();
            $table->string('send_site_code')->nullable();
            $table->string('receiver_name')->nullable();
            $table->string('receiver_phone')->nullable();
            $table->text('receiver_address')->nullable();
            $table->string('receiver_zip')->nullable();
            $table->string('destination_code')->nullable();
            $table->string('receiver_area')->nullable();
            $table->string('dest_area_code')->nullable();
            $table->dateTime('send_start_time')->nullable();
            $table->dateTime('send_end_time')->nullable();
            $table->string('etd')->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->json('tracking_payload')->nullable();
            $table->json('tracking_history')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('billing_requested_at')->nullable();
            $table->timestamp('billed_at')->nullable();
            $table->timestamp('last_tracked_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('shipments'); }
};
