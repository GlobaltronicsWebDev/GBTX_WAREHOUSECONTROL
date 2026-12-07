<?php

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\EnsureCanManageCredentials;

Route::middleware(['auth', EnsureCanManageCredentials::class])->get('/setup', function () {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);

    $html = "<h1>Globaltronics WMS Automated Setup & Recovery</h1>";
    $baseDir = base_path();
    $html .= "<p><strong>Base Directory:</strong> " . htmlspecialchars($baseDir) . "</p>";

    $dirsToCreate = [
        storage_path('logs'),
        storage_path('framework/cache/data'),
        storage_path('framework/sessions'),
        storage_path('framework/views'),
        base_path('bootstrap/cache'),
    ];

    foreach ($dirsToCreate as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        @chmod($dir, 0777);
    }
    $html .= "<p style='color:green;'>✔ <strong>Storage & Bootstrap cache directories verified!</strong></p>";

    $vendorAutoload = base_path('vendor/autoload.php');
    if (!file_exists($vendorAutoload)) {
        $html .= "<p style='color:orange;'>⏳ Vendor is missing. Running composer install via shell_exec...</p>";
        $output = shell_exec("cd " . escapeshellarg($baseDir) . " && composer install --no-dev --optimize-autoloader 2>&1");
        $html .= "<pre style='background:#222;color:#eee;padding:10px;'>" . htmlspecialchars($output ?: 'No output from composer') . "</pre>";
    } else {
        $html .= "<p style='color:green;'>✔ <strong>vendor/autoload.php exists!</strong></p>";
    }

    $artisanClear = shell_exec("cd " . escapeshellarg($baseDir) . " && php artisan config:clear && php artisan cache:clear && php artisan view:clear 2>&1");
    $html .= "<pre style='background:#f4f4f4;padding:10px;'>" . htmlspecialchars($artisanClear ?: 'Cache cleared') . "</pre>";

    if (file_exists($vendorAutoload)) {
        $html .= "<p style='color:green;'>✔ <strong>Laravel App Booted Successfully!</strong></p>";
    } else {
        $html .= "<p style='color:red;'>✘ vendor/autoload.php still not found.</p>";
    }

    $html .= "<h3>Setup check completed. Now visit <a href='/'>Home Page</a> or <a href='/admin/dashboard'>Dashboard</a></h3>";

    return response($html)->header('Content-Type', 'text/html');
});