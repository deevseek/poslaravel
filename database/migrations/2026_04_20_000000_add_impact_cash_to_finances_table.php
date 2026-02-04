<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finances', function (Blueprint $table) {
            $table->boolean('impact_cash')->default(true)->after('recorded_at');
        });

        DB::table('finances')
            ->where('category', 'HPP')
            ->update(['impact_cash' => false]);
    }

    public function down(): void
    {
        Schema::table('finances', function (Blueprint $table) {
            $table->dropColumn('impact_cash');
        });
    }
};
