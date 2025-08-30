<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PipedriveController;
use App\Http\Controllers\TransactionController;

Route::get('/', function () {
    return view('welcome');
});


Route::get('/pipedrive-auth', [PipedriveController::class, 'auth']);
Route::get('/pipedrive-callback', [PipedriveController::class, 'callback']);
Route::get('/transactions/{email}', [TransactionController::class, 'getByEmail']);

Route::view('/panel', 'panel');