const diario = document.querySelector('[data-lineas-diario]');
const plantilla = document.querySelector('#plantilla-linea-diario');
const agregarFila = document.querySelector('[data-agregar-fila]');
const dialogo = document.querySelector('#nueva-cuenta');
const formularioCuenta = dialogo.querySelector('[data-form-cuenta]');
const errorCuenta = dialogo.querySelector('[data-error-cuenta]');
const avisoCuenta = document.querySelector('[data-aviso-cuenta]');
const cuentas = plantilla.content.querySelector('select');
const normalizar = texto => texto.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase().trim();

function actualizarCuentas(fila) {
    const lista = fila.querySelector('select');
    const seleccion = lista.value;
    const busqueda = normalizar(fila.querySelector('[data-buscar-cuenta]').value);
    const opciones = Array.from(cuentas.options)
        .filter(opcion => !opcion.value || opcion.value === seleccion || normalizar(opcion.text).includes(busqueda))
        .map(opcion => opcion.cloneNode(true));

    if (opciones.length === 1 && busqueda) {
        opciones[0].text = 'Sin cuentas que coincidan';
    }
    lista.replaceChildren(...opciones);
    lista.value = seleccion;
}

function numerarFilas() {
    Array.from(diario.rows).forEach((fila, indice) => {
        fila.querySelector('[data-numero-fila]').textContent = indice + 1;
    });
    agregarFila.disabled = diario.rows.length >= 100;
}

agregarFila.addEventListener('click', () => {
    const fila = plantilla.content.firstElementChild.cloneNode(true);
    diario.append(fila);
    numerarFilas();
    fila.querySelector('[data-buscar-cuenta]').focus();
});

diario.addEventListener('click', evento => {
    const quitar = evento.target.closest('[data-quitar-fila]');
    if (!quitar) return;
    quitar.closest('tr').remove();
    numerarFilas();
    agregarFila.focus();
});

diario.addEventListener('input', evento => {
    if (evento.target.matches('[data-buscar-cuenta]')) actualizarCuentas(evento.target.closest('tr'));
});

diario.addEventListener('keydown', evento => {
    if (evento.key !== 'Enter' || !evento.target.matches('[data-buscar-cuenta]')) return;
    evento.preventDefault();
    const lista = evento.target.closest('tr').querySelector('select');
    if (!lista.value && lista.options.length === 2) lista.selectedIndex = 1;
    lista.focus();
});

document.querySelector('[data-abrir-cuenta]').addEventListener('click', () => dialogo.showModal());
dialogo.querySelector('[data-cerrar-cuenta]').addEventListener('click', () => dialogo.close());

formularioCuenta.addEventListener('submit', async evento => {
    evento.preventDefault();
    const guardar = formularioCuenta.querySelector('button[type="submit"]');
    guardar.disabled = true;
    errorCuenta.hidden = true;

    try {
        const respuesta = await fetch(formularioCuenta.action, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: new FormData(formularioCuenta),
        });

        if (respuesta.status === 422) {
            const { errors } = await respuesta.json();
            errorCuenta.textContent = Object.values(errors).flat().join(' ');
            errorCuenta.hidden = false;
            return;
        }
        if (!respuesta.ok) throw new Error();

        const { codigo, nombre } = await respuesta.json();
        const etiqueta = `${codigo} · ${nombre}`;
        const siguiente = Array.from(cuentas.options).find(opcion => opcion.value.localeCompare(codigo) > 0);
        cuentas.add(new Option(etiqueta, codigo), siguiente ?? null);
        Array.from(diario.rows).forEach(actualizarCuentas);

        const libre = Array.from(diario.rows).find(fila => !fila.querySelector('select').value);
        if (libre) {
            libre.querySelector('[data-buscar-cuenta]').value = '';
            actualizarCuentas(libre);
            libre.querySelector('select').value = codigo;
        }

        formularioCuenta.reset();
        dialogo.close();
        avisoCuenta.textContent = `Cuenta creada. ${etiqueta} ya está disponible para el asiento.`;
        avisoCuenta.hidden = false;
    } catch {
        errorCuenta.textContent = 'No se pudo guardar la cuenta. Verifica la conexión y vuelve a intentarlo.';
        errorCuenta.hidden = false;
    } finally {
        guardar.disabled = false;
    }
});

numerarFilas();
