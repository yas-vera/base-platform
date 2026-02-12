<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
// La línea 'use Exception;' ha sido eliminada ya que Exception es una clase global de PHP.

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $teams = config('permission.teams');
        $tableNames = config('permission.table_names');
        $columnNames = config('permission.column_names');
        $pivotRole = $columnNames['role_pivot_key'] ?? 'role_id';
        $pivotPermission = $columnNames['permission_pivot_key'] ?? 'permission_id';

        // Verificaciones de configuración iniciales
        // Usamos \Exception directamente ya que no se importa con 'use'
        throw_if(empty($tableNames), new \Exception('Error: config/permission.php not loaded. Run [php artisan config:clear] and try again.'));
        throw_if($teams && empty($columnNames['team_foreign_key'] ?? null), new \Exception('Error: team_foreign_key on config/permission.php not loaded. Run [php artisan config:clear] and try again.'));

        // Tabla de Permisos
        Schema::create($tableNames['permissions'], static function (Blueprint $table) use ($teams, $columnNames) {
            $table->bigIncrements('id'); // permission id

            // Si se usan "teams" (multi-tenencia), añade la columna para el ID del equipo/workspace.
            // Se define como nullable para permitir permisos globales si es necesario,
            // o si la lógica de tu aplicación lo requiere.
            if ($teams || config('permission.testing')) { // permission.testing es un fix para testing con sqlite
                $table->unsignedBigInteger($columnNames['team_foreign_key'])->nullable();
                $table->index($columnNames['team_foreign_key'], 'permissions_team_foreign_key_index');
            }

            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();

            // Restricción única para el permiso (nombre y guard_name), opcionalmente por equipo/workspace.
            // En PostgreSQL, una clave única con columnas nullable permite múltiples NULLs.
            if ($teams || config('permission.testing')) {
               $table->unique([$columnNames['team_foreign_key'], 'name', 'guard_name']);
            } else {
                $table->unique(['name', 'guard_name']);
            }
        });

        // Tabla de Roles
        Schema::create($tableNames['roles'], static function (Blueprint $table) use ($teams, $columnNames) {
            $table->bigIncrements('id'); // role id

            // Si se usan "teams", añade la columna para el ID del equipo/workspace.
            if ($teams || config('permission.testing')) {
                $table->unsignedBigInteger($columnNames['team_foreign_key'])->nullable();
                $table->index($columnNames['team_foreign_key'], 'roles_team_foreign_key_index');
            }

            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();

            // Restricción única para el rol (nombre y guard_name), opcionalmente por equipo/workspace.
            if ($teams || config('permission.testing')) {
                $table->unique([$columnNames['team_foreign_key'], 'name', 'guard_name']);
            } else {
                $table->unique(['name', 'guard_name']);
            }
        });

        // Tabla Pivote: model_has_permissions (modelos con permisos directos)
        Schema::create($tableNames['model_has_permissions'], static function (Blueprint $table) use ($tableNames, $columnNames, $pivotPermission, $teams) {
            $table->unsignedBigInteger($pivotPermission); // ID del permiso

            $table->string('model_type'); // Tipo de modelo (ej. App\Models\User)
            $table->unsignedBigInteger($columnNames['model_morph_key']); // ID del modelo
            $table->index([$columnNames['model_morph_key'], 'model_type'], 'model_has_permissions_model_id_model_type_index');

            // Clave foránea al ID del permiso en la tabla 'permissions'
            $table->foreign($pivotPermission)
                ->references('id')
                ->on($tableNames['permissions'])
                ->onDelete('cascade');

            // Si se usan "teams", añade la columna para el ID del equipo/workspace.
            // Nota: Para PostgreSQL, si esta columna es nullable, NO PUEDE ser parte de la clave primaria.
            if ($teams) {
                $table->unsignedBigInteger($columnNames['team_foreign_key'])->nullable();
                $table->index($columnNames['team_foreign_key'], 'model_has_permissions_team_foreign_key_index');
            }

            // Clave primaria compuesta.
            // Si 'team_foreign_key' es nullable, NO debe incluirse en la clave primaria en PostgreSQL.
            // La implementación actual ya lo excluye, lo cual es correcto para PostgreSQL con nullable.
            $table->primary(
                [$pivotPermission, $columnNames['model_morph_key'], 'model_type'],
                'model_has_permissions_permission_model_type_primary'
            );
        });

        // Tabla Pivote: model_has_roles (modelos con roles)
        Schema::create($tableNames['model_has_roles'], static function (Blueprint $table) use ($tableNames, $columnNames, $pivotRole, $teams) {
            $table->unsignedBigInteger($pivotRole); // ID del rol

            $table->string('model_type'); // Tipo de modelo (ej. App\Models\User)
            $table->unsignedBigInteger($columnNames['model_morph_key']); // ID del modelo
            $table->index([$columnNames['model_morph_key'], 'model_type'], 'model_has_roles_model_id_model_type_index');

            // Clave foránea al ID del rol en la tabla 'roles'
            $table->foreign($pivotRole)
                ->references('id')
                ->on($tableNames['roles'])
                ->onDelete('cascade');

            // Si se usan "teams", añade la columna para el ID del equipo/workspace.
            // Nota: Para PostgreSQL, si esta columna es nullable, NO PUEDE ser parte de la clave primaria.
            if ($teams) {
                $table->unsignedBigInteger($columnNames['team_foreign_key'])->nullable();
                $table->index($columnNames['team_foreign_key'], 'model_has_roles_team_foreign_key_index');
            }

            // Clave primaria compuesta.
            // Si 'team_foreign_key' es nullable, NO debe incluirse en la clave primaria en PostgreSQL.
            // La implementación actual ya lo excluye, lo cual es correcto para PostgreSQL con nullable.
            $table->primary(
                [$pivotRole, $columnNames['model_morph_key'], 'model_type'],
                'model_has_roles_role_model_type_primary'
            );
        });

        // Tabla Pivote: role_has_permissions (roles con permisos)
        Schema::create($tableNames['role_has_permissions'], static function (Blueprint $table) use ($tableNames, $pivotRole, $pivotPermission) {
            $table->unsignedBigInteger($pivotPermission); // ID del permiso
            $table->unsignedBigInteger($pivotRole);    // ID del rol

            // Clave foránea al ID del permiso
            $table->foreign($pivotPermission)
                ->references('id')
                ->on($tableNames['permissions'])
                ->onDelete('cascade');

            // Clave foránea al ID del rol
            $table->foreign($pivotRole)
                ->references('id')
                ->on($tableNames['roles'])
                ->onDelete('cascade');

            // Clave primaria compuesta para asegurar unicidad
            $table->primary([$pivotPermission, $pivotRole], 'role_has_permissions_permission_id_role_id_primary');
        });

        // Limpiar la caché de permisos de Spatie después de las migraciones
        app('cache')
            ->store(config('permission.cache.store') != 'default' ? config('permission.cache.store') : null)
            ->forget(config('permission.cache.key'));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tableNames = config('permission.table_names');

        if (empty($tableNames)) {
            throw new \Exception('Error: config/permission.php not found and defaults could not be merged. Please publish the package configuration before proceeding, or drop the tables manually.');
        }

        // Eliminar tablas en el orden inverso a su creación debido a las claves foráneas
        Schema::dropIfExists($tableNames['role_has_permissions']);
        Schema::dropIfExists($tableNames['model_has_roles']);
        Schema::dropIfExists($tableNames['model_has_permissions']);
        Schema::dropIfExists($tableNames['roles']);
        Schema::dropIfExists($tableNames['permissions']);

        // Limpiar la caché de permisos de Spatie después de revertir las migraciones
        app('cache')
            ->store(config('permission.cache.store') != 'default' ? config('permission.cache.store') : null)
            ->forget(config('permission.cache.key'));
    }
};
