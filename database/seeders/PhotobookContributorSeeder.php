<?php

namespace Database\Seeders;

use App\Models\PhotobookContributor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PhotobookContributorSeeder extends Seeder
{
    public function run(): void
    {
        PhotobookContributor::updateOrCreate(
            ['email' => 'admin.desainer@profesionalservis.com'],
            [
                'name' => 'Admin Desainer',
                'phone' => '081234567890',
                'password' => Hash::make('Desainer@123'),
                'role' => 'admin_desainer',
                'status' => 'active',
                'bio' => 'Akun admin portal desainer photo book.',
                'last_login_at' => null,
            ]
        );
    }
}
