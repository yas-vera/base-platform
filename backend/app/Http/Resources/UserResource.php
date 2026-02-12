<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @OA\Schema(
 * schema="UserResource",
 * title="User Resource",
 * description="User data",
 * @OA\Property(property="id", type="integer", format="int64", description="User ID", example=1),
 * @OA\Property(property="name", type="string", description="User name", example="John Doe"),
 * @OA\Property(property="email", type="string", format="email", description="User email", example="john.doe@example.com"),
 * @OA\Property(property="workspace_id", type="integer", nullable=true, description="ID of the associated workspace", example=1),
 * @OA\Property(property="workspace_name", type="string", nullable=true, description="Name of the associated workspace", example="Main Company"),
 * @OA\Property(property="roles", type="array", @OA\Items(type="object", @OA\Property(property="id", type="integer"), @OA\Property(property="name", type="string")), description="List of roles assigned to the user", example={{"id":1, "name":"admin"}}),
 * @OA\Property(property="permissions", type="array", @OA\Items(type="object", @OA\Property(property="id", type="integer"), @OA\Property(property="name", type="string")), description="List of direct permissions assigned to the user", example={{"id":10, "name":"view_users"}}),
 * @OA\Property(property="permissions_all", type="array", @OA\Items(type="string"), description="List of all effective permission names for the user (including via roles)", example={"view_reports", "manage_settings", "create_post"}),
 * @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp", example="2023-01-01T12:00:00Z"),
 * @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp", example="2023-01-01T12:00:00Z")
 * )
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'workspace_id' => $this->workspace_id,
            'workspace_name' => $this->whenLoaded('workspace', function () {
                return $this->workspace ? $this->workspace->name : null;
            }),

            'roles' => $this->whenLoaded('roles', function () {
                return $this->roles->pluck('name'); 
            }),
            'permissions' => $this->whenLoaded('permissions', function () {
                return $this->permissions->pluck('name');
            }),
            'permissions_all' => $this->getAllPermissions()->pluck('name'),
            'must_change_password' => (bool) $this->must_change_password,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}