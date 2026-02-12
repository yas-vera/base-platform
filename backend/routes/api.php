<?php
use Illuminate\Support\Facades\Route;
Route::get('/test', function () {
    return 'OK';
})->middleware('permission:view users');
