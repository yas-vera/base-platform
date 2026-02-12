<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\JWTException;
use Illuminate\Auth\AuthenticationException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Illuminate\Support\Facades\Log;
class Handler extends ExceptionHandler
{
    protected $dontReport = [];

    protected $dontFlash = [
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
         $this->renderable(function (UnauthorizedHttpException $e, $request) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('auth.unauthenticated'),
                    'code' => 401
                ], 401);
            }
        });
         $this->renderable(function (UnauthorizedException $e, $request) {
            return response()->json([
                'message' => __('auth.unauthorized_role'),
            ], 403);
        });
        $this->reportable(function (Throwable $e) {
            //
        });
    }

   public function render($request, Throwable $exception)
    {
         app()->setLocale('es');
         Log::debug('Handler render method called', ['exception' => get_class($exception)]);
        if ($exception instanceof TokenExpiredException) {
            return response()->json(['error' => 'Token expired'], 401);
        } elseif ($exception instanceof TokenInvalidException) {
            return response()->json(['error' => 'Invalid token'], 401);
        } elseif ($exception instanceof JWTException) {
            return response()->json(['error' => 'Token not provided'], 401);
        } elseif ($exception instanceof \Illuminate\Auth\AuthenticationException) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['error' => __('auth.unauthenticated')], 401);
            }
           // return redirect()->guest(route('login'));
        }
         if ($exception instanceof UnauthorizedException) {
        return response()->json([
            'message' => __('auth.unauthorized_role'),
        ], 403);
    }
        if ($exception instanceof UnauthorizedHttpException) {
                return response()->json([
                    'error' => __('auth.unauthenticated')
                ], 401);
            }
        return parent::render($request, $exception);
    }
    protected function unauthenticated($request, AuthenticationException $exception)
    {

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['error' => __('auth.unauthenticated')], 401);
        }

        //return redirect()->guest(route('login'));
         return response()->json(['error' => __('auth.unauthenticated')], 401);
    }

}