<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('finances')
            ->where('type', 'Persediaan')
            ->orWhere('type', 'inventory')
            ->orWhere('category', 'like', '%Persediaan%')
            ->delete();
    }

    public function down(): void
    {
        // Data cleanup migration is irreversible.
    }
};
