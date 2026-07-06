<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('tenancy.central_connection', config('database.default')))
            ->create('tenant_user_sessions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('tenant_user_id')->nullable();
                $table->string('user_name')->nullable();
                $table->string('user_email')->nullable();
                $table->string('guard', 30)->default('web');
                $table->char('presence_key', 64)->unique();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->string('status', 24)->default('online');
                $table->timestamp('login_at')->nullable()->index();
                $table->timestamp('last_seen_at')->nullable()->index();
                $table->timestamp('logout_at')->nullable()->index();
                $table->text('last_page')->nullable();
                $table->string('page_visibility', 20)->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'tenant_user_id']);
                $table->index(['tenant_id', 'status', 'last_seen_at']);
            });
    }

    public function down(): void
    {
        Schema::connection(config('tenancy.central_connection', config('database.default')))
            ->dropIfExists('tenant_user_sessions');
    }
};
