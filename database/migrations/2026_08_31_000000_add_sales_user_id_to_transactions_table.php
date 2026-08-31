<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->foreignId('sales_user_id')->nullable()->after('customer_id')->constrained('users')->nullOnDelete();
            $table->index(['sales_user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropIndex(['sales_user_id', 'created_at']);
            $table->dropConstrainedForeignId('sales_user_id');
        });
    }
};
