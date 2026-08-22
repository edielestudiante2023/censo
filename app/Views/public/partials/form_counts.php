<script>
/**
 * Genera tantas filas como indique el numero: un input con data-count-for="id"
 * mantiene el contenedor #id con exactamente N clones de <template id="id-template">.
 * Al aumentar conserva lo ya escrito; al bajar quita del final. Reindexa los
 * campos indexados/archivo (mascotas).
 */
(function () {
    function reindex(container) {
        Array.prototype.forEach.call(container.children, function (row, i) {
            row.querySelectorAll('[data-indexed-name]').forEach(function (f) {
                f.name = f.getAttribute('data-indexed-name') + '[' + i + ']';
            });
            row.querySelectorAll('[data-file-prefix]').forEach(function (f) {
                f.name = f.getAttribute('data-file-prefix') + '_' + i;
            });
        });
    }

    document.querySelectorAll('[data-count-for]').forEach(function (input) {
        var id = input.getAttribute('data-count-for');
        var container = document.getElementById(id);
        var tpl = document.getElementById(id + '-template');
        if (! container || ! tpl) { return; }

        function sync() {
            var n = parseInt(input.value, 10);
            if (isNaN(n) || n < 0) { n = 0; }
            if (n > 50) { n = 50; }
            while (container.children.length < n) {
                container.appendChild(tpl.content.cloneNode(true));
            }
            while (container.children.length > n) {
                container.removeChild(container.lastElementChild);
            }
            reindex(container);
        }

        input.addEventListener('input', sync);
        input.addEventListener('change', sync);
        sync();
    });
})();
</script>
