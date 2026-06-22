<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            if (! Schema::hasColumn('tenants', 'official_partner_name')) {
                $table->string('official_partner_name')->nullable()->after('status');
            }

            if (! Schema::hasColumn('tenants', 'official_partner_logo_path')) {
                $table->string('official_partner_logo_path')->nullable()->after('official_partner_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            if (Schema::hasColumn('tenants', 'official_partner_logo_path')) {
                $table->dropColumn('official_partner_logo_path');
            }

            if (Schema::hasColumn('tenants', 'official_partner_name')) {
                $table->dropColumn('official_partner_name');
            }
        });
    }
};
