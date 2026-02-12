<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\SetPermissionsTeamId;
use Illuminate\Console\Scheduling\Schedule;


return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        then: function () {
            Route::prefix('api')
                ->group(__DIR__ . '/../routes/auth.php');
            Route::prefix('api')
                ->group(__DIR__ . '/../routes/users.php');
            Route::prefix('api')
                ->group(__DIR__ . '/../routes/roles.php');
            Route::prefix('api')
                ->group(__DIR__ . '/../routes/permissions.php');
            Route::prefix('api')
                ->group(__DIR__ . '/../routes/workspace.php');
            Route::prefix('api')
                ->group(__DIR__ . '/../routes/passwordReset.php');
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->group('api', [
            \App\Http\Middleware\SetLocale::class,
            SetPermissionsTeamId::class,
        ]);
        $middleware->alias([
            // 'jwt.auth' => \Tymon\JWTAuth\Http\Middleware\Authenticate::class,
            'set-locale' => \App\Http\Middleware\SetLocale::class,
            'jwt.custom' => \App\Http\Middleware\AuthJwtMiddleware::class,
            'jwt.refresh' => \Tymon\JWTAuth\Http\Middleware\RefreshToken::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            //'workspaces' => \Spatie\Permission\Middleware\WorkspacesMiddleware::class,
            'set_permissions_team_id' => SetPermissionsTeamId::class,

        ]);
    })
    ->withSchedule(function (Schedule $schedule): void {
        // Ejecuta la limpieza de registros de actividad cada día
        $schedule->command('activitylog:clean')->daily();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
