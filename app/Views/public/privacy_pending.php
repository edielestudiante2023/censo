<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Informacion del censo</title>
<?= view('public/partials/form_styles', ['cliente' => $cliente]) ?></head><body><main class="wrap"><section class="panel">
<h1><?= esc($cliente['nombre_tercero']) ?></h1><p>La administracion esta preparando la informacion de privacidad de este formulario. Contactala para diligenciar el censo o ejercer tus derechos.</p>
<p><?= esc($cliente['email'] ?? '') ?> · <?= esc($cliente['telefono'] ?? '') ?></p></section></main></body></html>
