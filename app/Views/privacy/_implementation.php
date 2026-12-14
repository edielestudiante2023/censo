<?php
use App\Libraries\PrivacyImplementationPlan;

$semaforoLabels = [
    'cumplido' => 'Cumplido',
    'vencido' => 'Vencido',
    'en_riesgo' => 'Vence pronto',
    'a_tiempo' => 'A tiempo',
    'sin_fecha' => 'Sin fecha',
];
$fmt = static fn (?string $date): string => $date ? date('d/m/Y', strtotime($date)) : '—';
?>
<style>
.plan-head{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(260px,1fr);gap:16px}.plan-progress{height:14px;background:#e5e7eb;border-radius:7px;overflow:hidden;margin:10px 0 6px}.plan-progress span{display:block;height:100%;background:#15803d}
.sem{display:inline-block;font-size:.74rem;font-weight:800;padding:3px 9px;border-radius:999px;white-space:nowrap}.sem-cumplido{background:#dcfce7;color:#166534}.sem-vencido{background:#fee2e2;color:#991b1b}.sem-en_riesgo{background:#fef3c7;color:#92400e}.sem-a_tiempo{background:#dbeafe;color:#1e40af}.sem-sin_fecha{background:#f3f4f6;color:#4b5563}
.sem-counts{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}.plan-phase{margin-bottom:12px}.plan-phase>summary{cursor:pointer;display:flex;align-items:center;gap:10px;font-weight:800;list-style:none}.plan-phase>summary::-webkit-details-marker{display:none}.plan-phase>summary::before{content:"";width:.5em;height:.5em;border-right:2px solid currentColor;border-bottom:2px solid currentColor;rotate:-45deg;flex-shrink:0}.plan-phase[open]>summary::before{rotate:45deg}@media(prefers-reduced-motion:no-preference){.plan-phase>summary::before{transition:rotate .2s}}.plan-phase>summary .phase-meta{margin-left:auto;font-size:.8rem;font-weight:600;color:#6b7280;white-space:nowrap}
.hito{display:grid;grid-template-columns:minmax(0,1fr) 150px 150px;gap:12px;align-items:start;border-top:1px solid #e5e7eb;padding:12px 0}.hito:first-of-type{margin-top:10px}.hito h4{margin:0 0 3px;font-size:.92rem}.hito p{margin:0;color:#526071;font-size:.82rem;line-height:1.45}.hito .tags{display:flex;flex-wrap:wrap;gap:5px;margin-top:6px}.tag{font-size:.7rem;font-weight:700;border:1px solid #d1d5db;border-radius:999px;padding:2px 8px;color:#374151}
.hito-col small{display:block;color:#6b7280;font-size:.72rem;margin-bottom:3px}.hito-col input[type=date]{width:100%;font-size:.82rem;padding:5px}.hito-col .mini-btn{margin-top:4px;font-size:.75rem;padding:4px 8px;border:1px solid #cfd6df;background:#fff;border-radius:6px;cursor:pointer}
.hito-action{grid-column:1/-1;background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:10px 12px}.hito-action summary{cursor:pointer;font-weight:700;font-size:.84rem}.hito-action form{display:grid;gap:6px;margin-top:8px}.hito-action input,.hito-action textarea{width:100%;font-size:.84rem}.hito-evidence{grid-column:1/-1;font-size:.8rem;color:#166534;background:#f0fdf4;border-radius:8px;padding:8px 12px}.hito-regressed{grid-column:1/-1;font-size:.8rem;color:#92400e}
.next-list{list-style:none;margin:0;padding:0}.next-list li{display:flex;justify-content:space-between;gap:10px;padding:7px 0;border-bottom:1px solid #f0f2f5;font-size:.84rem}
@media(max-width:900px){.plan-head{grid-template-columns:1fr}.hito{grid-template-columns:1fr 1fr}.hito>div:first-child{grid-column:1/-1}}
</style>

<?php if ($implementation === null): ?>
    <div class="alert alert-error">El plan de implementacion requiere aplicar la migracion pendiente de la base de datos.</div>
<?php else: $plan = $implementation['plan']; $facts = $implementation['facts']; ?>
<div class="plan-head">
    <section class="card">
        <h3 style="margin-top:0">Plan de implementacion</h3>
        <p class="muted" style="margin:0"><?= $implementation['fase_actual'] ? 'Fase actual: <strong>' . esc($implementation['fase_actual']) . '</strong>' : '<strong>Implementacion completa</strong>' ?> · Inicio: <?= $fmt($plan['fecha_inicio']) ?> · Meta de cobertura: <?= (int) $plan['meta_cobertura'] ?>%</p>
        <div class="plan-progress" role="img" aria-label="<?= $implementation['porcentaje'] ?> por ciento de hitos cumplidos"><span style="width:<?= $implementation['porcentaje'] ?>%"></span></div>
        <p style="margin:0"><strong><?= $implementation['porcentaje'] ?>%</strong> · <?= $implementation['cumplidos'] ?> de <?= $implementation['total'] ?> hitos cumplidos · Cobertura actual <?= (int) $facts['cobertura'] ?>% de <?= (int) $facts['unidades'] ?> unidades</p>
        <div class="sem-counts">
            <?php foreach (['vencido', 'en_riesgo', 'a_tiempo', 'sin_fecha', 'cumplido'] as $key): if ($implementation['conteos'][$key] === 0) { continue; } ?>
                <span class="sem sem-<?= $key ?>"><?= $implementation['conteos'][$key] ?> <?= esc(mb_strtolower($semaforoLabels[$key])) ?></span>
            <?php endforeach; ?>
        </div>
        <?php if ($isAdmin): ?>
            <form method="post" action="<?= base_url($basePath . '/plan/programar') ?>" class="compact-form">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div><label for="plan-inicio">Fecha de inicio</label><input type="date" id="plan-inicio" name="fecha_inicio" required value="<?= esc($plan['fecha_inicio'] ?? date('Y-m-d')) ?>"></div>
                    <div><label for="plan-meta">Meta de cobertura (%)</label><input type="number" id="plan-meta" name="meta_cobertura" min="50" max="100" required value="<?= (int) $plan['meta_cobertura'] ?>"></div>
                </div>
                <p class="hint">Calcula la fecha comprometida de cada hito pendiente desde el inicio (arranque dia 0, cierre dia 90). Los hitos cumplidos conservan su fecha; despues puede ajustar cada fecha pendiente.</p>
                <button class="btn btn-primary" type="submit"><?= $plan['fecha_inicio'] ? 'Reprogramar fechas' : 'Programar fechas' ?></button>
            </form>
        <?php elseif (! $plan['fecha_inicio']): ?>
            <p class="hint">Cycloid programara las fechas del plan en la reunion de arranque.</p>
        <?php endif; ?>
    </section>
    <section class="card">
        <h3 style="margin-top:0">Proximos vencimientos</h3>
        <?php if ($implementation['proximos'] === []): ?>
            <p class="muted"><?= $plan['fecha_inicio'] ? 'No hay hitos pendientes con fecha.' : 'Aun no hay fechas programadas.' ?></p>
        <?php else: ?>
            <ul class="next-list">
                <?php foreach ($implementation['proximos'] as $next): ?>
                    <li><span><strong><?= esc($next['titulo']) ?></strong><br><span class="muted"><?= esc($next['responsable_label']) ?></span></span><span style="text-align:right"><?= $fmt($next['fecha_compromiso']) ?><br><span class="sem sem-<?= $next['semaforo'] ?>"><?= esc($semaforoLabels[$next['semaforo']]) ?></span></span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php foreach ($implementation['fases'] as $phase): ?>
    <details class="card plan-phase" <?= $phase['cumplidos'] < $phase['total'] ? 'open' : '' ?>>
        <summary>Fase <?= $phase['numero'] ?> · <?= esc($phase['nombre']) ?><span class="phase-meta"><?= $phase['cumplidos'] ?>/<?= $phase['total'] ?> · <?= $phase['porcentaje'] ?>%</span></summary>
        <?php foreach ($phase['hitos'] as $hito): $canMark = $canManage && PrivacyImplementationPlan::canMark($planRole, $hito['responsable']); ?>
            <div class="hito" id="hito-<?= esc($hito['codigo'], 'attr') ?>">
                <div>
                    <h4><?= esc($hito['titulo']) ?></h4>
                    <p><?= esc($hito['descripcion']) ?></p>
                    <div class="tags"><span class="tag"><?= esc($hito['responsable_label']) ?></span><span class="tag"><?= $hito['modo'] === 'auto' ? 'Lo detecta el sistema' : 'Manual con evidencia' ?></span></div>
                </div>
                <div class="hito-col">
                    <small>Fecha comprometida</small>
                    <?php if ($isAdmin && ! $hito['cumplido']): ?>
                        <form method="post" action="<?= base_url($basePath . '/plan/hitos/fecha') ?>">
                            <?= csrf_field() ?><input type="hidden" name="codigo" value="<?= esc($hito['codigo'], 'attr') ?>">
                            <input type="date" name="fecha_compromiso" aria-label="Fecha comprometida de <?= esc($hito['titulo'], 'attr') ?>" value="<?= esc($hito['fecha_compromiso'] ?? '') ?>">
                            <button class="mini-btn" type="submit">Guardar fecha</button>
                        </form>
                    <?php else: ?>
                        <strong><?= $fmt($hito['fecha_compromiso']) ?></strong>
                    <?php endif; ?>
                </div>
                <div class="hito-col">
                    <small>Estado</small>
                    <span class="sem sem-<?= $hito['semaforo'] ?>"><?= esc($semaforoLabels[$hito['semaforo']]) ?></span>
                    <?php if ($hito['cumplido'] && $hito['cumplido_at']): ?><small style="margin-top:4px"><?= $fmt($hito['cumplido_at']) ?></small><?php endif; ?>
                </div>
                <?php if ($hito['antes_logrado']): ?>
                    <p class="hito-regressed">Se habia cumplido y volvio a pendiente (por ejemplo, por una nueva version publicada o un acuerdo vencido).</p>
                <?php endif; ?>
                <?php if ($hito['modo'] === 'manual' && $hito['cumplido']): ?>
                    <div class="hito-evidence"><strong>Evidencia:</strong> <?= esc($hito['evidencia']) ?><?= $hito['nota'] ? ' · ' . esc($hito['nota']) : '' ?>
                        <?php if ($isAdmin): ?>
                            <details style="margin-top:6px"><summary style="cursor:pointer;color:#92400e">Reabrir hito</summary>
                                <form method="post" action="<?= base_url($basePath . '/plan/hitos/reabrir') ?>" style="display:grid;gap:6px;margin-top:6px">
                                    <?= csrf_field() ?><input type="hidden" name="codigo" value="<?= esc($hito['codigo'], 'attr') ?>">
                                    <input name="motivo" minlength="8" maxlength="255" required placeholder="Motivo de la reapertura">
                                    <button class="btn" type="submit">Reabrir</button>
                                </form>
                            </details>
                        <?php endif; ?>
                    </div>
                <?php elseif ($hito['modo'] === 'manual' && $canMark): ?>
                    <details class="hito-action"><summary>Marcar como cumplido</summary>
                        <form method="post" action="<?= base_url($basePath . '/plan/hitos/cumplir') ?>">
                            <?= csrf_field() ?><input type="hidden" name="codigo" value="<?= esc($hito['codigo'], 'attr') ?>">
                            <label for="ev-<?= esc($hito['codigo'], 'attr') ?>">Evidencia verificable</label>
                            <input id="ev-<?= esc($hito['codigo'], 'attr') ?>" name="evidencia" minlength="8" maxlength="255" required placeholder="Ejemplo: Acta 014 del consejo, 20/12/2026, folio 3">
                            <label for="nt-<?= esc($hito['codigo'], 'attr') ?>">Nota (opcional)</label>
                            <textarea id="nt-<?= esc($hito['codigo'], 'attr') ?>" name="nota" rows="2" maxlength="1000"></textarea>
                            <button class="btn btn-primary" type="submit">Confirmar cumplimiento</button>
                        </form>
                    </details>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </details>
<?php endforeach; ?>
<?php endif; ?>
