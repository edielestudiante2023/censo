<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuracion - <?= esc($cliente['nombre_tercero']) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/lib/dataTables.dataTables.min.css') ?>">
    <link rel="icon" href="<?= base_url('favicon.ico') ?>" sizes="any">
</head>
<body>
    <?php $errors = session('errors') ?? []; ?>

    <div class="topbar">
        <h1>Censo APP</h1>
        <nav>
            <a href="<?= base_url('admin/clientes/' . $cliente['id']) ?>">Cliente</a>
            <a href="<?= base_url('admin/clientes') ?>">Clientes</a>
            <a href="<?= base_url('dashboard') ?>">Dashboard</a>
            <a href="<?= base_url('logout') ?>">Cerrar sesion</a>
        </nav>
    </div>

    <main class="wrap">
        <div class="header">
            <div>
                <h2>Configuracion del conjunto</h2>
                <p><?= esc($cliente['nombre_tercero']) ?> · <?= esc($cliente['tipo_conjunto']) ?></p>
            </div>
            <a class="btn btn-muted" href="<?= base_url('admin/clientes/' . $cliente['id']) ?>">Volver al cliente</a>
        </div>

        <?php if (session('error')): ?>
            <div class="alert alert-error"><?= esc(session('error')) ?></div>
        <?php endif; ?>
        <?php if (session('success')): ?>
            <div class="alert alert-success"><?= esc(session('success')) ?></div>
        <?php endif; ?>
        <?php if (! empty($errors)): ?>
            <div class="errors">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= esc($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <section class="stats">
            <div class="stat"><strong><?= esc($totales['torres']) ?></strong><span>Torres</span></div>
            <div class="stat"><strong><?= esc($totales['casas']) ?></strong><span>Casas</span></div>
            <div class="stat"><strong><?= esc($totales['apartamentos']) ?></strong><span>Apartamentos</span></div>
            <div class="stat"><strong><?= esc($totales['inmuebles']) ?></strong><span>Total inmuebles</span></div>
        </section>

        <section class="grid">
            <div class="card">
                <h3>Tipo de conjunto</h3>
                <p class="muted" style="margin:-4px 0 12px;">Define si el conjunto maneja apartamentos, casas o ambos. Solo organiza la vista; por si solo no crea inmuebles.</p>
                <form method="post" action="<?= base_url('admin/clientes/' . $cliente['id'] . '/config/tipo') ?>">
                    <?= csrf_field() ?>
                    <label for="tipo_conjunto" title="Apartamentos = torres con pisos. Casas = numeracion simple. Mixto = ambos.">Tipo</label>
                    <select id="tipo_conjunto" name="tipo_conjunto" required>
                        <?php foreach (['apartamentos' => 'Apartamentos', 'casas' => 'Casas', 'mixto' => 'Mixto'] as $key => $label): ?>
                            <option value="<?= esc($key) ?>" <?= $cliente['tipo_conjunto'] === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="actions">
                        <button class="btn btn-primary" type="submit">Actualizar tipo</button>
                    </div>
                </form>
            </div>

            <div class="card">
                <h3>Crear torre manual</h3>
                <p class="muted" style="margin:-4px 0 12px;">Crea <strong>solo la torre</strong> (el edificio), <strong>vacia, sin apartamentos</strong>. Normalmente <strong>no la necesitas</strong>: "Generar apartamentos" crea la torre automaticamente. Usala solo para registrar una torre con nombre especial.</p>
                <form method="post" action="<?= base_url('admin/clientes/' . $cliente['id'] . '/config/torres') ?>">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <div>
                            <label for="nombre" title="Nombre visible de la torre.">Nombre</label>
                            <input id="nombre" name="nombre" value="<?= esc(old('nombre')) ?>" placeholder="Torre 1" maxlength="100" required>
                            <small class="muted" style="display:block; margin-top:4px;">Ej: Torre 1, Torre Norte.</small>
                        </div>
                        <div>
                            <label for="num_pisos" title="Cantidad de pisos (opcional, solo informativo).">Pisos</label>
                            <input type="number" id="num_pisos" name="num_pisos" value="<?= esc(old('num_pisos')) ?>" min="1" max="200">
                            <small class="muted" style="display:block; margin-top:4px;">Opcional. Ej: 10.</small>
                        </div>
                    </div>
                    <div class="hint">No agrega apartamentos: la torre queda vacia hasta que uses "Generar apartamentos".</div>
                    <div class="actions">
                        <button class="btn btn-primary" type="submit">Crear torre</button>
                    </div>
                </form>
            </div>

            <div class="card">
                <h3>Generar casas</h3>
                <p class="muted" style="margin:-4px 0 12px;">Crea <strong>casas numeradas en masa</strong> (no usa torres). Para conjuntos de casas.</p>
                <form method="post" action="<?= base_url('admin/clientes/' . $cliente['id'] . '/config/generar-casas') ?>">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <div>
                            <label for="prefijo" title="Texto que va antes del numero.">Prefijo</label>
                            <input id="prefijo" name="prefijo" value="<?= esc(old('prefijo', 'Casa ')) ?>" maxlength="20">
                            <small class="muted" style="display:block; margin-top:4px;">Ej: "Casa " &rarr; Casa 1.</small>
                        </div>
                        <div>
                            <label for="padding" title="Ceros a la izquierda del numero.">Relleno</label>
                            <input type="number" id="padding" name="padding" value="<?= esc(old('padding', '0')) ?>" min="0" max="10">
                            <small class="muted" style="display:block; margin-top:4px;">Ej: 3 &rarr; Casa 001. 0 = sin ceros.</small>
                        </div>
                        <div>
                            <label for="desde" title="Primer numero del rango.">Desde</label>
                            <input type="number" id="desde" name="desde" value="<?= esc(old('desde', '1')) ?>" min="1" required>
                            <small class="muted" style="display:block; margin-top:4px;">Ej: 1.</small>
                        </div>
                        <div>
                            <label for="hasta" title="Ultimo numero del rango.">Hasta</label>
                            <input type="number" id="hasta" name="hasta" value="<?= esc(old('hasta', '50')) ?>" min="1" required>
                            <small class="muted" style="display:block; margin-top:4px;">Ej: 50.</small>
                        </div>
                    </div>
                    <div class="hint">Ejemplo: prefijo "Casa ", desde 1, hasta 50 genera Casa 1 ... Casa 50. Los existentes se omiten.</div>
                    <div class="actions">
                        <button class="btn btn-primary" type="submit">Generar casas</button>
                    </div>
                </form>
            </div>

            <div class="card">
                <h3>Generar apartamentos</h3>
                <p class="muted" style="margin:-4px 0 12px;">Crea los apartamentos en masa <strong>y crea la torre automaticamente</strong> si no existe. Es la opcion que usas normalmente para edificios.</p>
                <form method="post" action="<?= base_url('admin/clientes/' . $cliente['id'] . '/config/generar-apartamentos') ?>">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <div style="grid-column:1 / -1;">
                            <label for="torre_id" title="Elige una torre ya creada, o crea torres nuevas por prefijo.">Torre destino</label>
                            <select id="torre_id" name="torre_id">
                                <option value="">➕ Crear torres nuevas (por prefijo y numero)</option>
                                <?php foreach ($torres as $t): ?>
                                    <option value="<?= (int) $t['id'] ?>"><?= esc($t['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="muted" style="display:block; margin-top:4px;">Elige una torre existente para generar dentro de ella (ideal si es 1 sola torre con nombre propio), o "Crear nuevas" para varias.</small>
                        </div>
                        <div class="js-nueva-torre">
                            <label for="prefijo_torre" title="Con 1 sola torre es el nombre exacto. Con varias, se le agrega el numero.">Nombre de la torre</label>
                            <input id="prefijo_torre" name="prefijo_torre" value="<?= esc(old('prefijo_torre', 'Torre')) ?>" maxlength="60">
                            <small class="muted" style="display:block; margin-top:4px;">1 torre: nombre exacto (ej. "Edificio Senderos del Laurel"). Varias: se numeran (Torre 1, Torre 2).</small>
                        </div>
                        <div>
                            <label for="piso_inicial" title="Piso donde EMPIEZAN los apartamentos (no la planta baja).">Piso inicial</label>
                            <input type="number" id="piso_inicial" name="piso_inicial" value="<?= esc(old('piso_inicial', '1')) ?>" min="1" max="200" required>
                            <small class="muted" style="display:block; margin-top:4px;">Piso del primer apto. Ej: 3 si los pisos 1-2 son recepcion/parqueaderos.</small>
                        </div>
                        <div>
                            <label for="pisos" title="Cuantos pisos de apartamentos hay.">Pisos</label>
                            <input type="number" id="pisos" name="pisos" value="<?= esc(old('pisos', '5')) ?>" min="1" max="200" required>
                            <small class="muted" style="display:block; margin-top:4px;">Cantidad de pisos. Ej: 8 &rarr; del piso 3 al 10.</small>
                        </div>
                        <div class="js-nueva-torre">
                            <label for="torre_desde" title="Numero de la primera torre a generar.">Torre desde</label>
                            <input type="number" id="torre_desde" name="torre_desde" value="<?= esc(old('torre_desde', '1')) ?>" min="1">
                            <small class="muted" style="display:block; margin-top:4px;">1 y 1 = una sola torre.</small>
                        </div>
                        <div class="js-nueva-torre">
                            <label for="torre_hasta" title="Numero de la ultima torre a generar.">Torre hasta</label>
                            <input type="number" id="torre_hasta" name="torre_hasta" value="<?= esc(old('torre_hasta', '1')) ?>" min="1">
                            <small class="muted" style="display:block; margin-top:4px;">Ej: 3 &rarr; genera Torre 1, 2 y 3.</small>
                        </div>
                        <div>
                            <label for="aptos_por_piso" title="Cuantos apartamentos hay en cada piso.">Aptos por piso</label>
                            <input type="number" id="aptos_por_piso" name="aptos_por_piso" value="<?= esc(old('aptos_por_piso', '4')) ?>" min="1" max="200" required>
                            <small class="muted" style="display:block; margin-top:4px;">Ej: 8.</small>
                        </div>
                        <div>
                            <label for="apto_desde" title="Numero del primer apartamento de cada piso.">Apto inicial</label>
                            <input type="number" id="apto_desde" name="apto_desde" value="<?= esc(old('apto_desde', '1')) ?>" min="1" required>
                            <small class="muted" style="display:block; margin-top:4px;">Ej: 1 &rarr; 301, 302, 303...</small>
                        </div>
                    </div>
                    <div id="apto-preview" class="hint" style="border-left:3px solid #3b82f6; padding-left:10px;">Completa los campos para ver la vista previa.</div>
                    <div class="hint">El identificador se arma como <strong>{piso}{apto}</strong>. Ejemplo Senderos del Laurel: piso inicial <strong>3</strong>, <strong>8</strong> pisos y <strong>8</strong> aptos por piso genera 301, 302 ... 308, 401 ... 1008. Deja piso inicial en 1 para edificios que arrancan en el primer piso. Las torres existentes se reutilizan.</div>
                    <div class="actions">
                        <button class="btn btn-primary" type="submit">Generar apartamentos</button>
                    </div>
                </form>
                <script>
                (function () {
                    var ids = ['piso_inicial', 'pisos', 'torre_desde', 'torre_hasta', 'aptos_por_piso', 'apto_desde'];
                    var el = {};
                    ids.forEach(function (k) { el[k] = document.getElementById(k); });
                    var box = document.getElementById('apto-preview');
                    var torreSel = document.getElementById('torre_id');
                    var prefijoEl = document.getElementById('prefijo_torre');
                    if (! box || ids.some(function (k) { return ! el[k]; })) { return; }
                    function n(k) { return parseInt(el[k].value, 10); }
                    function pad(v, d) { v = '' + v; while (v.length < d) { v = '0' + v; } return v; }
                    function singleTower() { return torreSel && torreSel.value !== ''; }
                    function toggleTorreFields() {
                        var hide = singleTower();
                        var nodes = document.querySelectorAll('.js-nueva-torre');
                        for (var i = 0; i < nodes.length; i++) { nodes[i].style.display = hide ? 'none' : ''; }
                    }
                    function refresh() {
                        var pi = n('piso_inicial'), np = n('pisos'), app = n('aptos_por_piso'), ad = n('apto_desde');
                        var single = singleTower();
                        var td = n('torre_desde'), th = n('torre_hasta');
                        var baseBad = [pi, np, app, ad].some(function (x) { return isNaN(x) || x < 1; });
                        var rangeBad = ! single && (isNaN(td) || isNaN(th) || td < 1 || th < td);
                        if (baseBad || rangeBad) {
                            box.style.borderLeftColor = '#9ca3af';
                            box.textContent = 'Completa los campos para ver la vista previa.';
                            return;
                        }
                        if (ad >= 100) {
                            box.style.borderLeftColor = '#dc2626';
                            box.innerHTML = '⚠ <strong>Apto inicial</strong> debe ser el numero del apto dentro del piso (ej. 1), no el identificador completo (ej. 301). Con estos valores saldrian numeros como <strong>' + pi + pad(ad, ('' + (ad + app - 1)).length) + '</strong>.';
                            return;
                        }
                        var digits = Math.max(2, ('' + (ad + app - 1)).length);
                        function id(piso, apto) { return '' + piso + pad(apto, digits); }
                        var torres = single ? 1 : (th - td + 1);
                        var first = id(pi, ad);
                        var last = id(pi + np - 1, ad + app - 1);
                        var total = np * app * torres;
                        var prefijo = prefijoEl ? (prefijoEl.value.trim() || 'Torre') : 'Torre';
                        var destino;
                        if (single) {
                            destino = 'la torre "' + torreSel.options[torreSel.selectedIndex].text + '"';
                        } else if (torres === 1) {
                            destino = 'la torre "' + prefijo + '"';
                        } else {
                            destino = torres + ' torres nuevas ("' + prefijo + ' 1" ... "' + prefijo + ' ' + torres + '")';
                        }
                        var ej = [];
                        for (var a = 0; a < Math.min(app, 3); a++) { ej.push(id(pi, ad + a)); }
                        box.style.borderLeftColor = '#3b82f6';
                        box.innerHTML = 'Vista previa: se generaran <strong>' + total + '</strong> apartamentos en ' + destino + ' (' + np + ' pisos x ' + app + '). '
                            + 'Primero: <strong>' + first + '</strong> &middot; Ultimo: <strong>' + last + '</strong>. '
                            + 'Ejemplo: ' + ej.join(', ') + ' ... ' + last + '.';
                    }
                    ids.forEach(function (k) { el[k].addEventListener('input', refresh); });
                    if (torreSel) { torreSel.addEventListener('change', function () { toggleTorreFields(); refresh(); }); }
                    if (prefijoEl) { prefijoEl.addEventListener('input', refresh); }
                    toggleTorreFields();
                    refresh();
                })();
                </script>
            </div>

            <div class="card">
                <h3>Torres</h3>
                <p class="muted" style="margin:-4px 0 12px;">Lista de las torres del conjunto. Se crean solas al "Generar apartamentos". <strong>Archivar</strong> quita una torre, pero solo si esta vacia (sin apartamentos).</p>
                <?php if (empty($torres)): ?>
                    <div class="empty">No hay torres creadas.</div>
                <?php else: ?>
                    <div class="inline-list">
                        <?php foreach ($torres as $torre): ?>
                            <div class="torre-row">
                                <div>
                                    <strong><?= esc($torre['nombre']) ?></strong>
                                    <div class="muted"><?= $torre['num_pisos'] ? esc($torre['num_pisos']) . ' pisos' : 'Sin pisos definidos' ?></div>
                                </div>
                                <form method="post" action="<?= base_url('admin/clientes/' . $cliente['id'] . '/config/torres/' . $torre['id'] . '/delete') ?>" onsubmit="return confirm('Archivar esta torre?');">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-danger" type="submit">Archivar</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card full">
                <h3>Inmuebles recientes</h3>
                <?php if (empty($inmuebles)): ?>
                    <div class="empty">No hay inmuebles creados.</div>
                <?php else: ?>
                    <form method="post" action="<?= base_url('admin/clientes/' . $cliente['id'] . '/config/inmuebles/eliminar') ?>" id="bulk-inmuebles-form" onsubmit="return confirm('Eliminar definitivamente los inmuebles seleccionados? Esta accion no se puede deshacer.');">
                        <?= csrf_field() ?>
                        <div class="actions" style="margin-bottom:12px; display:flex; align-items:center; gap:12px;">
                            <button class="btn btn-danger" type="submit">Eliminar seleccionados</button>
                            <span class="muted" id="bulk-count">0 seleccionados</span>
                        </div>
                        <table id="inmuebles-table" style="width:100%">
                            <thead>
                                <tr>
                                    <th style="width:36px;"><input type="checkbox" id="check-all" title="Seleccionar todos"></th>
                                    <th>Tipo</th>
                                    <th>Torre</th>
                                    <th>Identificador</th>
                                    <th>Piso</th>
                                    <th>Creado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($inmuebles as $inmueble): ?>
                                    <tr>
                                        <td data-label="Sel"><input type="checkbox" class="row-check" name="ids[]" value="<?= (int) $inmueble['id'] ?>"></td>
                                        <td data-label="Tipo"><?= esc($inmueble['tipo']) ?></td>
                                        <td data-label="Torre"><?= esc($inmueble['torre_nombre'] ?? 'N/A') ?></td>
                                        <td data-label="Identificador"><strong><?= esc($inmueble['identificador']) ?></strong></td>
                                        <td data-label="Piso"><?= esc($inmueble['piso'] ?? 'N/A') ?></td>
                                        <td data-label="Creado"><?= esc($inmueble['created_at'] ?? '') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </form>
                    <p style="margin-top:12px;">Se muestran maximo 200 inmuebles para mantener esta pantalla liviana. El borrado por tipo de abajo aplica a todos, incluidos los no listados.</p>

                    <div class="danger-zone" style="margin-top:16px; border-top:1px solid #e5e7eb; padding-top:12px;">
                        <h4>Eliminar una generacion completa</h4>
                        <p class="muted">Borra definitivamente TODOS los inmuebles del tipo indicado. No elimina los que ya tengan censos o consentimientos asociados.</p>
                        <div class="actions" style="display:flex; gap:12px; flex-wrap:wrap;">
                            <form method="post" action="<?= base_url('admin/clientes/' . $cliente['id'] . '/config/inmuebles/eliminar-todos') ?>" onsubmit="return confirm('Eliminar TODOS los apartamentos del cliente? Esta accion no se puede deshacer.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="tipo" value="apartamento">
                                <button class="btn btn-danger" type="submit">Eliminar todos los apartamentos</button>
                            </form>
                            <form method="post" action="<?= base_url('admin/clientes/' . $cliente['id'] . '/config/inmuebles/eliminar-todos') ?>" onsubmit="return confirm('Eliminar TODAS las casas del cliente? Esta accion no se puede deshacer.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="tipo" value="casa">
                                <button class="btn btn-danger" type="submit">Eliminar todas las casas</button>
                            </form>
                        </div>
                    </div>

                    <script src="<?= base_url('assets/js/lib/jquery-3.7.1.min.js') ?>"></script>
                    <script src="<?= base_url('assets/js/lib/dataTables.min.js') ?>"></script>
                    <script>
                    jQuery(function ($) {
                        var table = $('#inmuebles-table').DataTable({
                            pageLength: 25,
                            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'Todos']],
                            order: [],
                            columnDefs: [{ orderable: false, searchable: false, targets: 0 }],
                            language: {
                                search: 'Buscar:',
                                lengthMenu: 'Mostrar _MENU_ inmuebles',
                                info: 'Mostrando _START_ a _END_ de _TOTAL_ inmuebles',
                                infoEmpty: 'Sin inmuebles',
                                infoFiltered: '(filtrado de _MAX_)',
                                zeroRecords: 'No se encontraron inmuebles',
                                paginate: { first: 'Primero', last: 'Ultimo', next: 'Siguiente', previous: 'Anterior' }
                            }
                        });

                        function updateCount() {
                            $('#bulk-count').text(table.$('.row-check:checked').length + ' seleccionados');
                            var pageChecks = $(table.rows({ page: 'current' }).nodes()).find('.row-check');
                            $('#check-all').prop('checked', pageChecks.length > 0 && pageChecks.filter(':checked').length === pageChecks.length);
                        }

                        $('#check-all').on('change', function () {
                            var checked = this.checked;
                            $(table.rows({ page: 'current' }).nodes()).find('.row-check').prop('checked', checked);
                            updateCount();
                        });
                        $('#inmuebles-table tbody').on('change', '.row-check', updateCount);
                        table.on('draw', updateCount);

                        // DataTables saca del DOM las filas fuera de la pagina actual; para que el
                        // borrado incluya lo seleccionado en otras paginas, se inyectan al enviar.
                        $('#bulk-inmuebles-form').on('submit', function () {
                            var form = this;
                            $(form).find('input.dt-selected').remove();
                            table.$('.row-check:checked').each(function () {
                                $('<input type="hidden" name="ids[]" class="dt-selected">').val(this.value).appendTo(form);
                            });
                        });

                        updateCount();
                    });
                    </script>
                <?php endif; ?>
            </div>
        </section>
    </main>
    <?= view('partials/home_fab') ?>
</body>
</html>
