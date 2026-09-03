<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('finances') || Schema::hasColumn('finances', 'debt_direction')) {
            return;
        }

        Schema::table('finances', function (Blueprint $table) {
            $table->string('debt_direction')->nullable()->after('source');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('finances') || ! Schema::hasColumn('finances', 'debt_direction')) {
            return;
        }

        Schema::table('finances', function (Blueprint $table) {
            $table->dropColumn('debt_direction');
        });
    }
};
