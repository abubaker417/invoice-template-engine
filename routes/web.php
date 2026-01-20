<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InvoiceController;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Http\Request;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/invoices/{id}/download', [InvoiceController::class, 'download']);



Route::get('/test', function () {
    // $environment = App::environment();

    // $value = Config::get('app.timezone');
    // $value = config('app.timezone');
    $value = config('app.timezone', 'Asia/Seoul');
    return $value;
});

Route::get('/token', function (Request $request) {
    $token = $request->session()->token();
 
    $token = csrf_token();
 
    return $token;
});