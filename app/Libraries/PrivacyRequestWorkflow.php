<?php

namespace App\Libraries;

final class PrivacyRequestWorkflow
{
    public const TYPES = ['consulta', 'reclamo', 'rectificacion', 'actualizacion', 'revocatoria', 'supresion'];

    public static function isComplaint(string $type): bool
    {
        return in_array($type, ['reclamo', 'rectificacion', 'actualizacion', 'revocatoria', 'supresion'], true);
    }

    public static function initialDeadline(string $type, string $completeDate): string
    {
        return PrivacyBusinessDays::add($completeDate, $type === 'consulta' ? 10 : 15);
    }

    public static function extensionDeadline(string $type, string $initialDeadline): string
    {
        return PrivacyBusinessDays::add($initialDeadline, $type === 'consulta' ? 5 : 8);
    }

    public static function canRequestCorrection(string $type): bool
    {
        return self::isComplaint($type);
    }

    public static function canExtend(array $request, string $today): bool
    {
        return ! empty($request['vence_at'])
            && empty($request['prorroga_hasta'])
            && ($request['identidad_estado'] ?? '') === 'verificada'
            && $today <= $request['vence_at'];
    }

    public static function abandonmentLimit(string $requestedAt): string
    {
        return (new \DateTimeImmutable($requestedAt))->modify('+2 months')->format('Y-m-d H:i:s');
    }

    public static function verificationState(array $request, string $now, ?string $completedAt = null): array
    {
        $corrected = ($request['estado'] ?? '') === 'subsanacion';
        if ($corrected) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', (string) $completedAt, new \DateTimeZone('America/Bogota'));
            if (! $date || $date->format('Y-m-d\TH:i') !== $completedAt) {
                throw new \InvalidArgumentException('Indica cuando se recibio la subsanacion completa.');
            }
            $receipt = $date->setTimezone(new \DateTimeZone(date_default_timezone_get()))->format('Y-m-d H:i:s');
            if ($receipt < (string) $request['subsanacion_solicitada_at'] || $receipt > $now) {
                throw new \InvalidArgumentException('La subsanacion debe estar entre el requerimiento y la fecha actual.');
            }
        } else {
            $receipt = ($request['completa_at'] ?? null) ?: ($request['fecha_ingreso_real'] ?? $request['recibida_at']);
        }
        $deadline = self::initialDeadline($request['tipo'], PrivacyBusinessDays::serverReceipt($receipt));
        // Reviewing identity must never extend a deadline already running (including legacy records).
        if (! empty($request['vence_at']) && $request['vence_at'] < $deadline) {
            $deadline = $request['vence_at'];
        }
        return ['estado' => 'recibida', 'identidad_estado' => 'verificada', 'identidad_verificada_at' => $now,
            'completa_at' => $receipt, 'subsanada_at' => $corrected ? $receipt : ($request['subsanada_at'] ?? null),
            'vence_at' => $deadline];
    }
}
