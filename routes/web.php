<?php

use App\Http\Controllers\PlaygroundController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'playground');
Route::get('/settings', [PlaygroundController::class, 'settings']);
Route::post('/run', [PlaygroundController::class, 'run']);
