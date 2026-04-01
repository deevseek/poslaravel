<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::connection(config('tenancy.central_connection', 'mysql'))
            ->create('app_updates', function (Blueprint $table) {
                $table->id();
                $table->string('version', 50);
                $table->string('title');
                $table->text('description');
                $table->date('released_at')->nullable();
                $table->boolean('is_published')->default(true);
                $table->timestamps();
            });
    }

    public function down(): void
    {
        Schema::connection(config('tenancy.central_connection', 'mysql'))
            ->dropIfExists('app_updates');
    }
};
