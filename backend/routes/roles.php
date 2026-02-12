<?php

use App\Http\Controllers\Api\Roles\RoleController;
use Illuminate\Support\Facades\Route;

Route::middleware('set-locale', 'jwt.custom', 'set_permissions_team_id')->group(function () {
    Route::apiResource('roles', RoleController::class);
    Route::put('roles/{id}/permissions', [RoleController::class, 'updatePermissions'])
        ->name('roles.update-permissions');

    Route::get('roles/by-workspace/{workspace_id}', [RoleController::class, 'getRolesAndPermissionsByWorkspace'])
        ->name('roles.by-workspace');
});
