<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('tenancy.central_connection', config('database.default')))
            ->create('tenant_screenshot_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('tenant_user_id')->nullable();
                $table->string('user_name')->nullable();
                $table->string('user_email')->nullable();
                $table->string('outlet_name')->nullable();
                $table->string('route_name')->nullable();
                $table->string('page_url', 2048)->nullable();
                $table->string('detection_type')->default('print_screen_key');
                $table->json('metadata')->nullable();
                $table->ipAddress('ip_address')->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamp('occurred_at')->index();
                $table->timestamps();

                $table->index(['tenant_id', 'occurred_at']);
                $table->index(['tenant_user_id', 'occurred_at']);
            });
    }

    public function down(): void
    {
        Schema::connection(config('tenancy.central_connection', config('database.default')))
            ->dropIfExists('tenant_screenshot_logs');
    }
};
