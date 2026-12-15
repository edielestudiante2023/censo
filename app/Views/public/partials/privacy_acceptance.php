<?= view('public/partials/privacy_information', ['privacy' => $privacy]) ?>
<input type="hidden" name="privacy_nonce" value="<?= esc($privacyNonce, 'attr') ?>">
<label style="display:flex;gap:10px;align-items:flex-start;margin:18px 0">
    <input style="width:auto;margin-top:4px" type="checkbox" name="autorizacion_datos" value="1" required>
    <span>Soy mayor de edad, actuo por mi mismo y autorizo el tratamiento de mis datos para este censo, conforme a la informacion presentada.</span>
</label>
<p class="muted">Puedes cerrar el formulario si no autorizas. Esta decision no afecta el ingreso a la copropiedad ni los servicios esenciales.</p>
