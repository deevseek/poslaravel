<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warranties', function (Blueprint $table) {
            $table->unsignedInteger('max_claims')->nullable()->after('status');
            $table->unsignedInteger('claims_used')->default(0)->after('max_claims');
            $table->json('coverage_json')->nullable()->after('claims_used');
        });

        Schema::table('warranty_claims', function (Blueprint $table) {
            $table->foreignId('approved_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->text('rejected_reason')->nullable()->after('approved_at');
            $table->timestamp('closed_at')->nullable()->after('rejected_reason');
        });

        DB::table('warranty_claims')
            ->where('status', 'pending')
            ->update(['status' => 'submitted']);

        $this->updateWarrantyStatusEnum([
            'active',
            'in_service',
            'claimed',
            'expired',
        ], 'active');

        $this->updateClaimStatusEnum([
            'submitted',
            'diagnosis',
            'approved',
            'rejected',
            'in_service',
            'resolved',
            'closed',
        ], 'submitted');
    }

    public function down(): void
    {
        DB::table('warranty_claims')
            ->where('status', 'submitted')
            ->update(['status' => 'pending']);

        $this->updateWarrantyStatusEnum([
            'active',
            'expired',
            'claimed',
        ], 'active');

        $this->updateClaimStatusEnum([
            'pending',
            'approved',
            'rejected',
        ], 'pending');

        Schema::table('warranty_claims', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['approved_at', 'rejected_reason', 'closed_at']);
        });

        Schema::table('warranties', function (Blueprint $table) {
            $table->dropColumn(['max_claims', 'claims_used', 'coverage_json']);
        });
    }

    private function updateWarrantyStatusEnum(array $statuses, string $default): void
    {
        $this->updateEnum('warranties', 'status', $statuses, $default);
    }

    private function updateClaimStatusEnum(array $statuses, string $default): void
    {
        $this->updateEnum('warranty_claims', 'status', $statuses, $default);
    }

    private function updateEnum(string $table, string $column, array $statuses, string $default): void
    {
        $driver = Schema::getConnection()->getDriverName();
        $enumList = "'" . implode("','", $statuses) . "'";

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE {$table} MODIFY {$column} ENUM({$enumList}) DEFAULT '{$default}'");
        } elseif ($driver === 'pgsql') {
            $typeName = "{$table}_{$column}_enum";
            $allowed = "'" . implode("','", $statuses) . "'";

            DB::statement("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = '{$typeName}') THEN CREATE TYPE {$typeName} AS ENUM ({$allowed}); END IF; END $$;");
            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} DROP DEFAULT");
            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} TYPE {$typeName} USING {$column}::text::{$typeName}");
            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} SET DEFAULT '{$default}'");
        }
    }
};
