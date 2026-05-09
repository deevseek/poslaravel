<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('kode_voucher', 100)->unique();
            $table->string('nama_voucher');
            $table->foreignId('paket_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
            $table->unsignedInteger('durasi_gratis_bulan')->default(1);
            $table->unsignedInteger('kuota_penggunaan')->default(1);
            $table->unsignedInteger('jumlah_terpakai')->default(0);
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_berakhir')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('voucher_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignId('tenant_registration_id')->nullable()->constrained('tenant_registrations')->nullOnDelete();
            $table->foreignId('paket_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('tanggal_digunakan');
            $table->unsignedInteger('durasi_gratis_bulan')->default(0);
            $table->decimal('nominal_diskon', 15, 2)->default(0);
            $table->string('status_pembayaran', 30)->default('voucher');
            $table->timestamps();

            $table->unique(['voucher_id', 'tenant_id']);
            $table->index(['voucher_id', 'tenant_registration_id']);
        });

        Schema::table('tenant_registrations', function (Blueprint $table) {
            $table->foreignId('voucher_id')->nullable()->after('plan_id')->constrained('vouchers')->nullOnDelete();
            $table->string('voucher_code', 100)->nullable()->after('voucher_id');
            $table->unsignedInteger('voucher_free_months')->nullable()->after('voucher_code');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('voucher_id');
            $table->dropColumn(['voucher_code', 'voucher_free_months']);
        });

        Schema::dropIfExists('voucher_usages');
        Schema::dropIfExists('vouchers');
    }
};
