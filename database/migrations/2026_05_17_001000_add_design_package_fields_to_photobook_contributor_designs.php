<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('photobook_contributor_designs', function (Blueprint $table) {
            if (! Schema::hasColumn('photobook_contributor_designs', 'design_package_zip')) $table->string('design_package_zip')->nullable();
            if (! Schema::hasColumn('photobook_contributor_designs', 'package_extract_path')) $table->string('package_extract_path')->nullable();
            if (! Schema::hasColumn('photobook_contributor_designs', 'package_idml_file')) $table->string('package_idml_file')->nullable();
            if (! Schema::hasColumn('photobook_contributor_designs', 'package_pdf_file')) $table->string('package_pdf_file')->nullable();
            if (! Schema::hasColumn('photobook_contributor_designs', 'package_indd_file')) $table->string('package_indd_file')->nullable();
            if (! Schema::hasColumn('photobook_contributor_designs', 'package_links_path')) $table->string('package_links_path')->nullable();
            if (! Schema::hasColumn('photobook_contributor_designs', 'package_fonts_path')) $table->string('package_fonts_path')->nullable();
            if (! Schema::hasColumn('photobook_contributor_designs', 'package_status')) $table->string('package_status')->default('none');
            if (! Schema::hasColumn('photobook_contributor_designs', 'package_error')) $table->text('package_error')->nullable();
            if (! Schema::hasColumn('photobook_contributor_designs', 'package_files')) $table->json('package_files')->nullable();
            if (! Schema::hasColumn('photobook_contributor_designs', 'package_extracted_at')) $table->timestamp('package_extracted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('photobook_contributor_designs', function (Blueprint $table) {
            $table->dropColumn(['design_package_zip','package_extract_path','package_idml_file','package_pdf_file','package_indd_file','package_links_path','package_fonts_path','package_status','package_error','package_files','package_extracted_at']);
        });
    }
};
