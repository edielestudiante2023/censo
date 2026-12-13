<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel · Censo APP</title>
    <link rel="icon" href="<?= base_url('favicon.ico') ?>" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url('favicon-32x32.png') ?>">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; background: #f3f4f6; color: #111827; }
        .topbar { background: #1f2937; color: #fff; padding: 14px 22px; display: flex; align-items: center; justify-content: space-between; }
        .topbar h1 { font-size: 1.05rem; margin: 0; }
        .topbar a { color: #fff; text-decoration: none; font-size: .85rem; background: rgba(255,255,255,.12); padding: 7px 14px; border-radius: 8px; }
        .topbar a:hover { background: rgba(255,255,255,.22); }
        .wrap { max-width: 900px; margin: 28px auto; padding: 0 18px; }
        .card { background: #fff; border-radius: 14px; padding: 26px; box-shadow: 0 4px 14px rgba(0,0,0,.06); }
        .badge { display: inline-block; background: #eef2ff; color: #3730a3; font-size: .75rem; font-weight: 600; padding: 4px 10px; border-radius: 999px; text-transform: capitalize; }
        .alert { padding: 10px 13px; border-radius: 10px; font-size: .85rem; margin-bottom: 14px; }
        .alert-error { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        .modules { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 12px; margin-top: 22px; }
        .module { display: block; text-decoration: none; color: #111827; border: 1px solid #e5e7eb; border-radius: 12px; padding: 16px; background: #f9fafb; }
        .module strong { display: block; margin-bottom: 5px; }
        .module span { color: #6b7280; font-size: .84rem; line-height: 1.35; }
        .module:hover { border-color: #1f2937; background: #fff; }
        h2 { margin: 6px 0 4px; }
        p.muted { color: #6b7280; font-size: .9rem; margin: 0; }
    </style>
</head>
<body>
    <div class="topbar">
        <h1>Censo APP</h1>
        <a href="<?= base_url('logout') ?>">Cerrar sesion</a>
    </div>
    <div class="wrap">
        <?php if (session('error')): ?>
            <div class="alert alert-error"><?= esc(session('error')) ?></div>
        <?php endif; ?>

        <div class="card">
            <span class="badge"><?= esc($rol ?? 'sin rol') ?></span>
            <h2>Hola, <?= esc($nombre ?? 'usuario') ?> 👋</h2>
            <p class="muted"><?= esc($email ?? '') ?></p>
            <p class="muted" style="margin-top:16px;">Bienvenido al panel.</p>

            <?php if (in_array($rol ?? '', ['superadmin', 'admin'], true)): ?>
                <div class="modules">
                    <a class="module" href="<?= base_url('admin/clientes') ?>">
                        <strong>Clientes</strong>
                        <span>Crear conjuntos, editar branding y preparar la configuracion del inmueble.</span>
                    </a>
                    <?php if (($rol ?? '') === 'superadmin'): ?>
                    <a class="module" href="<?= base_url('admin/usuarios') ?>">
                        <strong>Usuarios internos</strong>
                        <span>Crear y administrar superadministradores y administradores del aplicativo.</span>
                    </a>
                    <?php endif; ?>
                </div>
            <?php elseif (in_array($rol ?? '', ['cliente', 'consejo', 'comite'], true)): ?>
                <div class="modules">
                    <?php $censoHabilitado = !empty($instrumentos['censo_poblacional']) || !empty($instrumentos['censo_mascotas']); ?>
                    <?php if ($censoHabilitado): ?>
                    <a class="module" href="<?= base_url('tablero') ?>">
                        <strong>Tablero</strong>
                        <span>Consultar avance y faltantes de los instrumentos habilitados.</span>
                    </a>
                    <a class="module" href="<?= base_url('respuestas') ?>">
                        <strong>Respuestas</strong>
                        <span>Ver y exportar los censos recibidos del conjunto.</span>
                    </a>
                    <?php endif; ?>
                    <?php if (!empty($instrumentos['censo_poblacional'])): ?>
                    <a class="module" href="<?= base_url('inteligencia') ?>">
                        <strong>Estadisticas</strong>
                        <span>Graficos: sexo, torre, edad, parentesco y mas, con filtros.</span>
                    </a>
                    <?php endif; ?>
                    <?php if ($censoHabilitado): ?>
                    <a class="module" href="<?= base_url('qr') ?>">
                        <strong>Codigos QR</strong>
                        <span>Genera el QR de tu conjunto para imprimir y pegar en las torres.</span>
                    </a>
                    <?php endif; ?>
                    <?php if (!empty($instrumentos['tratamiento_datos'])): ?>
                    <a class="module" href="<?= base_url('datos-personales') ?>">
                        <strong>Datos personales</strong>
                        <span>Inventario, documentos, autorizaciones y solicitudes de titulares.</span>
                    </a>
                    <a class="module" href="<?= base_url('datos-personales/avance') ?>">
                        <strong>Avance por apartamento</strong>
                        <span>Que unidades ya autorizaron y cuales faltan, por torre.</span>
                    </a>
                    <?php endif; ?>
                    <?php if (!$censoHabilitado && empty($instrumentos['tratamiento_datos'])): ?>
                        <p class="muted">No hay instrumentos habilitados para este cliente. Contacta a la administracion de Cycloid.</p>
                    <?php endif; ?>
                </div>
            <?php elseif (($rol ?? '') === 'vigilancia'): ?>
                <div class="modules">
                    <?php if (!empty($instrumentos['tratamiento_datos'])): ?>
                    <a class="module" href="<?= base_url('datos-personales/avance') ?>">
                        <strong>Avance por apartamento</strong>
                        <span>Consulta que unidades ya autorizaron el tratamiento de datos y muestra el QR al residente.</span>
                    </a>
                    <?php else: ?>
                        <p class="muted">El programa de datos personales no esta habilitado para este conjunto.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <footer style="text-align:center; color:#9ca3af; font-size:.75rem; padding:10px 18px 26px;">
        Censo APP · Desarrollado por <strong>Enterprisesst</strong> · empowered by <strong>Cycloid Talent SAS</strong>
    </footer>
</body>
</html>
