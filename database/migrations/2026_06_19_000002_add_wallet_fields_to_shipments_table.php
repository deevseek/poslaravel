<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (! Schema::hasColumn('shipments', 'wallet_status')) {
                $table->string('wallet_status')->default('unpaid')->after('internal_status');
            }
            if (! Schema::hasColumn('shipments', 'wallet_reserve_transaction_id')) {
                $table->unsignedBigInteger('wallet_reserve_transaction_id')->nullable()->after('wallet_status');
            }
            if (! Schema::hasColumn('shipments', 'wallet_capture_transaction_id')) {
                $table->unsignedBigInteger('wallet_capture_transaction_id')->nullable()->after('wallet_reserve_transaction_id');
            }
            if (! Schema::hasColumn('shipments', 'wallet_release_transaction_id')) {
                $table->unsignedBigInteger('wallet_release_transaction_id')->nullable()->after('wallet_capture_transaction_id');
            }
            if (! Schema::hasColumn('shipments', 'wallet_reserved_at')) {
                $table->timestamp('wallet_reserved_at')->nullable()->after('wallet_release_transaction_id');
            }
            if (! Schema::hasColumn('shipments', 'wallet_captured_at')) {
                $table->timestamp('wallet_captured_at')->nullable()->after('wallet_reserved_at');
            }
            if (! Schema::hasColumn('shipments', 'wallet_released_at')) {
                $table->timestamp('wallet_released_at')->nullable()->after('wallet_captured_at');
            }
        });
    }
    public function down(): void
    {
        $columns = array_values(array_filter(
            [
                'wallet_status',
                'wallet_reserve_transaction_id',
                'wallet_capture_transaction_id',
                'wallet_release_transaction_id',
                'wallet_reserved_at',
                'wallet_captured_at',
                'wallet_released_at',
            ],
            fn (string $column): bool => Schema::hasColumn('shipments', $column)
        ));

        if ($columns !== []) {
            Schema::table('shipments', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
