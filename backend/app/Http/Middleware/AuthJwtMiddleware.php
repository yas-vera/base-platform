<?php

namespace App\Http\Middleware;

use Closure;
use Tymon\JWTAuth\Http\Middleware\Authenticate;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use App\Models\Activity;

class AuthJwtMiddleware extends Authenticate
{
    public function handle($request, Closure $next)
    {
        $sessionId = $request->header('X-Session-ID');

        Activity::saving(function (Activity $activity) use ($sessionId) {
            if ($sessionId) {
                $activity->session_id = $sessionId;
            }
        });

        if ($sessionId) {
            $request->attributes->set('session_id', $sessionId);
        }

        try {
            return parent::handle($request, $next);
        } catch (UnauthorizedHttpException $e) {
            return response()->json([
                'message' => __('errors.token_not_provided'),
            ], 401);
        }
    }
}
