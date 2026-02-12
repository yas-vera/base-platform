<?php
namespace App\Models;
use Spatie\Permission\Models\Permission as SpatiePermission;
use App\Models\Scopes\WorkspaceScope;

class Permission extends SpatiePermission
{
   protected $fillable = [
        'name',
        'guard_name',
        'workspace_id',
    ];

    public function workspace()
    {
        return $this->belongsTo(Workspaces::class, 'workspace_id');
    }
    
}