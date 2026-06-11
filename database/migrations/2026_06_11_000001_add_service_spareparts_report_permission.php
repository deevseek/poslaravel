<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissions')->updateOrInsert(
            ['slug' => 'service.spareparts_report'],
            [
                'name' => 'Lihat Laporan Sparepart Service',
                'slug' => 'service.spareparts_report',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $permissionId = DB::table('permissions')->where('slug', 'service.spareparts_report')->value('id');
        $roleId = DB::table('roles')->where('slug', 'pengelola-laporan-sparepart')->value('id');

        if (! $permissionId || ! $roleId) {
            return;
        }

        DB::table('permission_role')->updateOrInsert(
            [
                'permission_id' => $permissionId,
                'role_id' => $roleId,
            ],
            [
                'permission_id' => $permissionId,
                'role_id' => $roleId,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('slug', 'service.spareparts_report')->value('id');

        if (! $permissionId) {
            return;
        }

        DB::table('permission_role')->where('permission_id', $permissionId)->delete();
        DB::table('permissions')->where('id', $permissionId)->delete();
    }
};
