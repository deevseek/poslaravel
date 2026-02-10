<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('attendances', 'shift_number')) {
            Schema::table('attendances', function (Blueprint $table): void {
                $table->unsignedTinyInteger('shift_number')->default(1)->after('note');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('attendances', 'shift_number')) {
            Schema::table('attendances', function (Blueprint $table): void {
                $table->dropColumn('shift_number');
            });
        }
    }
};
