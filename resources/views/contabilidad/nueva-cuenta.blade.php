<dialog id="nueva-cuenta" class="cuenta-dialogo" aria-labelledby="titulo-nueva-cuenta">
    <form method="POST" action="{{ route('diario.cuentas.guardar') }}" data-form-cuenta>
        @csrf
        <h2 id="titulo-nueva-cuenta">Crear cuenta contable</h2>
        <div class="f">
            <label>Código<input name="codigo" maxlength="40" required autofocus></label>
            <label>Nombre<input name="nombre" maxlength="255" required></label>
            <label>Tipo
                <select name="tipo" required>
                    <option value="">Seleccionar tipo</option>
                    @foreach(\App\Models\Cuenta::TIPOS as $valor => $etiqueta)
                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </label>
            <label>Naturaleza
                <select name="naturaleza" required>
                    <option value="">Seleccionar naturaleza</option>
                    <option value="deudora">Deudora</option>
                    <option value="acreedora">Acreedora</option>
                </select>
            </label>
            <label>Comportamiento
                <select name="comportamiento">
                    <option value="">Sin clasificar</option>
                    <option value="fijo">Fijo</option>
                    <option value="variable">Variable</option>
                </select>
            </label>
        </div>
        <p class="noticia" role="alert" data-error-cuenta hidden></p>
        <div class="actions">
            <button class="btn" type="submit">Guardar cuenta</button>
            <button class="btn sec" type="button" data-cerrar-cuenta>Cancelar</button>
        </div>
    </form>
</dialog>
