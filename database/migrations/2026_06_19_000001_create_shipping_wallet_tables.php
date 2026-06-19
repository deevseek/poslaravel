<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function getConnection(): ?string { return config('tenancy.central_connection', config('database.default')); }
    public function up(): void
    {
        if (! Schema::hasTable('shipping_wallets')) {
            Schema::create('shipping_wallets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->decimal('balance', 15, 2)->default(0);
                $table->decimal('reserved_balance', 15, 2)->default(0);
                $table->string('currency', 3)->default('IDR');
                $table->enum('status', ['active', 'suspended'])->default('active');
                $table->timestamps();
                $table->unique('tenant_id');
            });
        }

        if (! Schema::hasTable('shipping_wallet_transactions')) {
            Schema::create('shipping_wallet_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('shipping_wallet_id')->constrained('shipping_wallets')->cascadeOnDelete();
                $table->enum('type', ['deposit','reserve','capture','release','refund','adjustment']);
                $table->enum('direction', ['credit','debit']);
                $table->decimal('amount', 15, 2);
                $table->decimal('balance_before', 15, 2);
                $table->decimal('balance_after', 15, 2);
                $table->decimal('reserved_before', 15, 2);
                $table->decimal('reserved_after', 15, 2);
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->unsignedBigInteger('tenant_shipment_id')->nullable();
                $table->unsignedBigInteger('tenant_transaction_id')->nullable();
                $table->string('external_reference')->nullable();
                $table->text('description')->nullable();
                $table->json('metadata')->nullable();
                $table->string('idempotency_key')->unique();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->index(['tenant_id', 'tenant_shipment_id']);
            });
        }

        if (! Schema::hasTable('shipping_deposit_orders')) {
            Schema::create('shipping_deposit_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('order_no')->unique();
                $table->decimal('amount', 15, 2);
                $table->enum('status', ['pending','paid','expired','failed','cancelled'])->default('pending');
                $table->string('midtrans_order_id')->unique()->nullable();
                $table->string('midtrans_transaction_id')->nullable();
                $table->string('snap_token')->nullable();
                $table->text('snap_redirect_url')->nullable();
                $table->string('payment_type')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('expired_at')->nullable();
                $table->json('raw_payload')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->index(['tenant_id', 'status']);
            });
        }
    }
    public function down(): void
    {
        Schema::dropIfExists('shipping_deposit_orders');
        Schema::dropIfExists('shipping_wallet_transactions');
        Schema::dropIfExists('shipping_wallets');
    }
};
