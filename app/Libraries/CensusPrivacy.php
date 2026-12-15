<?php

namespace App\Libraries;

use App\Models\DpProgramaModel;

/** Shared legal content and acceptance evidence for both census instruments. */
final class CensusPrivacy
{
    public const VERSION = 1;

    public function bundle(array $client, string $instrument): ?array
    {
        $db = db_connect();
        $policy = $db->table('dp_documentos')->where('cliente_id', $client['id'])->where('tipo', 'politica')
            ->where('estado', 'publicado')->orderBy('version', 'DESC')->get()->getRowArray();
        if (! $policy || ! hash_equals((string) $policy['hash_sha256'], hash('sha256', $policy['contenido_html']))) {
            return null;
        }
        $program = (new DpProgramaModel())->where('cliente_id', $client['id'])->first() ?? [];
        $html = (new PrivacyDocumentService())->censusAuthorization($client, $program, $instrument);
        $bundle = ['version' => self::VERSION, 'instrumento' => $instrument, 'cliente_id' => (int) $client['id'],
            'autorizacion_html' => $html, 'politica_id' => (int) $policy['id'], 'politica_version' => (int) $policy['version'],
            'politica_html' => $policy['contenido_html'], 'politica_hash' => $policy['hash_sha256']];
        $bundle['hash'] = hash('sha256', self::encode($bundle));
        $bundle['email'] = $program['canal_email'] ?? $client['email'] ?? '';
        return $bundle;
    }

    public static function challenge(array $bundle, int $unitId, int $now): array
    {
        return ['hash' => $bundle['hash'], 'cliente_id' => $bundle['cliente_id'], 'inmueble_id' => $unitId, 'issued_at' => $now];
    }

    public static function accepts(?array $challenge, array $bundle, int $unitId, int $now, mixed $decision): bool
    {
        return $decision === '1' && $challenge !== null
            && (int) $challenge['cliente_id'] === (int) $bundle['cliente_id']
            && (int) $challenge['inmueble_id'] === $unitId
            && $now >= (int) $challenge['issued_at'] && $now - (int) $challenge['issued_at'] <= 7200
            && hash_equals((string) $challenge['hash'], $bundle['hash']);
    }

    public static function evidence(array $bundle, array $identity, int $unitId, string $received): array
    {
        unset($bundle['email']);
        $data = ['contenido' => $bundle, 'otorgante' => $identity, 'inmueble_id' => $unitId,
            'decision' => 'autoriza_censo_propio', 'metodo' => 'casilla_expresa_y_envio',
            'identidad' => 'declarada_por_el_otorgante', 'fecha' => $received, 'zona_horaria' => date_default_timezone_get()];
        $json = self::encode($data);
        return ['privacidad_evidencia_json' => $json, 'privacidad_evidencia_hash' => hash('sha256', $json)];
    }

    public static function verifiedEvidence(array $census): ?array
    {
        $json = (string) ($census['privacidad_evidencia_json'] ?? '');
        $hash = (string) ($census['privacidad_evidencia_hash'] ?? '');
        if ($json === '' || ! hash_equals($hash, hash('sha256', $json))) { return null; }
        return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }

    public function hasPriorRestriction(int $clientId, string $document): bool
    {
        $key = (string) (config('Encryption')->key ?? env('encryption.key') ?? 'dp-local');
        $hashes = [(new PrivacyPii())->blindIndex($document, 'documento'), hash_hmac('sha256', mb_strtolower(trim($document)), $key)];
        // A census must not silently override a previous denial/revocation/suppression.
        // Partial exclusions require the privacy officer to reconcile the exact purpose first.
        return db_connect()->table('dp_exclusiones')->where('cliente_id', $clientId)->where('activo', 1)
            ->whereIn('identificador_hash', $hashes)->countAllResults() > 0;
    }

    public static function encode(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
