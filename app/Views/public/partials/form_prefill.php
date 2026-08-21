<script>
/**
 * Copia el nombre y documento del ocupante (propietario o arrendatario, segun la
 * "Calidad de ocupacion") a la primera fila de residente, para no re-escribirlos.
 */
(function () {
    var btn = document.getElementById('copiar-ocupante');
    if (! btn) { return; }

    function firstVal(name) {
        var el = document.querySelector('[name="' + name + '[]"]');
        return el ? el.value.trim() : '';
    }

    btn.addEventListener('click', function () {
        var calidad = (document.getElementById('quien_vive') || {}).value || '';
        var srcName = '';
        var srcDoc = '';

        if (calidad === 'Propietario') {
            srcName = firstVal('propietarios_nombre');
            srcDoc = firstVal('propietarios_documento');
        } else if (calidad === 'Arrendatario') {
            srcName = firstVal('arrendatarios_nombre');
            srcDoc = firstVal('arrendatarios_documento');
        } else {
            var f = document.getElementById('firmante_nombre');
            srcName = f ? f.value.trim() : '';
        }

        if (! srcName) {
            alert('Primero completa el nombre del ocupante (propietario o arrendatario, segun la calidad de ocupacion).');
            return;
        }

        var resName = document.querySelector('#residentes [name="residentes_nombre[]"]');
        var resDoc = document.querySelector('#residentes [name="residentes_documento[]"]');
        if (resName) { resName.value = srcName; }
        if (resDoc && srcDoc) { resDoc.value = srcDoc; }
    });
})();
</script>
