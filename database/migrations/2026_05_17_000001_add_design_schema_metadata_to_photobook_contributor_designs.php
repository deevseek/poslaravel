<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('photobook_contributor_designs', function (Blueprint $table): void {
            if (! Schema::hasColumn('photobook_contributor_designs', 'design_schema')) {
                $table->json('design_schema')->nullable()->after('idml_file');
            }

            if (! Schema::hasColumn('photobook_contributor_designs', 'design_schema_generated_at')) {
                $table->timestamp('design_schema_generated_at')->nullable()->after('design_schema');
            }

            if (! Schema::hasColumn('photobook_contributor_designs', 'design_schema_version')) {
                $table->string('design_schema_version')->nullable()->default('1.0')->after('design_schema_generated_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('photobook_contributor_designs', function (Blueprint $table): void {
            if (Schema::hasColumn('photobook_contributor_designs', 'design_schema_version')) {
                $table->dropColumn('design_schema_version');
            }
            if (Schema::hasColumn('photobook_contributor_designs', 'design_schema_generated_at')) {
                $table->dropColumn('design_schema_generated_at');
            }
        });
    }
};
