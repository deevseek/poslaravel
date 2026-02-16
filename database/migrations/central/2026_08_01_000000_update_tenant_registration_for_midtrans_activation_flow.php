<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('tenant_registrations', 'address')) {
            Schema::table('tenant_registrations', function (Blueprint $table) {
                $table->text('address')->nullable()->after('phone');
            });
        }

        DB::statement("ALTER TABLE tenant_registrations MODIFY COLUMN status ENUM('pending', 'approved', 'pending_payment', 'paid', 'active', 'rejected') NOT NULL DEFAULT 'pending'");

        DB::table('tenant_registrations')
            ->where('status', 'pending')
            ->update(['status' => 'pending_payment']);

        DB::table('tenant_registrations')
            ->where('status', 'approved')
            ->update(['status' => 'active']);

        DB::statement("ALTER TABLE tenant_registrations MODIFY COLUMN status ENUM('pending_payment', 'paid', 'active', 'rejected') NOT NULL DEFAULT 'pending_payment'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE tenant_registrations MODIFY COLUMN status ENUM('pending', 'approved', 'pending_payment', 'paid', 'active', 'rejected') NOT NULL DEFAULT 'pending_payment'");

        DB::table('tenant_registrations')
            ->where('status', 'pending_payment')
            ->update(['status' => 'pending']);

        DB::table('tenant_registrations')
            ->where('status', 'paid')
            ->update(['status' => 'pending']);

        DB::table('tenant_registrations')
            ->where('status', 'active')
            ->update(['status' => 'approved']);

        DB::statement("ALTER TABLE tenant_registrations MODIFY COLUMN status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending'");

        if (Schema::hasColumn('tenant_registrations', 'address')) {
            Schema::table('tenant_registrations', function (Blueprint $table) {
                $table->dropColumn('address');
            });
        }
    }
};
