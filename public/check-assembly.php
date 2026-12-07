<?php
require __DIR__ . '/../bootstrap/app.php';
$app = require __DIR__ . '/../bootstrap/app.php';

echo "Assembly Config Value: ";
var_dump(config('assembly.enabled'));
echo "<br>";
echo "Environment ASSEMBLY_ENABLED: ";
var_dump(env('ASSEMBLY_ENABLED'));
?>
