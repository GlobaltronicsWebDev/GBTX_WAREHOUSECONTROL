<?php
if ($_GET['key'] !== 'migrate123') {
    echo '❌ Unauthorized';
    exit;
}

try {
    require __DIR__ . '/../bootstrap/app.php';
    $app = require __DIR__ . '/../bootstrap/app.php';
    
    $kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
    exit($kernel->call('migrate', ['--force' => true]));
} catch (Exception $e) {
    echo '❌ Error: ' . $e->getMessage();
}
?>
