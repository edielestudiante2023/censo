<section class="panel" style="margin:16px 0;padding:16px;border:1px solid #dfe3e8;border-radius:8px">
    <h2>Tu informacion y tus derechos</h2>
    <p>Este formulario recoge tus datos y cantidades del hogar. No incluyas datos de salud ni nombres o documentos de otros adultos o menores.</p>
    <details><summary>Para que usamos tus datos y como ejercer tus derechos</summary><?= $privacy['autorizacion_html'] ?></details>
    <details style="margin-top:12px"><summary>Consultar politica de tratamiento de datos · version <?= (int) $privacy['politica_version'] ?></summary><?= $privacy['politica_html'] ?></details>
    <p>Para consultar, corregir o solicitar la eliminacion de tus datos, escribe a <a href="mailto:<?= esc($privacy['email'], 'attr') ?>"><?= esc($privacy['email']) ?></a>.</p>
</section>
