<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_face_services', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('api_key', 128);
            $table->unsignedInteger('port');
            $table->string('base_path');
            $table->string('service_name');
            $table->string('status')->default('stopped');
            $table->timestamps();

            $table->unique('tenant_id');
            $table->unique('port');
            $table->unique('service_name');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_face_services');
    }
};
