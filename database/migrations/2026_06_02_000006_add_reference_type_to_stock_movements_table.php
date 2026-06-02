<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table): void {
            if (! Schema::hasColumn('stock_movements', 'reference_type')) {
                $table->string('reference_type')->nullable()->after('reference');
            }
            if (! Schema::hasColumn('stock_movements', 'reference_id')) {
                $table->unsignedBigInteger('reference_id')->nullable()->after('reference_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table): void {
            $columns = [];
            if (Schema::hasColumn('stock_movements', 'reference_id')) {
                $columns[] = 'reference_id';
            }
            if (Schema::hasColumn('stock_movements', 'reference_type')) {
                $columns[] = 'reference_type';
            }
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
