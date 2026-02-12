<?php

use App\Http\Controllers\Api\ResetPassword\PasswordResetController;
use Illuminate\Support\Facades\Route;

Route::post('/forgot-password/email', [PasswordResetController::class, 'findWorkspaces']);
Route::post('/forgot-password/send', [PasswordResetController::class, 'sendResetLink']);
Route::post('/reset-password', [PasswordResetController::class, 'reset']);
Route::post('/forgot-password/validate', [PasswordResetController::class, 'validateToken']);

