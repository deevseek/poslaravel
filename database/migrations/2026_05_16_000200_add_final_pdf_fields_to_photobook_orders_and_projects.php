<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('photobook_orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('photobook_orders', 'final_pdf_path')) $table->string('final_pdf_path')->nullable()->after('order_status');
            if (! Schema::hasColumn('photobook_orders', 'final_pdf_status')) $table->string('final_pdf_status', 30)->default('pending')->after('final_pdf_path');
            if (! Schema::hasColumn('photobook_orders', 'print_file_ready')) $table->boolean('print_file_ready')->default(false)->after('final_pdf_status');
            if (! Schema::hasColumn('photobook_orders', 'final_pdf_file_name')) $table->string('final_pdf_file_name')->nullable()->after('print_file_ready');
            if (! Schema::hasColumn('photobook_orders', 'final_pdf_file_size')) $table->unsignedBigInteger('final_pdf_file_size')->nullable()->after('final_pdf_file_name');
            if (! Schema::hasColumn('photobook_orders', 'final_pdf_page_count')) $table->unsignedInteger('final_pdf_page_count')->nullable()->after('final_pdf_file_size');
            if (! Schema::hasColumn('photobook_orders', 'final_pdf_uploaded_at')) $table->timestamp('final_pdf_uploaded_at')->nullable()->after('final_pdf_page_count');
        });

        if (Schema::hasTable('photobook_order_projects')) {
            Schema::table('photobook_order_projects', function (Blueprint $table): void {
                if (! Schema::hasColumn('photobook_order_projects', 'project_json')) $table->longText('project_json')->nullable();
                if (! Schema::hasColumn('photobook_order_projects', 'preview_pdf')) $table->string('preview_pdf')->nullable();
                if (! Schema::hasColumn('photobook_order_projects', 'final_pdf')) $table->string('final_pdf')->nullable();
                if (! Schema::hasColumn('photobook_order_projects', 'export_status')) $table->string('export_status', 30)->default('pending');
                if (! Schema::hasColumn('photobook_order_projects', 'export_error')) $table->text('export_error')->nullable();
            });
        }
    }

    public function down(): void
    {
    }
};
