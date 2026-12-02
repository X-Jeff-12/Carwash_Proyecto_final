@if(count($evals ?? []) && count($evaluacionesGuardadas ?? []))
    <section class="card" data-comparacion-escenario>
        <h2>Resultado guardado y simulado</h2>
        <div class="scroll">
            <table>
                <thead>
                    <tr><th rowspan="2" scope="col">Alternativa</th>
                        <th colspan="3" scope="colgroup">Guardado</th>
                        <th colspan="3" scope="colgroup">Simulado</th>
                        <th rowspan="2" class="num" scope="col">Diferencia de VPN</th></tr>
                    <tr><th class="num">Servicios por mes</th><th class="num">Costo anual</th><th class="num">VPN</th>
                        <th class="num">Servicios por mes</th><th class="num">Costo anual</th><th class="num">VPN</th></tr>
                </thead>
                <tbody>
                    @foreach($evals as $simulada)
                        @php
                            $guardada = $evaluacionesGuardadas[$simulada['alt_id']] ?? null;
                            $diferencia = $guardada ? $simulada['indicadores']['vpn'] - $guardada['indicadores']['vpn'] : null;
                        @endphp
                        <tr>
                            <th scope="row">{{ $simulada['alt']['nombre'] }}</th>
                            @foreach([$guardada, $simulada] as $resultado)
                                <td class="num">{{ $resultado ? number_format($resultado['alt']['lavados_mes'], 0) : '—' }}</td>
                                <td class="num">{{ $resultado ? '$'.number_format($resultado['costo'], 2) : '—' }}</td>
                                <td class="num">{{ $resultado ? '$'.number_format($resultado['indicadores']['vpn'], 2) : '—' }}</td>
                            @endforeach
                            <td class="num">{{ $diferencia === null ? '—' : ($diferencia > 0 ? '+' : '').'$'.number_format($diferencia, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
