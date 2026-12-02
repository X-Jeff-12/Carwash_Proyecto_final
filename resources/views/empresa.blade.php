@extends('layouts.app')
@section('content')
<h1>Empresa y parámetros del estudio</h1><p class="lead">Configura los datos del negocio, el período y los valores predeterminados para nuevas decisiones de inversión.</p>
<p class="muted">Para modificar los supuestos de una decisión existente, abre <a href="{{ route('decisiones.index') }}">Decisiones de inversión</a>.</p>
<form method="POST" action="{{ route('empresa.guardar') }}" class="card">@csrf
@php($campos=['empresa'=>'Empresa','propietario'=>'Propietario','giro'=>'Giro','contacto'=>'Contacto','integrantes_contables'=>'Integrantes Contables','integrantes_sistemas'=>'Integrantes Ingeniería/Sistemas','resp_contable'=>'Responsable contable','resp_economico'=>'Responsable económico','resp_app'=>'Responsable aplicación','periodo'=>'Periodo evaluado'])
<div class="f">@foreach($campos as $campo=>$label)<label>{{ $label }}<input name="{{ $campo }}" value="{{ old($campo,$cfg[$campo]??'') }}" @if($campo==='empresa') required @endif></label>@endforeach
<label>Inicio del periodo<input type="date" name="periodo_inicio" value="{{ old('periodo_inicio',$cfg['periodo_inicio']??'') }}" required></label>
<label>Fin del periodo<input type="date" name="periodo_fin" value="{{ old('periodo_fin',$cfg['periodo_fin']??'') }}" required></label>
<label>TMAR predeterminada (%) <input type="number" name="tmar" min="0" max="100" step="0.01" value="{{ old('tmar', number_format((float) ($cfg['tmar'] ?? 12), 2, '.', '')) }}" required></label>
<label>Método depreciación<select name="metodo_dep">@foreach(['lr'=>'Línea recta','sda'=>'Suma de dígitos','ddb'=>'Saldo decreciente doble'] as $k=>$v)<option value="{{ $k }}" @selected(old('metodo_dep',$cfg['metodo_dep']??'lr')===$k)>{{ $v }}</option>@endforeach</select></label>
<label>Carta firmada<select name="carta_firmada"><option value="0" @selected(($cfg['carta_firmada']??'0')==='0')>Pendiente</option><option value="1" @selected(($cfg['carta_firmada']??'0')==='1')>Sí (comprobada)</option></select></label>
<label>Ingresos estimados del período ($)<input type="number" name="ingreso_bruto_estimado" step="0.01" min="0" value="{{ old('ingreso_bruto_estimado', number_format((float) ($cfg['ingreso_bruto_estimado'] ?? 0), 2, '.', '')) }}"></label>
<label>Ingresos de un mes normal ($)<input type="number" name="ingreso_mes_normal" step="0.01" min="0" value="{{ old('ingreso_mes_normal', number_format((float) ($cfg['ingreso_mes_normal'] ?? 0), 2, '.', '')) }}"></label>
<label>¿Ingreso estimado incluye aromatizantes?<select name="ingreso_incluye_aromas"><option value="si" @selected(($cfg['ingreso_incluye_aromas']??'si')==='si')>Sí</option><option value="no" @selected(($cfg['ingreso_incluye_aromas']??'si')==='no')>No</option></select></label>
</div>
<h2>Trazabilidad de parámetros</h2><div class="f"><label>TMAR — fuentes
<select name="f_tmar[]" multiple>@foreach($fuentes as $f)<option value="{{ $f->id }}" @selected(in_array($f->id,$trazas['tmar']??[]))>#{{ $f->id }} · {{ $f->tipo }} · {{ Str::limit($f->descripcion,45) }}</option>@endforeach</select></label></div>
@if(auth()->user()->isEditor())<button class="btn">Guardar configuración</button>@endif</form>
<div class="noticia"><b>Nota académica:</b> La TMAR es un supuesto de evaluación.</div>
@endsection
