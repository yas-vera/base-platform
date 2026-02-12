<?php

use App\Http\Controllers\Api\Permissions\PermissionController;
use Illuminate\Support\Facades\Route;

Route::middleware('set-locale', 'jwt.custom', 'set_permissions_team_id')->group(function () {
    Route::get('permissions/by-workspace/{workspace_id}', [PermissionController::class, 'getPermissionsByWorkspace']);
    Route::apiResource('permissions', PermissionController::class);
});
