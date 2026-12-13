<?php

namespace App\Libraries;

/**
 * Proyeccion minima de la cobertura habitacional para vigilancia y porteria.
 *
 * El guarda solo necesita saber que unidades ya completaron el tramite y cuales no,
 * para orientar al residente. Por minimizacion no recibe nombres, correos, numero de
 * decisiones ni el sentido de la decision (autorizo, parcial o nego).
 */
final class PrivacyGuardBoard
{
    public const STATUS_LABELS = [
        'gestionada' => 'Al dia',
        'desactualizada' => 'Debe actualizar',
        'pendiente' => 'Pendiente',
    ];

    private const ALLOWED_FIELDS = ['tipo', 'torre_nombre', 'identificador', 'status'];

    /**
     * @param array $coverage Resultado de PrivacyHousingCoverage::summarize().
     */
    public static function build(array $coverage): array
    {
        $groups = [];
        foreach ($coverage['unidades'] ?? [] as $unit) {
            $row = array_intersect_key($unit, array_flip(self::ALLOWED_FIELDS));
            $status = isset(self::STATUS_LABELS[$row['status'] ?? '']) ? $row['status'] : 'pendiente';
            $group = self::groupName($row);
            $groups[$group] ??= ['nombre' => $group, 'total' => 0, 'al_dia' => 0, 'unidades' => []];
            $groups[$group]['total']++;
            if ($status === 'gestionada') {
                $groups[$group]['al_dia']++;
            }
            $groups[$group]['unidades'][] = [
                'unidad' => trim((string) ($row['identificador'] ?? '')),
                'status' => $status,
                'status_label' => self::STATUS_LABELS[$status],
            ];
        }

        foreach ($groups as &$group) {
            usort($group['unidades'], static fn (array $a, array $b): int => strnatcasecmp($a['unidad'], $b['unidad']));
            $group['porcentaje'] = $group['total'] > 0 ? (int) round(($group['al_dia'] / $group['total']) * 100) : 0;
        }
        unset($group);
        uksort($groups, 'strnatcasecmp');

        return [
            'total' => (int) ($coverage['total'] ?? 0),
            'al_dia' => (int) ($coverage['gestionadas'] ?? 0),
            'debe_actualizar' => (int) ($coverage['desactualizadas'] ?? 0),
            'pendientes' => (int) ($coverage['pendientes'] ?? 0),
            'porcentaje' => (int) ($coverage['porcentaje'] ?? 0),
            'grupos' => array_values($groups),
        ];
    }

    private static function groupName(array $row): string
    {
        $tower = trim((string) ($row['torre_nombre'] ?? ''));
        if ($tower !== '') {
            return $tower;
        }

        return ($row['tipo'] ?? '') === 'casa' ? 'Casas' : 'Unidades';
    }
}
