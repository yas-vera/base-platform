<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class SetPermissionsTeamId
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            if (method_exists($user, 'loadFilteredRolesAndPermissions')) {
                try {
                    $user->loadFilteredRolesAndPermissions();
                } catch (\Throwable $e) {
                    Log::error('SetPermissionsTeamId Middleware: ERROR executing loadFilteredRolesAndPermissions(): ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
                }
            } else {
                Log::error('SetPermissionsTeamId Middleware: METHOD loadFilteredRolesAndPermissions() NOT FOUND on the $user object. THIS IS THE ERROR!');
            }

            if (method_exists($user, 'hasRole')) {
                Log::info('SetPermissionsTeamId Middleware: hasRole() method FOUND on the $user object.');
            } else {
                Log::error('SetPermissionsTeamId Middleware: hasRole() method NOT FOUND on the $user object.');
            }

            if (method_exists($user, 'can')) {
                Log::info('SetPermissionsTeamId Middleware: can() method FOUND on the $user object.');
            } else {
                Log::error('SetPermissionsTeamId Middleware: can() method NOT FOUND on the $user object.');
            }
        } else {
            Log::info('SetPermissionsTeamId Middleware: No user is authenticated at this point.');
        }

        $response = $next($request);
        Log::info('--- SetPermissionsTeamId Middleware FINISHED for ROUTE: ' . $request->path() . ' ---');
        return $response;
    }
}
