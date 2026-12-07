<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use App\Http\Middleware\EnsureCanManageCredentials;

Route::middleware(['auth', EnsureCanManageCredentials::class])->get('/check-assembly', function () {
    $output = "Assembly Config Value: ";
    $output .= var_export(config('assembly.enabled'), true);
    $output .= "<br>";
    $output .= "Environment ASSEMBLY_ENABLED: ";
    $output .= var_export(env('ASSEMBLY_ENABLED'), true);

    return response($output)->header('Content-Type', 'text/html');
});