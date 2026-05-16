<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ReverbStartFallbackCommand extends Command
{
    protected $signature = 'reverb:start {--host=} {--port=} {--debug}';

    protected $description = 'Fallback command when Laravel Reverb package is not installed.';

    public function handle(): int
    {
        $this->warn('Perintah reverb:start dipanggil, tetapi package laravel/reverb belum terpasang di project ini.');
        $this->line('Aplikasi tetap berjalan tanpa realtime websocket Reverb.');
        $this->line('Jika ingin mengaktifkan Reverb, pasang package: composer require laravel/reverb');

        return self::SUCCESS;
    }
}
