<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Censo poblacional</title>
    <?= view('public/partials/form_styles', ['cliente' => $cliente]) ?>
</head>
<body>
    <main class="wrap">
        <header class="top">
            <?php if (! empty($cliente['logo'])): ?><img class="logo" src="<?= base_url($cliente['logo']) ?>" alt=""><?php endif; ?>
            <div>
                <h1>Censo poblacional</h1>
                <p><?= esc($cliente['nombre_tercero']) ?> · <?= esc(($inmueble['torre_nombre'] ?? '') ? $inmueble['torre_nombre'] . ' - ' . $inmueble['identificador'] : $inmueble['identificador']) ?></p>
            </div>
        </header>

        <form method="post" action="<?= base_url('q/' . $token . '/submit') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="inmueble_id" value="<?= esc($inmueble['id']) ?>">


            <h2>Datos generales</h2>
            <div class="grid">
                <div>
                    <label for="firmante_nombre">Nombre de quien diligencia</label>
                    <input id="firmante_nombre" name="firmante_nombre" required autocomplete="name">
                </div>
                <div><label for="firmante_documento">Tu documento</label><input id="firmante_documento" name="firmante_documento" maxlength="30" required></div>
                <div><label for="calidad_titular">Tu relacion con la unidad</label><select id="calidad_titular" name="calidad_titular" required><option value="">Selecciona...</option><option value="propietario">Propietario</option><option value="residente">Residente</option><option value="arrendatario">Arrendatario</option></select></div>
                <div>
                    <label for="correo_contacto">Correo de contacto</label>
                    <input type="email" id="correo_contacto" name="correo_contacto">
                </div>
                <div>
                    <label for="vive_en_copropiedad">Vives en la copropiedad</label>
                    <select id="vive_en_copropiedad" name="vive_en_copropiedad">
                        <option value="">Selecciona...</option>
                        <option value="1">Si</option>
                        <option value="0">No</option>
                    </select>
                </div>
                <div class="full" data-show-field="vive_en_copropiedad" data-show-value="0">
                    <label for="direccion_notificacion">Tu direccion de notificacion</label>
                    <input id="direccion_notificacion" name="direccion_notificacion">
                    <small class="muted">Solo si no vives en la copropiedad.</small>
                </div>
                <div>
                    <label for="quien_vive">Apartamento habitado por</label>
                    <select id="quien_vive" name="quien_vive">
                        <option value="">Selecciona...</option>
                        <option value="Propietario">Propietarios</option>
                        <option value="Arrendatario">Arrendado</option>
                        <option value="Familiar">Familiar u otro</option>
                        <option value="Desocupado">Desocupado</option>
                    </select>
                    <small class="muted">Si es "Desocupado" no se piden ocupantes.</small>
                </div>
            </div>

            <div data-show-field="quien_vive" data-show-value="Propietario|Arrendatario|Familiar">
                <h2>Adultos que viven</h2>
                <div class="grid">
                    <div>
                        <label for="num_adultos">&iquest;Cuantos adultos viven?</label>
                        <input type="number" id="num_adultos" name="num_adultos" min="0" max="50" value="0" inputmode="numeric">
                    </div>
                </div>


                <h2>Menores de edad</h2>
                <div class="grid">
                    <div>
                        <label for="num_menores">&iquest;Cuantos menores viven?</label>
                        <input type="number" id="num_menores" name="num_menores" min="0" max="50" value="0" inputmode="numeric">
                    </div>
                </div>


                <h2>Mascotas</h2><p class="muted">Adjunta solo imagenes o soportes de tus mascotas; evita incluir personas o documentos de identidad.</p>
                <div class="grid">
                    <div>
                        <label for="num_mascotas">&iquest;Cuantas mascotas?</label>
                        <input type="number" id="num_mascotas" name="num_mascotas" min="0" max="50" value="0" inputmode="numeric" data-count-for="mascotas-list">
                    </div>
                </div>
                <div id="mascotas-list" class="repeat"></div>
                <template id="mascotas-list-template"><?= view('public/partials/pet_row', ['tiposMascota' => $catalogos['tiposMascota'], 'required' => false, 'index' => 0]) ?></template>

                <h2>Vehiculos</h2>
                <div class="grid">
                    <div>
                        <label for="num_vehiculos">&iquest;Cuantos vehiculos?</label>
                        <input type="number" id="num_vehiculos" name="num_vehiculos" min="0" max="50" value="0" inputmode="numeric" data-count-for="vehiculos-list">
                    </div>
                </div>
                <div id="vehiculos-list" class="repeat"></div>
                <template id="vehiculos-list-template"><?= view('public/partials/vehicle_row', ['tiposVehiculo' => $catalogos['tiposVehiculo']]) ?></template>
            </div>

            <h2>Tus telefonos de contacto</h2>
            <div id="telefonos" class="repeat"><input name="telefonos_numero[]" placeholder="Telefono" inputmode="tel"></div>
            <div class="actions"><button class="btn btn-muted" type="button" data-add="telefonos">Agregar telefono</button></div>

            <?= view('public/partials/privacy_acceptance', ['privacy' => $privacy, 'privacyNonce' => $privacyNonce]) ?>

            <button class="btn btn-primary submit" type="submit">Enviar censo poblacional</button>
        </form>
    </main>

    <?= view('public/partials/repeater_script') ?>
    <?= view('public/partials/form_conditionals') ?>
    <?= view('public/partials/form_counts') ?>
</body>
</html>
