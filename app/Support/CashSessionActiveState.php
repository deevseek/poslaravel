<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CashSessionActiveState
{
    public static function normalize(): void
    {
        DB::transaction(function (): void {
            DB::table('cash_sessions')->whereNotNull('closed_at')->update(['active' => null]);

            $openSessions = DB::table('cash_sessions')
                ->whereNull('closed_at')
                ->orderByDesc('opened_at')
                ->orderByDesc('id')
                ->get();

            foreach ($openSessions as $index => $session) {
                DB::table('cash_sessions')
                    ->where('id', $session->id)
                    ->update(['active' => $index === 0 ? 1 : null]);
            }
        });
    }

    public static function ensureUniqueIndex(): void
    {
        $indexes = DB::select('SHOW INDEX FROM cash_sessions');
        $hasUniqueActive = collect($indexes)
            ->groupBy('Key_name')
            ->contains(function ($items): bool {
                $items = collect($items);

                if ((int) ($items->first()->Non_unique ?? 1) !== 0) return false;

                return $items->contains(
                    fn (object $item): bool => ($item->Column_name ?? null) === 'active',
                );
            });

        if (! $hasUniqueActive) {
            Schema::table('cash_sessions', function (Blueprint $table): void {
                $table->unique('active');
            });
        }
    }
}
