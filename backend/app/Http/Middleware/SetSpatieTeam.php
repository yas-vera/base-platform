<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\PermissionRegistrar;

class SetSpatieTeam
{
   public function handle($request, Closure $next)
    {
        if (auth()->check()) {
            app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId(auth()->user()->workspace_id);
        } else {
            app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId(null);
        }

        return $next($request);
    }

}
