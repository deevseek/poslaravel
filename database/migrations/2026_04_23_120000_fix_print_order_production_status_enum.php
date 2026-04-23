<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('print_orders') || ! Schema::hasColumn('print_orders', 'production_status')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE `print_orders`
                MODIFY `production_status` ENUM(
                    'draft','menunggu_file','menunggu_acc','diproses','finishing','selesai','dibatalkan',
                    'design','production','printing','completed','cancelled',
                    'menunggu','dikerjakan'
                ) NOT NULL DEFAULT 'draft'
            ");
        }

        DB::table('print_orders')->whereIn('production_status', ['draft', 'menunggu_file', 'menunggu_acc', 'design'])->update([
            'production_status' => 'menunggu',
        ]);

        DB::table('print_orders')->whereIn('production_status', ['diproses', 'finishing', 'production', 'printing'])->update([
            'production_status' => 'dikerjakan',
        ]);

        DB::table('print_orders')->whereIn('production_status', ['dibatalkan', 'cancelled'])->update([
            'production_status' => 'selesai',
        ]);

        DB::table('print_orders')->where('production_status', 'completed')->update([
            'production_status' => 'selesai',
        ]);

        DB::table('print_orders')
            ->whereNotIn('production_status', ['menunggu', 'dikerjakan', 'selesai'])
            ->update(['production_status' => 'menunggu']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `print_orders` MODIFY `production_status` ENUM('menunggu','dikerjakan','selesai') NOT NULL DEFAULT 'menunggu'");
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('print_orders') || ! Schema::hasColumn('print_orders', 'production_status')) {
            return;
        }

        DB::table('print_orders')->where('production_status', 'menunggu')->update([
            'production_status' => 'draft',
        ]);

        DB::table('print_orders')->where('production_status', 'dikerjakan')->update([
            'production_status' => 'diproses',
        ]);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `print_orders` MODIFY `production_status` ENUM('draft','menunggu_file','menunggu_acc','diproses','finishing','selesai','dibatalkan') NOT NULL DEFAULT 'draft'");
        }
    }
};
