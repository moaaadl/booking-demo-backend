<?php
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = \App\Models\User::where('role', 'organisateur')->first();
if (storage/logs/laravel.loguser) {
    echo "No organizer user found.\n";
    exit;
}

$organisateur = $user->organisateur;
if (storage/logs/laravel.logorganisateur) {
    echo "User found but no Organisateur relation exists.\n";
    exit;
}

echo "Organisateur relation exists.\n";
