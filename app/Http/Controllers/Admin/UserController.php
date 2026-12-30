<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sucursal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index()
    {
        $usuarios = User::with(['roles', 'sucursal'])
            ->orderBy('name')
            ->paginate(12);

        return view('admin.usuarios.index', compact('usuarios'));
    }

    public function create()
    {
        $roles      = Role::where('guard_name', 'web')->orderBy('name')->get(['id', 'name']);
        $sucursales = Sucursal::orderBy('nombre')->get(['id', 'nombre', 'departamento', 'codigo']);

        return view('admin.usuarios.create', compact('roles', 'sucursales'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'email'       => ['required', 'email', 'max:255', 'unique:users,email'],
            'password'    => ['required', 'string', 'min:6', 'confirmed'],
            'role_id'     => ['required', 'exists:roles,id'],
            'sucursal_id' => ['nullable', 'exists:sucursales,id'],
        ]);

        DB::transaction(function () use ($request): void {
            $user = User::create([
                'sucursal_id' => $request->filled('sucursal_id') ? (int) $request->sucursal_id : Sucursal::porDefecto()->id,
                'name'        => trim((string) $request->name),
                'email'       => strtolower(trim((string) $request->email)),
                'password'    => Hash::make($request->password),
                'active'      => true,
            ]);

            $role = Role::findOrFail($request->role_id);
            $user->assignRole($role->name);
        });

        return redirect()->route('admin.usuarios.index')->with('success', 'Usuario creado correctamente.');
    }

    public function edit(User $usuario)
    {
        $roles      = Role::where('guard_name', 'web')->orderBy('name')->get(['id', 'name']);
        $sucursales = Sucursal::orderBy('nombre')->get(['id', 'nombre', 'departamento', 'codigo']);
        $rolActual  = $usuario->roles()->first();

        return view('admin.usuarios.edit', [
            'user'       => $usuario,
            'roles'      => $roles,
            'rolActual'  => $rolActual,
            'sucursales' => $sucursales,
        ]);
    }

    public function update(Request $request, User $usuario)
    {
        $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'email'       => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($usuario->id)],
            'password'    => ['nullable', 'string', 'min:6', 'confirmed'],
            'role_id'     => ['required', 'exists:roles,id'],
            'sucursal_id' => ['nullable', 'exists:sucursales,id'],
        ]);

        DB::transaction(function () use ($request, $usuario): void {
            $data = [
                'name'        => trim((string) $request->name),
                'email'       => strtolower(trim((string) $request->email)),
                'sucursal_id' => $request->filled('sucursal_id') ? (int) $request->sucursal_id : null,
            ];

            if ($request->filled('password')) {
                $data['password'] = Hash::make($request->password);
            }

            $usuario->update($data);
            $role = Role::findOrFail($request->role_id);
            $usuario->syncRoles([$role->name]);
        });

        return redirect()->route('admin.usuarios.index')->with('success', 'Usuario actualizado correctamente.');
    }

    public function destroy(User $usuario)
    {
        if (auth()->id() === $usuario->id) {
            return back()->with('error', 'No puedes eliminar tu propia cuenta.');
        }

        $usuario->delete();

        return back()->with('success', 'Usuario eliminado.');
    }

    public function toggleActive(User $user)
    {
        if (auth()->id() === $user->id) {
            return back()->with('error', 'No puedes desactivar tu propia cuenta.');
        }

        $user->update(['active' => ! $user->active]);

        $estado = $user->active ? 'activado' : 'desactivado';

        return back()->with('success', "Usuario {$user->name} {$estado} correctamente.");
    }
}
