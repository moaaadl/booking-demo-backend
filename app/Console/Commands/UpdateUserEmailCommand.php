<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class UpdateUserEmailCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:update-email';

    protected $description = 'Update first user email for testing';

    public function handle()
    {
        $user = User::first();
        if ($user) {
            $user->update(['email' => 'anouarkatif@gmail.com']);
            $this->info("Email updated for: {$user->name}");
        } else {
            $this->error('No user found.');
        }
    }
}
