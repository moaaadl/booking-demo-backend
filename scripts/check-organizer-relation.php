<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

require_once __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$user = User::query()->where('role', 'organisateur')->first();

if (! $user) {
    fwrite(STDERR, "No organizer user found.\n");
    exit(1);
}

$organisateur = $user->organisateur;

if (! $organisateur) {
    fwrite(STDERR, "User found but no Organisateur relation exists.\n");
    exit(1);
}

fwrite(STDOUT, "Organisateur relation exists.\n");
exit(0);
