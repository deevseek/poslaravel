<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_subscription_payments')) {
            return;
        }

        if (Schema::hasColumn('tenant_subscription_payments', 'qr_image_url')) {
            return;
        }

        Schema::table('tenant_subscription_payments', function (Blueprint $table): void {
            $table->text('qr_image_url')->nullable()->after('qr_string');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tenant_subscription_payments')) {
            return;
        }

        if (! Schema::hasColumn('tenant_subscription_payments', 'qr_image_url')) {
            return;
        }

        Schema::table('tenant_subscription_payments', function (Blueprint $table): void {
            $table->dropColumn('qr_image_url');
        });
    }
};
