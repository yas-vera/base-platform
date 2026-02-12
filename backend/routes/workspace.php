<?php

use App\Http\Controllers\Api\Workspaces\WorkspaceController;
use Illuminate\Support\Facades\Route;

//Route::apiResource('workspaces', WorkspaceController::class);

Route::middleware(['set-locale', 'jwt.custom', 'role:superadmin', 'set_permissions_team_id'])->group(function () {
    Route::apiResource('workspaces', WorkspaceController::class);
});
