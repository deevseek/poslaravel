<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('photobook_contributors', function (Blueprint $table): void {
            if (! Schema::hasColumn('photobook_contributors', 'role')) {
                $table->string('role')->default('contributor')->after('password');
            }

            if (! Schema::hasColumn('photobook_contributors', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('status');
            }

            if (! Schema::hasColumn('photobook_contributors', 'updated_by')) {
                $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('photobook_contributors', function (Blueprint $table): void {
            foreach (['updated_by', 'created_by', 'role'] as $column) {
                if (Schema::hasColumn('photobook_contributors', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
