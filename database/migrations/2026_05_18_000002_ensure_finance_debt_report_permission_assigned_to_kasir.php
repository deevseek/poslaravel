<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissions')->updateOrInsert(
            ['slug' => 'finance.debt_report'],
            ['name' => 'Laporan Hutang Piutang']
        );

        $permissionId = DB::table('permissions')
            ->where('slug', 'finance.debt_report')
            ->value('id');

        $kasirRoleId = DB::table('roles')
            ->where('slug', 'kasir')
            ->value('id');

        if (! $permissionId || ! $kasirRoleId) {
            return;
        }

        DB::table('permission_role')->updateOrInsert(
            [
                'permission_id' => $permissionId,
                'role_id' => $kasirRoleId,
            ],
            [
                'permission_id' => $permissionId,
                'role_id' => $kasirRoleId,
            ]
        );
    }

    public function down(): void
    {
        $permissionId = DB::table('permissions')
            ->where('slug', 'finance.debt_report')
            ->value('id');

        $kasirRoleId = DB::table('roles')
            ->where('slug', 'kasir')
            ->value('id');

        if (! $permissionId || ! $kasirRoleId) {
            return;
        }

        DB::table('permission_role')
            ->where('permission_id', $permissionId)
            ->where('role_id', $kasirRoleId)
            ->delete();
    }
};
