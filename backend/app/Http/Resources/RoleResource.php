<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @OA\Schema(
 * schema="RoleResource",
 * title="Role Resource",
 * description="Role data",
 * @OA\Property(property="id", type="integer", format="int64", description="Role ID", example=1),
 * @OA\Property(property="name", type="string", description="Role name", example="editor"),
 * @OA\Property(property="guard_name", type="string", description="Guard name for the role", example="api"),
 * @OA\Property(property="workspace_id", type="integer", description="ID of the associated workspace", example=1),
 * @OA\Property(property="workspace_name", type="string", nullable=true, description="Name of the associated workspace", example="Main Company"),
 * @OA\Property(property="permissions", type="array", @OA\Items(type="string"), description="List of permission names associated with the role", example={"create_post", "edit_post"}),
 * @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp", example="2023-01-01T12:00:00Z"),
 * @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp", example="2023-01-01T12:00:00Z")
 * )
 */
class RoleResource extends JsonResource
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
            'guard_name' => $this->guard_name,
            'workspace_id' => $this->workspace_id,
            'workspace_name' => $this->whenLoaded('workspace', function () {
                return $this->workspace ? $this->workspace->name : null;
            }),
            'permissions' => $this->whenLoaded('permissions', function () {
                return $this->permissions->pluck('name');
            }),
            'is_in_use' => (bool)$this->is_in_use,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
