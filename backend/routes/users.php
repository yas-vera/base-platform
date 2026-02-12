<?php

use App\Http\Controllers\Api\Users\UserController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

Route::middleware('set-locale', 'jwt.custom', 'set_permissions_team_id')->group(function () {

    Route::get('users/external-credentials', [UserController::class, 'getExternalCredentials']);

    Route::apiResource('users', UserController::class);

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::put('/user/password', [UserController::class, 'changePassword']);
    Route::put('/user/profile', [UserController::class, 'updateProfile']);
});
