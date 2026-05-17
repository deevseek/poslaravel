<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('photobook_contributor_designs', function (Blueprint $table) {
            if (! Schema::hasColumn('photobook_contributor_designs', 'page_previews')) $table->json('page_previews')->nullable();
            if (! Schema::hasColumn('photobook_contributor_designs', 'preview_status')) $table->string('preview_status')->default('none');
            if (! Schema::hasColumn('photobook_contributor_designs', 'preview_error')) $table->text('preview_error')->nullable();
            if (! Schema::hasColumn('photobook_contributor_designs', 'preview_generated_at')) $table->timestamp('preview_generated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('photobook_contributor_designs', function (Blueprint $table) {
            $table->dropColumn(['page_previews', 'preview_status', 'preview_error', 'preview_generated_at']);
        });
    }
};
