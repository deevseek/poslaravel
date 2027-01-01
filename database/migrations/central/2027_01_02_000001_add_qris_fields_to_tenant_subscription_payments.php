<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_subscription_payments', function (Blueprint $table): void {
            $table->text('qr_string')->nullable()->after('payment_payload');
            $table->timestamp('qr_expires_at')->nullable()->after('qr_string');
            $table->string('idempotency_key', 80)->nullable()->after('qr_expires_at');
            $table->unique(['tenant_id', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::table('tenant_subscription_payments', function (Blueprint $table): void {
            $table->dropUnique(['tenant_id', 'idempotency_key']);
            $table->dropColumn(['idempotency_key', 'qr_expires_at', 'qr_string']);
        });
    }
};
