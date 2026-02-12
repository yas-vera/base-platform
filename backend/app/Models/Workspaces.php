<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;
class Workspaces extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
    ];


    public function roles()
    {
        return $this->hasMany(Role::class, 'workspace_id', 'id');
    }

    public function users()
    {
        return $this->hasMany(User::class, 'workspace_id');
    }
}
