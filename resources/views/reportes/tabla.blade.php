@foreach($seccion['notas'] as $nota)
    <p class="reporte-nota">{{ $nota }}</p>
@endforeach

@if($seccion['filas'])
    <div class="scroll reporte-tabla">
        <table>
            <thead><tr>
                @foreach($seccion['columnas'] as $columna)
                    <th scope="col">{{ $columna }}</th>
                @endforeach
            </tr></thead>
            <tbody>
                @foreach($seccion['filas'] as $fila)
                    <tr>
                        @foreach($fila as $indice => $valor)
                            @php
                                $formato = $seccion['formatos'][$indice] ?? null;
                                $texto = match (true) {
                                    $valor === null => 'N/D',
                                    !is_numeric($valor) || $formato === null => $valor,
                                    $formato === '%' => number_format($valor * 100, 2).'%',
                                    $formato === '$' => '$'.number_format($valor, 2),
                                    default => number_format($valor, 2),
                                };
                            @endphp
                            <td @class(['num' => $formato !== null])>{{ $texto }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <p class="reporte-nota">Sin datos disponibles.</p>
@endif
