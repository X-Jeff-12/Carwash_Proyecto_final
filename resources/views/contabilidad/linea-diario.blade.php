<tr data-linea-diario>
    <td data-numero-fila>{{ $i + 1 }}</td>
    <td>
        <input type="search" class="buscar-cuenta" data-buscar-cuenta aria-label="Buscar cuenta por nombre o código" placeholder="Buscar cuenta por nombre o código" autocomplete="off">
        <select name="cuenta[]" aria-label="Cuenta">
            <option value="">Seleccionar cuenta</option>
            @foreach($cuentas as $cuenta)
                <option value="{{ $cuenta->codigo }}" @selected($usarAnteriores && old("cuenta.$i") === $cuenta->codigo)>{{ $cuenta->codigo }} · {{ $cuenta->nombre }}</option>
            @endforeach
        </select>
    </td>
    @foreach(['debe' => 'Debe', 'haber' => 'Haber'] as $campo => $etiqueta)
        @php($valor = $usarAnteriores ? old("$campo.$i") : null)
        <td><input type="number" step="0.01" min="0" max="999999999999.99" name="{{ $campo }}[]" aria-label="{{ $etiqueta }} ($)" value="{{ is_numeric($valor) ? $valor : '' }}" placeholder="0.00"></td>
    @endforeach
    <td><button type="button" class="btn sec sm" data-quitar-fila aria-label="Quitar fila" @if($i < 2) hidden @endif>Quitar</button></td>
</tr>
