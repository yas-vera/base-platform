<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Spatie\Permission\Traits\HasRoles;
use App\Models\Workspaces; 

use Illuminate\Support\Str;
use App\Scopes\WorkspaceScope;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, HasRoles {
        hasPermissionTo as spatieHasPermissionTo;
    }

    protected $guard_name = 'api';
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'workspace_id',
        'email_verified_at',
        'is_verified',
        'verification_code',
        'verification_expires_at',
        'must_change_password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'must_change_password' => 'boolean',
            'password' => 'hashed',
            'verification_expires_at' => 'datetime',
        ];
    }

    public function setEmailAttribute(string $value): void
    {
        $this->attributes['email'] = Str::lower($value);
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }
    // protected static function booted()
    // {
    //     static::addGlobalScope(new WorkspaceScope);
    // }
    // Para debuggear
    public static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            Log::debug('Creating user: ' . $user->email);
        });

        static::created(function ($user) {
            Log::debug('User created: ' . $user->id);
        });
    }

    // public function getTeamForeignKey(): string
    // {
    //     return 'workspace_id';
    // }


    public function loadFilteredRolesAndPermissions()
    {
        $roles = \Spatie\Permission\Models\Role::whereIn('id', function ($query) {
            $query->select('role_id')
                ->from('model_has_roles')
                ->where('model_type', '=', self::class)
                ->where('model_id', '=', $this->id);
        })->get(); 

        $permissions = \Spatie\Permission\Models\Permission::whereIn('id', function ($query) {
            $query->select('permission_id')
                ->from('model_has_permissions')
                ->where('model_type', '=', self::class)
                ->where('model_id', '=', $this->id);
        })->get();

        $this->setRelation('roles', $roles);
        $this->setRelation('permissions', $permissions);
    }



    public function hasPermissionTo($permission, $guardName = null): bool
    {
        if (is_null($guardName)) {
            $guardName = $this->getDefaultGuardName();
        }

        if ($this->hasRole('superadmin', $guardName) && $this->workspace_id === 3) {
            return true;
        }

        return $this->getAllPermissions()
            ->pluck('name')
            ->contains($permission);
    }

    protected function getDefaultGuardName(): string
    {
        return config('auth.defaults.guard');
    }

    public function roles(): MorphToMany
    {
        $relation = $this->morphToMany(
            config('permission.models.role'),
            'model',
            config('permission.table_names.model_has_roles'),
            config('permission.column_names.model_morph_key'),
            config('permission.column_names.role_pivot_key')
        );

        // if ($this->workspace_id) {
        //     $relation->where(config('permission.table_names.model_has_roles') . '.' . config('permission.column_names.team_foreign_key'), $this->workspace_id);
        // }

        return $relation;
    }

    public function permissions(): MorphToMany
    {
        $relation = $this->morphToMany(
            config('permission.models.permission'),
            'model',
            config('permission.table_names.model_has_permissions'),
            config('permission.column_names.model_morph_key'),
            config('permission.column_names.permission_pivot_key')
        );

        // if ($this->workspace_id) {
        //     $relation->where(config('permission.table_names.model_has_permissions') . '.' . config('permission.column_names.team_foreign_key'), $this->workspace_id);
        // }

        return $relation;
    }

    public function workspace()
    {
        return $this->belongsTo(Workspaces::class, 'workspace_id');
    }


}
