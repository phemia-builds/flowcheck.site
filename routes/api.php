<?php

use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\McpController;
use App\Http\Controllers\Api\PurchaseRequestController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Everything here is served under /api and authenticated with a personal
// access token: "Authorization: Bearer <token>".

Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
    // Model Context Protocol endpoint for AI assistants (Claude and others).
    Route::post('/mcp', [McpController::class, 'handle'])->name('api.mcp');
    Route::get('/mcp', [McpController::class, 'stream']);

    Route::get('/user', fn (Request $request) => $request->user()->only('id', 'name', 'email', 'organisation_id'))->name('api.user');

    Route::get('/purchase-requests', [PurchaseRequestController::class, 'index'])->name('api.purchase-requests.index');
    Route::post('/purchase-requests', [PurchaseRequestController::class, 'store'])->name('api.purchase-requests.store');
    Route::get('/purchase-requests/{purchaseRequest}', [PurchaseRequestController::class, 'show'])->name('api.purchase-requests.show');

    Route::get('/invoices', [InvoiceController::class, 'index'])->name('api.invoices.index');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('api.invoices.store');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('api.invoices.show');

    Route::get('/dashboard/stats', [DashboardController::class, 'stats'])->name('api.dashboard.stats');
});
