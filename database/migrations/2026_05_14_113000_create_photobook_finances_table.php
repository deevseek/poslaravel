<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('photobook_finances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('photobook_order_id')->nullable()->constrained('photobook_orders')->nullOnDelete();
            $table->date('transaction_date');
            $table->string('type');
            $table->string('category')->nullable();
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('reference_number')->nullable();
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['type', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photobook_finances');
    }
};
