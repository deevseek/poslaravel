<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE photobook_contributor_designs MODIFY thumbnail VARCHAR(255) NULL');
    }

    public function down(): void
    {
        DB::statement("UPDATE photobook_contributor_designs SET thumbnail = '' WHERE thumbnail IS NULL");
        DB::statement('ALTER TABLE photobook_contributor_designs MODIFY thumbnail VARCHAR(255) NOT NULL');
    }
};
