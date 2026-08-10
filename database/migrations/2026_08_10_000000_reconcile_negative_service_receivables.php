<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('finances')) {
            return;
        }

        $negativeBalances = DB::table('finances')
            ->select('reference_id', DB::raw('SUM(nominal) as balance'))
            ->where('reference_type', 'service')
            ->where('category', 'Hutang')
            ->where('debt_direction', 'in')
            ->whereNotNull('reference_id')
            ->groupBy('reference_id')
            ->havingRaw('SUM(nominal) < 0')
            ->get();

        foreach ($negativeBalances as $negativeBalance) {
            $settlement = DB::table('finances')
                ->where('reference_type', 'service')
                ->where('reference_id', $negativeBalance->reference_id)
                ->where('category', 'Hutang')
                ->where('debt_direction', 'in')
                ->where('nominal', '<', 0)
                ->orderByDesc('id')
                ->first();

            if (! $settlement) {
                continue;
            }

            DB::table('finances')
                ->where('id', $settlement->id)
                ->update([
                    'nominal' => round((float) $settlement->nominal - (float) $negativeBalance->balance, 2),
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Rekonsiliasi data finansial tidak boleh dibalik secara otomatis.
    }
};
