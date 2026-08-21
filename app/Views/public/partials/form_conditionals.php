<script>
/**
 * Motor de visibilidad condicional del formulario de censo.
 * Cada elemento con data-show-field/data-show-value se muestra solo cuando el
 * campo de control tiene alguno de los valores permitidos (separados por "|").
 * data-show-scope="row" busca el control dentro de la misma fila (repeaters).
 * Los campos ocultos se deshabilitan para que no se envien valores obsoletos.
 */
(function () {
    var form = document.querySelector('form');
    if (! form) { return; }

    function controllingValue(el) {
        var field = el.getAttribute('data-show-field');
        var scope = el.getAttribute('data-show-scope') === 'row' ? el.closest('.row') : form;
        if (! scope) { return ''; }
        var ctrl = scope.querySelector('[name="' + field + '"]') || scope.querySelector('[data-indexed-name="' + field + '"]');
        if (! ctrl || ctrl.disabled) { return ''; }
        return String(ctrl.value);
    }

    function evaluate() {
        form.querySelectorAll('[data-show-field]').forEach(function (el) {
            var allowed = (el.getAttribute('data-show-value') || '').split('|');
            var show = allowed.indexOf(controllingValue(el)) !== -1;
            el.style.display = show ? '' : 'none';
            var fields = el.matches('input, select, textarea') ? [el] : el.querySelectorAll('input, select, textarea');
            Array.prototype.forEach.call(fields, function (f) { f.disabled = ! show; });
        });
    }

    // Dos pasadas para resolver condicionales encadenados (p. ej. arrendatario -> inmobiliaria -> datos).
    function run() { evaluate(); evaluate(); }

    form.addEventListener('change', run);
    form.addEventListener('input', run);
    run();
})();
</script>
