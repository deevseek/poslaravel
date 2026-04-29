<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $roleId = DB::table('roles')->where('slug', 'produksi')->value('id');

        if (! $roleId) {
            $roleId = DB::table('roles')->insertGetId([
                'name' => 'Produksi',
                'slug' => 'produksi',
                'description' => 'Fokus update status progres percetakan dari modul produksi',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $permissionSlugs = [
            'dashboard.view',
            'printing.access',
            'print.dashboard.view',
            'print.order.view',
            'print.order.edit',
            'print.production.manage',
        ];

        $permissionIds = DB::table('permissions')
            ->whereIn('slug', $permissionSlugs)
            ->pluck('id');

        foreach ($permissionIds as $permissionId) {
            DB::table('permission_role')->updateOrInsert(
                [
                    'permission_id' => $permissionId,
                    'role_id' => $roleId,
                ],
                [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    public function down(): void
    {
        $roleId = DB::table('roles')->where('slug', 'produksi')->value('id');

        if (! $roleId) {
            return;
        }

        DB::table('permission_role')->where('role_id', $roleId)->delete();
        DB::table('role_user')->where('role_id', $roleId)->delete();
        DB::table('roles')->where('id', $roleId)->delete();
    }
};
