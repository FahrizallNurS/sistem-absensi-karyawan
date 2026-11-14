<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

use App\Livewire\Admin\Pengajuan\Index;
use App\Models\User;

try {
    // Authenticate an admin user
    $admin = User::where('role', 'admin')->first() ?? User::factory()->create(['role' => 'admin', 'is_active' => true]);
    auth()->login($admin);

    $component = new Index();
    $component->mount();
    $view = $component->render();
    echo "Rendered successfully!\n";
} catch (\Throwable $e) {
    echo "ERROR during Index render: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
