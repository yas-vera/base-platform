<?php
use App\Http\Controllers\Api\Auth\LoginController;
use Illuminate\Support\Facades\Route;


Route::middleware(['set-locale'])->post('login/check-workspaces', [LoginController::class, 'checkWorkspaces']);

Route::middleware(['set-locale'])->post('login', [LoginController::class, 'login']);

Route::middleware(['set-locale'])->post('logout', [LoginController::class, 'logout'])->middleware('jwt.custom');