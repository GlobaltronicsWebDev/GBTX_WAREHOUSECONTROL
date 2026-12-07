<?php

use App\Http\Middleware\EnsureCanManageCredentials;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', EnsureCanManageCredentials::class])->get('/check-db', function () {
   $html = "<h2>Inventory Statistics Report</h2>";
    
    // Use fully qualified namespace to prevent "Class not found" errors
    $totalItems = \App\Models\InventoryItem::count();
    $html .= "<p><strong>Total items:</strong> {$totalItems}</p>";
    
    $html .= "<h3>Categories summary:</h3>";
    $cats = \App\Models\InventoryItem::select('category', DB::raw('count(*) as count'), DB::raw('sum(available_qty) as qty'))
        ->groupBy('category')
        ->get();
        
    if ($cats->isEmpty()) {
        $html .= "<p style='color:orange;'>No categories found.</p>";
    } else {
        $html .= "<ul>";
        foreach ($cats as $c) {
            $html .= "<li>[<strong>" . htmlspecialchars($c->category ?? 'Uncategorized') . "</strong>]: {$c->count} models, {$c->qty} units</li>";
        }
        $html .= "</ul>";
    }

    $html .= "<h3>Items with manufacturer PHILIPS:</h3>";
    $philMfg = \App\Models\InventoryItem::where('manufacturer', 'like', '%philips%')
        ->select('category', DB::raw('count(*) as count'), DB::raw('sum(available_qty) as qty'))
        ->groupBy('category')
        ->get();
        
    if ($philMfg->isEmpty()) {
        $html .= "<p style='color:orange;'>No PHILIPS items found.</p>";
    } else {
        $html .= "<ul>";
        foreach ($philMfg as $c) {
            $html .= "<li>[<strong>" . htmlspecialchars($c->category ?? 'Uncategorized') . "</strong>]: {$c->count} models, {$c->qty} units</li>";
        }
        $html .= "</ul>";
    }

    return response($html)->header('Content-Type', 'text/html');
});
