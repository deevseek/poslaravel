<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('photobook_contributor_designs', 'thumbnail')) {
            DB::statement('ALTER TABLE photobook_contributor_designs MODIFY thumbnail VARCHAR(255) NULL');
        }

        if (Schema::hasColumn('photobook_contributor_designs', 'idml_file')) {
            DB::statement('ALTER TABLE photobook_contributor_designs MODIFY idml_file VARCHAR(255) NULL');
        }

        if (Schema::hasColumn('photobook_contributor_designs', 'design_package_zip')) {
            DB::statement('ALTER TABLE photobook_contributor_designs MODIFY design_package_zip VARCHAR(255) NULL');
        }

        if (Schema::hasColumn('photobook_contributor_designs', 'total_pages')) {
            DB::statement('ALTER TABLE photobook_contributor_designs MODIFY total_pages INT UNSIGNED NULL');
        }
    }

    public function down(): void
    {
        // Intentionally left blank to avoid forcing NOT NULL when production data already contains NULL.
    }
};
