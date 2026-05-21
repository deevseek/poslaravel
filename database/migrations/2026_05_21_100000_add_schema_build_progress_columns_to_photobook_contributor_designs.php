<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('photobook_contributor_designs', function (Blueprint $table): void {
            if (! Schema::hasColumn('photobook_contributor_designs', 'schema_build_progress')) {
                $table->unsignedTinyInteger('schema_build_progress')->default(0)->after('schema_status');
            }

            if (! Schema::hasColumn('photobook_contributor_designs', 'schema_build_step')) {
                $table->string('schema_build_step')->nullable()->after('schema_build_progress');
            }

            if (! Schema::hasColumn('photobook_contributor_designs', 'schema_build_started_at')) {
                $table->timestamp('schema_build_started_at')->nullable()->after('schema_build_step');
            }

            if (! Schema::hasColumn('photobook_contributor_designs', 'schema_build_finished_at')) {
                $table->timestamp('schema_build_finished_at')->nullable()->after('schema_build_started_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('photobook_contributor_designs', function (Blueprint $table): void {
            foreach ([
                'schema_build_finished_at',
                'schema_build_started_at',
                'schema_build_step',
                'schema_build_progress',
            ] as $column) {
                if (Schema::hasColumn('photobook_contributor_designs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
