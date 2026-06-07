// JavaScript Vanilla para el Sistema POS

document.addEventListener('DOMContentLoaded', () => {
    console.log('MOKANA POS cargado correctamente.');

    // Ejemplo de interactividad: Tooltips de Bootstrap (opcional)
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Manejo de eventos para botones de la interfaz
    // Aquí se agregará la lógica para ventas, productos, etc.
});
