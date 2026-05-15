<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('photobook_orders', function (Blueprint $table): void {
            $table->foreignId('contributor_design_id')->nullable()->after('product_id')->constrained('photobook_contributor_designs')->nullOnDelete();
            $table->foreignId('contributor_id')->nullable()->after('contributor_design_id')->constrained('photobook_contributors')->nullOnDelete();
            $table->decimal('design_price', 14, 2)->nullable()->after('discount');
            $table->decimal('contributor_commission', 14, 2)->nullable()->after('design_price');
        });
    }

    public function down(): void
    {
        Schema::table('photobook_orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('contributor_design_id');
            $table->dropConstrainedForeignId('contributor_id');
            $table->dropColumn(['design_price', 'contributor_commission']);
        });
    }
};
