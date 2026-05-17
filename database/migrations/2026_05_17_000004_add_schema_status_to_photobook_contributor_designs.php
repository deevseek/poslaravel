<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('photobook_contributor_designs', function (Blueprint $table): void {
            if (! Schema::hasColumn('photobook_contributor_designs', 'schema_status')) {
                $table->string('schema_status')->default('pending')->after('design_schema_source');
            }

            if (! Schema::hasColumn('photobook_contributor_designs', 'schema_error')) {
                $table->text('schema_error')->nullable()->after('schema_status');
            }

            if (! Schema::hasColumn('photobook_contributor_designs', 'schema_generated_at')) {
                $table->timestamp('schema_generated_at')->nullable()->after('schema_error');
            }
        });
    }

    public function down(): void
    {
        Schema::table('photobook_contributor_designs', function (Blueprint $table): void {
            if (Schema::hasColumn('photobook_contributor_designs', 'schema_generated_at')) {
                $table->dropColumn('schema_generated_at');
            }

            if (Schema::hasColumn('photobook_contributor_designs', 'schema_error')) {
                $table->dropColumn('schema_error');
            }

            if (Schema::hasColumn('photobook_contributor_designs', 'schema_status')) {
                $table->dropColumn('schema_status');
            }
        });
    }
};
