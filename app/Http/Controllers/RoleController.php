<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\Role;
use App\Models\Role_model;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function index()
    {
        // Peran superadmin hanya dibuat lewat server (php artisan musma:admin), tidak dari halaman ini.
        $role = Role::where('name', '!=', 'superadmin')->get();
        $mahasiswa = Mahasiswa::select('*', 'users.name AS name')
            ->join('users', 'users.id', '=', 'mahasiswas.user_id')
            ->join('model_has_roles', 'model_has_roles.model_id', '=', 'mahasiswas.user_id')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->orderBy('model_has_roles.role_id', 'ASC')->get();

        return view('/admin/role/index', compact('role', 'mahasiswa'));
    }

    public function update(Request $request, Role_model $role_model)
    {
        $request->validate(['role_id' => 'required|integer|exists:roles,id']);
        if ((int) $role_model->model_id === (int) $request->user()->id) {
            throw \Illuminate\Validation\ValidationException::withMessages(['role_id' => 'Tidak bisa mengubah peran akun sendiri.']);
        }
        $superadmin = Role::where('name', 'superadmin')->value('id');
        if ((int) $request->role_id === (int) $superadmin || (int) $role_model->role_id === (int) $superadmin) {
            throw \Illuminate\Validation\ValidationException::withMessages(['role_id' => 'Peran superadmin tidak bisa diberikan atau diubah dari halaman ini.']);
        }

        $role_model->role_id = (int) $request->role_id;
        $role_model->update();
    }
}
