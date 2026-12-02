@if($meses)
    @php
        $series = ['ingresos' => 'Ingresos', 'costos_gastos' => 'Costos y gastos'];
        $montos = [...array_column($meses, 'ingresos'), ...array_column($meses, 'costos_gastos')];
        $min = min([0, ...$montos]);
        $max = max([0, ...$montos]);
        $pasoEstimado = max(1, ($max - $min) / 4);
        $magnitud = 10 ** floor(log10($pasoEstimado));
        $paso = ceil($pasoEstimado / $magnitud) * $magnitud;
        $inferior = floor($min / $paso) * $paso;
        $superior = max($paso, ceil($max / $paso) * $paso);
        $amplitud = $superior - $inferior;
    @endphp

    <figure class="income-chart">
        <figcaption class="monthly-legend">
            @foreach($series as $clave => $nombre)
                <span class="serie-{{ $clave }}">{{ $nombre }}</span>
            @endforeach
        </figcaption>
        <div class="income-chart-scroll" tabindex="0" aria-label="Gráfica de ingresos, costos y gastos por mes">
            <div class="income-chart-area" style="--account-count: {{ count($meses) }}">
                <div class="income-chart-grid" aria-hidden="true">
                    @for($valor = $inferior; $valor <= $superior; $valor += $paso)
                        <div @class(['income-chart-line', 'chart-zero-line' => $valor == 0]) style="--position: {{ 100 * ($valor - $inferior) / $amplitud }}%">
                            <span>${{ number_format($valor, 0) }}</span>
                        </div>
                    @endfor
                </div>
                <ul class="income-chart-accounts">
                    @foreach($meses as $mes)
                        @php
                            $etiqueta = \Illuminate\Support\Carbon::createFromFormat('!Y-m', $mes['mes'])->locale('es')->isoFormat('MMM YYYY');
                        @endphp
                        <li class="income-chart-account">
                            <div class="monthly-columns">
                                @foreach($series as $clave => $nombre)
                                    @php
                                        $monto = $mes[$clave];
                                        $detalle = $etiqueta.' · '.$nombre.' $'.number_format($monto, 2);
                                    @endphp
                                    <div class="income-chart-column" title="{{ $detalle }}" style="--bar-start: {{ 100 * (min(0, $monto) - $inferior) / $amplitud }}%; --bar-size: {{ 100 * abs($monto) / $amplitud }}%">
                                        @if($monto != 0)
                                            <span @class(['income-chart-bar', 'serie-'.$clave, 'bar-negative' => $monto < 0]) aria-hidden="true"></span>
                                        @endif
                                        <span class="visually-hidden">{{ $detalle }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <span class="income-chart-label">{{ $etiqueta }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
        <details class="monthly-amounts">
            <summary>Ver importes mensuales</summary>
            <div class="scroll">
                <table>
                    <thead><tr><th>Mes</th><th class="num">Ingresos</th><th class="num">Costos y gastos</th></tr></thead>
                    <tbody>
                        @foreach($meses as $mes)
                            <tr>
                                <th scope="row">{{ \Illuminate\Support\Carbon::createFromFormat('!Y-m', $mes['mes'])->locale('es')->isoFormat('MMMM YYYY') }}</th>
                                <td class="num">${{ number_format($mes['ingresos'], 2) }}</td>
                                <td class="num">${{ number_format($mes['costos_gastos'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    </figure>
@else
    <p class="muted">No hay movimientos de ingresos, costos o gastos en el período seleccionado.</p>
@endif
