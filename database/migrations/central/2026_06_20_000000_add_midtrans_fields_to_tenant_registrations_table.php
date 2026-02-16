<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tenant_registrations', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('plan_id')->constrained('tenants')->nullOnDelete();
            $table->string('midtrans_order_id')->nullable()->unique()->after('payment_reference');
            $table->string('midtrans_transaction_status')->nullable()->after('midtrans_order_id');
            $table->string('midtrans_payment_type')->nullable()->after('midtrans_transaction_status');
            $table->string('midtrans_transaction_id')->nullable()->after('midtrans_payment_type');
            $table->text('midtrans_snap_token')->nullable()->after('midtrans_transaction_id');
            $table->text('midtrans_redirect_url')->nullable()->after('midtrans_snap_token');
            $table->timestamp('midtrans_paid_at')->nullable()->after('midtrans_redirect_url');
            $table->timestamp('payment_checked_at')->nullable()->after('midtrans_paid_at');
            $table->json('payment_payload')->nullable()->after('payment_checked_at');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tenant_id');
            $table->dropColumn([
                'midtrans_order_id',
                'midtrans_transaction_status',
                'midtrans_payment_type',
                'midtrans_transaction_id',
                'midtrans_snap_token',
                'midtrans_redirect_url',
                'midtrans_paid_at',
                'payment_checked_at',
                'payment_payload',
            ]);
        });
    }
};
