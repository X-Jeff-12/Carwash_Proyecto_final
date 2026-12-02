document.addEventListener('click', event => {
    const boton = event.target.closest('[data-abrir-proceso]');
    if (!boton) return;
    const ventana = document.getElementById('proceso-calculo');
    const destino = ventana.querySelector('[data-desarrollo-tablas]');
    if (!destino) { ventana.showModal(); return; }
    destino.replaceChildren();
    const resultados = document.querySelector('[data-resultados]');
    for (const elemento of resultados.querySelectorAll('h2,h3,summary,.stat,table')) {
        if (elemento.closest('form,dialog') || elemento.querySelector('input,select,button,form')) continue;
        const copia = elemento.cloneNode(true);
        if (elemento.matches('table')) {
            const marco = document.createElement('div');
            marco.className = 'scroll';
            marco.append(copia);
            destino.append(marco);
        } else if (elemento.matches('.stat')) {
            destino.append(copia);
        } else {
            const titulo = document.createElement('p');
            titulo.textContent = elemento.textContent.trim();
            destino.append(titulo);
        }
    }
    ventana.showModal();
});
const procesoInicial = document.querySelector('dialog[data-abrir-al-cargar]');
if (procesoInicial) document.querySelector('[data-abrir-proceso]').click();
