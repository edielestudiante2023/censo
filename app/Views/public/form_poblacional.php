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
            <input type="hidden" name="autorizacion_datos" value="1">

            <h2>Datos generales</h2>
            <div class="grid">
                <div>
                    <label for="firmante_nombre">Nombre de quien diligencia</label>
                    <input id="firmante_nombre" name="firmante_nombre" required autocomplete="name">
                </div>
                <div>
                    <label for="propietario_nombre">Propietario</label>
                    <input id="propietario_nombre" name="propietario_nombre" autocomplete="name">
                </div>
                <div>
                    <label for="correo_contacto">Correo de contacto</label>
                    <input type="email" id="correo_contacto" name="correo_contacto">
                </div>
                <div>
                    <label for="vive_en_copropiedad">El propietario vive en la copropiedad</label>
                    <select id="vive_en_copropiedad" name="vive_en_copropiedad">
                        <option value="">Selecciona...</option>
                        <option value="1">Si</option>
                        <option value="0">No</option>
                    </select>
                </div>
                <div class="full" data-show-field="vive_en_copropiedad" data-show-value="0">
                    <label for="direccion_notificacion">Direccion de notificacion</label>
                    <input id="direccion_notificacion" name="direccion_notificacion">
                    <small class="muted">Solo si no vive en la copropiedad.</small>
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
                <div data-show-field="quien_vive" data-show-value="Arrendatario">
                    <label for="arrendatario_telefono">Celular del arrendatario (citofonia)</label>
                    <input id="arrendatario_telefono" name="arrendatario_telefono" inputmode="tel">
                </div>
                <div data-show-field="quien_vive" data-show-value="Arrendatario">
                    <label for="administrado_por">&iquest;Lo administra una inmobiliaria?</label>
                    <select id="administrado_por" name="administrado_por">
                        <option value="">Selecciona...</option>
                        <option value="persona_natural">No, persona natural</option>
                        <option value="inmobiliaria">Si, inmobiliaria</option>
                    </select>
                </div>
                <div data-show-field="administrado_por" data-show-value="inmobiliaria">
                    <label for="inmobiliaria_nombre">Inmobiliaria</label>
                    <input id="inmobiliaria_nombre" name="inmobiliaria_nombre">
                </div>
                <div data-show-field="administrado_por" data-show-value="inmobiliaria">
                    <label for="inmobiliaria_telefono">Telefono inmobiliaria</label>
                    <input id="inmobiliaria_telefono" name="inmobiliaria_telefono">
                </div>
                <div class="full" data-show-field="administrado_por" data-show-value="inmobiliaria">
                    <label for="inmobiliaria_correo">Correo inmobiliaria</label>
                    <input type="email" id="inmobiliaria_correo" name="inmobiliaria_correo">
                </div>
                <div>
                    <label for="tiene_discapacidad">&iquest;Alguien tiene discapacidad o condicion relevante?</label>
                    <select id="tiene_discapacidad" name="tiene_discapacidad">
                        <option value="">Selecciona...</option>
                        <option value="1">Si</option>
                        <option value="0">No</option>
                    </select>
                </div>
                <div class="full" data-show-field="tiene_discapacidad" data-show-value="1">
                    <label for="discapacidad_descripcion">Discapacidad o condiciones relevantes</label>
                    <textarea id="discapacidad_descripcion" name="discapacidad_descripcion"></textarea>
                </div>
            </div>

            <div data-show-field="quien_vive" data-show-value="Propietario|Arrendatario|Familiar">
                <h2>Adultos que viven</h2>
                <div class="grid">
                    <div>
                        <label for="num_adultos">&iquest;Cuantos adultos viven?</label>
                        <input type="number" id="num_adultos" name="num_adultos" min="0" max="50" value="0" inputmode="numeric" data-count-for="adultos-list">
                    </div>
                </div>
                <div id="adultos-list" class="repeat"></div>
                <template id="adultos-list-template">
                    <div class="row grid">
                        <div><label>Nombre completo</label><input name="adulto_nombre[]" autocomplete="name"></div>
                        <div><label>Documento</label><input name="adulto_documento[]" inputmode="numeric"></div>
                        <div>
                            <label>Sexo</label>
                            <select name="adulto_sexo[]">
                                <option value="">Selecciona...</option>
                                <option value="M">Masculino</option>
                                <option value="F">Femenino</option>
                                <option value="Otro">Otro</option>
                                <option value="NR">Prefiero no responder</option>
                            </select>
                        </div>
                    </div>
                </template>

                <h2>Menores de edad</h2>
                <div class="grid">
                    <div>
                        <label for="num_menores">&iquest;Cuantos menores viven?</label>
                        <input type="number" id="num_menores" name="num_menores" min="0" max="50" value="0" inputmode="numeric" data-count-for="menores-list">
                    </div>
                </div>
                <div id="menores-list" class="repeat"></div>
                <template id="menores-list-template">
                    <div class="row grid">
                        <div><label>Nombre completo</label><input name="menor_nombre[]" autocomplete="name"></div>
                        <div><label>Documento</label><input name="menor_documento[]" inputmode="numeric"></div>
                        <div><label>Edad</label><input name="menor_edad[]" type="number" min="0" max="17" inputmode="numeric"></div>
                    </div>
                </template>

                <h2>Mascotas</h2>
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

            <h2>Telefonos de contacto</h2>
            <div id="telefonos" class="repeat"><input name="telefonos_numero[]" placeholder="Telefono" inputmode="tel"></div>
            <div class="actions"><button class="btn btn-muted" type="button" data-add="telefonos">Agregar telefono</button></div>

            <div class="full" style="margin-top:16px;">
                <label for="observaciones">Observaciones</label>
                <textarea id="observaciones" name="observaciones"></textarea>
            </div>

            <h2>Firma</h2>
            <canvas id="signaturePad" class="signature"></canvas>
            <input type="hidden" id="firma_imagen" name="firma_imagen" required>
            <div class="actions"><button class="btn btn-muted" type="button" id="clearSignature">Limpiar firma</button></div>

            <button class="btn btn-primary submit" type="submit">Enviar censo poblacional</button>
        </form>
    </main>

    <?= view('public/partials/repeater_script') ?>
    <?= view('public/partials/signature_script') ?>
    <?= view('public/partials/form_conditionals') ?>
    <?= view('public/partials/form_counts') ?>
</body>
</html>
