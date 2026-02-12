<?php

namespace App\Http\Controllers\Api\Users;

use App\Http\Controllers\Controller;
use App\Models\Interview;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Enums\GlobalEnums;
use Illuminate\Support\Facades\Auth;
use OpenApi\Annotations as OA;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;
use App\Http\Resources\UserResource;
use Spatie\Activitylog\Models\Activity;

use Exception;


/**
 * @OA\Schema(
 *     schema="User",
 *     type="object",
 *     title="User",
 *     description="Users management endpoints",
 * )
 */

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:view users')->only(['index']);

        $this->middleware('can:create users')->only(['store']);

        $this->middleware('can:edit users')->only(['update']);

        $this->middleware('can:delete users')->only(['destroy']);
    }

    /**
     * @OA\Get(
     *     path="/api/users",
     *     summary="Retrieve a list of all users",
     *     tags={"Users"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         required=false,
     *         description="Page number",
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         required=false,
     *         description="Number of items per page (default 10)",
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Parameter(
     *         name="filter",
     *         in="query",
     *         required=false,
     *         description="Global filter (searches name, email, role name, and workspace name)",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="sort_by",
     *         in="query",
     *         description="Field to sort by (id, name, email, workspace name)",
     *         required=false,
     *         @OA\Schema(type="string", example="name")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Users retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Users retrieved successfully."),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="data",
     *                     type="array",
     *                     @OA\Items(ref="#/components/schemas/User")
     *                 ),
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(property="per_page", type="integer", example=10),
     *                 @OA\Property(property="total", type="integer", example=25),
     *                 @OA\Property(property="last_page", type="integer", example=3)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden - User does not have 'view users' permission",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="This action is unauthorized.")
     *         )
     *     )
     * )
     */

    public function index(Request $request)
    {
        $authUser = Auth::user();

        $perPage = $request->query('per_page', 10);
        $filter = $request->query('filter');

        $sortBy = $request->query('sort_by');
        $sortDir = $request->query('sort_dir', 'asc');
        $allowedSorts = ['id', 'workspaces', 'name', 'email', 'role'];
        if (!in_array($sortBy, $allowedSorts)) {
            $sortBy = null;
        }

        $usersQuery = User::query()->with('workspace', 'roles', 'permissions');

        //$usersQuery->where('id', '!=', $authUser->id);
        $usersQuery->where('users.id', '!=', $authUser->id);

        if (!empty($filter)) {
            $usersQuery->where(function ($query) use ($filter) {
                $query->whereRaw('LOWER(users.name) LIKE ?', ['%' . strtolower($filter) . '%'])
                    ->orWhereRaw('LOWER(CAST(users.id AS TEXT)) LIKE ?', ["%{$filter}%"])
                    ->orWhereRaw('LOWER(users.email) LIKE ?', ['%' . strtolower($filter) . '%'])
                    ->orWhereHas('workspace', function ($q) use ($filter) {
                        $q->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($filter) . '%']);
                    })
                    ->orWhereHas('roles', function ($q) use ($filter) {
                        $q->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($filter) . '%']);
                    });
            });
        }

        if ($sortBy) {
            switch ($sortBy) {
                case 'workspaces':
                    $usersQuery->leftJoin('workspaces', 'users.workspace_id', '=', 'workspaces.id')
                        ->orderBy('workspaces.name', $sortDir)
                        ->select('users.*');
                    break;

                case 'role':
                    $usersQuery->leftJoin('model_has_roles', function ($join) {
                        $join->on('users.id', '=', 'model_has_roles.model_id')
                            ->where('model_has_roles.model_type', '=', \App\Models\User::class);
                    })
                        ->leftJoin('roles', 'roles.id', '=', 'model_has_roles.role_id')
                        ->orderBy('roles.name', $sortDir)
                        ->select('users.*');
                    break;

                default:
                    $usersQuery->orderBy("users.$sortBy", $sortDir);
            }
        }

        if (!$authUser->hasRole(GlobalEnums::SUPERADMIN->value)) {
            $usersQuery->where('users.workspace_id', $authUser->workspace_id);
        }

        $users = $usersQuery->paginate($perPage);

        $sessionId = $request->attributes->get('session_id');

        activity('users')
            ->causedBy($authUser)
            ->withProperties([
                'action'     => 'index',
                'session_id' => $sessionId,
                'per_page'   => $perPage,
                'filter'     => $filter,
                'sort_by'    => $sortBy,
                'sort_dir'   => $sortDir,
                'total'      => $users->total(),
            ])
            ->log('User list accessed');

        Log::channel('json_log')->info('User list accessed', [
            'user_id'    => $authUser->id,
            'session_id' => $sessionId,
            'per_page'   => $perPage,
            'filter'     => $filter,
            'sort_by'    => $sortBy,
            'sort_dir'   => $sortDir,
            'total'      => $users->total(),
        ]);



        $transformedUsers = UserResource::collection($users->items());

        return response()->json([
            'message' => $this->successMessage('retrieved', true),
            'data' => $transformedUsers,
            'current_page' => $users->currentPage(),
            'last_page' => $users->lastPage(),
            'per_page' => $users->perPage(),
            'total' => $users->total()
        ]);
    }

    /**
     * @OA\Post(
     * path="/api/users",
     * summary="Create a new user and assign initial roles/permissions",
     * tags={"Users"},
     * security={{"bearerAuth":{}}},
     * @OA\RequestBody(
     * required=true,
     * description="User data including optional roles and permissions",
     * @OA\JsonContent(
     * required={"name", "email", "password"},
     * @OA\Property(property="name", type="string", example="John Doe"),
     * @OA\Property(property="email", type="string", format="email", example="john.doe@example.com"),
     * @OA\Property(property="password", type="string", format="password", example="secret_password"),
     * @OA\Property(property="roles", type="array", @OA\Items(type="string", example="candidate"), description="Array of role names to assign"),
     * @OA\Property(property="permissions", type="array", @OA\Items(type="string", example="view_basic_dashboard"), description="Array of direct permission names to assign (optional)"),
     * @OA\Property(property="workspace_id", type="number", example="1")
     * )
     * ),
     * @OA\Response(
     * response=201,
     * description="User created successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="User created successfully."),
     * @OA\Property(property="user", ref="#/components/schemas/User")
     * )
     * ),
     * @OA\Response(
     * response=422,
     * description="Validation error",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="The given data was invalid."),
     * @OA\Property(property="errors", type="object")
     * )
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Unauthenticated.")
     * )
     * ),
     * @OA\Response(
     * response=403,
     * description="Forbidden - User does not have 'create users' permission",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="This action is unauthorized.")
     * )
     * )
     * )
     */
    public function store(Request $request)
    {
        $authUser = Auth::user();

        try {
            $isSuperAdmin = $authUser->hasRole(GlobalEnums::SUPERADMIN->value);
            if ($isSuperAdmin) {
                if (!$request->filled('workspace_id')) {
                    return response()->json([
                        'message' => 'workspace_id is required for superadmin.'
                    ], 422);
                }
                $workspaceId = $request->workspace_id;
            } else {
                $workspaceId = $authUser->workspace_id;
            }

            $request->merge(['email' => Str::lower($request->input('email'))]);

            $request->validate([
                'name' => 'required|string|max:255',
                'email' => [
                    'required',
                    'string',
                    'email',
                    'max:255',
                    Rule::unique('users')->where(function ($query) use ($workspaceId) {
                        return $query->where('workspace_id', $workspaceId);
                    }),
                ],
                'password' => 'required|string|min:8',
                'roles' => 'nullable|array',
                'roles.*' => 'string|exists:roles,name',
                'permissions' => 'nullable|array',
                'permissions.*' => 'string|exists:permissions,name',
                'workspace_id' => $isSuperAdmin ? 'required|exists:workspaces,id' : 'sometimes|nullable',
            ]);

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'workspace_id' => $workspaceId,
            ]);

            if ($request->has('roles')) {
                foreach ($request->roles as $roleName) {
                    $role = Role::where('name', $roleName)
                        ->where('guard_name', 'api')
                        ->where('workspace_id', $workspaceId)
                        ->first();

                    $user->assignRole($role);
                }
            }

            if ($request->has('permissions')) {
                $user->givePermissionTo($request->permissions);
            }

            $sessionId = $request->attributes->get('session_id');


            activity('users')
                ->causedBy($authUser)
                ->performedOn($user)
                ->withProperties([
                    'action'     => 'create',
                    'session_id' => $sessionId,
                    'resource_id' => $user->id,
                ])
                ->log('User create');

            Log::channel('json_log')->info('User create', [
                'user_id'    => $authUser->id,
                'session_id' => $sessionId,
                'resource_id' => $user->id,
            ]);

            $user->load('roles', 'permissions');
            if ($isSuperAdmin) {
                $total = User::where('id', '!=', $authUser->id)
                    ->count();
            } else {
                $total = User::where('workspace_id', $workspaceId)
                    ->where('id', '!=', $authUser->id)
                    ->count();
            }
            return response()->json([
                'message' => $this->successMessage('created'),
                'data' => $user,
                'meta' => compact('total')
            ], 201);
        } catch (\Exception $e) {
            $userId = $authUser ? $authUser->id : 'guest';
            Log::channel('json_log')->error('Failed to create user', [
                'user_id' => $userId,
                'session_id' => $request->attributes->get('session_id'),
                'error_message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'message' => 'An error occurred while creating the user.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Get(
     * path="/api/users/{id}",
     * summary="Retrieve a specific user by ID",
     * tags={"Users"},
     * security={{"bearerAuth":{}}},
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID of the user to retrieve",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     *     response=200,
     *     description="User retrieved successfully",
     *     @OA\JsonContent(
     *         type="object",
     *         @OA\Property(property="message", type="string", example="User retrieved successfully."),
     *         @OA\Property(property="data", ref="#/components/schemas/User")
     *     )
     * ),
     * @OA\Response(
     * response=404,
     * description="User not found",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="No query results for model [App\\Models\\User] 100")
     * )
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Unauthenticated.")
     * )
     * ),
     * @OA\Response(
     * response=403,
     * description="Forbidden - User does not have 'view users' permission",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="This action is unauthorized.")
     * )
     * )
     * )
     */
    public function show($id, Request $request)
    {
        $authUser = Auth::user();
        $userSingle = User::findOrFail($id);

        $isSuperAdmin = $authUser->hasRole(GlobalEnums::SUPERADMIN->value);
        $isAdmin = $authUser->hasRole(GlobalEnums::ADMIN->value);


        if (!$isSuperAdmin && !$isAdmin  && $userSingle->id !== $authUser->id) {
            return response()->json(['message' => __('errors.unauthorized')], 403);
        }

        if ($isSuperAdmin) {
            $userSingle->loadFilteredRolesAndPermissions();
        } else {
            $userSingle->load('roles', 'permissions');
        }

        $sessionId = $request->attributes->get('session_id');

        activity('users')
            ->causedBy($authUser)
            ->withProperties([
                'action'     => 'show',
                'session_id' => $sessionId,
            ])
            ->log('User show');

        Log::channel('json_log')->info('User show', [
            'user_id'    => $authUser->id,
            'session_id' => $sessionId,
        ]);




        return response()->json([
            'message' => $this->successMessage('retrieved'),
            'data' => $userSingle
        ]);
    }

    /**
     * @OA\Put(
     * path="/api/users/{id}",
     * summary="Update an existing user's details, roles, and permissions",
     * tags={"Users"},
     * security={{"bearerAuth":{}}},
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID of the user to update",
     * @OA\Schema(type="integer")
     * ),
     * @OA\RequestBody(
     * required=true,
     * description="User data to update (optional fields can be omitted)",
     * @OA\JsonContent(
     * @OA\Property(property="name", type="string", example="Jane Doe"),
     * @OA\Property(property="email", type="string", format="email", example="jane.doe@example.com"),
     * @OA\Property(property="password", type="string", format="password", example="new_secret_password", description="Leave empty to keep current password"),
     * @OA\Property(property="roles", type="array", @OA\Items(type="string", example="interviewer"), description="Array of role names to sync (replaces existing roles)"),
     * @OA\Property(property="permissions", type="array", @OA\Items(type="string", example="download_report"), description="Array of direct permission names to sync (replaces existing direct permissions)"),
     * @OA\Property(property="workspace_id", type="number", example=1),
     * )
     * ),
     * @OA\Response(
     * response=200,
     * description="User updated successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="User updated successfully."),
     * @OA\Property(property="user", ref="#/components/schemas/User")
     * )
     * ),
     * @OA\Response(
     * response=422,
     * description="Validation error",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="The given data was invalid."),
     * @OA\Property(property="errors", type="object")
     * )
     * ),
     * @OA\Response(
     * response=404,
     * description="User not found",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="No query results for model [App\\Models\\User] 100")
     * )
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Unauthenticated.")
     * )
     * ),
     * @OA\Response(
     * response=403,
     * description="Forbidden - User does not have 'edit users' permission",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="This action is unauthorized.")
     * )
     * )
     * )
     */

    public function update(Request $request, $id)
    {
        $authUser = Auth::user();

        try {
            $isSuperAdmin = $authUser->hasRole(GlobalEnums::SUPERADMIN->value);

            $user = User::findOrFail($id);

            if (!$isSuperAdmin && $user->workspace_id !== $authUser->workspace_id) {
                return response()->json([
                    'message' => __('errors.unauthorized')
                ], 403);
            }

            if ($request->has('email')) {
                $request->merge(['email' => Str::lower($request->input('email'))]);
            }

            $request->validate([
                'name' => 'nullable|string|max:255',
                'email' => [
                    'nullable',
                    'string',
                    'email',
                    'max:255',
                    Rule::unique('users')->ignore($user->id)->where(function ($query) use ($user) {
                        return $query->where('workspace_id', $user->workspace_id);
                    }),
                ],
                'password' => 'nullable|string|min:8',
                'roles' => 'nullable|array',
                'roles.*' => 'string|exists:roles,name',
                'permissions' => 'nullable|array',
                'permissions.*' => 'string|exists:permissions,name',
                'workspace_id' => $isSuperAdmin ? 'nullable|exists:workspaces,id' : 'sometimes|nullable',
            ]);

            try {
                DB::beginTransaction();

                $user->fill($request->only('name', 'email'));

                if ($request->has('password')) {
                    $user->password = Hash::make($request->password);
                }
                if ($isSuperAdmin && $request->filled('workspace_id')) {
                    $user->workspace_id = $request->workspace_id;
                }
                $user->save();

                if ($request->has('roles')) {
                    $rolesToAssign = \Spatie\Permission\Models\Role::whereIn('name', $request->roles)
                        ->where('guard_name', 'api')
                        ->where('workspace_id', $user->workspace_id)
                        ->get();
                    $user->syncRoles($rolesToAssign);
                }

                if ($request->has('permissions')) {
                    $permissionsToAssign = \Spatie\Permission\Models\Permission::whereIn('name', $request->permissions)
                        ->where('guard_name', 'api')
                        ->where('workspace_id', $user->workspace_id)
                        ->get();

                    $user->syncPermissions($permissionsToAssign);
                }

                DB::commit();

                if ($isSuperAdmin) {
                    $user->loadFilteredRolesAndPermissions();
                } else {
                    $user->load('roles', 'permissions');
                }

                $sessionId = $request->attributes->get('session_id');

                activity('users')
                    ->causedBy($authUser)
                    ->performedOn($user)
                    ->withProperties([
                        'action'     => 'update',
                        'session_id' => $sessionId,
                        'resource_id' => $user->id,
                    ])
                    ->log('User update');

                Log::channel('json_log')->info('User update', [
                    'user_id'    => $authUser->id,
                    'session_id' => $sessionId,
                    'resource_id' => $user->id,
                ]);




                return response()->json([
                    'message' => $this->successMessage('updated'),
                    'user' => $user
                ], 200);
            } catch (\Exception $e) {
                DB::rollBack();

                return response()->json([
                    'message' => __('messages.error_updating_user'),
                    'error' => $e->getMessage()
                ], 500);
            }
        } catch (\Exception $e) {
            $userId = $authUser ? $authUser->id : 'guest';
            Log::channel('json_log')->error('Failed to update user', [
                'user_id' => $userId,
                'session_id' => $request->attributes->get('session_id'),
                'error_message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'message' => 'An error occurred while updating the user.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Delete(
     * path="/api/users/{id}",
     * summary="Delete a specific user",
     * tags={"Users"},
     * security={{"bearerAuth":{}}},
     * @OA\Parameter(
     * name="id",
     * in="path",
     * required=true,
     * description="ID of the user to delete",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="User deleted successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="User deleted successfully")
     * )
     * ),
     * @OA\Response(
     * response=404,
     * description="User not found",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="No query results for model [App\\Models\\User] 100")
     * )
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Unauthenticated.")
     * )
     * ),
     * @OA\Response(
     * response=403,
     * description="Forbidden - User does not have 'delete users' permission",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="This action is unauthorized.")
     * )
     * )
     * )
     */
    public function destroy($id, Request $request)
    {
        $authUser = Auth::user();

        try {
            $isSuperAdmin = $authUser->hasRole(GlobalEnums::SUPERADMIN->value);

            $user = User::findOrFail($id);

            if (!$isSuperAdmin && $user->workspace_id !== $authUser->workspace_id) {
                return response()->json([
                    'message' => __('errors.unauthorized')
                ], 403);
            }

            $user->delete();

            $sessionId = $request->attributes->get('session_id');

            activity('users')
                ->causedBy($authUser)
                ->performedOn($user)
                ->withProperties([
                    'action'     => 'delete',
                    'session_id' => $sessionId,
                    'resource_id' => $user->id,
                ])
                ->log('User delete');

            Log::channel('json_log')->info('User delete', [
                'user_id'    => $authUser->id,
                'session_id' => $sessionId,
                'resource_id' => $user->id,
            ]);

            return response()->json([
                'message' => $this->successMessage('deleted'),
            ], 200);
        } catch (\Exception $e) {
            $userId = $authUser ? $authUser->id : 'guest';
            Log::channel('json_log')->error('Failed to delete user', [
                'user_id' => $userId,
                'session_id' => $request->attributes->get('session_id'),
                'error_message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'message' => 'An error occurred while deleting the user.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Put(
     * path="/api/user/password",
     * summary="Update the authenticated user's password",
     * tags={"Users"},
     * security={{"bearerAuth":{}}},
     * @OA\RequestBody(
     * required=true,
     * description="Password change data",
     * @OA\JsonContent(
     * required={"current_password", "new_password", "new_password_confirmation"},
     * @OA\Property(property="current_password", type="string", format="password", example="old_secret_password"),
     * @OA\Property(property="new_password", type="string", format="password", example="very_secret_new_password"),
     * @OA\Property(property="new_password_confirmation", type="string", format="password", example="very_secret_new_password")
     * )
     * ),
     * @OA\Response(
     * response=200,
     * description="Password updated successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Password updated successfully.")
     * )
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Unauthenticated.")
     * )
     * ),
     * @OA\Response(
     * response=422,
     * description="Validation error",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="The given data was invalid."),
     * @OA\Property(property="errors", type="object", example={"current_password": {"The current password is incorrect."}, "new_password": {"The new password confirmation does not match."}})
     * )
     * )
     * )
     */
    public function changePassword(Request $request)
    {
        $authUser = Auth::user();

        $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => [__('validation.current_password.current_password_incorrect')],
            ]);
        }

        $user->password = Hash::make($request->new_password);
        if ($user->must_change_password) {
            $user->must_change_password = false;
        }
        $user->save();

        $sessionId = $request->attributes->get('session_id');

        activity('users')
            ->causedBy($authUser)
            ->performedOn($user)
            ->withProperties([
                'action'     => 'change password',
                'session_id' => $sessionId,
                'resource_id' => $user->id,
            ])
            ->log('User change password');

        Log::channel('json_log')->info('User change password', [
            'user_id'    => $authUser->id,
            'session_id' => $sessionId,
            'resource_id' => $user->id,
        ]);

        return response()->json([
            'message' => $this->successMessage('password_updated')
        ], 200);
    }

    /**
     * @OA\Put(
     * path="/api/user/profile",
     * summary="Update the authenticated user's name and email",
     * tags={"Users"},
     * security={{"bearerAuth":{}}},
     * @OA\RequestBody(
     * required=true,
     * description="User's profile data to update",
     * @OA\JsonContent(
     * required={"name", "email"},
     * @OA\Property(property="name", type="string", example="New User Name"),
     * @OA\Property(property="email", type="string", format="email", example="new.email@example.com")
     * )
     * ),
     * @OA\Response(
     * response=200,
     * description="Profile updated successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Profile updated successfully."),
     * @OA\Property(property="user", ref="#/components/schemas/User")
     * )
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Unauthenticated.")
     * )
     * ),
     * @OA\Response(
     * response=422,
     * description="Validation error",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="The given data was invalid."),
     * @OA\Property(property="errors", type="object", example={"email": {"The email has already been taken."}})
     * )
     * )
     * )
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $request->merge(['email' => Str::lower($request->input('email'))]);
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->where(function ($query) use ($user, $request) {
                    return $query->where('id', '!=', $user->id)
                        ->whereRaw('LOWER(email) = ?', [Str::lower($request->email)]);
                }),
            ],
        ]);

        try {
            DB::beginTransaction();

            $user->fill($request->only('name', 'email'));
            $user->save();

            $user->load('roles', 'permissions');

            DB::commit();

            $sessionId = $request->attributes->get('session_id');

            activity('users')
                ->causedBy($user)
                ->performedOn($user)
                ->withProperties([
                    'action'     => 'update profile',
                    'session_id' => $sessionId,
                    'resource_id' => $user->id,
                ])
                ->log('User update profile');

            Log::channel('json_log')->info('User update profile', [
                'user_id'    => $user->id,
                'session_id' => $sessionId,
                'resource_id' => $user->id,
            ]);


            return response()->json([
                'message' => $this->successMessage('profile_updated'),
                'user' => $user
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating user profile: ' . $e->getMessage());

            return response()->json([
                'message' => __('errors.error_updating_profile'),
                'error' => $e->getMessage()
            ], 500);
        }
    }



    /**
     * @OA\Get(
     * path="/api/users/external-credentials",
     * summary="Get current user credentials for external AI service",
     * tags={"Users"},
     * security={{"bearerAuth":{}}},
     * @OA\Response(
     * response=200,
     * description="Credentials retrieved successfully",
     * @OA\JsonContent(
     * type="object",
     * @OA\Property(property="email", type="string", example="user@example.com"),
     * @OA\Property(property="password_hash", type="string", example="$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi"),
     * @OA\Property(property="workspace_id", type="integer", example=1)
     * )
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Unauthenticated.")
     * )
     * )
     * )
     */

    public function getExternalCredentials()
    {
        $user = Auth::user();

        // Verificamos si es un candidato (opcional, según tu lógica)
        // if (!$user->hasRole('candidate')) { ... }

        return response()->json([
            'email' => $user->email,
            'password_hash' => $user->password, // El hash de Laravel que el backend de IA espera
            'workspace_id' => $user->workspace_id
        ]);
    }
}







/**
 * @OA\Schema(
 * schema="User",
 * title="User",
 * description="User model",
 * @OA\Property(property="id", type="integer", readOnly=true, example=1),
 * @OA\Property(property="name", type="string", example="Test User"),
 * @OA\Property(property="email", type="string", format="email", example="test@example.com"),
 * @OA\Property(property="email_verified_at", type="string", format="date-time", nullable=true, example="2023-01-01T12:00:00.000000Z"),
 * @OA\Property(property="created_at", type="string", format="date-time", readOnly=true, example="2023-01-01T12:00:00.000000Z"),
 * @OA\Property(property="updated_at", type="string", format="date-time", readOnly=true, example="2023-01-01T12:00:00.000000Z"),
 * @OA\Property(
 * property="roles",
 * type="array",
 * @OA\Items(
 * type="object",
 * @OA\Property(property="id", type="integer", example=1),
 * @OA\Property(property="name", type="string", example="admin"),
 * @OA\Property(property="guard_name", type="string", example="api")
 * ),
 * description="Roles assigned to the user"
 * ),
 * @OA\Property(
 * property="permissions",
 * type="array",
 * @OA\Items(
 * type="object",
 * @OA\Property(property="id", type="integer", example=1),
 * @OA\Property(property="name", type="string", example="view_dashboard"),
 * @OA\Property(property="guard_name", type="string", example="api")
 * ),
 * description="Direct permissions assigned to the user"
 * )
 * )
 */
