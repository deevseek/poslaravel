<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('photobook_products', function (Blueprint $table): void {
            if (!Schema::hasColumn('photobook_products', 'slug')) $table->string('slug')->nullable()->after('name');
            if (!Schema::hasColumn('photobook_products', 'sort_order')) $table->unsignedInteger('sort_order')->default(0)->after('is_active');
            if (!Schema::hasColumn('photobook_products', 'production_estimate_days')) $table->unsignedInteger('production_estimate_days')->nullable()->after('paper_type');
        });
    }

    public function down(): void
    {
        Schema::table('photobook_products', function (Blueprint $table): void {
            if (Schema::hasColumn('photobook_products', 'slug')) $table->dropColumn('slug');
            if (Schema::hasColumn('photobook_products', 'sort_order')) $table->dropColumn('sort_order');
        });
    }
};
