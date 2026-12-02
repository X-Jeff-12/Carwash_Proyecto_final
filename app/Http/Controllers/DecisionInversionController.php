<?php

namespace App\Http\Controllers;

use App\Models\DecisionInversion;
use App\Models\Fuente;
use App\Models\Traza;
use App\Services\ContabilidadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DecisionInversionController extends Controller
{
    public function index(Request $request): View
    {
        $busqueda = $request->validate(['q' => 'nullable|string|max:150'])['q'] ?? '';
        $decisiones = DecisionInversion::vigentes()->withCount('alternativas')
            ->when($busqueda !== '', fn ($consulta) => $consulta->whereLike('nombre', '%'.$busqueda.'%'))
            ->orderByDesc('id')->paginate(15)->appends($request->only('q'));

        return view('inversion.decisiones.index', compact('decisiones', 'busqueda'));
    }

    public function crear(): View
    {
        $decision = new DecisionInversion(DecisionInversion::supuestosPorDefecto());

        return $this->formulario($decision);
    }

    public function editar(DecisionInversion $decision): View
    {
        abort_if($decision->archivada, 404);
        return $this->formulario($decision);
    }

    private function formulario(DecisionInversion $decision): View
    {
        $fuentes = Fuente::orderBy('id')->get();
        $trazas = Traza::where('entidad', 'decision')->where('ref_id', $decision->id)->where('campo', 'tmar')
            ->get()->groupBy('campo');

        return view('inversion.decisiones.formulario', compact('decision', 'fuentes', 'trazas'));
    }

    public function guardar(Request $request, ?DecisionInversion $decision = null)
    {
        abort_if($decision?->archivada, 404);
        $datos = $request->validate([
            'nombre' => 'required|string|max:500',
            'descripcion' => 'nullable|string|max:5000',
            'tmar' => 'required|numeric|decimal:0,2|min:0|max:100',
            'metodo_dep' => ['required', Rule::in(array_keys(DecisionInversion::METODOS))],
            'referencia_desde' => 'required|date_format:Y-m-d',
            'referencia_hasta' => 'required|date_format:Y-m-d|after_or_equal:referencia_desde',
            'alternativas' => 'nullable|array|max:50',
            'alternativas.*' => 'nullable|string|max:255',
            'fuentes' => 'nullable|array:tmar',
            'fuentes.*' => 'array',
            'fuentes.*.*' => 'integer|exists:fuentes,id',
        ], [], ['referencia_desde' => 'costos desde', 'referencia_hasta' => 'costos hasta']);

        $decision ??= new DecisionInversion();
        $nombres = $datos['alternativas'] ?? [];
        $fuentes = $datos['fuentes'] ?? [];
        unset($datos['alternativas'], $datos['fuentes']);

        DB::transaction(function () use ($decision, $datos, $nombres, $fuentes) {
            $nueva = !$decision->exists;
            if (!$nueva) {
                $decision = DecisionInversion::vigentes()->lockForUpdate()->findOrFail($decision->id);
            }
            $decision->fill($datos)->save();
            if ($nueva) {
                foreach (array_filter($nombres, fn (?string $nombre) => $nombre !== null && $nombre !== '') as $nombre) {
                    $decision->alternativas()->create(['nombre' => $nombre, 'nivel' => 'pendiente', 'demo' => 0]);
                }
            }
            Traza::where('entidad', 'decision')->where('ref_id', $decision->id)->where('campo', 'tmar')->delete();
            foreach ($fuentes as $campo => $ids) {
                foreach (array_unique($ids) as $id) {
                    Traza::create(['entidad' => 'decision', 'ref_id' => $decision->id, 'campo' => $campo, 'fuente_id' => $id]);
                }
            }
            ContabilidadService::log($nueva ? 'Decisión de inversión creada' : 'Decisión de inversión actualizada', "#{$decision->id} {$decision->nombre}");
        });

        return redirect()->route('catalogo', ['modulo' => 'alternativas', 'decision' => $decision->id])
            ->with('ok', 'Decisión guardada.');
    }

    public function eliminar(Request $request, DecisionInversion $decision)
    {
        $request->validate(['confirmar' => 'accepted'], [
            'confirmar.accepted' => 'Confirma que quieres eliminar la propuesta.',
        ]);

        DB::transaction(function () use ($decision) {
            $vigente = DecisionInversion::vigentes()->lockForUpdate()->findOrFail($decision->id);
            $vigente->archivada = true;
            $vigente->save();
            ContabilidadService::log('Propuesta de inversión eliminada', "#{$vigente->id} {$vigente->nombre}");
        });

        return redirect()->route('decisiones.index')->with('ok', 'Propuesta de inversión eliminada.');
    }
}
