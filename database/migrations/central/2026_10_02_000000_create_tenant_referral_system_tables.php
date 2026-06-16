<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tenantColumns = [
            'referral_enabled' => fn (Blueprint $table) => $table->boolean('referral_enabled')->default(false)->after('feature_overrides'),
            'referral_code' => fn (Blueprint $table) => $table->string('referral_code')->nullable()->unique()->after('referral_enabled'),
            'commission_percentage' => fn (Blueprint $table) => $table->decimal('commission_percentage', 5, 2)->nullable()->after('referral_code'),
            'referral_status' => fn (Blueprint $table) => $table->string('referral_status')->default('disabled')->after('commission_percentage'),
            'referral_notes' => fn (Blueprint $table) => $table->text('referral_notes')->nullable()->after('referral_status'),
        ];

        foreach ($tenantColumns as $column => $definition) {
            if (! $this->hasColumn('tenants', $column)) {
                Schema::table('tenants', fn (Blueprint $table) => $definition($table));
            }
        }

        if (! $this->hasColumn('tenant_registrations', 'referrer_tenant_id')) {
            Schema::table('tenant_registrations', function (Blueprint $table): void {
                $table->foreignId('referrer_tenant_id')->nullable()->after('voucher_free_months')->constrained('tenants')->nullOnDelete();
            });
        }

        if (! $this->hasColumn('tenant_registrations', 'referral_code')) {
            Schema::table('tenant_registrations', function (Blueprint $table): void {
                $table->string('referral_code')->nullable()->after('referrer_tenant_id');
            });
        }

        if (! Schema::hasTable('tenant_referrals')) {
            Schema::create('tenant_referrals', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('referrer_tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('referred_tenant_id')->unique()->constrained('tenants')->cascadeOnDelete();
                $table->string('referral_code');
                $table->string('status')->default('pending');
                $table->timestamp('started_at')->nullable();
                $table->timestamp('stopped_at')->nullable();
                $table->timestamps();
                $table->index(['referrer_tenant_id', 'status']);
            });
        }

        if (! Schema::hasTable('tenant_referral_commissions')) {
            Schema::create('tenant_referral_commissions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenant_referral_id')->constrained('tenant_referrals')->cascadeOnDelete();
                $table->foreignId('referrer_tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('referred_tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('tenant_subscription_payment_id')->nullable();
                $table->foreignId('tenant_registration_id')->nullable()->constrained('tenant_registrations')->nullOnDelete();
                $table->unsignedTinyInteger('period_month');
                $table->unsignedSmallInteger('period_year');
                $table->decimal('base_amount', 12, 2);
                $table->decimal('commission_percentage', 5, 2);
                $table->decimal('commission_amount', 12, 2);
                $table->string('status')->default('pending');
                $table->timestamp('available_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->unique('tenant_subscription_payment_id', 'tenant_referral_commissions_payment_unique');
                $table->foreign('tenant_subscription_payment_id', 'trc_payment_fk')->references('id')->on('tenant_subscription_payments')->nullOnDelete();
                $table->unique('tenant_registration_id', 'tenant_referral_commissions_registration_unique');
                $table->index(['referrer_tenant_id', 'status']);
            });
        }

        if (! Schema::hasTable('tenant_referral_withdrawals')) {
            Schema::create('tenant_referral_withdrawals', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->decimal('amount', 12, 2);
                $table->string('status')->default('pending');
                $table->string('bank_name');
                $table->string('bank_account_name');
                $table->string('bank_account_number');
                $table->timestamp('requested_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('rejected_at')->nullable();
                $table->text('rejection_note')->nullable();
                $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['tenant_id', 'status']);
            });
        }

        if (! Schema::hasTable('tenant_referral_commission_withdrawal')) {
            Schema::create('tenant_referral_commission_withdrawal', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenant_referral_withdrawal_id');
                $table->foreignId('tenant_referral_commission_id')->unique();
                $table->foreign('tenant_referral_withdrawal_id', 'trcw_withdrawal_fk')->references('id')->on('tenant_referral_withdrawals')->cascadeOnDelete();
                $table->foreign('tenant_referral_commission_id', 'trcw_commission_fk')->references('id')->on('tenant_referral_commissions')->cascadeOnDelete();
                $table->timestamps();
            });
        }
    }

    private function hasColumn(string $table, string $column): bool
    {
        $database = DB::connection()->getDatabaseName();

        return DB::table('information_schema.columns')
            ->where('table_schema', $database)
            ->where('table_name', $table)
            ->where('column_name', $column)
            ->exists();
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_referral_commission_withdrawal');
        Schema::dropIfExists('tenant_referral_withdrawals');
        Schema::dropIfExists('tenant_referral_commissions');
        Schema::dropIfExists('tenant_referrals');
        Schema::table('tenant_registrations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('referrer_tenant_id');
            $table->dropColumn('referral_code');
        });
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn(['referral_enabled', 'referral_code', 'commission_percentage', 'referral_status', 'referral_notes']);
        });
    }
};
