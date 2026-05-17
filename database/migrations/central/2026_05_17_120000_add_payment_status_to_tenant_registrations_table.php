<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('tenant_registrations', 'payment_status')) {
            Schema::table('tenant_registrations', function (Blueprint $table) {
                $table->string('payment_status')->nullable()->after('status');
            });
        }

        DB::statement("ALTER TABLE tenant_registrations MODIFY COLUMN status ENUM('pending_payment', 'paid', 'active', 'rejected', 'expired', 'cancelled', 'failed') NOT NULL DEFAULT 'pending_payment'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE tenant_registrations MODIFY COLUMN status ENUM('pending_payment', 'paid', 'active', 'rejected') NOT NULL DEFAULT 'pending_payment'");

        if (Schema::hasColumn('tenant_registrations', 'payment_status')) {
            Schema::table('tenant_registrations', function (Blueprint $table) {
                $table->dropColumn('payment_status');
            });
        }
    }
};
