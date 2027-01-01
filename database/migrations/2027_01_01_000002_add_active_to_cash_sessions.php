<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_sessions', function (Blueprint $table): void {
            $table->boolean('active')->default(false)->after('closed_at');
        });

        DB::table('cash_sessions')->update(['active' => false]);

        $latestActive = DB::table('cash_sessions')
            ->whereNull('closed_at')
            ->orderByDesc('opened_at')
            ->first();

        if ($latestActive) {
            DB::table('cash_sessions')
                ->where('id', $latestActive->id)
                ->update(['active' => true]);
        }

        Schema::table('cash_sessions', function (Blueprint $table): void {
            $table->unique('active');
        });
    }

    public function down(): void
    {
        Schema::table('cash_sessions', function (Blueprint $table): void {
            $table->dropUnique(['active']);
            $table->dropColumn('active');
        });
    }
};