<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\Log;

class LoginController extends Controller
{
    /**
     * @OA\Post(
     * path="/api/login",
     * summary="Login",
     * tags={"Auth"},
     * @OA\RequestBody(
     * @OA\JsonContent(
     * required={"email", "password", "workspace_id"},
     * @OA\Property(property="email", type="string", example="admin@example.com"),
     * @OA\Property(property="password", type="string", example="12345678"),
     * @OA\Property(property="workspace_id", type="integer", example=1)
     * )
     * ),
     * @OA\Response(
     * response=200,
     * description="Login successful",
     * @OA\JsonContent(
     * @OA\Property(property="access_token", type="string"),
     * @OA\Property(property="token_type", type="string", example="bearer")
     * )
     * ),
     * @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'workspace_id' => 'required|exists:workspaces,id', // Ahora es obligatorio
        ]);

        // 1. Buscamos al usuario específico en ese workspace
        $user = User::where('email', $request->email)
            ->where('workspace_id', $request->workspace_id)
            ->first();

        // 2. Validamos credenciales manualmente primero para el log de errores
        if (! $user || ! Hash::check($request->password, $user->password)) {
            Log::channel('json_log')->info('Login failed', [
                'email' => $request->email,
                'workspace_id' => $request->workspace_id,
                'session_id' => $request->header('X-Session-ID'),
            ]);

            throw ValidationException::withMessages([
                'email' => [__('errors.invalid_credentials')],
            ]);
        }

        // 3. Intentamos generar el token incluyendo el workspace_id en las credenciales
        $credentials = $request->only('email', 'password', 'workspace_id');

        if (!$token = JWTAuth::attempt($credentials)) {
            return response()->json(['error' => __('errors.unauthorized')], 401);
        }

        // 4. IMPORTANTE: Configurar el ID del equipo/workspace para Spatie
        // Esto filtra los roles y permisos globalmente para esta petición
        setPermissionsTeamId($user->workspace_id);

        $sessionId = $request->header('X-Session-ID');

        activity('Login')
            ->causedBy($user)
            ->withProperties([
                'action'     => 'login_success',
                'workspace_id' => $user->workspace_id,
                'session_id' => $sessionId,
            ])
            ->log('Login accessed');

        Log::channel('json_log')->info('Login accessed', [
            'user_id'    => $user->id,
            'workspace_id' => $user->workspace_id,
            'session_id' => $sessionId,
        ]);

        return $this->respondWithToken($token);
    }
    /**
     * @OA\Post(
     * path="/api/logout",
     * summary="Logout",
     * tags={"Auth"},
     * security={{"bearerAuth":{}}},
     * @OA\Response(
     * response=200,
     * description="Successfully logged out",
     * @OA\MediaType(
     * mediaType="application/json",
     * @OA\Schema(
     * @OA\Property(
     * property="message",
     * type="string",
     * example="Successfully logged out"
     * )
     * )
     * )
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthorized",
     * @OA\JsonContent(
     * @OA\Property(property="error", type="string", example="Unauthorized")
     * )
     * )
     * )
     */

    public function logout()
    {
        try {
            $token = JWTAuth::getToken();
            if (!$token) {
                return response()->json(['error' => __('token_not_provided')], 401);
            }
            JWTAuth::invalidate($token);
            return response()->json(['message' => __('messages.logout_success')]);

            $sessionId = $request->attributes->get('session_id');

            activity('Logout')
                ->causedBy($user)
                ->withProperties([
                    'action'     => 'index',
                    'session_id' => $sessionId,
                ])
                ->log('Logout accessed');

            Log::channel('json_log')->info('Logout accessed', [
                'user_id'    => $user->id,
                'session_id' => $sessionId,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => __('errors.logout_failed')], 500);
        }
    }

    protected function respondWithToken($token)
    {
        $user = auth()->user();

        $user->loadFilteredRolesAndPermissions();


        $allPermissions = $user->getAllPermissions()->pluck('name');

        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => JWTAuth::factory()->getTTL() * 60,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles->pluck('name'),
                'permissions' => $user->permissions->pluck('name'),
                'permissions_all' => $allPermissions,
                'must_change_password' => $user->must_change_password,
            ]
        ]);
    }



    /**
     * @OA\Post(
     * path="/api/login/check-workspaces",
     * summary="Check workspaces associated with an email",
     * tags={"Auth"},
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * required={"email"},
     * @OA\Property(property="email", type="string", format="email", example="user@example.com")
     * )
     * ),
     * @OA\Response(
     * response=200,
     * description="List of workspaces found",
     * @OA\JsonContent(
     * @OA\Property(property="status", type="string", example="success"),
     * @OA\Property(property="count", type="integer", example=2),
     * @OA\Property(
     * property="workspaces",
     * type="array",
     * @OA\Items(
     * @OA\Property(property="id", type="integer", example=1),
     * @OA\Property(property="name", type="string", example="Main Workspace")
     * )
     * )
     * )
     * ),
     * @OA\Response(
     * response=404,
     * description="Email not found",
     * @OA\JsonContent(
     * @OA\Property(property="status", type="string", example="not_found"),
     * @OA\Property(property="message", type="string", example="User not found"),
     * @OA\Property(property="count", type="integer", example=0),
     * @OA\Property(property="workspaces", type="array", @OA\Items())
     * )
     * )
     * )
     */
    public function checkWorkspaces(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $users = User::where('email', $request->email)
            ->with('workspace:id,name')
            ->get(['id', 'email', 'workspace_id']);

        if ($users->isEmpty()) {
            return response()->json([
                'status' => 'not_found',
                'message' => __('errors.user_not_found'),
                'count' => 0,
                'workspaces' => []
            ], 404);
        }

        $workspaces = $users->map(function ($user) {
            return [
                'id'   => $user->workspace_id,
                'name' => $user->workspace ? $user->workspace->name : 'N/A',
            ];
        });

        return response()->json([
            'status' => 'success',
            'count' => $workspaces->count(),
            'workspaces' => $workspaces
        ]);
    }
}
