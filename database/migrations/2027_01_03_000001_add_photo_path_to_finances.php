<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('finances')) {
            return;
        }

        if (Schema::hasColumn('finances', 'photo_path')) {
            return;
        }

        Schema::table('finances', function (Blueprint $table): void {
            $table->string('photo_path')->nullable()->after('note');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('finances')) {
            return;
        }

        if (! Schema::hasColumn('finances', 'photo_path')) {
            return;
        }

        Schema::table('finances', function (Blueprint $table): void {
            $table->dropColumn('photo_path');
        });
    }
};
