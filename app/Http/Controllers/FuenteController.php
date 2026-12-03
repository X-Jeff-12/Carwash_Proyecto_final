<?php
namespace App\Http\Controllers;

use App\Http\Requests\FuenteRequest;
use App\Models\Fuente;
use App\Models\Traza;
use App\Models\Asiento;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Services\ContabilidadService as C;

class FuenteController extends Controller
{
    public function index()
    {
        $fuentes = Fuente::orderByDesc('id')->get();
        return view('fuentes', compact('fuentes'));
    }

    public function guardar(FuenteRequest $r)
    {
        $v = $r->validated();
        $file = $r->file('archivo');
        $path = $file ? $file->store('evidencias', 'local') : null;

        try {
            DB::transaction(function () use ($v, $path) {
                Fuente::create([
                    'tipo'        => $v['tipo'],
                    'descripcion' => $v['descripcion'],
                    'referencia'  => $v['referencia'],
                    'fecha'       => $v['fecha'] ?? '',
                    'anexo'       => $v['anexo'] ?? '',
                    'demo'        => 0,
                    'archivo'     => $path,
                    'url'         => $v['url'] ?? null,
                    'importe'     => $v['importe'] ?? null,
                ]);
                C::log('Nueva fuente', $v['descripcion']);
            });
        } catch (\Throwable $e) {
            if ($path) Storage::disk('local')->delete($path);
            throw $e;
        }

        return back()->with('ok', 'Fuente guardada. Relaciónala con los datos clave de cada alternativa o servicio.');
    }

    public function archivo(int $id)
    {
        $f = Fuente::findOrFail($id);
        abort_unless($f->tieneArchivo(), 404);

        return Storage::disk('local')->response($f->archivo, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function borrar(int $id)
    {
        $f = Fuente::findOrFail($id);
        DB::transaction(function () use ($id) {
            Traza::where('fuente_id', $id)->delete();
            Asiento::where('fuente_id', $id)->update(['fuente_id' => null]);
            Fuente::where('id', $id)->delete();
            C::log('Fuente eliminada', "#{$id}");
        });
        if ($f->archivo) Storage::disk('local')->delete($f->archivo);
        return back()->with('ok', 'Fuente eliminada y relaciones actualizadas.');
    }
}
