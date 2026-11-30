<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('role')->orderBy('id')->get();
        $roles = Role::all();
        return view('usuarios.index', compact('users', 'roles'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'    => 'required|string|max:255',
            'email'   => 'required|email|unique:users,email',
            'password'=> 'required|string|min:8',
            'role_id' => 'required|exists:roles,id',
        ]);

        User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'role_id'  => $data['role_id'],
        ]);

        return redirect()->route('usuarios.index')->with('ok', 'Usuario creado correctamente.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'    => 'required|string|max:255',
            'email'   => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'role_id' => 'required|exists:roles,id',
            'password'=> 'nullable|string|min:8',
        ]);

        $user->name    = $data['name'];
        $user->email   = $data['email'];
        $user->role_id = $data['role_id'];

        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return redirect()->route('usuarios.index')->with('ok', "Usuario {$user->email} actualizado.");
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('usuarios.index')->withErrors(['No puedes eliminar tu propia cuenta.']);
        }

        // Verificar que quede al menos un admin
        if ($user->isAdmin() && User::where('role_id', 1)->count() <= 1) {
            return redirect()->route('usuarios.index')->withErrors(['No puedes eliminar el ultimo administrador.']);
        }

        $user->delete();
        return redirect()->route('usuarios.index')->with('ok', "Usuario {$user->email} eliminado.");
    }
}
