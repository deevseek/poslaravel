<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('photobook_contributor_designs', function (Blueprint $table): void {
            if (!Schema::hasColumn('photobook_contributor_designs', 'page_size')) {
                $table->string('page_size')->nullable()->after('total_pages');
            }

            if (!Schema::hasColumn('photobook_contributor_designs', 'idml_file')) {
                $table->string('idml_file')->nullable()->after('thumbnail');
            }

            if (!Schema::hasColumn('photobook_contributor_designs', 'design_schema')) {
                $table->json('design_schema')->nullable()->after('idml_file');
            }

            if (!Schema::hasColumn('photobook_contributor_designs', 'is_active')) {
                $table->boolean('is_active')->default(false)->after('status');
            }
        });
    }

    public function down(): void
    {
        // noop
    }
};
