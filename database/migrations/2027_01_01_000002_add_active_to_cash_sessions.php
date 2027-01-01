<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Support\CashSessionActiveState;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('cash_sessions', 'active')) {
            Schema::table('cash_sessions', function (Blueprint $table): void {
                $table->boolean('active')->nullable()->after('closed_at');
            });
        }

        CashSessionActiveState::normalize();
        CashSessionActiveState::ensureUniqueIndex();
    }

    public function down(): void
    {
        Schema::table('cash_sessions', function (Blueprint $table): void {
            $table->dropUnique(['active']);
        });

        Schema::table('cash_sessions', function (Blueprint $table): void {
            $table->dropColumn('active');
        });
    }
};
