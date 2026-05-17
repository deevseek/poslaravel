<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('photobook_orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('photobook_orders', 'midtrans_snap_token')) $table->text('midtrans_snap_token')->nullable()->after('midtrans_transaction_id');
            if (! Schema::hasColumn('photobook_orders', 'midtrans_redirect_url')) $table->text('midtrans_redirect_url')->nullable()->after('midtrans_snap_token');
            if (! Schema::hasColumn('photobook_orders', 'midtrans_payment_type')) $table->string('midtrans_payment_type')->nullable()->after('midtrans_redirect_url');
            if (! Schema::hasColumn('photobook_orders', 'payment_payload')) $table->json('payment_payload')->nullable()->after('midtrans_payment_type');
        });
    }

    public function down(): void
    {
        Schema::table('photobook_orders', function (Blueprint $table): void {
            $drop = [];
            foreach (['midtrans_snap_token', 'midtrans_redirect_url', 'midtrans_payment_type', 'payment_payload'] as $column) {
                if (Schema::hasColumn('photobook_orders', $column)) $drop[] = $column;
            }
            if ($drop !== []) $table->dropColumn($drop);
        });
    }
};

