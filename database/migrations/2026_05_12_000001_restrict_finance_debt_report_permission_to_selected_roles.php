<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissionId = DB::table('permissions')->where('slug', 'finance.debt_report')->value('id');

        if (! $permissionId) {
            return;
        }

        $allowedRoleIds = DB::table('roles')
            ->whereIn('slug', ['admin', 'owner', 'customer-support', 'kasir', 'keuangan'])
            ->pluck('id')
            ->filter()
            ->values();

        DB::table('permission_role')
            ->where('permission_id', $permissionId)
            ->when($allowedRoleIds->isNotEmpty(), function ($query) use ($allowedRoleIds) {
                $query->whereNotIn('role_id', $allowedRoleIds);
            })
            ->delete();

        foreach ($allowedRoleIds as $roleId) {
            DB::table('permission_role')->updateOrInsert(
                [
                    'permission_id' => $permissionId,
                    'role_id' => $roleId,
                ],
                [
                    'permission_id' => $permissionId,
                    'role_id' => $roleId,
                ]
            );
        }
    }

    public function down(): void
    {
        // Intentionally left empty because previous permission mappings are unknown.
    }
};
