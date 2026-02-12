<?php

namespace App\Http\Controllers\Api\Permissions;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
// use Spatie\Permission\Models\Permission;
use App\Models\Permission;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Enums\GlobalEnums;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Models\Workspaces;
use App\Http\Resources\PermissionResource;
use Illuminate\Support\Facades\DB;


/**
 * @OA\Tag(
 *     name="Permissions",
 *     description="Permission management endpoints"
 * )
 */
class PermissionController extends Controller
{

    public function __construct()
    {
        // Permisos para ver permisos (index y show)
        // $this->middleware('can:assign permissions')->only(['index', 'show']);

        $this->middleware('can:assign permissions')->only(['store']);

        $this->middleware('can:assign permissions')->only(['update']);

        $this->middleware('can:assign permissions')->only(['destroy']);
    }

    /**
     * @OA\Get(
     *     path="/api/permissions",
     *     operationId="getPermissions",
     *     tags={"Permissions"},
     *     summary="Get paginated list of permissions with filtering and sorting",
     *     description="Returns a paginated list of permissions. Supports filtering by id, name, workspace name, created_at, updated_at, and sorting.",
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
     *         description="Global filter applied to id, name, workspace name",
     *         required=false,
     *         @OA\Schema(type="string", example="admin")
     *     ),
     *     @OA\Parameter(
     *         name="sort_by",
     *         in="query",
     *         description="Field to sort by (id, name, workspaces, created_at, updated_at)",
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
     *     @OA\Response(response=200, description="List of permissions")
     * )
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $perPage = $request->query('per_page', 10);
        $filter = $request->query('filter');

        $sortBy = $request->query('sort_by');
        $sortDir = $request->query('sort_dir', 'asc');
        $allowedSorts = ['id', 'name', 'workspaces', 'created_at', 'updated_at'];
        if (!in_array($sortBy, $allowedSorts)) {
            $sortBy = null;
        }
        $query = Permission::query()->with(['workspace', 'roles']);

        if (!empty($filter)) {
            $query->where(function ($q) use ($filter) {
                $filter = strtolower($filter);
                $q->whereRaw('LOWER(CAST(id AS TEXT)) LIKE ?', ["%{$filter}%"])
                    ->orWhereRaw('LOWER(name) LIKE ?', ["%{$filter}%"])
                    ->orWhereHas('workspace', function ($q) use ($filter) {
                        $q->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($filter) . '%']);
                    });
                // ->orWhereRaw('TO_CHAR(created_at, \'YYYY-MM-DD HH24:MI:SS\') LIKE ?', ["%{$filter}%"])
                // ->orWhereRaw('TO_CHAR(updated_at, \'YYYY-MM-DD HH24:MI:SS\') LIKE ?', ["%{$filter}%"]);
            });
        }

        if (!$user->hasRole(GlobalEnums::SUPERADMIN->value)) {
            $query->where('workspace_id', $user->workspace_id);
        }

        if ($sortBy) {
            switch ($sortBy) {
                case 'workspaces':
                    $query->leftJoin('workspaces', 'permissions.workspace_id', '=', 'workspaces.id')
                        ->orderBy('workspaces.name', $sortDir)
                        ->select('permissions.*');
                    break;

                default:
                    $query->orderBy("permissions.$sortBy", $sortDir);
            }
        }

        $permissions = $query->paginate($perPage);

        $sessionId = $request->attributes->get('session_id');

        activity('permissions')
            ->causedBy($user)
            ->withProperties([
                'action'     => 'index',
                'session_id' => $sessionId,
                'per_page'   => $perPage,
                'filter'     => $filter,
                'sort_by'    => $sortBy,
                'sort_dir'   => $sortDir,
                'total'      => $permissions->total(),
            ])
            ->log('Permissions list accessed');

        Log::channel('json_log')->info('Permissions list accessed', [
            'user_id'    => $user->id,
            'session_id' => $sessionId,
            'per_page'   => $perPage,
            'filter'     => $filter,
            'sort_by'    => $sortBy,
            'sort_dir'   => $sortDir,
            'total'      => $permissions->total(),
        ]);


        return response()->json([
            'message' => $this->successMessage('retrieved', true),
            'data' => PermissionResource::collection($permissions),
            'current_page' => $permissions->currentPage(),
            'last_page' => $permissions->lastPage(),
            'per_page' => $permissions->perPage(),
            'total' => $permissions->total()
        ]);
    }
    /**
     * @OA\Post(
     *     path="/api/permissions",
     *     tags={"Permissions"},
     *     security={{"bearerAuth":{}}},
     *     summary="Create a new permission",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name","guard_name"},
     *             @OA\Property(property="name", type="string", example="view roles"),
     *              @OA\Property(property="guard_name", type="string", example="api"),
     *         )
     *     ),
     *     @OA\Response(response=201, description="Permission created successfully"),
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
                    Rule::unique('permissions')->where(function ($query) use ($request, $isSuperAdmin, $user) {
                        return $query->where(
                            'workspace_id',
                            $isSuperAdmin ? $request->workspace_id : $user->workspace_id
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
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => implode(' ', $validator->errors()->all()),
                    'errors' => $validator->errors()
                ], 422);
            }

            $workspaceId = (int) ($isSuperAdmin ? $request->workspace_id : $user->workspace_id);
            $name = Str::lower($request->name);
            $guard = $request->guard_name ?? 'api';

            // Crear/obtener permiso scoped al workspace en una transacción
            $permission = null;
            DB::beginTransaction();
            try {
                $permission = Permission::firstOrCreate(
                    ['name' => $name, 'workspace_id' => $workspaceId],
                    ['guard_name' => $guard, 'display_name' => $request->get('display_name')]
                );
                DB::commit();
            } catch (\Illuminate\Database\QueryException $ex) {
                DB::rollBack();
                // Posible race condition si dos requests crean el mismo permiso simultáneamente
                // Intentar obtenerlo de nuevo
                $permission = Permission::where('name', $name)
                    ->where('workspace_id', $workspaceId)
                    ->first();

                if (!$permission) {
                    throw $ex;
                }
            }

            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

            return response()->json([
                'message' => $this->successMessage('created'),
                'data' => $permission
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while creating the permission',
                'error' => $e->getMessage(),
            ], 500);
        }
    }




    /**
     * @OA\Get(
     *     path="/api/permissions/{id}",
     *     tags={"Permissions"},
     *     security={{"bearerAuth":{}}},
     *     summary="Get a specific permission by ID",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Permission retrieved successfully"),
     *     @OA\Response(response=404, description="Permission not found")
     * )
     */
    public function show($id, Request $request)
    {
        $user = Auth::user();
        $permission = Permission::findOrFail($id);

        if (!$user->hasRole(GlobalEnums::SUPERADMIN->value) && $permission->workspace_id !== $user->workspace_id) {
            return response()->json(['message' => __('errors.unauthorized')], 403);
        }

        $sessionId = $request->attributes->get('session_id');

        activity('permissions')
            ->causedBy($user)
            ->withProperties([
                'action'     => 'show',
                'session_id' => $sessionId,
            ])
            ->log('Permissions show');

        Log::channel('json_log')->info('Permissions show', [
            'user_id'    => $user->id,
            'session_id' => $sessionId,
        ]);

        return response()->json([
            'message' => $this->successMessage('retrieved'),
            'data' => $permission
        ]);
    }
    /**
     * @OA\Put(
     *     path="/api/permissions/{id}",
     *     tags={"Permissions"},
     *     security={{"bearerAuth":{}}},
     *     summary="Update an existing permission",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Permission ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "guard_name"},
     *             @OA\Property(property="name", type="string", example="view users"),
     *             @OA\Property(property="guard_name", type="string", example="api")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Permission updated successfully"),
     *     @OA\Response(response=404, description="Permission not found"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function update(Request $request, $id)
    {
        $user = Auth::user();

        try {
            $isSuperAdmin = $user->hasRole(GlobalEnums::SUPERADMIN->value);
            $permission = Permission::findOrFail($id);
            $workspaceId = $user->workspace_id;
            if (!$user->hasRole(GlobalEnums::SUPERADMIN->value) && $permission->workspace_id !== $workspaceId) {
                return response()->json(['message' => __('errors.unauthorized')], 403);
            }

            $request->merge(['name' => Str::lower($request->input('name'))]);

            $validationWorkspaceId = $user->hasRole(GlobalEnums::SUPERADMIN->value) ? $request->input('workspace_id') : $user->workspace_id;


            $validator = Validator::make($request->all(), [
                'name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('permissions')->ignore($id)->where(function ($query) use ($validationWorkspaceId) {
                        return $query->where('workspace_id', $validationWorkspaceId);
                    }),
                ],
                'guard_name' => 'required|string|max:255', // Añadido max:255 para consistencia
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => __('messages.permission_exists'),
                    'errors' => $validator->errors()
                ], 422);
            }

            $permission->update([
                'name' => $request->name,
                'guard_name' => $request->guard_name
            ]);

            $sessionId = $request->attributes->get('session_id');

            activity('permissions')
                ->causedBy($user)
                ->performedOn($permission)
                ->withProperties([
                    'action'     => 'update',
                    'session_id' => $sessionId,
                    'resource_id' => $permission->id,
                ])
                ->log('Permissions update');

            Log::channel('json_log')->info('Permissions update', [
                'user_id'    => $user->id,
                'session_id' => $sessionId,
                'resource_id' => $permission->id,
            ]);


            return response()->json([
                'message' => $this->successMessage('updated'),
                'data' => $permission
            ]);
        } catch (\Exception $e) {
            $userId = $user ? $user->id : 'guest';
            Log::channel('json_log')->error('Failed to update permission', [
                'user_id' => $userId,
                'session_id' => $request->attributes->get('session_id'),
                'error_message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'message' => 'An error occurred while updating the permission',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    /**
     * @OA\Delete(
     *     path="/api/permissions/{id}",
     *     tags={"Permissions"},
     *     security={{"bearerAuth":{}}},
     *     summary="Delete a permission",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="Permission deleted successfully"),
     *     @OA\Response(response=404, description="Permission not found")
     * )
     */
    public function destroy($id, Request $request)
    {
        $user = Auth::user();

        try {
            $permission = Permission::findOrFail($id);

            if (!$user->hasRole(GlobalEnums::SUPERADMIN->value) && $permission->workspace_id !== $user->workspace_id) {
                return response()->json(['message' => __('errors.unauthorized')], 403);
            }

            if ($permission->roles()->exists()) {
                return response()->json([
                    'message' => __('errors.permission_in_use', ['permission' => $permission->name]),
                ], 403);
            }

            $permission->delete();


            $sessionId = $request->attributes->get('session_id');

            activity('permissions')
                ->causedBy($user)
                ->performedOn($permission)
                ->withProperties([
                    'action'     => 'delete',
                    'session_id' => $sessionId,
                    'resource_id' => $permission->id,
                ])
                ->log('Permissions delete');

            Log::channel('json_log')->info('Permissions delete', [
                'user_id'    => $user->id,
                'session_id' => $sessionId,
                'resource_id' => $permission->id,
            ]);

            return response()->json([
                'message' => $this->successMessage('deleted'),
            ]);
        } catch (\Exception $e) {
            $userId = $user ? $user->id : 'guest';
            Log::channel('json_log')->error('Failed to delete permission', [
                'user_id' => $userId,
                'session_id' => $request->attributes->get('session_id'),
                'error_message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'message' => 'An error occurred while deleting the permission',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Get(
     * path="/api/permissions/by-workspace/{workspace_id}",
     * tags={"Permissions"},
     * summary="Get permissions filtered by workspace for Superadmin",
     * description="Allows a Superadmin to retrieve permissions associated with a specific workspace ID. This is typically used for managing permissions within a selected workspace.",
     * security={{"bearerAuth":{}}},
     * @OA\Parameter(
     * name="workspace_id",
     * in="path",
     * required=true,
     * description="ID of the workspace to filter permissions by.",
     * @OA\Schema(
     * type="integer",
     * format="int64",
     * example=1
     * )
     * ),
     * @OA\Response(
     * response=200,
     * description="Permissions retrieved successfully.",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Permissions retrieved successfully."),
     * @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/PermissionResource"))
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
    public function getPermissionsByWorkspace(int $workspace_id, Request $request)
    {
        $user = Auth::user();

        // Solo Superadmins pueden acceder a esta función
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

        $permissions = Permission::where('workspace_id', $workspace_id)->get();

        $sessionId = $request->attributes->get('session_id');

        activity('permissions')
            ->causedBy($user)
            ->withProperties([
                'action'     => 'index',
                'session_id' => $sessionId,
            ])
            ->log('Permissions get by workspace');

        Log::channel('json_log')->info('Permissions get by workspace', [
            'user_id'    => $user->id,
            'session_id' => $sessionId,
        ]);

        return response()->json([
            'message' => $this->successMessage('retrieved', true),
            'data' => PermissionResource::collection($permissions)
        ]);
    }
}
