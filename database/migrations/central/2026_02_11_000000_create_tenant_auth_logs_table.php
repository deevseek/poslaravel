<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('tenancy.central_connection', config('database.default')))
            ->create('tenant_auth_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('tenant_user_id')->nullable();
                $table->string('user_name')->nullable();
                $table->string('user_email')->nullable();
                $table->string('event', 20);
                $table->string('guard', 30)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamp('occurred_at')->index();
                $table->timestamps();

                $table->index(['tenant_id', 'occurred_at']);
            });
    }

    public function down(): void
    {
        Schema::connection(config('tenancy.central_connection', config('database.default')))
            ->dropIfExists('tenant_auth_logs');
    }
};
