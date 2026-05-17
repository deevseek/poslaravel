<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('midtrans_webhook_logs')) {
            return;
        }

        Schema::create('midtrans_webhook_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('order_id')->nullable();
            $table->string('provider')->default('midtrans');
            $table->string('module')->nullable();
            $table->string('transaction_status')->nullable();
            $table->json('payload')->nullable();
            $table->boolean('signature_valid')->nullable();
            $table->string('status')->default('received');
            $table->text('message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['provider', 'module']);
            $table->index(['order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('midtrans_webhook_logs');
    }
};
