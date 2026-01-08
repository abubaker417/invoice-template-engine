<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\AuthController;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

// Public routes (no authentication needed)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    // Auth routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Invoice routes
    Route::get('/invoices', [InvoiceController::class, 'index']);
    Route::post('/invoices', [InvoiceController::class, 'store']);
    Route::get('/invoices/{id}', [InvoiceController::class, 'show']);
    Route::get('/invoices/{id}/render', [InvoiceController::class, 'render']);
    Route::get('/invoices/{id}/pdf', [InvoiceController::class, 'pdf']);

    // NEW: Download PDF (nothing stored)
    Route::get('/invoices/{id}/download', [InvoiceController::class, 'download']);
    
    // OPTIONAL: View PDF in browser
    Route::get('/invoices/{id}/view-pdf', [InvoiceController::class, 'viewPdf']);
});