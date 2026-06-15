<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection(config('tenancy.central_connection', 'mysql'))->create('tenant_reverse_engineering_analyses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->unsignedTinyInteger('risk_score')->default(0);
            $table->string('risk_level', 20)->default('low');
            $table->string('status', 30)->default('monitoring');
            $table->json('signals')->nullable();
            $table->text('ai_summary')->nullable();
            $table->json('recommendations')->nullable();
            $table->timestamp('analyzed_from')->nullable();
            $table->timestamp('analyzed_until')->nullable();
            $table->timestamps();

            $table->index(['risk_level', 'risk_score']);
            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::connection(config('tenancy.central_connection', 'mysql'))->dropIfExists('tenant_reverse_engineering_analyses');
    }
};
