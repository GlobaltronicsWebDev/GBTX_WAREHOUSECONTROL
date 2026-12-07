<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use App\Http\Middleware\EnsureCanManageCredentials;

Route::middleware(['auth', EnsureCanManageCredentials::class])->get('/test', function () {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);

    $html = "<h2>Globaltronics WMS Database & Environment Inspector</h2>";
    $basePath = base_path();
    $html .= "<p><strong>Base Path:</strong> {$basePath}</p>";
    $html .= "<p><strong>Current Working Dir:</strong> " . getcwd() . "</p>";

    $envFile = $basePath . '/.env';
    $html .= "<h3>1. Checking .env file</h3>";
    if (!file_exists($envFile)) {
        $html .= "<p style='color:red;'>⚠ .env file is missing. Please create it from .env.example.</p>";
    } else {
        $html .= "<p style='color:green;'>✔ .env file exists (" . filesize($envFile) . " bytes)</p>";
        $envLines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $html .= "<pre style='background:#f4f4f4;padding:10px;'>";
        foreach ($envLines as $line) {
            if (preg_match('/^(DB_|APP_|CACHE_|SESSION_)/', $line)) {
                if (str_starts_with($line, 'DB_PASSWORD=') || str_starts_with($line, 'APP_KEY=')) {
                    $parts = explode('=', $line, 2);
                    $html .= $parts[0] . "=********\n";
                } else {
                    $html .= htmlspecialchars($line) . "\n";
                }
            }
        }
        $html .= "</pre>";
    }

    $html .= "<h3>2. Direct MySQL Connection Test (bypass Laravel facade)</h3>";
    $dbConfig = config('database.connections.mysql');
    $hostsToTry = array_unique([$dbConfig['host'] ?? '127.0.0.1', 'localhost', '127.0.0.1']);
    
    foreach ($hostsToTry as $host) {
        try {
            $dsn = "mysql:host={$host};port=" . ($dbConfig['port'] ?? 3306) . ";dbname=" . ($dbConfig['database'] ?? '') . ";charset=utf8mb4";
            $pdo = new PDO($dsn, $dbConfig['username'] ?? '', $dbConfig['password'] ?? '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 3,
            ]);
            $html .= "<p style='color:green;'>✔ Direct PDO connection to MySQL on <strong>{$host}</strong> SUCCESSFUL!</p>";
            
            $tablesStmt = $pdo->query("SHOW TABLES");
            $tables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);
            $tableList = count($tables) > 15 ? implode(', ', array_slice($tables, 0, 15)) . '...' : implode(', ', $tables);
            $html .= "<p>Tables found in <strong>" . htmlspecialchars($dbConfig['database'] ?? 'unknown') . "</strong> (" . count($tables) . "): " . htmlspecialchars($tableList ?: 'None') . "</p>";
            break;
        } catch (\Throwable $e) {
            $html .= "<p style='color:red;'>✘ Direct PDO connection on <strong>{$host}</strong> failed: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }

    $html .= "<h3>3. Checking Bootstrap Cache</h3>";
    $cacheFiles = glob($basePath . '/bootstrap/cache/*.php');
    if (!empty($cacheFiles)) {
        $html .= "<p style='color:orange;'>⚠ Found cached files: " . htmlspecialchars(implode(', ', array_map('basename', $cacheFiles))) . "</p>";
        foreach ($cacheFiles as $cf) {
            @unlink($cf);
            $html .= "<p style='color:green;'>✔ Deleted " . htmlspecialchars(basename($cf)) . "</p>";
        }
    } else {
        $html .= "<p style='color:green;'>✔ Bootstrap cache is completely clean.</p>";
    }

    $html .= "<p>getenv('DB_CONNECTION'): <strong>" . var_export(getenv('DB_CONNECTION'), true) . "</strong></p>";
    $html .= "<p>\$_SERVER['DB_CONNECTION']: <strong>" . var_export($_SERVER['DB_CONNECTION'] ?? null, true) . "</strong></p>";
    $html .= "<p>\$_ENV['DB_CONNECTION']: <strong>" . var_export($_ENV['DB_CONNECTION'] ?? null, true) . "</strong></p>";

    $html .= "<h3>4. Laravel Autoload & Database Configuration</h3>";
    $vendorDir = $basePath . '/vendor';
    $autoloadFile = $vendorDir . '/autoload.php';

    $html .= "<p>Vendor directory exists: <strong>" . (is_dir($vendorDir) ? "YES" : "NO") . "</strong></p>";
    if (is_dir($vendorDir)) {
        $vendorFiles = scandir($vendorDir);
        $html .= "<p>Files inside vendor: " . htmlspecialchars(implode(', ', array_slice($vendorFiles, 0, 20))) . "</p>";
    }

    if (!file_exists($autoloadFile)) {
        $html .= "<p style='color:red;'>✘ vendor/autoload.php is missing.</p>";
    } else {
        try {
            $html .= "<p>Laravel default connection: <strong>" . config('database.default') . "</strong></p>";
            $html .= "<p>Laravel env('DB_CONNECTION'): <strong>" . env('DB_CONNECTION') . "</strong></p>";
            
            $db = DB::connection();
            $db->getPdo();
            $html .= "<p style='color:green;'>✔ Laravel DB::connection() Connected Successfully!</p>";
        } catch (\Throwable $e) {
            $html .= "<p style='color:red;'>✘ Laravel Connection Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }

    return response($html)->header('Content-Type', 'text/html');
});