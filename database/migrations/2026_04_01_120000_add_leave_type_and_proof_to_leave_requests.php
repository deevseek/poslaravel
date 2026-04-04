<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('leave_requests')) {
            return;
        }

        Schema::table('leave_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('leave_requests', 'leave_type')) {
                $table->string('leave_type')->default('other')->after('leave_date');
            }

            if (! Schema::hasColumn('leave_requests', 'doctor_note_path')) {
                $table->string('doctor_note_path')->nullable()->after('reason');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('leave_requests')) {
            return;
        }

        Schema::table('leave_requests', function (Blueprint $table) {
            $columnsToDrop = [];

            if (Schema::hasColumn('leave_requests', 'leave_type')) {
                $columnsToDrop[] = 'leave_type';
            }

            if (Schema::hasColumn('leave_requests', 'doctor_note_path')) {
                $columnsToDrop[] = 'doctor_note_path';
            }

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
