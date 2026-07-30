<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index()
    {
        // Con roles (Spatie)
        $usuarios = User::with('roles')->orderBy('name')->paginate(12);
        return view('admin.usuarios.index', compact('usuarios'));
    }

    public function create()
    {
        $roles = Role::where('guard_name','web')->orderBy('name')->get(['id','name']);
        return view('admin.usuarios.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'                  => ['required','string','max:255'],
            'email'                 => ['required','email','max:255','unique:users,email'],
            'password'              => ['required','string','min:6','confirmed'],
            'role_id'               => ['required','exists:roles,id'],
        ]);

        DB::transaction(function () use ($request) {
            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
            ]);

            $role = Role::findOrFail($request->role_id);
            $user->assignRole($role->name); // Spatie asigna por nombre
        });

        return redirect()->route('admin.usuarios.index')->with('success','Usuario creado correctamente.');
    }

    public function edit(User $usuario) 
{
    $roles = Role::where('guard_name','web')->orderBy('name')->get(['id','name']);
    $rolActual = $usuario->roles()->first();
    return view('admin.usuarios.edit', [
        'user' => $usuario, // Mantenemos 'user' para no romper tu vista edit.blade
        'roles' => $roles,
        'rolActual' => $rolActual
    ]);
}

public function update(Request $request, User $usuario)
{
    $request->validate([
        'name'     => ['required','string','max:255'],
        'email'    => ['required','email','max:255', Rule::unique('users','email')->ignore($usuario->id)],
        'password' => ['nullable','string','min:6','confirmed'],
        'role_id'  => ['required','exists:roles,id'],
    ]);

    DB::transaction(function () use ($request, $usuario) {
        $data = ['name' => $request->name, 'email' => $request->email];
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }
        $usuario->update($data);
        $role = Role::findOrFail($request->role_id);
        $usuario->syncRoles([$role->name]);
    });

    return redirect()->route('admin.usuarios.index')->with('success','Usuario actualizado.');
}

public function destroy(User $usuario)
{
    if (auth()->id() === $usuario->id) {
        return back()->with('error', 'No puedes eliminarte a ti mismo.');
    }
    $usuario->delete();
    return back()->with('success','Usuario eliminado.');
}
    public function toggleActive(User $user)
{
    // Evita que el admin se desactive a sí mismo
    if (auth()->id() === $user->id) {
        return back()->with('error', 'No puedes desactivar tu propia cuenta.');
    }

    $user->update(['active' => !$user->active]);
    
    $estado = $user->active ? 'activado' : 'desactivado';
    return back()->with('success', "Usuario {$user->name} {$estado} correctamente.");
}
}

