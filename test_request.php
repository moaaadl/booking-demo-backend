<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$request = Illuminate\Http\Request::create('/api/reservations/6/ticket/download', 'GET');
// Assume we have an auth user
$user = \App\Models\User::first();
if ($user) $request->setUserResolver(function() use ($user) { return $user; });

$response = app()->handle($request);
echo "Status: " . $response->getStatusCode() . "\n";
echo substr($response->getContent(), 0, 500) . "\n";
