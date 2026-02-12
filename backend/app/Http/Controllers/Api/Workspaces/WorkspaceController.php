<?php

namespace App\Http\Controllers\Api\Workspaces;

use App\Http\Controllers\Controller;
use App\Models\Workspaces;
use Spatie\Permission\Models\Role;
// use Spatie\Permission\Models\Permission;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
//use Spatie\Permission\Models\Workspaces;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

/**
 * @OA\Tag(
 *     name="Workspaces",
 *     description="Workspace management endpoints"
 * )
 */

class WorkspaceController extends Controller
{

    public function __construct()
    {
        $this->middleware('can:view workspaces', ['only' => ['index', 'show']]);

        $this->middleware('can:create workspaces', ['only' => ['store']]);

        $this->middleware('can:edit workspaces', ['only' => ['update']]);

        $this->middleware('can:delete workspaces', ['only' => ['destroy']]);
    }


    /**
     * @OA\Get(
     *     path="/api/workspaces",
     *     operationId="getWorkspaces",
     *     tags={"Workspaces"},
     *     summary="Get paginated list of workspaces with filtering and sorting",
     *     description="Returns a paginated list of workspaces. Supports filtering and sorting.",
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
     *         description="Text to filter workspaces by id, name, slug",
     *         required=false,
     *         @OA\Schema(type="string", example="marketing")
     *     ),
     *     @OA\Parameter(
     *         name="sort_by",
     *         in="query",
     *         description="Field to sort by (id, name, slug, created_at, updated_at)",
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
     *
     *     @OA\Response(response=200, description="List of workspaces")
     * )
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $perPage = $request->query('per_page', 10);
        $filter = $request->query('filter');

        $sortBy = $request->query('sort_by');
        $sortDir = $request->query('sort_dir', 'asc');
        $allowedSorts = ['id', 'name', 'slug', 'created_at', 'updated_at'];
        if (!in_array($sortBy, $allowedSorts)) {
            $sortBy = null;
        }

        $query = Workspaces::query()->withCount('users');

        if (!empty($filter)) {
            $query->where(function ($q) use ($filter) {
                $filter = strtolower($filter);
                $q->whereRaw('LOWER(CAST(id AS TEXT)) LIKE ?', ["%{$filter}%"])
                    ->orWhereRaw('LOWER(name) LIKE ?', ["%{$filter}%"])
                    ->orWhereRaw('LOWER(slug) LIKE ?', ["%{$filter}%"]);
                // ->orWhereRaw('TO_CHAR(created_at, \'YYYY-MM-DD HH24:MI:SS\') LIKE ?', ["%{$filter}%"])
                // ->orWhereRaw('TO_CHAR(updated_at, \'YYYY-MM-DD HH24:MI:SS\') LIKE ?', ["%{$filter}%"]);
            });
        }

        if ($sortBy) {
            $query->orderBy($sortBy, $sortDir);
        }

        $workspaces = $query->paginate($perPage);

        $workspaces->getCollection()->transform(function ($workspace) {
            $workspace->has_users = $workspace->users_count > 0;
            unset($workspace->users_count);
            return $workspace;
        });

        $sessionId = $request->attributes->get('session_id');

        activity('workspace')
            ->causedBy($user)
            ->withProperties([
                'action'     => 'index',
                'session_id' => $sessionId,
                'per_page'   => $perPage,
                'filter'     => $filter,
                'sort_by'    => $sortBy,
                'sort_dir'   => $sortDir,
                'total'      => $workspaces->total(),
            ])
            ->log('Workspace list accessed');

        Log::channel('json_log')->info('Workspace list accessed', [
            'user_id'    => $user->id,
            'session_id' => $sessionId,
            'per_page'   => $perPage,
            'filter'     => $filter,
            'sort_by'    => $sortBy,
            'sort_dir'   => $sortDir,
            'total'      => $workspaces->total(),
        ]);


        return response()->json([
            'message' => $this->successMessage('retrieved', true),
            'data' => $workspaces->items(),
            'current_page' => $workspaces->currentPage(),
            'last_page' => $workspaces->lastPage(),
            'per_page' => $workspaces->perPage(),
            'total' => $workspaces->total()
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/workspaces",
     *     tags={"Workspaces"},
     *     security={{"bearerAuth":{}}},
     *     summary="Create a new workspace",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "slug"},
     *             @OA\Property(property="name", type="string", example="Tech Solutions"),
     *             @OA\Property(property="slug", type="string", example="tech-solutions"),
     *             @OA\Property(property="description", type="string", example="Tech Solutions workspace")
     *         )
     *     ),
     *     @OA\Response(response=201, description="Workspace created successfully"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name' => 'required|string|unique:workspaces,name',
            'slug' => 'required|string|unique:workspaces,slug',
            'description' => 'nullable|string',
        ]);

        $workspace = Workspaces::create($request->only(['name', 'slug', 'description']));

        $standardPermissions = [
            'view users',
            'create users',
            'edit users',
            'delete users',
            'assign roles',
            'assign permissions',
            'view roles',
            'create roles',
            'edit roles',
            'delete roles',
            'view permissions',
            'create permissions',
            'edit permissions',
            'delete permissions',
            'upload user data'
        ];

        $guard = 'api';

        DB::beginTransaction();
        try {
            foreach ($standardPermissions as $permissionName) {
                $name = Str::lower($permissionName);

                // Igual que en tu PermissionController: clave incluye workspace_id y guard_name
                Permission::firstOrCreate(
                    [
                        'name' => $name,
                        'guard_name' => $guard,
                        'workspace_id' => $workspace->id,
                    ],
                    [
                        // Si tienes columna display_name, déjala. Si no existe, quítala.
                        // 'display_name' => $permissionName,
                    ]
                );
            }
            DB::commit();
        } catch (\Illuminate\Database\QueryException $ex) {
            DB::rollBack();
            throw $ex;
        }

        $sessionId = $request->attributes->get('session_id');

        activity('workspace')
            ->causedBy($user)
            ->performedOn($workspace)
            ->withProperties([
                'action'      => 'create',
                'session_id'  => $sessionId,
                'resource_id' => $workspace->id,
            ])
            ->log('Workspace create');

        Log::channel('json_log')->info('Workspace create', [
            'user_id'     => $user->id,
            'session_id'  => $sessionId,
            'resource_id' => $workspace->id,
        ]);
        $total = Workspaces::count();

        return response()->json([
            'message' => $this->successMessage('created'),
            'data'    => $workspace->load('roles'),
            'meta' => compact('total')
        ], 201);
    }





    /**
     * @OA\Get(
     *     path="/api/workspaces/{id}",
     *     tags={"Workspaces"},
     *     security={{"bearerAuth":{}}},
     *     summary="Get a specific workspace by ID",
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Workspace retrieved successfully"),
     *     @OA\Response(response=404, description="Workspace not found")
     * )
     */
    public function show($id, Request $request)
    {
        $user = Auth::user();

        $workspace = Workspaces::findOrFail($id);

        $sessionId = $request->attributes->get('session_id');

        activity('workspace')
            ->causedBy($user)
            ->withProperties([
                'action'     => 'show',
                'session_id' => $sessionId,
            ])
            ->log('Workspace show');

        Log::channel('json_log')->info('Workspace show', [
            'user_id'    => $user->id,
            'session_id' => $sessionId,
        ]);

        return response()->json([
            'message' => $this->successMessage('retrieved'),
            'data' => $workspace
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/workspaces/{id}",
     *     tags={"Workspaces"},
     *     security={{"bearerAuth":{}}},
     *     summary="Update an existing workspace",
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "slug"},
     *             @OA\Property(property="name", type="string", example="Tech Solutions Updated"),
     *             @OA\Property(property="slug", type="string", example="tech-solutions-updated"),
     *             @OA\Property(property="description", type="string", example="Updated description")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Workspace updated successfully"),
     *     @OA\Response(response=404, description="Workspace not found"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function update(Request $request, $id)
    {
        $user = Auth::user();


        $workspace = Workspaces::findOrFail($id);

        $request->validate([
            'name' => 'required|string|unique:workspaces,name,' . $id,
            'slug' => 'required|string|unique:workspaces,slug,' . $id,
            'description' => 'nullable|string',
        ]);

        $workspace->update($request->all());

        $sessionId = $request->attributes->get('session_id');

        activity('workspace')
            ->causedBy($user)
            ->performedOn($workspace)
            ->withProperties([
                'action'     => 'update',
                'session_id' => $sessionId,
                'resource_id' => $workspace->id,
            ])
            ->log('Workspace update');

        Log::channel('json_log')->info('Workspace update', [
            'user_id'    => $user->id,
            'session_id' => $sessionId,
            'resource_id' => $workspace->id,
        ]);


        return response()->json([
            'message' => $this->successMessage('updated'),
            'data' => $workspace
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/workspaces/{id}",
     *     tags={"Workspaces"},
     *     security={{"bearerAuth":{}}},
     *     summary="Delete a workspace",
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Workspace deleted successfully"),
     *     @OA\Response(response=404, description="Workspace not found")
     * )
     */
    public function destroy($id, Request $request)
    {
        $user = Auth::user();

        try {
            $workspace = Workspaces::findOrFail($id);

            $usersCount = User::where('workspace_id', $workspace->id)->count();
            if ($usersCount > 0) {
                return response()->json([
                    'message' => __('errors.workspace_in_use', ['workspace' => $workspace->name]),
                ], 403);
            }

            // 🔹 Eliminar roles relacionados a este workspace
            Role::where('workspace_id', $workspace->id)->delete();

            // 🔹 Eliminar permisos relacionados si también quieres cascada
            Permission::where('workspace_id', $workspace->id)->delete();

            // Finalmente eliminar el workspace
            $workspace->delete();

            $sessionId = $request->attributes->get('session_id');

            activity('workspace')
                ->causedBy($user)
                ->performedOn($workspace)
                ->withProperties([
                    'action'     => 'delete',
                    'session_id' => $sessionId,
                    'resource_id' => $workspace->id,
                ])
                ->log('Workspace delete');

            Log::channel('json_log')->info('Workspace delete', [
                'user_id'    => $user->id,
                'session_id' => $sessionId,
                'resource_id' => $workspace->id,
            ]);

            return response()->json([
                'message' => $this->successMessage('deleted'),
            ]);
        } catch (\Exception $e) {
            $userId = $user ? $user->id : 'guest';
            Log::channel('json_log')->error('Failed to delete workspace', [
                'user_id' => $userId,
                'session_id' => $request->attributes->get('session_id'),
                'error_message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'message' => 'An error occurred while deleting the workspace',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
