@extends('layouts.app')
@section('content')
<h1>Gestión de usuarios</h1><p class="lead">Crear, editar roles y cambiar contraseñas. Solo el administrador tiene acceso a esta sección.</p>

<div class="card">
<h2>Crear nuevo usuario</h2>
<form method="POST" action="{{ route('usuarios.store') }}">@csrf
<div class="f">
<label>Nombre<input name="name" required placeholder="Nombre completo"></label>
<label>Correo electrónico<input type="email" name="email" required placeholder="correo@ejemplo.com"></label>
<label>Contraseña<input type="password" name="password" required minlength="8" placeholder="Mínimo 8 caracteres"></label>
<label>Rol<select name="role_id" required>@foreach($roles as $role)<option value="{{ $role->id }}">{{ ucfirst($role->name) }} — {{ $role->descripcion }}</option>@endforeach</select></label>
</div>
<button class="btn" type="submit">Crear usuario</button>
</form>
</div>

<h2>Usuarios registrados <small>({{ $users->count() }})</small></h2>
<div class="scroll"><table>
<thead><tr><th>ID</th><th>Nombre</th><th>Correo</th><th>Rol</th><th>Creado</th><th>Acciones</th></tr></thead>
<tbody>
@foreach($users as $u)
<tr>
<td>{{ $u->id }}</td>
<td>{{ $u->name }}</td>
<td>{{ $u->email }}</td>
<td><span class="tag">{{ ucfirst($u->role->name ?? 'sin rol') }}</span></td>
<td>{{ $u->created_at?->format('d/m/Y') ?? '—' }}</td>
<td>
<details><summary class="btn sec sm">Editar</summary>
<div class="card" style="margin-top:.5rem">
<form method="POST" action="{{ route('usuarios.update', $u) }}">@csrf @method('PUT')
<div class="f">
<label>Nombre<input name="name" value="{{ $u->name }}" required></label>
<label>Correo<input type="email" name="email" value="{{ $u->email }}" required></label>
<label>Rol<select name="role_id">@foreach($roles as $role)<option value="{{ $role->id }}" @selected($u->role_id === $role->id)>{{ ucfirst($role->name) }}</option>@endforeach</select></label>
<label>Nueva contraseña <small>(dejar vacío para no cambiar)</small><input type="password" name="password" minlength="8" placeholder="Mínimo 8 caracteres"></label>
</div>
<button class="btn" type="submit">Guardar cambios</button>
</form>
@if($u->id !== auth()->id())
<form method="POST" action="{{ route('usuarios.destroy', $u) }}" onsubmit="return confirm('¿Eliminar al usuario {{ $u->email }}? Esta acción no se puede deshacer.')" style="margin-top:.5rem">@csrf @method('DELETE')
<button class="btn danger sm" type="submit">Eliminar usuario</button>
</form>
@endif
</div>
</details>
</td>
</tr>
@endforeach
</tbody>
</table></div>
@endsection
