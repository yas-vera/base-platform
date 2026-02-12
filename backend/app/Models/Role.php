<?php
namespace App\Models;
use Spatie\Permission\Models\Role as SpatieRole;
use App\Models\Scopes\WorkspaceScope;
use App\Models\Workspaces; 

class Role extends SpatieRole
{
    protected static function booted(): void
    {
        parent::booted();
        static::addGlobalScope(new WorkspaceScope);
    }

    public function workspace()
    {
        return $this->belongsTo(Workspaces::class, 'workspace_id');
    }

}