<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('photobook_contributor_designs', function (Blueprint $table): void {
            if (! Schema::hasColumn('photobook_contributor_designs', 'design_schema_source')) {
                $table->string('design_schema_source')->nullable()->after('design_schema_version');
            }
        });
    }

    public function down(): void
    {
        Schema::table('photobook_contributor_designs', function (Blueprint $table): void {
            if (Schema::hasColumn('photobook_contributor_designs', 'design_schema_source')) {
                $table->dropColumn('design_schema_source');
            }
        });
    }
};
