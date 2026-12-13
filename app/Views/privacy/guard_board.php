<?php
$brand = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($cliente['color_primario'] ?? '')) ? $cliente['color_primario'] : '#1f2937';
$statusClass = ['gestionada' => 'ok', 'desactualizada' => 'warn', 'pendiente' => 'pending'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Avance por unidad · <?= esc($cliente['nombre_tercero']) ?></title>
    <link rel="icon" href="<?= base_url('favicon.ico') ?>" sizes="any">
    <style>
        :root { --brand: <?= $brand ?>; --ok: #15803d; --ok-bg: #dcfce7; --warn: #92400e; --warn-bg: #fef3c7; --pending: #374151; --pending-bg: #f3f4f6; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; background: #f3f4f6; color: #111827; }
        .topbar { background: var(--brand); color: #fff; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; position: sticky; top: 0; z-index: 5; }
        .topbar h1 { font-size: 1rem; margin: 0; line-height: 1.25; }
        .topbar small { display: block; font-weight: 400; opacity: .85; font-size: .78rem; }
        .topbar a { color: #fff; text-decoration: none; font-size: .82rem; background: rgba(255,255,255,.16); padding: 8px 12px; border-radius: 8px; white-space: nowrap; }
        .wrap { max-width: 960px; margin: 0 auto; padding: 16px; display: grid; gap: 14px; }
        .card { background: #fff; border-radius: 12px; padding: 16px; box-shadow: 0 2px 10px rgba(0,0,0,.05); }
        .card h2 { font-size: 1rem; margin: 0 0 10px; }
        .summary-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
        .stat { border-radius: 10px; padding: 10px; text-align: center; }
        .stat b { display: block; font-size: 1.5rem; }
        .stat span { font-size: .78rem; }
        .stat.ok { background: var(--ok-bg); color: var(--ok); }
        .stat.warn { background: var(--warn-bg); color: var(--warn); }
        .stat.pending { background: var(--pending-bg); color: var(--pending); }
        .progress { height: 12px; background: #e5e7eb; border-radius: 6px; overflow: hidden; margin: 12px 0 4px; }
        .progress span { display: block; height: 100%; background: var(--ok); }
        .muted { color: #6b7280; font-size: .82rem; margin: 0; line-height: 1.45; }
        .notice { border-left: 4px solid #d4a514; background: #fffbeb; padding: 10px 12px; border-radius: 6px; font-size: .84rem; line-height: 1.45; }
        .actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
        .btn { border: 0; background: var(--brand); color: #fff; font-weight: 700; font-size: .92rem; padding: 12px 16px; border-radius: 10px; cursor: pointer; min-height: 44px; }
        .btn.secondary { background: #e5e7eb; color: #111827; }
        .tools { display: grid; gap: 10px; }
        .tools input[type=search] { width: 100%; font-size: 1rem; padding: 12px 14px; border: 1px solid #d1d5db; border-radius: 10px; min-height: 44px; }
        .chips { display: flex; flex-wrap: wrap; gap: 6px; border: 0; padding: 0; margin: 0; }
        .chips legend { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
        .chips label { position: relative; }
        .chips input { position: absolute; opacity: 0; inset: 0; margin: 0; cursor: pointer; }
        .chips span { display: inline-block; border: 1px solid #d1d5db; background: #fff; border-radius: 999px; padding: 8px 14px; font-size: .86rem; font-weight: 600; min-height: 38px; }
        .chips input:checked + span { background: #111827; color: #fff; border-color: #111827; }
        .chips input:focus-visible + span { outline: 3px solid #d4a514; outline-offset: 2px; }
        .group { background: #fff; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,.05); }
        .group summary { list-style: none; cursor: pointer; padding: 14px 16px; display: flex; align-items: center; gap: 10px; font-weight: 700; }
        .group summary::-webkit-details-marker { display: none; }
        .group summary::before { content: ""; width: .55em; height: .55em; border-right: 2px solid currentColor; border-bottom: 2px solid currentColor; rotate: -45deg; flex-shrink: 0; }
        .group[open] summary::before { rotate: 45deg; }
        @media (prefers-reduced-motion: no-preference) { .group summary::before { transition: rotate .2s; } }
        .group summary .count { margin-left: auto; font-weight: 600; font-size: .82rem; color: #6b7280; white-space: nowrap; }
        .group summary:focus-visible { outline: 3px solid #d4a514; outline-offset: -3px; border-radius: 12px; }
        .units { list-style: none; margin: 0; padding: 0 12px 14px; display: grid; grid-template-columns: repeat(auto-fill, minmax(92px, 1fr)); gap: 8px; }
        .unit { border-radius: 10px; padding: 10px 6px; text-align: center; border: 1px solid transparent; }
        .unit strong { display: block; font-size: 1.05rem; }
        .unit small { display: block; font-size: .72rem; margin-top: 2px; font-weight: 600; }
        .unit.ok { background: var(--ok-bg); color: var(--ok); border-color: #86efac; }
        .unit.warn { background: var(--warn-bg); color: var(--warn); border-color: #fcd34d; }
        .unit.pending { background: #fff; color: var(--pending); border-color: #d1d5db; border-style: dashed; }
        .unit.ok small::before { content: "✓ "; }
        .unit.warn small::before { content: "! "; }
        .empty { text-align: center; padding: 20px; }
        dialog { border: 0; border-radius: 16px; padding: 20px; width: min(420px, calc(100vw - 24px)); text-align: center; }
        dialog::backdrop { background: rgba(0,0,0,.6); }
        dialog img { width: 100%; height: auto; display: block; background: #fff; }
        dialog h2 { margin: 0 0 6px; font-size: 1.1rem; }
        footer { text-align: center; color: #9ca3af; font-size: .75rem; padding: 6px 16px 24px; }
        @media (max-width: 420px) { .stat b { font-size: 1.25rem; } .units { grid-template-columns: repeat(auto-fill, minmax(76px, 1fr)); } }
    </style>
</head>
<body>
    <header class="topbar">
        <h1>Avance de autorizaciones<small><?= esc($cliente['nombre_tercero']) ?></small></h1>
        <a href="<?= esc($backUrl, 'attr') ?>"><?= in_array($rol, ['superadmin', 'admin'], true) ? 'Volver al modulo' : 'Inicio' ?></a>
    </header>

    <main class="wrap">
        <section class="card" aria-labelledby="summary-title">
            <h2 id="summary-title">Resumen del conjunto</h2>
            <?php if ($board['total'] === 0): ?>
                <p class="notice">Todavia no hay apartamentos o casas configurados. La administracion debe configurarlos en el modulo de datos personales.</p>
            <?php else: ?>
                <div class="summary-grid">
                    <div class="stat ok"><b><?= $board['al_dia'] ?></b><span>Al dia</span></div>
                    <div class="stat warn"><b><?= $board['debe_actualizar'] ?></b><span>Deben actualizar</span></div>
                    <div class="stat pending"><b><?= $board['pendientes'] ?></b><span>Pendientes</span></div>
                </div>
                <div class="progress" role="img" aria-label="<?= $board['porcentaje'] ?> por ciento de unidades al dia"><span style="width:<?= $board['porcentaje'] ?>%"></span></div>
                <p class="muted"><strong><?= $board['porcentaje'] ?>%</strong> de <?= $board['total'] ?> unidades al dia<?= $authorizationVersion ? ' · Autorizacion vigente v' . $authorizationVersion : '' ?> · Actualizado <?= esc($generatedAt) ?></p>
            <?php endif; ?>
            <?php if ($portalReady): ?>
                <div class="actions">
                    <button type="button" class="btn" data-open-qr>Mostrar QR al residente</button>
                    <button type="button" class="btn secondary" onclick="location.reload()">Actualizar</button>
                </div>
            <?php else: ?>
                <p class="notice" style="margin-top:12px">El portal de firma todavia no esta habilitado: la administracion debe publicar Politica, Aviso y Autorizacion.</p>
            <?php endif; ?>
        </section>

        <p class="notice"><strong>Uso de esta pantalla:</strong> muestra solo si cada unidad ya completo el tramite. No muestra nombres ni lo que decidio cada persona. "Al dia" significa que al menos un residente de la unidad ya decidio; invite a los demas adultos a hacerlo tambien.</p>

        <?php if ($board['total'] > 0): ?>
        <section class="card tools" aria-label="Buscar y filtrar unidades">
            <label for="unit-search" class="muted">Buscar apartamento o casa</label>
            <input type="search" id="unit-search" inputmode="search" autocomplete="off" placeholder="Ejemplo: 402">
            <fieldset class="chips">
                <legend>Filtrar por estado</legend>
                <label><input type="radio" name="status-filter" value="all" checked><span>Todas</span></label>
                <label><input type="radio" name="status-filter" value="pending-any"><span>Faltan (<?= $board['pendientes'] + $board['debe_actualizar'] ?>)</span></label>
                <label><input type="radio" name="status-filter" value="ok"><span>Al dia (<?= $board['al_dia'] ?>)</span></label>
            </fieldset>
            <p class="muted" id="filter-result" aria-live="polite"></p>
        </section>

        <div id="groups">
            <?php foreach ($board['grupos'] as $group): ?>
                <details class="group" data-group open style="margin-bottom:10px">
                    <summary><?= esc($group['nombre']) ?><span class="count"><?= $group['al_dia'] ?>/<?= $group['total'] ?> · <?= $group['porcentaje'] ?>%</span></summary>
                    <ul class="units">
                        <?php foreach ($group['unidades'] as $unit): ?>
                            <li class="unit <?= $statusClass[$unit['status']] ?>" data-unit="<?= esc(mb_strtolower($unit['unidad']), 'attr') ?>" data-status="<?= $statusClass[$unit['status']] ?>">
                                <strong><?= esc($unit['unidad']) ?></strong><small><?= esc($unit['status_label']) ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            <?php endforeach; ?>
            <p class="card empty muted" id="no-results" hidden>No hay unidades que coincidan con la busqueda.</p>
        </div>
        <?php endif; ?>
    </main>

    <?php if ($portalReady): ?>
    <dialog id="qr-dialog" closedby="any" aria-labelledby="qr-title">
        <h2 id="qr-title">Autorizacion de datos personales</h2>
        <p class="muted" style="margin-bottom:12px">El residente escanea este codigo con su celular, verifica su correo y decide por si mismo.</p>
        <img src="<?= esc($qrUrl, 'attr') ?>" alt="Codigo QR del portal de autorizacion de datos personales" width="420" height="420" loading="lazy">
        <form method="dialog" style="margin-top:14px"><button class="btn" type="submit" autofocus>Cerrar</button></form>
    </dialog>
    <?php endif; ?>

    <footer>Censo APP · Cycloid Talent SAS</footer>

    <script>
    (function () {
        var dialog = document.getElementById('qr-dialog');
        var opener = document.querySelector('[data-open-qr]');
        if (dialog && opener) {
            opener.addEventListener('click', function () { dialog.showModal(); });
            if (!('closedBy' in HTMLDialogElement.prototype)) {
                dialog.addEventListener('click', function (event) {
                    if (event.target !== dialog) return;
                    var rect = dialog.getBoundingClientRect();
                    var inside = rect.top <= event.clientY && event.clientY <= rect.top + rect.height
                        && rect.left <= event.clientX && event.clientX <= rect.left + rect.width;
                    if (!inside) dialog.close();
                });
            }
        }

        var search = document.getElementById('unit-search');
        if (!search) return;
        var groups = [].slice.call(document.querySelectorAll('[data-group]'));
        var noResults = document.getElementById('no-results');
        var result = document.getElementById('filter-result');

        function apply() {
            var term = search.value.trim().toLowerCase();
            var filter = document.querySelector('input[name="status-filter"]:checked').value;
            var visibleTotal = 0;
            groups.forEach(function (group) {
                var visible = 0;
                group.querySelectorAll('[data-unit]').forEach(function (unit) {
                    var status = unit.dataset.status;
                    var statusOk = filter === 'all' || (filter === 'ok' ? status === 'ok' : status !== 'ok');
                    var show = statusOk && (term === '' || unit.dataset.unit.indexOf(term) !== -1);
                    unit.hidden = !show;
                    if (show) visible++;
                });
                group.hidden = visible === 0;
                if (term !== '' && visible > 0) group.open = true;
                visibleTotal += visible;
            });
            noResults.hidden = visibleTotal > 0;
            result.textContent = (term !== '' || filter !== 'all') ? visibleTotal + ' unidades encontradas' : '';
        }

        search.addEventListener('input', apply);
        document.querySelectorAll('input[name="status-filter"]').forEach(function (radio) { radio.addEventListener('change', apply); });
    })();
    </script>
</body>
</html>
