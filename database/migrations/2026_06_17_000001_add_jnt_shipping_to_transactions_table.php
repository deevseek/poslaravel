<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->decimal('shipping_cost', 15, 2)->default(0)->after('tax_amount');
            $table->string('shipping_provider')->nullable()->after('shipping_cost');
            $table->string('shipping_status')->nullable()->after('shipping_provider');
            $table->string('shipping_awb_no')->nullable()->after('shipping_status')->index();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropIndex(['shipping_awb_no']);
            $table->dropColumn(['shipping_cost', 'shipping_provider', 'shipping_status', 'shipping_awb_no']);
        });
    }
};
