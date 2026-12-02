@if($datos)
    @php
        $maximo = max(0.00001, ...array_map(fn ($fila) => abs($fila[2]), $datos));
        $colores = ['MD' => '#2563eb', 'MOD' => '#047857', 'CIF' => '#a16207'];
    @endphp
    <h3>{{ $titulo }}</h3>
    <table class="grafica">
        <thead><tr><th>Concepto</th><th>Serie</th><th>Valor</th><th>Magnitud</th></tr></thead>
        <tbody>
            @foreach($datos as [$nombre, $serie, $valor])
                @php
                    $ancho = $valor == 0 ? 0 : max(1, (int) round(abs($valor) / $maximo * 120));
                    $color = $valor < 0 ? '#b91c1c' : ($colores[$serie] ?? '#047857');
                @endphp
                <tr>
                    <td>{{ $nombre }}</td><td>{{ $serie }}</td>
                    <td class="num">{{ $formato === '%' ? number_format($valor * 100, 2).'%' : '$'.number_format($valor, 2) }}</td>
                    <td class="grafica-pista">
                        @if($ancho)
                            <table class="grafica-barra" style="width:{{ $ancho }}pt">
                                <tr><td style="background-color:{{ $color }}">&nbsp;</td></tr>
                            </table>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
