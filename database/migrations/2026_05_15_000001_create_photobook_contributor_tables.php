<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('photobook_contributors', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('password');
            $table->string('avatar')->nullable();
            $table->text('address')->nullable();
            $table->text('bio')->nullable();
            $table->string('portfolio_url')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_account_number')->nullable();
            $table->string('bank_account_name')->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });

        Schema::create('photobook_contributor_designs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('contributor_id')->constrained('photobook_contributors')->cascadeOnDelete();
            $table->string('title');
            $table->string('category');
            $table->string('theme');
            $table->string('size');
            $table->unsignedInteger('total_pages');
            $table->string('cover_type')->nullable();
            $table->string('paper_type')->nullable();
            $table->text('description')->nullable();
            $table->string('thumbnail');
            $table->string('preview_file')->nullable();
            $table->string('source_file')->nullable();
            $table->decimal('price', 14, 2)->nullable();
            $table->string('commission_type')->nullable();
            $table->decimal('commission_value', 14, 2)->nullable();
            $table->string('status')->default('draft');
            $table->text('rejection_reason')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(false);
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('photobook_contributor_design_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('design_id')->constrained('photobook_contributor_designs')->cascadeOnDelete();
            $table->string('file_name');
            $table->string('file_path');
            $table->string('file_type');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('file_category')->default('other');
            $table->timestamps();
        });

        Schema::create('photobook_contributor_earnings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('contributor_id')->constrained('photobook_contributors')->cascadeOnDelete();
            $table->foreignId('design_id')->constrained('photobook_contributor_designs')->cascadeOnDelete();
            $table->foreignId('photobook_order_id')->nullable()->constrained('photobook_orders')->nullOnDelete();
            $table->string('order_number')->nullable();
            $table->decimal('amount', 14, 2);
            $table->string('status')->default('pending');
            $table->text('note')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photobook_contributor_earnings');
        Schema::dropIfExists('photobook_contributor_design_files');
        Schema::dropIfExists('photobook_contributor_designs');
        Schema::dropIfExists('photobook_contributors');
    }
};
