<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class BoostCommand extends Command
{
    protected $signature = 'boost:*';
    protected $description = 'Handle boost commands (dummy - prevents namespace errors)';

    public function handle(): int
    {
        // Dummy implementation to satisfy missing boost namespace
        return Command::SUCCESS;
    }
}
