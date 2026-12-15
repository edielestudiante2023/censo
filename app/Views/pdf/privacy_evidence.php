<?php $evidence = \App\Libraries\CensusPrivacy::verifiedEvidence($censo); ?>
<?php if ($evidence): ?>
<div style="page-break-before:always">
    <h2>Constancia de autorizacion</h2>
    <p>Otorgante: <?= esc($evidence['otorgante']['nombre']) ?>. Documento: <?= esc($evidence['otorgante']['documento']) ?>.</p>
    <p>Decision: autorizacion expresa para el censo propio. Mayor de edad, identidad declarada por el otorgante. Metodo: casilla y envio del formulario.</p>
    <p>Fecha: <?= esc($evidence['fecha']) ?> (<?= esc($evidence['zona_horaria']) ?>). Registro: <?= (int) $evidence['otorgante']['registro_id'] ?>.</p>
    <?= $evidence['contenido']['autorizacion_html'] ?>
    <h2>Politica puesta a disposicion</h2>
    <?= $evidence['contenido']['politica_html'] ?>
    <p style="font-size:8px;word-wrap:break-word">Huella de integridad: <?= esc($censo['privacidad_evidencia_hash']) ?></p>
</div>
<?php endif; ?>
