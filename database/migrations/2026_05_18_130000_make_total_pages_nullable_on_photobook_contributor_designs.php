<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('photobook_contributor_designs', function (Blueprint $table): void {
            if (! Schema::hasColumn('photobook_contributor_designs', 'preview_pages_count')) {
                $table->unsignedInteger('preview_pages_count')->nullable()->after('total_pages');
            }

            if (! Schema::hasColumn('photobook_contributor_designs', 'schema_pages_count')) {
                $table->unsignedInteger('schema_pages_count')->nullable()->after('preview_pages_count');
            }

            if (! Schema::hasColumn('photobook_contributor_designs', 'pages_count_source')) {
                $table->string('pages_count_source')->nullable()->after('schema_pages_count');
            }
        });

        DB::statement('ALTER TABLE photobook_contributor_designs MODIFY total_pages INT UNSIGNED NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE photobook_contributor_designs MODIFY total_pages INT UNSIGNED NOT NULL');
    }
};
