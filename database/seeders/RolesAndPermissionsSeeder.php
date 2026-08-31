<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = collect([
            ['name' => 'Lihat Dashboard', 'slug' => 'dashboard.view'],
            ['name' => 'Akses POS', 'slug' => 'pos.access'],
            ['name' => 'Buat Transaksi POS', 'slug' => 'pos.create'],
            ['name' => 'Cetak Struk POS', 'slug' => 'pos.print'],
            ['name' => 'Hapus Transaksi POS', 'slug' => 'pos.delete'],
            ['name' => 'Lihat Laporan Penjualan Sales', 'slug' => 'sales_report.view'],
            ['name' => 'Akses Service', 'slug' => 'service.access'],
            ['name' => 'Buat Service', 'slug' => 'service.create'],
            ['name' => 'Perbarui Status Service', 'slug' => 'service.update_status'],
            ['name' => 'Tambah Sparepart Service', 'slug' => 'service.add_sparepart'],
            ['name' => 'Hapus Service', 'slug' => 'service.delete'],
            ['name' => 'Lihat Laporan Sparepart Service', 'slug' => 'service.spareparts_report'],
            ['name' => 'Lihat Inventory', 'slug' => 'inventory.view'],
            ['name' => 'Tambah Inventory', 'slug' => 'inventory.create'],
            ['name' => 'Perbarui Inventory', 'slug' => 'inventory.update'],
            ['name' => 'Hapus Inventory', 'slug' => 'inventory.delete'],
            ['name' => 'Penyesuaian Stok', 'slug' => 'inventory.adjust_stock'],
            ['name' => 'Lihat Pembelian', 'slug' => 'purchase.view'],
            ['name' => 'Buat Pembelian', 'slug' => 'purchase.create'],
            ['name' => 'Setujui Pembelian', 'slug' => 'purchase.approve'],
            ['name' => 'Hapus Pembelian', 'slug' => 'purchase.delete'],
            ['name' => 'Cetak Penerima Pembelian', 'slug' => 'purchase.print'],
            ['name' => 'Kelola Customer', 'slug' => 'customer.manage'],
            ['name' => 'Kelola Supplier', 'slug' => 'supplier.manage'],
            ['name' => 'Lihat Garansi', 'slug' => 'warranty.view'],
            ['name' => 'Klaim Garansi', 'slug' => 'warranty.claim'],
            ['name' => 'Setujui Garansi', 'slug' => 'warranty.approve'],
            ['name' => 'Lihat Keuangan', 'slug' => 'finance.view'],
            ['name' => 'Catat Pemasukan', 'slug' => 'finance.create_income'],
            ['name' => 'Catat Pengeluaran', 'slug' => 'finance.create_expense'],
            ['name' => 'Tutup Kas', 'slug' => 'finance.close_cash'],
            ['name' => 'Laporan Keuangan', 'slug' => 'finance.report'],
            ['name' => 'Laporan Hutang Piutang', 'slug' => 'finance.debt_report'],
            ['name' => 'Kelola HRD', 'slug' => 'hrd.manage'],
            ['name' => 'Kelola Absensi', 'slug' => 'attendance.manage'],
            ['name' => 'Ajukan Ijin', 'slug' => 'leave.request'],
            ['name' => 'Setujui/Tolak Ijin', 'slug' => 'leave.approve'],
            ['name' => 'Kelola Payroll', 'slug' => 'payroll.manage'],
            ['name' => 'Lihat Kasbon', 'slug' => 'kasbon.view'],
            ['name' => 'Buat Kasbon', 'slug' => 'kasbon.create'],
            ['name' => 'Setujui/Tolak Kasbon', 'slug' => 'kasbon.approve'],
            ['name' => 'Cairkan Kasbon', 'slug' => 'kasbon.disburse'],
            ['name' => 'Catat Pembayaran Kasbon', 'slug' => 'kasbon.pay'],
            ['name' => 'Hapus/Batalkan Kasbon', 'slug' => 'kasbon.delete'],
            ['name' => 'Laporan Kasbon', 'slug' => 'kasbon.report'],
            ['name' => 'Lihat Bon Sparepart Karyawan', 'slug' => 'employee_part_loan.view'],
            ['name' => 'Buat Bon Sparepart Karyawan', 'slug' => 'employee_part_loan.create'],
            ['name' => 'Setujui/Tolak Bon Sparepart Karyawan', 'slug' => 'employee_part_loan.approve'],
            ['name' => 'Proses Barang Keluar Bon Sparepart', 'slug' => 'employee_part_loan.issue'],
            ['name' => 'Catat Pembayaran Bon Sparepart', 'slug' => 'employee_part_loan.pay'],
            ['name' => 'Catat Pengembalian Barang Bon Sparepart', 'slug' => 'employee_part_loan.return'],
            ['name' => 'Hapus/Batalkan Bon Sparepart', 'slug' => 'employee_part_loan.delete'],
            ['name' => 'Laporan Bon Sparepart', 'slug' => 'employee_part_loan.report'],
            ['name' => 'Lihat Laporan', 'slug' => 'report.view'],
            ['name' => 'Ekspor Laporan', 'slug' => 'report.export'],
            ['name' => 'Lihat Pengaturan', 'slug' => 'settings.view'],
            ['name' => 'Ubah Pengaturan', 'slug' => 'settings.update'],
            ['name' => 'Akses Modul Percetakan', 'slug' => 'printing.access'],
            ['name' => 'Dashboard Percetakan', 'slug' => 'print.dashboard.view'],
            ['name' => 'Lihat Pesanan Percetakan', 'slug' => 'print.order.view'],
            ['name' => 'Buat Pesanan Percetakan', 'slug' => 'print.order.create'],
            ['name' => 'Edit Pesanan Percetakan', 'slug' => 'print.order.edit'],
            ['name' => 'Hapus Pesanan Percetakan', 'slug' => 'print.order.delete'],
            ['name' => 'Kelola Pembayaran Percetakan', 'slug' => 'print.payment.manage'],
            ['name' => 'Kelola Produksi Percetakan', 'slug' => 'print.production.manage'],
            ['name' => 'Lihat Laporan Percetakan', 'slug' => 'print.report.view'],
            ['name' => 'Kelola Master Percetakan', 'slug' => 'print.master.manage'],
            ['name' => 'Lihat Keuangan Percetakan', 'slug' => 'print.finance.view'],
            ['name' => 'Kelola Keuangan Percetakan', 'slug' => 'print.finance.manage'],
            ['name' => 'Kelola User', 'slug' => 'user.manage'],
            ['name' => 'Kelola Role', 'slug' => 'role.manage'],
            ['name' => 'Kelola Permission', 'slug' => 'permission.manage'],
            ['name' => 'Kelola Tenant', 'slug' => 'tenant.manage'],
            ['name' => 'Lihat Referral Tenant', 'slug' => 'tenant.referral.view'],
            ['name' => 'Kelola Referral Tenant', 'slug' => 'tenant.referral.manage'],
            ['name' => 'Lihat Withdraw Referral', 'slug' => 'tenant.referral.withdraw.view'],
            ['name' => 'Kelola Withdraw Referral', 'slug' => 'tenant.referral.withdraw.manage'],
            ['name' => 'Ajukan Withdraw Referral', 'slug' => 'tenant.referral.withdraw.request'],
            ['name' => 'Lihat Pengiriman', 'slug' => 'shipping.view'],
            ['name' => 'Kelola Pengiriman', 'slug' => 'shipping.manage'],
            ['name' => 'Cetak Label Pengiriman', 'slug' => 'shipping.print'],
            ['name' => 'Batalkan Pengiriman', 'slug' => 'shipping.cancel'],
        ])->mapWithKeys(fn ($permission) => [
            $permission['slug'] => Permission::firstOrCreate(
                ['slug' => $permission['slug']],
                ['name' => $permission['name']]
            ),
        ]);

        $allPermissions = $permissions->pluck('id');

        $kasirPermissions = $permissions->only([
            'dashboard.view',
            'pos.access',
            'pos.create',
            'pos.print',
            'pos.delete',
            'sales_report.view',
            'customer.manage',
            'inventory.view',
            'inventory.create',
            'inventory.update',
            'inventory.delete',
            'inventory.adjust_stock',
            'purchase.view',
            'purchase.create',
            'purchase.delete',
            'purchase.print',
            'finance.view',
            'finance.create_income',
            'finance.create_expense',
            'finance.close_cash',
            'finance.report',
            'finance.debt_report',
            'report.view',
            'settings.view',
            'warranty.view',
            'employee_part_loan.view',
            'printing.access',
            'print.dashboard.view',
            'print.order.view',
            'print.order.create',
            'print.order.edit',
            'print.order.delete',
            'print.payment.manage',
            'print.report.view',
            'print.master.manage',
            'print.finance.view',
            'shipping.view',
            'shipping.manage',
            'shipping.print',
        ])->pluck('id');

        $roles = [
            'owner' => [
                'name' => 'Owner',
                'description' => 'Pemilik usaha dengan akses penuh',
                'permissions' => $allPermissions,
            ],
            'admin' => [
                'name' => 'Admin',
                'description' => 'Pengelola sistem dengan akses penuh',
                'permissions' => $allPermissions,
            ],
            'gudang' => [
                'name' => 'Gudang',
                'description' => 'Petugas gudang untuk kontrol stok dan opname',
                'permissions' => $permissions->only([
                    'dashboard.view',
                    'inventory.view',
                    'inventory.create',
                    'inventory.update',
                    'inventory.delete',
                    'inventory.adjust_stock',
                    'purchase.view',
                    'employee_part_loan.view',
                    'employee_part_loan.issue',
                    'employee_part_loan.return',
                    'employee_part_loan.report',
                    'report.view',
                    'shipping.view',
                    'shipping.manage',
                    'shipping.print',
                ])->pluck('id'),
            ],
            'kasir' => [
                'name' => 'Kasir',
                'description' => 'Fokus pada transaksi kasir dan pencatatan keuangan',
                'permissions' => $kasirPermissions,
            ],
            'sales' => [
                'name' => 'Sales',
                'description' => 'Tenaga penjualan yang dapat dipilih pada transaksi POS',
                'permissions' => $permissions->only([
                    'dashboard.view',
                    'sales_report.view',
                ])->pluck('id'),
            ],
            'customer-support' => [
                'name' => 'Customer Support',
                'description' => 'Customer support modul percetakan dengan akses setara kasir',
                'permissions' => $kasirPermissions,
            ],

            'keuangan' => [
                'name' => 'Keuangan',
                'description' => 'Fokus pada pencatatan keuangan dan laporan hutang piutang',
                'permissions' => $permissions->only([
                    'dashboard.view',
                    'finance.view',
                    'finance.create_income',
                    'finance.create_expense',
                    'finance.close_cash',
                    'finance.report',
                    'finance.debt_report',
                    'report.view',
                    'report.export',
                    'settings.view',
                    'kasbon.view',
                    'kasbon.disburse',
                    'kasbon.pay',
                    'kasbon.report',
                    'employee_part_loan.view',
                    'employee_part_loan.pay',
                    'employee_part_loan.report',
                    'shipping.view',
                ])->pluck('id'),
            ],
            'teknisi' => [
                'name' => 'Teknisi',
                'description' => 'Menangani layanan service dan garansi',
                'permissions' => $permissions->only([
                    'dashboard.view',
                    'service.access',
                    'service.create',
                    'service.update_status',
                    'service.add_sparepart',
                    'employee_part_loan.view',
                    'employee_part_loan.create',
                    'inventory.view',
                    'inventory.adjust_stock',
                    'inventory.delete',
                    'warranty.view',
                    'warranty.claim',
                    'warranty.approve',
                    'leave.request',
                    'report.view',
                    'printing.access',
                    'print.dashboard.view',
                    'print.order.view',
                    'print.order.create',
                    'print.order.edit',
                ])->pluck('id'),
            ],
            'marketing' => [
                'name' => 'Marketing',
                'description' => 'Berfokus pada hubungan pelanggan dan kampanye',
                'permissions' => $permissions->only([
                    'dashboard.view',
                    'customer.manage',
                    'supplier.manage',
                    'report.view',
                    'report.export',
                    'settings.view',
                ])->pluck('id'),
            ],
            'pengelola-laporan-sparepart' => [
                'name' => 'Pengelola Laporan Sparepart',
                'description' => 'Mengelola laporan sparepart digunakan dan laporan barang terjual',
                'permissions' => $permissions->only([
                    'dashboard.view',
                    'service.access',
                    'service.spareparts_report',
                    'pos.access',
                    'report.view',
                    'report.export',
                ])->pluck('id'),
            ],
            'hrd' => [
                'name' => 'HRD',
                'description' => 'Mengelola data karyawan dan administrasi HRD',
                'permissions' => $permissions->only([
                    'dashboard.view',
                    'hrd.manage',
                    'attendance.manage',
                    'leave.request',
                    'leave.approve',
                    'payroll.manage',
                    'kasbon.view',
                    'kasbon.create',
                    'kasbon.approve',
                    'kasbon.report',
                    'employee_part_loan.view',
                    'employee_part_loan.create',
                    'employee_part_loan.approve',
                    'employee_part_loan.report',
                    'report.view',
                    'settings.view',
                    'printing.access',
                    'print.dashboard.view',
                    'print.order.view',
                ])->pluck('id'),
            ],
            'percetakan' => [
                'name' => 'Percetakan',
                'description' => 'Fokus mengelola seluruh operasional modul percetakan',
                'permissions' => $permissions->only([
                    'dashboard.view',
                    'customer.manage',
                    'report.view',
                    'printing.access',
                    'print.dashboard.view',
                    'print.order.view',
                    'print.order.create',
                    'print.order.edit',
                    'print.order.delete',
                    'print.payment.manage',
                    'print.report.view',
                    'print.master.manage',
                    'print.finance.view',
                    'print.finance.manage',
                ])->pluck('id'),
            ],
            'produksi-percetakan' => [
                'name' => 'Produksi Percetakan',
                'description' => 'Fokus menangani proses produksi pada modul percetakan',
                'permissions' => $permissions->only([
                    'dashboard.view',
                    'printing.access',
                    'print.dashboard.view',
                    'print.order.view',
                    'print.order.edit',
                    'print.production.manage',
                ])->pluck('id'),
            ],
            'produksi' => [
                'name' => 'Produksi',
                'description' => 'Fokus update status progres percetakan dari modul produksi',
                'permissions' => $permissions->only([
                    'dashboard.view',
                    'printing.access',
                    'print.dashboard.view',
                    'print.order.view',
                    'print.order.edit',
                    'print.production.manage',
                ])->pluck('id'),
            ],
            'karyawan' => [
                'name' => 'Karyawan',
                'description' => 'Karyawan yang hanya dapat melakukan absensi',
                'permissions' => $permissions->only([
                    'dashboard.view',
                    'attendance.manage',
                    'leave.request',
                ])->pluck('id'),
            ],
            'payroll' => [
                'name' => 'Payroll',
                'description' => 'Mengelola proses penggajian karyawan',
                'permissions' => $permissions->only([
                    'dashboard.view',
                    'payroll.manage',
                    'kasbon.view',
                    'kasbon.pay',
                    'kasbon.report',
                    'employee_part_loan.view',
                    'employee_part_loan.pay',
                    'employee_part_loan.report',
                    'report.view',
                ])->pluck('id'),
            ],
            'contributor' => [
                'name' => 'Contributor',
                'description' => 'Kontributor dengan akses dasar untuk operasional terbatas',
                'permissions' => $permissions->only([
                    'dashboard.view',
                    'report.view',
                    'leave.request',
                ])->pluck('id'),
            ],
            'admin-contributor' => [
                'name' => 'Admin Contributor',
                'description' => 'Administrator untuk modul contributor termasuk kelola user dan role contributor',
                'permissions' => $permissions->only([
                    'dashboard.view',
                    'report.view',
                    'leave.request',
                ])->pluck('id'),
            ],
            'pengelolaan-tenant' => [
                'name' => 'Pengelolaan Tenant',
                'description' => 'Mengelola pengaturan dan data tenant di domain pusat',
                'permissions' => $permissions->only([
                    'dashboard.view',
                    'tenant.manage',
                    'tenant.referral.view',
                    'tenant.referral.manage',
                    'tenant.referral.withdraw.view',
                    'tenant.referral.withdraw.manage',
                    'tenant.referral.withdraw.request',
                ])->pluck('id'),
            ],
        ];

        foreach ($roles as $slug => $roleData) {
            $role = Role::firstOrCreate(
                ['slug' => $slug],
                ['name' => $roleData['name'], 'description' => $roleData['description']]
            );

            $role->permissions()->sync($roleData['permissions']);
        }

        $debtReportPermissionId = $permissions->get('finance.debt_report')?->id;

        if ($debtReportPermissionId) {
            Role::whereIn('slug', ['owner', 'admin', 'kasir', 'customer-support', 'keuangan'])
                ->get()
                ->each(function (Role $role) use ($debtReportPermissionId) {
                    $role->permissions()->syncWithoutDetaching([$debtReportPermissionId]);
                });
        }

        if ($this->isCentralConnection()) {
            $ownerRoleId = Role::where('slug', 'owner')->value('id');
            $adminRoleId = Role::where('slug', 'admin')->value('id');
            $contributorRoleId = Role::where('slug', 'contributor')->value('id');
            $adminContributorRoleId = Role::where('slug', 'admin-contributor')->value('id');

            $adminUser = User::firstOrCreate(
                ['email' => 'nugraha.deev@gmail.com'],
                [
                    'name' => 'Administrator',
                    'password' => Hash::make('Kmzwa8awa@'),
                    'email_verified_at' => now(),
                ]
            );

            $ownerUser = User::firstOrCreate(
                ['email' => 'owner@pos.com'],
                [
                    'name' => 'Owner',
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );

            $adminUser->roles()->syncWithoutDetaching(array_filter([$adminRoleId, $contributorRoleId, $adminContributorRoleId]));
            $ownerUser->roles()->syncWithoutDetaching([$ownerRoleId]);
        }
    }

    protected function isCentralConnection(): bool
    {
        return config('database.default') === config('tenancy.central_connection', 'mysql');
    }
}
