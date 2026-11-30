<?php
use Illuminate\Support\Facades\Artisan;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;
Artisan::command('sic:usuario {email} {name=Administrador}', function (string $email, string $name) {
    $roles = Role::pluck('name')->toArray();
    $role = $this->choice('Rol del usuario', $roles, 0);
    $roleModel = Role::where('name', $role)->firstOrFail();
    $pwd = $this->secret('Contrasena del usuario (minimo 8 caracteres)');
    if (strlen((string)$pwd) < 8) { $this->error('Contrasena demasiado corta'); return 1; }
    User::updateOrCreate(['email'=>$email], ['name'=>$name, 'password'=>Hash::make($pwd), 'role_id'=>$roleModel->id]);
    $this->info("Usuario creado/actualizado: {$email} (rol: {$role})");
    return 0;
})->purpose('Crear o actualizar usuario con rol interactivo');
