<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function getConnection(): ?string
    {
        return config('tenancy.central_connection', 'mysql');
    }

    public function up(): void
    {
        Schema::connection(config('tenancy.central_connection', config('database.default')))
            ->create('landing_page_visits', function (Blueprint $table): void {
            $table->id();
            $table->uuid('visitor_uuid')->index();
            $table->string('session_hash', 64)->nullable()->index();
            $table->string('ip_hash', 64)->nullable()->index();
            $table->string('path')->default('/');
            $table->text('query_string')->nullable();
            $table->text('referrer')->nullable();
            $table->string('utm_source')->nullable()->index();
            $table->string('utm_medium')->nullable()->index();
            $table->string('utm_campaign')->nullable()->index();
            $table->string('device_type', 30)->nullable()->index();
            $table->string('browser', 60)->nullable();
            $table->text('user_agent')->nullable();
            $table->foreignId('subscription_plan_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
            $table->foreignId('tenant_registration_id')->nullable()->constrained('tenant_registrations')->nullOnDelete();
            $table->string('conversion_type')->nullable()->index();
            $table->timestamp('converted_at')->nullable()->index();
            $table->timestamps();

            $table->index(['created_at', 'conversion_type']);
            $table->index(['utm_source', 'created_at']);
        });

        Schema::connection(config('tenancy.central_connection', config('database.default')))
            ->create('landing_page_seo_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('meta_title');
            $table->text('meta_description');
            $table->json('keywords')->nullable();
            $table->string('canonical_url')->nullable();
            $table->string('og_image')->nullable();
            $table->string('hero_badge')->nullable();
            $table->string('hero_cta')->nullable();
            $table->json('structured_data')->nullable();
            $table->json('optimization_notes')->nullable();
            $table->timestamp('last_optimized_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection(config('tenancy.central_connection', config('database.default')))
            ->dropIfExists('landing_page_seo_settings');
        Schema::connection(config('tenancy.central_connection', config('database.default')))
            ->dropIfExists('landing_page_visits');
    }
};
