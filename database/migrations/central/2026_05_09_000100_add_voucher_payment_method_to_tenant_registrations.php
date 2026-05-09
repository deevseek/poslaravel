<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE tenant_registrations MODIFY COLUMN payment_method ENUM('transfer', 'e-wallet', 'cash', 'midtrans', 'voucher') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE tenant_registrations MODIFY COLUMN payment_method ENUM('transfer', 'e-wallet', 'cash', 'midtrans') NOT NULL");
    }
};
