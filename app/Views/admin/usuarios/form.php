<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title) ?> · Censo APP</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <link rel="icon" href="<?= base_url('favicon.ico') ?>" sizes="any">
</head>
<body>
    <?php
        $value = static fn (string $key, mixed $default = '') => old($key, $usuario[$key] ?? $default);
        $errors = session('errors') ?? [];
    ?>

    <div class="topbar">
        <h1>Censo APP</h1>
        <nav>
            <a href="<?= base_url('admin/usuarios') ?>">Usuarios internos</a>
            <a href="<?= base_url('dashboard') ?>">Dashboard</a>
            <a href="<?= base_url('logout') ?>">Cerrar sesion</a>
        </nav>
    </div>

    <main class="wrap">
        <div class="header">
            <div>
                <h2><?= esc($title) ?></h2>
                <p>Acceso administrativo global, sin asociacion a un conjunto.</p>
            </div>
            <a class="btn btn-muted" href="<?= base_url('admin/usuarios') ?>">Volver</a>
        </div>

        <?php if (session('error')): ?>
            <div class="alert alert-error"><?= esc(session('error')) ?></div>
        <?php endif; ?>

        <section class="card">
            <?php if (! empty($errors)): ?>
                <div class="errors">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= esc($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= esc($action) ?>">
                <?= csrf_field() ?>
                <div class="grid">
                    <div class="full">
                        <label for="nombre">Nombre</label>
                        <input id="nombre" name="nombre" value="<?= esc($value('nombre')) ?>" maxlength="191" required autofocus>
                    </div>

                    <div>
                        <label for="email">Correo electronico</label>
                        <input type="email" id="email" name="email" value="<?= esc($value('email')) ?>" maxlength="191" required>
                    </div>

                    <div>
                        <label for="telefono">Telefono</label>
                        <input id="telefono" name="telefono" value="<?= esc($value('telefono')) ?>" maxlength="50">
                    </div>

                    <div>
                        <label for="rol_id">Rol</label>
                        <select id="rol_id" name="rol_id" required>
                            <option value="">Selecciona...</option>
                            <?php foreach ($roles as $rol): ?>
                                <option value="<?= esc($rol['id']) ?>" <?= (string) $value('rol_id') === (string) $rol['id'] ? 'selected' : '' ?>>
                                    <?= esc($rol['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="hint">Superadmin tiene acceso total; admin gestiona clientes y sus usuarios.</div>
                    </div>

                    <div>
                        <label for="password"><?= $isEdit ? 'Nueva contrasena' : 'Contrasena temporal' ?></label>
                        <input type="password" id="password" name="password" <?= $isEdit ? '' : 'required' ?> minlength="12" autocomplete="new-password">
                        <div class="hint"><?= $isEdit ? 'Dejala vacia para conservar la actual.' : 'Minimo 12 caracteres. Se enviara por correo junto con el enlace de acceso.' ?></div>
                    </div>

                    <div class="full checks">
                        <input type="hidden" name="activo" value="0">
                        <input type="checkbox" id="activo" name="activo" value="1" <?= (string) $value('activo', 1) === '1' ? 'checked' : '' ?>>
                        <label for="activo" style="margin:0;">Usuario activo</label>
                    </div>
                </div>

                <div class="actions">
                    <a class="btn btn-muted" href="<?= base_url('admin/usuarios') ?>">Cancelar</a>
                    <button class="btn btn-primary" type="submit">Guardar usuario</button>
                </div>
            </form>
        </section>
    </main>
    <?= view('partials/home_fab') ?>
</body>
</html>
