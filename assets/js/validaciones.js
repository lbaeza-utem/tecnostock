/**
 * Validaciones del lado del cliente (feedback inmediato).
 * IMPORTANTE: las mismas reglas se repiten en PHP (includes/funciones.php),
 * porque el JavaScript puede ser evitado por el usuario.
 */
document.addEventListener('DOMContentLoaded', function () {

    // Cualquier formulario con la clase "needs-validation" se valida antes de enviar
    document.querySelectorAll('form.needs-validation').forEach(function (form) {
        form.addEventListener('submit', function (evento) {
            if (!form.checkValidity() || !reglasPersonalizadas(form)) {
                evento.preventDefault();
                evento.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // Confirmación antes de desactivar / reactivar un producto
    document.querySelectorAll('form[data-confirmar]').forEach(function (form) {
        form.addEventListener('submit', function (evento) {
            if (!window.confirm(form.dataset.confirmar)) {
                evento.preventDefault();
            }
        });
    });

    // En movimientos: mostrar el stock disponible del producto elegido
    var selProducto = document.getElementById('id_producto');
    var infoStock = document.getElementById('infoStock');
    if (selProducto && infoStock) {
        var actualizar = function () {
            var opcion = selProducto.options[selProducto.selectedIndex];
            infoStock.textContent = opcion && opcion.dataset.stock !== undefined
                ? 'Stock actual: ' + opcion.dataset.stock + ' unidades'
                : '';
        };
        selProducto.addEventListener('change', actualizar);
        actualizar();
    }
});

/** Reglas que HTML5 no cubre: una salida no puede superar el stock disponible. */
function reglasPersonalizadas(form) {
    var ok = true;
    var tipo = form.querySelector('[name="tipo"]');
    var cantidad = form.querySelector('[name="cantidad"]');
    var producto = form.querySelector('#id_producto');

    if (tipo && cantidad && producto && producto.selectedIndex > 0) {
        var stock = parseInt(producto.options[producto.selectedIndex].dataset.stock, 10);
        var cant = parseInt(cantidad.value, 10);
        if (tipo.value === 'salida' && cant > stock) {
            cantidad.setCustomValidity('La salida (' + cant + ') supera el stock disponible (' + stock + ').');
            cantidad.reportValidity();
            ok = false;
        } else {
            cantidad.setCustomValidity('');
        }
    }
    return ok;
}
