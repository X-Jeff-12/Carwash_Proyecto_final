const dialogoEliminar = document.querySelector('#eliminar-propuesta');

document.querySelectorAll('[data-eliminar-propuesta]').forEach(boton => {
    boton.addEventListener('click', () => {
        dialogoEliminar.querySelector('[data-nombre-propuesta]').textContent = boton.dataset.nombre;
        dialogoEliminar.querySelector('form').action = boton.dataset.accion;
        dialogoEliminar.showModal();
    });
});

dialogoEliminar.querySelector('[data-cancelar-eliminacion]').addEventListener('click', () => dialogoEliminar.close());
