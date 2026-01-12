<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CurrencyController;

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

    // Invoice CRUD routes
    Route::get('/invoices', [InvoiceController::class, 'index']);
    Route::post('/invoices', [InvoiceController::class, 'store']);
    Route::get('/invoices/{id}', [InvoiceController::class, 'show']);
    Route::put('/invoices/{id}', [InvoiceController::class, 'update']); // NEW
    Route::delete('/invoices/{id}', [InvoiceController::class, 'destroy']); // NEW  

    // Invoice Actions
    Route::post('/invoices/{id}/send', [InvoiceController::class, 'send']); // NEW
    Route::post('/invoices/{id}/mark-paid', [InvoiceController::class, 'markPaid']); // NEW
    Route::post('/invoices/{id}/cancel', [InvoiceController::class, 'cancel']); // NEW
    Route::post('/invoices/{id}/refund', [InvoiceController::class, 'refund']); // NEW

    // Invoice Rendering
    Route::get('/invoices/{id}/render', [InvoiceController::class, 'render']);
    Route::get('/invoices/{id}/pdf', [InvoiceController::class, 'pdf']);

    // NEW: Download PDF (nothing stored)
    Route::get('/invoices/{id}/download', [InvoiceController::class, 'download']);
    
    // OPTIONAL: View PDF in browser
    Route::get('/invoices/{id}/view-pdf', [InvoiceController::class, 'viewPdf']);

    // Currency routes (NEW)
    Route::get('/currencies', [CurrencyController::class, 'index']);
    Route::get('/currencies/base', [CurrencyController::class, 'getBase']);
    Route::post('/currencies/convert', [CurrencyController::class, 'convert']);
    Route::put('/currencies/{code}/rate', [CurrencyController::class, 'updateRate']);
});