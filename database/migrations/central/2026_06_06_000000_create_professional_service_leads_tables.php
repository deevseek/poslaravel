<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::connection(config('tenancy.central_connection', config('database.default')))
            ->create('professional_service_leads', function (Blueprint $table): void {
                $table->id();
                $table->string('name')->nullable();
                $table->string('business_name');
                $table->string('business_type', 80);
                $table->string('phone', 50);
                $table->string('email')->nullable();
                $table->string('city')->nullable();
                $table->unsignedInteger('monthly_service_orders')->nullable();
                $table->unsignedInteger('technician_count')->nullable();
                $table->string('main_problem')->nullable();
                $table->boolean('uses_paper_notes')->default(false);
                $table->boolean('has_stock_problem')->default(false);
                $table->boolean('has_finance_report')->default(false);
                $table->string('source')->default('landing_ai_diagnosis');
                $table->string('status', 40)->default('diagnosed');
                $table->foreignId('recommended_plan_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
                $table->unsignedTinyInteger('score')->nullable();
                $table->timestamp('last_contacted_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'created_at']);
                $table->index('phone');
            });

        Schema::connection(config('tenancy.central_connection', config('database.default')))
            ->create('lead_diagnoses', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lead_id')->constrained('professional_service_leads')->cascadeOnDelete();
                $table->json('input_payload');
                $table->unsignedTinyInteger('score');
                $table->string('lead_temperature', 20)->default('warm');
                $table->json('pain_points')->nullable();
                $table->json('recommended_features')->nullable();
                $table->foreignId('recommended_plan_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
                $table->text('ai_summary');
                $table->text('reason')->nullable();
                $table->string('cta_text')->nullable();
                $table->text('whatsapp_followup')->nullable();
                $table->string('provider', 40)->default('rule_based');
                $table->string('model')->nullable();
                $table->string('prompt_version', 40)->default('sales-ai-v1');
                $table->json('output_payload');
                $table->timestamps();
            });
    }

    public function down(): void
    {
        Schema::connection(config('tenancy.central_connection', config('database.default')))
            ->dropIfExists('lead_diagnoses');

        Schema::connection(config('tenancy.central_connection', config('database.default')))
            ->dropIfExists('professional_service_leads');
    }
};
