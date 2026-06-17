<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $schema = Schema::connection(config('tenancy.central_connection', config('database.default')));

        if ($schema->hasTable('jnt_area_mappings')) {
            return;
        }

        $schema->create('jnt_area_mappings', function (Blueprint $table): void {
            $table->id();
            $table->string('province')->nullable();
            $table->string('city')->nullable();
            $table->string('district')->nullable();
            $table->string('postal_code')->nullable();
            $table->string('origin_code')->nullable();
            $table->string('destination_code')->nullable();
            $table->string('receiver_area')->nullable();
            $table->string('send_site_code')->nullable();
            $table->string('dest_area_code')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['city', 'district', 'postal_code']);
        });
    }
    public function down(): void { Schema::connection(config('tenancy.central_connection', config('database.default')))->dropIfExists('jnt_area_mappings'); }
};
