<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// FR-INV-02: Add Inventory Item
use App\Http\Controllers\InventoryItemController;

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/inventory/items', [InventoryItemController::class, 'store']);
});