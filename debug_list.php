<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Actions\Submissions\ListSubmissionsAction;
use App\Models\User;
use App\Models\Karyawan;
use App\Models\PengajuanCuti;

try {
    // Ensure we have at least one record to map
    $user = User::factory()->create(['role' => 'karyawan']);
    $employee = Karyawan::create([
        'users_id' => $user->id,
        'jk_karyawan' => 'L',
        'jabatan' => 'Staff',
        'pas_foto_path' => 'test.jpg',
        'ktp_path' => 'test.jpg',
        'kk_path' => 'test.jpg',
    ]);
    
    PengajuanCuti::create([
        'karyawan_id' => $employee->id,
        'jenis_cuti' => 'Cuti Tahunan',
        'tanggal_mulai' => now()->toDateString(),
        'tanggal_selesai' => now()->toDateString(),
        'keterangan' => 'Test',
        'status' => 'Pending',
    ]);

    $action = app(ListSubmissionsAction::class);
    $result = $action->execute();
    echo "SUCCESS! Total: " . $result->total() . "\n";
    print_r($result->items()[0]);
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
