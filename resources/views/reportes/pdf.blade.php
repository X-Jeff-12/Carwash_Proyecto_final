<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte financiero de {{ $cfg['empresa'] ?? 'Car Wash Hernández' }}</title>
    <style>
        @page { margin: 36pt 38pt 52pt; }
        body { font: 9pt/1.44 "DejaVu Sans", sans-serif; color: #172334; }
        h1 { font-size: 21pt; letter-spacing: -.25pt; line-height: 1.16; margin: 2pt 0 6pt; }
        h2 { font-size: 13pt; color: #184a6c; border-bottom: 1pt solid #a8c4d8; padding-bottom: 3pt; margin: 16pt 0 5pt; }
        h3 { font-size: 10pt; margin: 12pt 0 4pt; color: #244c67; }
        h2, h3 { page-break-after: avoid; }
        p { margin: 0 0 6pt; orphans: 2; widows: 2; }
        .portada { border-left: 4pt solid #15677e; padding: 3pt 0 3pt 10pt; margin-bottom: 12pt; }
        .etiqueta { font-size: 8pt; color: #31546c; letter-spacing: .7pt; }
        .reporte-nota { color: #34475b; overflow-wrap: break-word; word-wrap: break-word; }
        table { width: 100%; border-collapse: collapse; margin: 4pt 0 10pt; table-layout: auto; }
        thead { display: table-header-group; }
        tbody { display: table-row-group; }
        tr { page-break-inside: avoid; }
        th, td { font-size: 8pt; border: .6pt solid #becdda; padding: 3.5pt 4pt; vertical-align: top; word-wrap: break-word; }
        th { background: #dceaf3; color: #153b55; text-align: left; }
        td.num { text-align: right; white-space: nowrap; }
        .grafica-pista { width: 126pt; vertical-align: middle; }
        .grafica-barra { border-collapse: collapse; margin: 0; table-layout: fixed; }
        .grafica-barra td { border: 0; padding: 0; height: 9pt; font-size: 2pt; line-height: 2pt; }
    </style>
</head>
<body>
    <div class="portada">
        <p class="etiqueta">INFORME FINANCIERO</p>
        <h1>{{ $cfg['empresa'] ?? 'Car Wash Hernández' }}</h1>
        <p>Período contable del {{ $periodo->desde }} al {{ $periodo->hasta }}</p>
    </div>
    @foreach($informe['secciones'] as $clave => $seccion)
        @continue(in_array($clave, ['flujos', 'verificacion'], true))

        <h2>{{ $seccion['titulo'] }}</h2>
        @if($clave === 'propuesta')
            @include('reportes.decision-resumen')
        @else
            @include('reportes.tabla')
        @endif

        @if($clave === 'costos')
            @include('reportes.grafica-pdf', ['datos' => $informe['graficas']['costos'] ?? [], 'titulo' => 'Composición de costos por servicio', 'formato' => '$'])
            @include('reportes.grafica-pdf', ['datos' => $informe['graficas']['margen'] ?? [], 'titulo' => 'Margen por servicio', 'formato' => '%'])
        @elseif($clave === 'evidencias')
            @include('reportes.enlaces-evidencias')
        @elseif($clave === 'evaluacion')
            @include('reportes.grafica-pdf', ['datos' => $informe['graficas']['vpn'] ?? [], 'titulo' => 'VPN por alternativa', 'formato' => '$'])
        @endif
    @endforeach
</body>
</html>
