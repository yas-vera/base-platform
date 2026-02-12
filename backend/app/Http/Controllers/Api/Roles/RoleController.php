<?php

namespace App\Http\Controllers\Api\Roles;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Enums\GlobalEnums;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Models\Workspaces;
use App\Http\Resources\RoleResource;
use App\Http\Resources\PermissionResource;
use Illuminate\Validation\Rule;



/**
 * @OA\Tag(
 *     name="Roles",
 *     description="Role management endpoints"
 * )
 */
class RoleController extends Controller
{


    public function __construct()
    {

        $this->middleware('can:view roles')->only(['index', 'show']);


        $this->middleware('can:create roles')->only(['store']);


        $this->middleware('can:edit roles')->only(['update']);


        $this->middleware('can:delete roles')->only(['destroy']);

        $this->middleware('can:assign permissions to roles')->only(['updatePermissions']);
    }



    /**
     * @OA\Get(
     *     path="/api/roles",
     *     operationId="getRoles",
     *     tags={"Roles"},
     *     summary="Get paginated list of roles with filtering and sorting",
     *     description="Returns a paginated list of roles. Supports filtering by role name, workspace name and permissions. Superadmins can filter by workspace ID.",
     *     security={{"bearerAuth":{}}},
     *
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Items per page",
     *         required=false,
     *         @OA\Schema(type="integer", example=10)
     *     ),
     *     @OA\Parameter(
     *         name="filter",
     *         in="query",
     *         description="Global filter by id, name, workspace, permissions",
     *         required=false,
     *         @OA\Schema(type="string", example="admin")
     *     ),
     *     @OA\Parameter(
     *         name="sort_by",
     *         in="query",
     *         description="Field to sort by (id, name, workspaces)",
     *         required=false,
     *         @OA\Schema(type="string", example="name")
     *     ),
     *     @OA\Parameter(
     *         name="sort_dir",
     *         in="query",
     *         description="Sort direction (asc or desc)",
     *         required=false,
     *         @OA\Schema(type="string", enum={"asc", "desc"}, example="asc")
     *     ),
     *     @OA\Parameter(
     *         name="workspace_id",
     *         in="query",
     *         description="Filter roles by workspace_id (only for superadmins)",
     *         required=false,
     *         @OA\Schema(type="integer", example=2)
     *     ),
     *     @OA\Response(response=200, description="List of roles")
     * )
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $perPage = $request->query('per_page', 10);
        $filter = $request->query('filter');

        $sortBy = $request->query('sort_by');
        $sortDir = $request->query('sort_dir', 'asc');
        $allowedSorts = ['id', 'workspaces', 'name', 'permissions'];
        if (!in_array($sortBy, $allowedSorts)) {
            $sortBy = null;
        }

        $rolesQuery = Role::query()->with(['permissions', 'workspace'])->withCount('users');

        $requestedWorkspaceId = $request->query('workspace_id');

        if ($user->hasRole(GlobalEnums::SUPERADMIN->value)) {
            if ($requestedWorkspaceId) {
                $rolesQuery->where('workspace_id', $requestedWorkspaceId);
            }
        } else {
            $userWorkspaceId = $user->workspace_id;
            if ($userWorkspaceId) {
                $rolesQuery->where('workspace_id', $userWorkspaceId);
            } else {
                return response()->json([
                    'message' => $this->errorMessage('Unauthorized', __('errors.workspace_not_assigned')),
                    'data' => []
                ], 403);
            }
        }

        if (!empty($filter)) {
            $rolesQuery->where(function ($q) use ($filter) {
                $filter = strtolower($filter);
                $q->whereRaw('LOWER(CAST(id AS TEXT)) LIKE ?', ["%{$filter}%"])
                    ->orWhereRaw('LOWER(name) LIKE ?', ["%{$filter}%"])
                    ->orWhereHas('workspace', function ($q) use ($filter) {
                        $q->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($filter) . '%']);
                    })
                    ->orWhereHas('permissions', function ($q) use ($filter) {
                        $q->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($filter) . '%']);
                    });
            });
        }

        if ($sortBy) {
            switch ($sortBy) {
                case 'workspaces':
                    $rolesQuery->leftJoin('workspaces', 'roles.workspace_id', '=', 'workspaces.id')
                        ->orderBy('workspaces.name', $sortDir)
                        ->select('roles.*');
                    break;
                case 'permissions':
                    $rolesQuery->leftJoin('role_has_permissions', 'roles.id', '=', 'role_has_permissions.role_id')
                        ->leftJoin('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->orderBy('permissions.name', $sortDir)
                        ->select('roles.*');
                    break;
                default:
                    $rolesQuery->orderBy("roles.$sortBy", $sortDir);
            }
        }

        $roles = $rolesQuery->paginate($perPage);

        $roles->getCollection()->transform(function ($role) {
            $role->is_in_use = $role->users_count > 0;
            unset($role->users_count);
            return $role;
        });

        $sessionId = $request->attributes->get('session_id');

        activity('roles')
            ->causedBy($user)
            ->withProperties([
                'action'     => 'index',
                'session_id' => $sessionId,
                'per_page'   => $perPage,
                'filter'     => $filter,
                'sort_by'    => $sortBy,
                'sort_dir'   => $sortDir,
                'total'      => $roles->total(),
            ])
            ->log('Role list accessed');

        Log::channel('json_log')->info('Role list accessed', [
            'user_id'    => $user->id,
            'session_id' => $sessionId,
            'per_page'   => $perPage,
            'filter'     => $filter,
            'sort_by'    => $sortBy,
            'sort_dir'   => $sortDir,
            'total'      => $roles->total(),
        ]);

        return response()->json([
            'message' => $this->successMessage('retrieved', true),
            'data' => RoleResource::collection($roles),
            'current_page' => $roles->currentPage(),
            'last_page' => $roles->lastPage(),
            'per_page' => $roles->perPage(),
            'total' => $roles->total()
        ]);
    }
    /**
     * @OA\Post(
     *     path="/api/roles",
     *     tags={"Roles"},
     *     security={{"bearerAuth":{}}},
     *     summary="Create a new role",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name","guard_name"},
     *             @OA\Property(property="name", type="string", example="admin"),
     *             @OA\Property(property="guard_name", type="string", example="api"),
     *             @OA\Property(
     *                 property="workspace_id", 
     *                 type="integer", 
     *                 example=1,
     *                 description="Required for superadmin, ignored for regular admin"
     *             ),
     *             @OA\Property(
     *                 property="permissions",
     *                 type="array",
     *                 @OA\Items(type="string", example="view users"),
     *                 description="Optional array of permission names to assign"
     *             )
     *         )
     *     ),
     *     @OA\Response(response=201, description="Role created successfully"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        try {

            $isSuperAdmin = $user->hasRole(GlobalEnums::SUPERADMIN->value);

            $validator = Validator::make($request->all(), [
                'name' => [
                    'required',
                    'string',
                    Rule::unique('roles')->where(function ($query) use ($request, $isSuperAdmin, $user) {
                        return $query->where(
                            'workspace_id',
                            $isSuperAdmin
                                ? $request->workspace_id
                                : $user->workspace_id
                        );
                    })
                ],
                'guard_name' => 'required|string|in:api',
                'workspace_id' => [
                    $isSuperAdmin ? 'required' : 'nullable',
                    'exists:workspaces,id',
                    function ($attribute, $value, $fail) use ($isSuperAdmin, $user) {
                        if (!$isSuperAdmin && $value !== null && $value != $user->workspace_id) {
                            $fail(__('errors.workspace_permission'));
                        }
                    }
                ],
                'permissions' => 'sometimes|array',
                'permissions.*' => 'string|exists:permissions,name'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => implode(' ', $validator->errors()->all()),
                    'errors' => $validator->errors()
                ], 422);
            }

            if (strtolower($request->name) === GlobalEnums::SUPERADMIN->value) {
                return response()->json([
                    'message' => __('errors.role_name_reserved', ['role' => GlobalEnums::SUPERADMIN->value]),
                ], 403);
            }

            $workspaceId = $isSuperAdmin ? $request->workspace_id : $user->workspace_id;

            $role = Role::create([
                'name' => Str::lower($request->name),
                'guard_name' => 'api',
                'workspace_id' => $workspaceId
            ]);

            if ($request->filled('permissions')) {
                $validPermissions = Permission::whereIn('name', $request->permissions)
                    ->when(!$isSuperAdmin, function ($query) use ($workspaceId) {
                        return $query->where('workspace_id', $workspaceId);
                    })
                    ->pluck('name')
                    ->toArray();

                $role->syncPermissions($validPermissions);
            }

            $sessionId = $request->attributes->get('session_id');

            activity('roles')
                ->causedBy($user)
                ->performedOn($role)
                ->withProperties([
                    'action'     => 'create',
                    'session_id' => $sessionId,
                    'resource_id' => $role->id,
                ])
                ->log('Role create');

            Log::channel('json_log')->info('Role create', [
                'user_id'    => $user->id,
                'session_id' => $sessionId,
                'resource_id' => $role->id,
            ]);
            if($isSuperAdmin){
               $total = Role::count(); 
            }else{
                $total = Role::where('workspace_id', $workspaceId)->count();
            }
            return response()->json([
                'message' => $this->successMessage('created'),
                'data' => $role->load('permissions'),
                'meta' => compact('total')
            ], 201);
        } catch (\Exception $e) {
            $userId = $user ? $user->id : 'guest';
            Log::channel('json_log')->error('Failed to create role', [
                'user_id' => $userId,
                'session_id' => $request->attributes->get('session_id'),
                'error_message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'message' => 'An error occurred while deleting the role.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    /**
     * @OA\Get(
     *     path="/api/roles/{id}",
     *     tags={"Roles"},
     *     security={{"bearerAuth":{}}},
     *     summary="Get a specific role by ID",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Role retrieved successfully"),
     *     @OA\Response(response=404, description="Role not found")
     * )
     */
    public function show($id, Request $request)
    {
        $user = Auth::user();
        $role = Role::with('permissions')->findOrFail($id);
        if (!$user->hasRole(GlobalEnums::SUPERADMIN->value) && $role->workspace_id !== $user->workspace_id) {
            return response()->json(['message' => __('errors.unauthorized')], 403);
        }

        $sessionId = $request->attributes->get('session_id');

        activity('roles')
            ->causedBy($user)
            ->withProperties([
                'action'     => 'index',
                'session_id' => $sessionId,
            ])
            ->log('Role show');

        Log::channel('json_log')->info('Role show', [
            'user_id'    => $user->id,
            'session_id' => $sessionId,
        ]);


        return response()->json([
            'message' => $this->successMessage('retrieved'),
            'data' => $role
        ]);
    }
    /**
     * @OA\Put(
     *     path="/api/roles/{id}",
     *     tags={"Roles"},
     *     security={{"bearerAuth":{}}},
     *     summary="Update an existing role",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Role ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "guard_name"},
     *             @OA\Property(property="name", type="string", example="administrator"),
     *             @OA\Property(property="guard_name", type="string", example="api")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Role updated successfully"),
     *     @OA\Response(response=404, description="Role not found"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */

    public function update(Request $request, $id)
    {
        $user = Auth::user();

        try {
            $request->merge(['name' => Str::lower($request->input('name'))]);
            $validatedData = $request->validate([
                'name' => 'required|string',
                'guard_name' => 'required|string',
                'permissions' => 'required|array|min:1',
                'permissions.*' => 'string|exists:permissions,name,guard_name,' . $request->input('guard_name'),
            ]);


            $role = Role::findOrFail($id);
            $isSuperAdmin = $user->hasRole(GlobalEnums::SUPERADMIN->value);

            if (!$isSuperAdmin && $role->workspace_id !== $user->workspace_id) {
                return response()->json(['message' => __('errors.unauthorized')], 403);
            }

            if (strtolower($role->name) === GlobalEnums::SUPERADMIN->value) {
                return response()->json([
                    'message' => __('errors.role_name_reserved', ['role' => GlobalEnums::SUPERADMIN->value]),
                ], 403);
            }

            if (
                strtolower($validatedData['name']) === GlobalEnums::SUPERADMIN->value &&
                !$isSuperAdmin
            ) {
                return response()->json([
                    'message' => __('errors.role_name_reserved', ['role' => GlobalEnums::SUPERADMIN->value]),
                ], 403);
            }

            $existingRole = Role::where('name', $validatedData['name'])
                ->where('workspace_id', $user->workspace_id)
                ->where('id', '!=', $role->id)
                ->first();

            if ($existingRole) {
                return response()->json([
                    'message' => __('messages.role_exists')
                ], 422);
            }


            $role->update($validatedData);

            $requestedPermissions = $validatedData['permissions'];


            $allowedPermissions = Permission::query()
                ->when(!$isSuperAdmin, function ($query) use ($user) {

                    $query->where('workspace_id', $user->workspace_id);
                })
                ->pluck('name')
                ->toArray();

            $permissionsToSync = array_intersect($requestedPermissions, $allowedPermissions);

            try {
                $role->syncPermissions($permissionsToSync);
            } catch (\Spatie\Permission\Exceptions\PermissionDoesNotExist $e) {

                return response()->json([
                    'message' => __('errors.permission_sync_failed')
                ], 422);
            } catch (\Exception $e) {
                return response()->json([
                    'message' => __('errors.internal_permission_sync_error')
                ], 500);
            }

            $role->load('permissions');

            $sessionId = $request->attributes->get('session_id');

            activity('roles')
                ->causedBy($user)
                ->performedOn($role)
                ->withProperties([
                    'action'     => 'update',
                    'session_id' => $sessionId,
                    'resource_id' => $role->id,
                ])
                ->log('Role update');

            Log::channel('json_log')->info('Role update', [
                'user_id'    => $user->id,
                'session_id' => $sessionId,
                'resource_id' => $role->id,
            ]);


            return response()->json([
                'message' => $this->successMessage('retrieved'),
                'data' => $role
            ]);
        } catch (\Exception $e) {
            $userId = $user ? $user->id : 'guest';
            Log::channel('json_log')->error('Failed to update role', [
                'user_id' => $userId,
                'session_id' => $request->attributes->get('session_id'),
                'error_message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'message' => 'An error occurred while updating the role.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }



    /**
     * @OA\Delete(
     *     path="/api/roles/{id}",
     *     tags={"Roles"},
     *     security={{"bearerAuth":{}}},
     *     summary="Delete a role",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Role deleted successfully"),
     *     @OA\Response(response=404, description="Role not found")
     * )
     */
    public function destroy($id, Request $request)
    {
        $user = Auth::user();

        try {
            $role = Role::findOrFail($id);

            if (!$user->hasRole(GlobalEnums::SUPERADMIN->value) && $role->workspace_id !== $user->workspace_id) {
                return response()->json(['message' => __('errors.unauthorized')], 403);
            }
            if (strtolower($role->name) === GlobalEnums::SUPERADMIN->value) {
                return response()->json([
                    'message' =>  __('errors.role_name_reserved', ['role' => GlobalEnums::SUPERADMIN->value]),
                ], 403);
            }

            if ($role->users()->exists()) {
                return response()->json([
                    'message' => __('errors.role_in_use', ['role' => $role->name]),
                ], 403);
            }

            $role->delete();

            $sessionId = $request->attributes->get('session_id');

            activity('roles')
                ->causedBy($user)
                ->performedOn($role)
                ->withProperties([
                    'action'     => 'delete',
                    'session_id' => $sessionId,
                    'resource_id' => $role->id,
                ])
                ->log('Role deleted');

            Log::channel('json_log')->info('Role deleted', [
                'user_id'    => $user->id,
                'session_id' => $sessionId,
                'resource_id' => $role->id,
            ]);

            return response()->json([
                'message' => $this->successMessage('deleted'),
            ]);
            
        } catch (\Exception $e) {
            $userId = $user ? $user->id : 'guest';
            Log::channel('json_log')->error('Failed to delete role', [
                'user_id' => $userId,
                'session_id' => $request->attributes->get('session_id'),
                'error_message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'message' => 'An error occurred while deleting the role.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    /**
     * @OA\Put(
     *     path="/api/roles/{id}/permissions",
     *     tags={"Roles"},
     *     security={{"bearerAuth":{}}},
     *     summary="Update permissions of a role",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"permissions"},
     *             @OA\Property(property="permissions", type="array", @OA\Items(type="string"), example={"edit_users", "delete_posts"})
     *         )
     *     ),
     *     @OA\Response(response=200, description="Permissions updated successfully"),
     *     @OA\Response(response=404, description="Role not found")
     * )
     */
    public function updatePermissions(Request $request, $id)
    {
        $user = Auth::user();
        $role = Role::findOrFail($id);

        $request->validate([
            'permissions' => 'present|array',
            'permissions.*' => 'string'
        ]);
        if (!$user->hasRole(GlobalEnums::SUPERADMIN->value) && $role->workspace_id !== $user->workspace_id) {
            return response()->json(['message' => __('errors.unauthorized')], 403);
        }
        $allowedPermissions = Permission::query()
            ->when(!$user->hasRole(GlobalEnums::SUPERADMIN->value), function ($query) use ($user) {
                $query->where('workspace_id', $user->workspace_id);
            })
            ->pluck('name')
            ->toArray();
        $validPermissions = array_intersect($request->permissions, $allowedPermissions);
        $role->syncPermissions($validPermissions);

        $sessionId = $request->attributes->get('session_id');

        activity('roles')
            ->causedBy($user)
            ->performedOn($role)
            ->withProperties([
                'action'     => 'update',
                'session_id' => $sessionId,
                'resource_id' => $role->id,
            ])
            ->log('Role permission update');

        Log::channel('json_log')->info('Role permission update', [
            'user_id'    => $user->id,
            'session_id' => $sessionId,
            'resource_id' => $role->id,
        ]);

        return response()->json([
            'message' => $this->successMessage('updated'),
            'permissions' => $role->permissions
        ]);
    }


    /**
     * @OA\Get(
     * path="/api/roles/by-workspace/{workspace_id}",
     * tags={"Roles"},
     * summary="Get roles and permissions filtered by workspace for Superadmin",
     * description="Allows a Superadmin to retrieve roles and permissions associated with a specific workspace ID. This is typically used for user management where a Superadmin assigns roles/permissions within a selected workspace.",
     * security={{"bearerAuth":{}}},
     * @OA\Parameter(
     * name="workspace_id",
     * in="path",
     * required=true,
     * description="ID of the workspace to filter roles and permissions by.",
     * @OA\Schema(
     * type="integer",
     * format="int64",
     * example=1
     * )
     * ),
     * @OA\Response(
     * response=200,
     * description="Roles and permissions retrieved successfully.",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Data retrieved successfully."),
     * @OA\Property(property="data", type="object",
     * @OA\Property(property="workspace", type="object",
     * @OA\Property(property="id", type="integer", example=1),
     * @OA\Property(property="name", type="string", example="Main Company Workspace")
     * ),
     * @OA\Property(property="roles", type="array", @OA\Items(ref="#/components/schemas/RoleResource")),
     * @OA\Property(property="permissions", type="array", @OA\Items(ref="#/components/schemas/PermissionResource"))
     * )
     * )
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated. JWT token is missing or invalid."
     * ),
     * @OA\Response(
     * response=403,
     * description="Unauthorized. Only superadmins can access this resource.",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Access denied. Only superadmin can access this resource.")
     * )
     * ),
     * @OA\Response(
     * response=404,
     * description="Workspace not found.",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Workspace not found.")
     * )
     * )
     * )
     */
    public function getRolesAndPermissionsByWorkspace(int $workspace_id, Request $request)
    {
        $user = Auth::user();

        if (!$user->hasRole(GlobalEnums::SUPERADMIN->value)) {
            return response()->json([
                'message' => __('errors.unauthorized')
            ], 403);
        }

        $workspace = Workspaces::find($workspace_id);
        if (!$workspace) {
            return response()->json([
                'message' => __('errors.workspaces_notfound')
            ], 404);
        }

        $roles = Role::with('permissions')
            ->where('workspace_id', $workspace_id)
            ->get();

        $permissions = Permission::where('workspace_id', $workspace_id)->get();

        $sessionId = $request->attributes->get('session_id');

        activity('roles')
            ->causedBy($user)
            ->withProperties([
                'action'     => 'get roles',
                'session_id' => $sessionId,
            ])
            ->log('Role and permisssion by workspaces');

        Log::channel('json_log')->info('Role and permisssion by workspaces', [
            'user_id'    => $user->id,
            'session_id' => $sessionId,
        ]);

        return response()->json([
            'message' => $this->successMessage('retrieved', true),
            'data' => [
                'workspace' => [
                    'id' => $workspace->id,
                    'name' => $workspace->name,
                ],
                'roles' => RoleResource::collection($roles),
                'permissions' => PermissionResource::collection($permissions)
            ]
        ]);
    }
}
