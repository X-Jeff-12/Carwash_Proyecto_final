const form = document.getElementById('form-alternativa');
const resumen = form.querySelector('[data-resumen-alternativa]');
const formato = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });

function actualizarResumen() {
    const servicio = form.elements.servicio_id.selectedOptions[0];
    resumen.hidden = !servicio?.value;
    if (resumen.hidden) return;

    const precioIngresado = form.elements.precio_proyectado.value;
    const precio = Number(precioIngresado || servicio.dataset.precio);
    const precioActual = Number(form.elements.precio_actual.value);
    const precioNeto = precio - precioActual;
    const costoIngresado = form.elements.costo_por_servicio.value;
    const costo = costoIngresado || servicio.dataset.costo;
    const cantidadAnual = Number(form.elements.lavados_mes.value) * 12;
    const mantenimiento = Number(form.elements.mantenimiento_anual.value);
    const energia = Number(form.elements.energia_anual.value);
    const costoAnual = cantidadAnual * Number(costo) + mantenimiento + energia;
    const origen = precioIngresado ? 'Guardado en la alternativa' : 'Catálogo de servicios';
    const diferencia = precioActual > 0
        ? `Precio adicional por servicio ${formato.format(precio)} − ${formato.format(precioActual)} = ${formato.format(precioNeto)}.`
        : `Precio por servicio ${formato.format(precioNeto)}.`;

    resumen.textContent = costo === ''
        ? `${diferencia} ${origen}. El período seleccionado carece de costo unitario. Puedes ingresarlo arriba.`
        : `${diferencia} ${origen}. Costo variable por unidad ${formato.format(Number(costo))}. Costo operativo anual estimado ${formato.format(costoAnual)}.`;
}

form.addEventListener('input', actualizarResumen);
form.addEventListener('change', actualizarResumen);
form.addEventListener('click', event => {
    const enlace = event.target.closest('[data-fuente-campo]');
    if (!enlace) return;
    const detalle = form.querySelector('#cotizacion');
    detalle.open = true;
    detalle.querySelector('select').value = enlace.dataset.fuenteCampo;
});
actualizarResumen();
