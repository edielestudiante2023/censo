<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Plan de implementacion del programa de datos personales de una copropiedad.
 *
 * La mayoria de hitos se detectan solos a partir de lo que ya registra el modulo
 * (inventario, documentos publicados, acuerdos, unidades, cobertura). Solo los actos
 * externos al sistema (reuniones, actas, circulares) se marcan a mano con evidencia.
 */
final class PrivacyImplementationPlan
{
    public const PHASES = [
        0 => 'Arranque',
        1 => 'Diagnostico',
        2 => 'Documentos',
        3 => 'Habilitacion',
        4 => 'Socializacion',
        5 => 'Cierre',
    ];

    public const RESPONSABLES = [
        'cycloid' => 'Cycloid',
        'administracion' => 'Administracion',
        'consejo' => 'Consejo',
        'vigilancia' => 'Vigilancia',
    ];

    /** Responsables cuyos hitos manuales puede marcar la administracion del conjunto (rol cliente). */
    public const CLIENT_MARKABLE = ['administracion', 'consejo'];

    public const DEFAULT_COVERAGE_GOAL = 80;

    /**
     * codigo => [fase, titulo, descripcion, responsable, modo, dias desde el inicio]
     * modo: auto (lo detecta el sistema) | manual (requiere evidencia).
     */
    public const MILESTONES = [
        'arranque_reunion' => [0, 'Reunion de arranque', 'Presentacion del programa, alcance, responsables y fechas acordadas con la administracion.', 'cycloid', 'manual', 0],
        'arranque_habilitado' => [0, 'Modulo habilitado', 'El instrumento Tratamiento de datos personales esta habilitado para el cliente.', 'cycloid', 'auto', 0],
        'arranque_designacion' => [0, 'Responsable operativo designado', 'Resumen registra nombre y cargo de quien coordina el programa en la copropiedad.', 'administracion', 'auto', 7],
        'diag_programa' => [1, 'Resumen del programa completo', 'Identidad del Responsable, direccion, ciudad, correo y telefono del canal de privacidad.', 'cycloid', 'auto', 7],
        'diag_bases' => [1, 'Inventario de bases y finalidades', 'Hay bases activas y cada una tiene al menos una finalidad vigente.', 'cycloid', 'auto', 14],
        'diag_terceros' => [1, 'Terceros clasificados', 'Al menos un tercero con test material de clasificacion (Encargado, Responsable o sin tratamiento).', 'cycloid', 'auto', 14],
        'doc_generados' => [2, 'Siete documentos generados', 'Existe al menos una version de cada uno de los siete documentos maestros.', 'cycloid', 'auto', 21],
        'doc_aprobacion' => [2, 'Aprobacion del consejo', 'El consejo de administracion aprueba el programa y sus documentos (acta).', 'consejo', 'manual', 28],
        'doc_portal' => [2, 'Politica, Aviso y Autorizacion publicados', 'Los tres documentos que habilitan el portal de firma de residentes estan publicados.', 'cycloid', 'auto', 30],
        'doc_todos' => [2, 'Siete documentos publicados', 'Procedimiento, Seguridad, Confidencialidad y Encargados tambien estan publicados.', 'cycloid', 'auto', 30],
        'hab_unidades' => [3, 'Unidades habitacionales configuradas', 'Torres, apartamentos o casas cargados para medir la cobertura.', 'administracion', 'auto', 14],
        'hab_correo' => [3, 'Correo habilitado (SendGrid)', 'SendGrid registrado como Encargado con acuerdo vigente y doble firma; sin esto no salen codigos ni constancias.', 'cycloid', 'auto', 33],
        'hab_vigilancia' => [3, 'Usuarios de vigilancia creados', 'Al menos un guarda con usuario individual de rol vigilancia.', 'administracion', 'auto', 33],
        'hab_confidencialidad' => [3, 'Compromisos de los guardas firmados', 'Cada usuario de vigilancia activo tiene compromiso de confidencialidad vigente.', 'vigilancia', 'auto', 37],
        'hab_portal_probado' => [3, 'Portal validado de punta a punta', 'Recorrido del portal con la administracion: unidad, codigo por correo, finalidades, firma y constancia.', 'cycloid', 'manual', 35],
        'soc_aviso' => [4, 'Aviso publicado en canales', 'Al menos un canal de publicacion del Aviso registrado (cartelera, correo, web).', 'administracion', 'auto', 37],
        'soc_circular' => [4, 'Circular o asamblea informativa', 'Comunicacion a residentes con enlace o QR del portal (circular, asamblea, grupo).', 'administracion', 'manual', 38],
        'soc_cobertura_25' => [4, 'Cobertura del 25 %', 'Una de cada cuatro unidades tiene decision sobre la autorizacion vigente.', 'vigilancia', 'auto', 45],
        'soc_cobertura_50' => [4, 'Cobertura del 50 %', 'La mitad de las unidades tiene decision sobre la autorizacion vigente.', 'vigilancia', 'auto', 56],
        'soc_cobertura_meta' => [4, 'Meta de cobertura', 'Las unidades con decision vigente alcanzan la meta acordada con el cliente.', 'administracion', 'auto', 70],
        'cierre_controles' => [5, 'Primer control de seguridad registrado', 'Se registro al menos una ejecucion de control del manual de seguridad.', 'administracion', 'auto', 77],
        'cierre_informe' => [5, 'Informe final entregado', 'Informe de cierre con cobertura, documentos vigentes y recomendaciones.', 'cycloid', 'manual', 84],
        'cierre_acta' => [5, 'Acta de entrega y recibo', 'El consejo recibe a satisfaccion la implementacion.', 'consejo', 'manual', 90],
    ];

    private const ALL_DOCUMENTS = ['politica', 'aviso', 'autorizacion', 'procedimiento', 'seguridad', 'confidencialidad', 'encargados'];
    private const PORTAL_DOCUMENTS = ['politica', 'aviso', 'autorizacion'];

    public function __construct(private ?BaseConnection $db = null)
    {
    }

    // ---------------------------------------------------------------- lectura

    /** Plan completo evaluado para mostrar en la pestana Implementacion. */
    public function evaluate(int $clienteId, ?string $today = null): array
    {
        $today ??= date('Y-m-d');
        $plan = $this->plan($clienteId);
        $state = $this->state($clienteId);
        $facts = $this->facts($clienteId, (int) $plan['meta_cobertura']);
        $milestones = self::buildMilestones($state, $facts, $today);
        $this->stampAchieved($clienteId, $milestones, $state);

        return ['plan' => $plan, 'facts' => $facts] + self::summarize($milestones, $today);
    }

    /**
     * Combina catalogo, estado guardado y hechos detectados. Puro: se prueba sin base de datos.
     *
     * @param array<string, array> $state  codigo => fila de dp_plan_hitos (descifrada)
     * @param array<string, bool>  $facts  codigo => cumplido segun el sistema
     */
    public static function buildMilestones(array $state, array $facts, string $today): array
    {
        $result = [];
        foreach (self::MILESTONES as $code => [$phase, $title, $description, $owner, $mode, $offset]) {
            $row = $state[$code] ?? [];
            $done = $mode === 'auto' ? ! empty($facts[$code]) : ! empty($row['completado_at']);
            $due = $row['fecha_compromiso'] ?? null;
            $result[] = [
                'codigo' => $code,
                'fase' => $phase,
                'titulo' => $title,
                'descripcion' => $description,
                'responsable' => $owner,
                'responsable_label' => self::RESPONSABLES[$owner],
                'modo' => $mode,
                'offset_dias' => $offset,
                'fecha_compromiso' => $due,
                'cumplido' => $done,
                'cumplido_at' => $mode === 'auto' ? ($done ? ($row['logrado_at'] ?? null) : null) : ($row['completado_at'] ?? null),
                'antes_logrado' => $mode === 'auto' && ! $done && ! empty($row['logrado_at']),
                'evidencia' => $row['evidencia'] ?? null,
                'nota' => $row['nota'] ?? null,
                'semaforo' => self::semaphore($done, $due, $today),
            ];
        }

        return $result;
    }

    /** cumplido | vencido | en_riesgo (vence en 7 dias o menos) | a_tiempo | sin_fecha */
    public static function semaphore(bool $done, ?string $due, string $today): string
    {
        if ($done) {
            return 'cumplido';
        }
        if ($due === null || $due === '') {
            return 'sin_fecha';
        }
        if ($due < $today) {
            return 'vencido';
        }
        $days = (int) ((strtotime($due) - strtotime($today)) / 86400);

        return $days <= 7 ? 'en_riesgo' : 'a_tiempo';
    }

    public static function summarize(array $milestones, string $today): array
    {
        $phases = [];
        foreach (self::PHASES as $number => $name) {
            $phases[$number] = ['numero' => $number, 'nombre' => $name, 'total' => 0, 'cumplidos' => 0, 'hitos' => []];
        }
        $counts = ['cumplido' => 0, 'vencido' => 0, 'en_riesgo' => 0, 'a_tiempo' => 0, 'sin_fecha' => 0];
        foreach ($milestones as $milestone) {
            $phase = &$phases[$milestone['fase']];
            $phase['total']++;
            $phase['cumplidos'] += $milestone['cumplido'] ? 1 : 0;
            $phase['hitos'][] = $milestone;
            $counts[$milestone['semaforo']]++;
            unset($phase);
        }
        foreach ($phases as &$phase) {
            usort($phase['hitos'], static fn (array $a, array $b): int => [$a['fecha_compromiso'] ?? '9999', $a['offset_dias']] <=> [$b['fecha_compromiso'] ?? '9999', $b['offset_dias']]);
            $phase['porcentaje'] = $phase['total'] > 0 ? (int) round($phase['cumplidos'] * 100 / $phase['total']) : 0;
        }
        unset($phase);

        $pending = array_values(array_filter($milestones, static fn (array $m): bool => ! $m['cumplido'] && $m['fecha_compromiso'] !== null));
        usort($pending, static fn (array $a, array $b): int => strcmp($a['fecha_compromiso'], $b['fecha_compromiso']));
        $total = count($milestones);

        return [
            'hitos' => $milestones,
            'fases' => array_values($phases),
            'conteos' => $counts,
            'total' => $total,
            'cumplidos' => $counts['cumplido'],
            'porcentaje' => $total > 0 ? (int) round($counts['cumplido'] * 100 / $total) : 0,
            'proximos' => array_slice($pending, 0, 5),
            'fase_actual' => self::currentPhase($phases),
            'hoy' => $today,
        ];
    }

    private static function currentPhase(array $phases): ?string
    {
        foreach ($phases as $phase) {
            if ($phase['cumplidos'] < $phase['total']) {
                return $phase['nombre'];
            }
        }

        return null;
    }

    // ---------------------------------------------------------------- escritura

    /** Fija la fecha de inicio y recalcula las fechas comprometidas de los hitos no cumplidos. */
    public function schedule(int $clienteId, string $startDate, int $goal, ?int $actorId): void
    {
        if (! self::validDate($startDate)) {
            throw new \InvalidArgumentException('La fecha de inicio no es valida.');
        }
        if ($goal < 50 || $goal > 100) {
            throw new \InvalidArgumentException('La meta de cobertura debe estar entre 50 y 100 %.');
        }
        $db = $this->db();
        $now = date('Y-m-d H:i:s');
        $before = $this->plan($clienteId);
        $state = $this->state($clienteId);
        $facts = $this->facts($clienteId, $goal);

        $db->transException(true)->transBegin();
        try {
            $db->table('dp_planes_implementacion')->where('cliente_id', $clienteId)->update([
                'fecha_inicio' => $startDate, 'meta_cobertura' => $goal, 'actualizado_por' => $actorId, 'updated_at' => $now,
            ]);
            foreach (self::MILESTONES as $code => $definition) {
                $done = $definition[4] === 'auto' ? ! empty($facts[$code]) : ! empty($state[$code]['completado_at']);
                // Los cumplidos conservan su fecha; solo reciben una si nunca la tuvieron (linea base).
                if ($done && ! empty($state[$code]['fecha_compromiso'])) {
                    continue;
                }
                $db->table('dp_plan_hitos')->where('cliente_id', $clienteId)->where('codigo', $code)->update([
                    'fecha_compromiso' => date('Y-m-d', strtotime($startDate . ' +' . $definition[5] . ' days')),
                    'updated_at' => $now,
                ]);
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        } finally {
            $db->transException(false);
        }
        PrivacyAudit::record($clienteId, 'plan_programado', 'dp_planes_implementacion', (int) $before['id'],
            ['fecha_inicio' => $before['fecha_inicio'], 'meta_cobertura' => (int) $before['meta_cobertura']],
            ['fecha_inicio' => $startDate, 'meta_cobertura' => $goal]);
    }

    public function setDueDate(int $clienteId, string $code, ?string $date): void
    {
        $this->assertKnown($code);
        if ($date !== null && ! self::validDate($date)) {
            throw new \InvalidArgumentException('La fecha comprometida no es valida.');
        }
        $this->plan($clienteId);
        $before = $this->state($clienteId)[$code] ?? [];
        $this->db()->table('dp_plan_hitos')->where('cliente_id', $clienteId)->where('codigo', $code)
            ->update(['fecha_compromiso' => $date, 'updated_at' => date('Y-m-d H:i:s')]);
        PrivacyAudit::record($clienteId, 'plan_hito_fecha', 'dp_plan_hitos', isset($before['id']) ? (int) $before['id'] : null,
            ['codigo' => $code, 'fecha_compromiso' => $before['fecha_compromiso'] ?? null], ['codigo' => $code, 'fecha_compromiso' => $date]);
    }

    /** Marca un hito manual como cumplido. La evidencia es obligatoria. */
    public function complete(int $clienteId, string $code, string $evidence, ?string $note, ?int $actorId, string $actorRole): void
    {
        $this->assertKnown($code);
        $definition = self::MILESTONES[$code];
        if ($definition[4] !== 'manual') {
            throw new \InvalidArgumentException('Este hito lo detecta el sistema; no se marca a mano.');
        }
        if (! self::canMark($actorRole, $definition[3])) {
            throw new \InvalidArgumentException('Tu rol no puede marcar hitos a cargo de ' . self::RESPONSABLES[$definition[3]] . '.');
        }
        $evidence = trim($evidence);
        if (mb_strlen($evidence) < 8) {
            throw new \InvalidArgumentException('Registra una evidencia verificable (acta, fecha, folio o ruta), minimo 8 caracteres.');
        }
        $this->plan($clienteId);
        $row = $this->state($clienteId)[$code] ?? [];
        if (! empty($row['completado_at'])) {
            throw new \InvalidArgumentException('Este hito ya estaba marcado como cumplido.');
        }
        $now = date('Y-m-d H:i:s');
        $note = $note !== null && trim($note) !== '' ? trim($note) : null;
        $this->db()->table('dp_plan_hitos')->where('cliente_id', $clienteId)->where('codigo', $code)->update(
            (new PrivacyVault())->encryptRow('dp_plan_hitos', [
                'completado_at' => $now, 'completado_por' => $actorId, 'evidencia' => $evidence, 'nota' => $note, 'updated_at' => $now,
            ])
        );
        PrivacyAudit::record($clienteId, 'plan_hito_cumplido', 'dp_plan_hitos', isset($row['id']) ? (int) $row['id'] : null, null,
            ['codigo' => $code, 'evidencia_hash' => hash('sha256', $evidence)]);
    }

    /** Reabre un hito manual (solo Cycloid). Queda en bitacora con el motivo. */
    public function reopen(int $clienteId, string $code, string $reason): void
    {
        $this->assertKnown($code);
        if (self::MILESTONES[$code][4] !== 'manual') {
            throw new \InvalidArgumentException('Solo se reabren hitos manuales.');
        }
        $reason = trim($reason);
        if (mb_strlen($reason) < 8) {
            throw new \InvalidArgumentException('Indica el motivo de la reapertura, minimo 8 caracteres.');
        }
        $row = $this->state($clienteId)[$code] ?? [];
        if (empty($row['completado_at'])) {
            throw new \InvalidArgumentException('El hito no estaba cumplido.');
        }
        $this->db()->table('dp_plan_hitos')->where('cliente_id', $clienteId)->where('codigo', $code)->update([
            'completado_at' => null, 'completado_por' => null, 'evidencia' => null, 'nota' => null, 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        PrivacyAudit::record($clienteId, 'plan_hito_reabierto', 'dp_plan_hitos', (int) $row['id'],
            ['codigo' => $code, 'completado_at' => $row['completado_at'], 'evidencia_hash' => hash('sha256', (string) $row['evidencia'])],
            ['codigo' => $code, 'motivo' => $reason]);
    }

    public static function canMark(string $role, string $owner): bool
    {
        if (in_array($role, ['superadmin', 'admin'], true)) {
            return true;
        }

        return $role === 'cliente' && in_array($owner, self::CLIENT_MARKABLE, true);
    }

    // ---------------------------------------------------------------- hechos

    /** codigo => cumplido, calculado con lo que ya registra el modulo. */
    public function facts(int $clienteId, int $goal): array
    {
        $db = $this->db();
        $vault = new PrivacyVault();
        $program = $db->table('dp_programas')->where('cliente_id', $clienteId)->get()->getRowArray();
        $program = $program ? $vault->decryptRow('dp_programas', $program) : [];
        $filled = static fn (array $fields): bool => array_reduce($fields, static fn (bool $ok, string $f): bool => $ok && trim((string) ($program[$f] ?? '')) !== '', true);

        $activeBases = array_column($db->table('dp_bases_datos')->select('id')->where('cliente_id', $clienteId)->where('activo', 1)->get()->getResultArray(), 'id');
        $basesWithPurpose = $activeBases === [] ? [] : array_unique(array_column($db->table('dp_finalidades')->select('base_id')
            ->where('cliente_id', $clienteId)->where('activo', 1)->whereIn('base_id', $activeBases)->get()->getResultArray(), 'base_id'));

        $generated = array_unique(array_column($db->table('dp_documentos')->select('tipo')->where('cliente_id', $clienteId)->get()->getResultArray(), 'tipo'));
        $published = array_unique(array_column($db->table('dp_documentos')->select('tipo')->where('cliente_id', $clienteId)->where('estado', 'publicado')->get()->getResultArray(), 'tipo'));

        $guards = array_column($db->table('usuarios u')->select('u.id')->join('roles r', 'r.id = u.rol_id')
            ->where('u.cliente_id', $clienteId)->where('r.nombre', 'vigilancia')->where('u.activo', 1)->where('u.deleted_at', null)
            ->get()->getResultArray(), 'id');
        $guardsWithAgreement = $guards === [] ? [] : array_unique(array_column($db->table('dp_compromisos_confidencialidad')->select('usuario_id')
            ->where('cliente_id', $clienteId)->whereIn('usuario_id', $guards)->where('estado', 'vigente')
            ->where('vigencia_desde <=', date('Y-m-d'))->where('vigencia_hasta >=', date('Y-m-d'))->get()->getResultArray(), 'usuario_id'));

        $authorization = $db->table('dp_documentos')->select('id')->where('cliente_id', $clienteId)->where('tipo', 'autorizacion')
            ->where('estado', 'publicado')->orderBy('version', 'DESC')->get()->getRowArray();
        $units = $db->table('inmuebles')->where('cliente_id', $clienteId)->where('deleted_at', null)->countAllResults();
        $coverage = $units > 0 ? (new PrivacyHousingCoverage($db))->summarize($clienteId, $authorization ? (int) $authorization['id'] : null)['porcentaje'] : 0;

        return [
            'arranque_habilitado' => (new ClientInstrumentAccess())->enabled($clienteId, ClientInstrumentAccess::DATOS_PERSONALES),
            'arranque_designacion' => $filled(['oficial_nombre', 'oficial_cargo']),
            'diag_programa' => $filled(['responsable_nombre', 'responsable_documento', 'responsable_direccion', 'responsable_ciudad', 'canal_email', 'canal_telefono']),
            'diag_bases' => $activeBases !== [] && count($basesWithPurpose) === count($activeBases),
            'diag_terceros' => $db->table('dp_terceros')->where('cliente_id', $clienteId)->where('activo', 1)->where('clasificacion_rol IS NOT NULL', null, false)->countAllResults() > 0,
            'doc_generados' => array_diff(self::ALL_DOCUMENTS, $generated) === [],
            'doc_portal' => array_diff(self::PORTAL_DOCUMENTS, $published) === [],
            'doc_todos' => array_diff(self::ALL_DOCUMENTS, $published) === [],
            'hab_unidades' => $units > 0,
            'hab_correo' => (new PrivacyProcessorGate())->allowsProvider($clienteId, 'sendgrid'),
            'hab_vigilancia' => $guards !== [],
            'hab_confidencialidad' => $guards !== [] && count($guardsWithAgreement) === count($guards),
            'soc_aviso' => $db->table('dp_aviso_publicaciones')->where('cliente_id', $clienteId)->where('retirado_at', null)->countAllResults() > 0,
            'soc_cobertura_25' => $coverage >= 25,
            'soc_cobertura_50' => $coverage >= 50,
            'soc_cobertura_meta' => $coverage >= $goal,
            'cierre_controles' => $db->table('dp_controles_seguridad')->where('cliente_id', $clienteId)->countAllResults() > 0,
            'cobertura' => $coverage,
            'unidades' => $units,
        ];
    }

    // ---------------------------------------------------------------- estado

    /** Devuelve (creandolo si falta) el plan del cliente y garantiza una fila por hito del catalogo. */
    public function plan(int $clienteId): array
    {
        $db = $this->db();
        $now = date('Y-m-d H:i:s');
        $plan = $db->table('dp_planes_implementacion')->where('cliente_id', $clienteId)->get()->getRowArray();
        if (! $plan) {
            $db->table('dp_planes_implementacion')->ignore(true)->insert([
                'cliente_id' => $clienteId, 'meta_cobertura' => self::DEFAULT_COVERAGE_GOAL, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $plan = $db->table('dp_planes_implementacion')->where('cliente_id', $clienteId)->get()->getRowArray();
        }
        $existing = array_column($db->table('dp_plan_hitos')->select('codigo')->where('cliente_id', $clienteId)->get()->getResultArray(), 'codigo');
        foreach (array_diff(array_keys(self::MILESTONES), $existing) as $code) {
            $offset = self::MILESTONES[$code][5];
            $db->table('dp_plan_hitos')->ignore(true)->insert([
                'cliente_id' => $clienteId, 'codigo' => $code,
                'fecha_compromiso' => $plan['fecha_inicio'] ? date('Y-m-d', strtotime($plan['fecha_inicio'] . ' +' . $offset . ' days')) : null,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        return $plan;
    }

    private function state(int $clienteId): array
    {
        $rows = $this->db()->table('dp_plan_hitos')->where('cliente_id', $clienteId)->get()->getResultArray();

        return array_column((new PrivacyVault())->decryptRows('dp_plan_hitos', $rows), null, 'codigo');
    }

    /** Guarda la primera fecha en que el sistema detecto cumplido un hito automatico. */
    private function stampAchieved(int $clienteId, array &$milestones, array $state): void
    {
        $now = date('Y-m-d H:i:s');
        foreach ($milestones as &$milestone) {
            if ($milestone['modo'] !== 'auto' || ! $milestone['cumplido'] || ! empty($state[$milestone['codigo']]['logrado_at'])) {
                continue;
            }
            $this->db()->table('dp_plan_hitos')->where('cliente_id', $clienteId)->where('codigo', $milestone['codigo'])
                ->where('logrado_at', null)->update(['logrado_at' => $now, 'updated_at' => $now]);
            $milestone['cumplido_at'] = $now;
        }
        unset($milestone);
    }

    private function assertKnown(string $code): void
    {
        if (! isset(self::MILESTONES[$code])) {
            throw new \InvalidArgumentException('Hito desconocido.');
        }
    }

    private static function validDate(string $date): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    private function db(): BaseConnection
    {
        return $this->db ?? db_connect();
    }
}
