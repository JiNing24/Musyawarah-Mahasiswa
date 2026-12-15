<?php

namespace App\Models\Concerns;

use App\Models\Role;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/** Pengganti ringkas Spatie HasRoles: hanya yang dipakai repo (hasRole, assignRole). Tabel: roles + model_has_roles. */
trait HasRoles
{
    public function roles(): MorphToMany
    {
        return $this->morphToMany(Role::class, 'model', 'model_has_roles', 'model_id', 'role_id');
    }

    /** Menerima satu nama atau beberapa nama dipisah "|". */
    public function hasRole(string $roles): bool
    {
        $nama = array_map('trim', explode('|', $roles));

        return $this->roles()->whereIn('roles.name', $nama)->exists();
    }

    public function assignRole(string $nama): static
    {
        $role = Role::firstOrCreate(['name' => $nama, 'guard_name' => 'web']);
        $this->roles()->syncWithoutDetaching([$role->id]);

        return $this;
    }
}
