<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware de roles (T8): restringe acceso según rol del usuario.
 * Roles: admin (todo), viewer (solo lectura).
 * Uso en rutas: ->middleware('role:admin') o ->middleware('role:editor')
 */
class CheckRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $allowed = match ($role) {
            'admin'  => $user->isAdmin(),
            'editor' => $user->isEditor(), // alias de isAdmin()
            'viewer' => true,
            default  => false,
        };

        if (!$allowed) {
            abort(403, 'No tienes permiso para esta acción. Se requiere rol de administrador.');
        }

        return $next($request);
    }
}
