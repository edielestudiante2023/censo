<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Censo de mascotas</title>
    <?= view('public/partials/form_styles', ['cliente' => $cliente]) ?>
</head>
<body>
    <main class="wrap">
        <header class="top">
            <?php if (! empty($cliente['logo'])): ?><img class="logo" src="<?= base_url($cliente['logo']) ?>" alt=""><?php endif; ?>
            <div>
                <h1>Censo de mascotas</h1>
                <p><?= esc($cliente['nombre_tercero']) ?> · <?= esc(($inmueble['torre_nombre'] ?? '') ? $inmueble['torre_nombre'] . ' - ' . $inmueble['identificador'] : $inmueble['identificador']) ?></p>
            </div>
        </header>

        <form method="post" action="<?= base_url('q/' . $token . '/submit') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="inmueble_id" value="<?= esc($inmueble['id']) ?>">


            <h2>Tus datos como responsable de las mascotas</h2>
            <div class="grid">
                <div><label for="firmante_documento">Tu documento</label><input id="firmante_documento" name="firmante_documento" maxlength="30" required></div>
                <div>
                    <label for="responsable_telefono">Telefono</label>
                    <input id="responsable_telefono" name="responsable_telefono" inputmode="tel">
                </div>
                <div>
                    <label for="responsable_correo">Correo</label>
                    <input type="email" id="responsable_correo" name="responsable_correo">
                </div>
                <div class="full">
                    <label for="firmante_nombre">Tu nombre completo</label>
                    <input id="firmante_nombre" name="firmante_nombre" required>
                </div>
            </div>

            <h2>Mascotas</h2><p class="muted">Adjunta solo imagenes o soportes de tus mascotas; evita incluir personas o documentos de identidad.</p>
            <div id="mascotas" class="repeat">
                <?= view('public/partials/pet_row', ['tiposMascota' => $catalogos['tiposMascota'], 'required' => true]) ?>
            </div>
            <div class="actions"><button class="btn btn-muted" type="button" data-add="mascotas">Agregar mascota</button></div>

            <?= view('public/partials/privacy_acceptance', ['privacy' => $privacy, 'privacyNonce' => $privacyNonce]) ?>

            <button class="btn btn-primary submit" type="submit">Enviar censo de mascotas</button>
        </form>
    </main>

    <?= view('public/partials/repeater_script') ?>
</body>
</html>
