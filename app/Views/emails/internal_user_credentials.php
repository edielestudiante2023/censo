<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Credenciales de acceso</title>
</head>
<body style="margin:0;background:#f3f4f6;font-family:Arial,sans-serif;color:#111827;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:28px 14px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,.08);">
                    <tr>
                        <td style="background:#1f2937;color:#ffffff;padding:22px 28px;">
                            <h1 style="margin:0;font-size:21px;">Censo APP</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <h2 style="margin:0 0 12px;font-size:20px;">Hola, <?= esc($nombre) ?></h2>
                            <p style="margin:0 0 20px;line-height:1.55;color:#4b5563;">Se creo una cuenta administrativa para ti. Estas son tus credenciales temporales de acceso:</p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:12px;">
                                <tr><td style="padding:13px 16px;border-bottom:1px solid #e5e7eb;"><strong>Usuario:</strong> <?= esc($email) ?></td></tr>
                                <tr><td style="padding:13px 16px;border-bottom:1px solid #e5e7eb;"><strong>Contrasena temporal:</strong> <?= esc($temporaryPassword) ?></td></tr>
                                <tr><td style="padding:13px 16px;"><strong>Rol:</strong> <?= esc($role) ?></td></tr>
                            </table>

                            <p style="margin:24px 0;text-align:center;">
                                <a href="<?= esc($loginLink) ?>" style="display:inline-block;background:#1f2937;color:#ffffff;text-decoration:none;font-weight:bold;padding:13px 22px;border-radius:10px;">Ingresar a Censo APP</a>
                            </p>

                            <p style="margin:0;color:#6b7280;font-size:13px;line-height:1.5;">Por seguridad, cambia esta contrasena usando la opcion <a href="<?= esc($forgotLink) ?>" style="color:#1f2937;">Recuperar contrasena</a>. No compartas este correo ni tus datos de acceso.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
