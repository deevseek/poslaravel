<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('services') || ! Schema::hasTable('finances')) {
            return;
        }

        $now = now();
        $backfilledTotal = 0.0;

        DB::table('services')
            ->select(['id', 'deposit', 'received_at', 'created_at'])
            ->where('deposit', '>', 0)
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('finances')
                    ->whereColumn('finances.reference_id', 'services.id')
                    ->where('finances.reference_type', 'service')
                    ->where('finances.type', 'income')
                    ->where('finances.category', 'DP Service');
            })
            ->orderBy('id')
            ->chunkById(100, function ($services) use ($now, &$backfilledTotal): void {
                $rows = [];

                foreach ($services as $service) {
                    $deposit = (float) $service->deposit;

                    if ($deposit <= 0) {
                        continue;
                    }

                    $recordedAt = $service->received_at
                        ?? $service->created_at
                        ?? $now->toDateString();

                    $rows[] = [
                        'cash_session_id' => null,
                        'reference_type' => 'service',
                        'reference_id' => $service->id,
                        'type' => 'income',
                        'category' => 'DP Service',
                        'nominal' => $deposit,
                        'note' => 'Backfill DP Service dari data service lama',
                        'recorded_at' => $recordedAt,
                        'impact_cash' => true,
                        'source' => 'service',
                        'created_by' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    $backfilledTotal += $deposit;
                }

                if ($rows !== []) {
                    DB::table('finances')->insert($rows);
                }
            });

        if ($backfilledTotal > 0 && Schema::hasTable('cash_accounts')) {
            $cashAccount = DB::table('cash_accounts')->where('name', 'Kas Toko')->first();

            if ($cashAccount) {
                DB::table('cash_accounts')
                    ->where('id', $cashAccount->id)
                    ->increment('balance', $backfilledTotal, ['updated_at' => $now]);
            } else {
                DB::table('cash_accounts')->insert([
                    'name' => 'Kas Toko',
                    'balance' => $backfilledTotal,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('finances')) {
            return;
        }

        $backfilledTotal = (float) DB::table('finances')
            ->where('reference_type', 'service')
            ->where('type', 'income')
            ->where('category', 'DP Service')
            ->where('note', 'Backfill DP Service dari data service lama')
            ->sum('nominal');

        DB::table('finances')
            ->where('reference_type', 'service')
            ->where('type', 'income')
            ->where('category', 'DP Service')
            ->where('note', 'Backfill DP Service dari data service lama')
            ->delete();

        if ($backfilledTotal > 0 && Schema::hasTable('cash_accounts')) {
            DB::table('cash_accounts')
                ->where('name', 'Kas Toko')
                ->decrement('balance', $backfilledTotal, ['updated_at' => now()]);
        }
    }
};
