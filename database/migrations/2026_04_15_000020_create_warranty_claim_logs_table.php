<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warranty_claim_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warranty_claim_id')->constrained()->cascadeOnDelete();
            $table->enum('old_status', [
                'submitted',
                'diagnosis',
                'approved',
                'rejected',
                'in_service',
                'resolved',
                'closed',
            ])->nullable();
            $table->enum('new_status', [
                'submitted',
                'diagnosis',
                'approved',
                'rejected',
                'in_service',
                'resolved',
                'closed',
            ]);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warranty_claim_logs');
    }
};
