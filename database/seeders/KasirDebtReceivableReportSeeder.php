<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class KasirDebtReceivableReportSeeder extends Seeder
{
    public function run(): void
    {
        $permission = Permission::firstOrCreate(
            ['slug' => 'finance.debt_report'],
            ['name' => 'Laporan Hutang Piutang']
        );

        $kasirRole = Role::where('slug', 'kasir')->first();

        if (! $kasirRole) {
            return;
        }

        $kasirRole->permissions()->syncWithoutDetaching([$permission->id]);
    }
}
