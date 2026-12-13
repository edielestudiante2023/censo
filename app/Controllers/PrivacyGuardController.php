<?php

namespace App\Controllers;

use App\Libraries\PrivacyAudit;
use App\Libraries\PrivacyGuardBoard;
use App\Libraries\PrivacyHousingCoverage;
use App\Libraries\QrSvgService;
use App\Models\ClienteModel;

/**
 * Tablero de porteria: avance de autorizaciones por unidad habitacional.
 * Solo lectura y sin datos de titulares (ver PrivacyGuardBoard).
 */
class PrivacyGuardController extends BaseController
{
    private const PORTAL_REQUIRED_DOCUMENTS = ['politica', 'aviso', 'autorizacion'];

    public function mine()
    {
        return $this->board(null);
    }

    public function admin(int $clienteId)
    {
        return $this->board($clienteId);
    }

    public function qrMine()
    {
        return $this->qr(null);
    }

    public function qrAdmin(int $clienteId)
    {
        return $this->qr($clienteId);
    }

    private function board(?int $clienteId)
    {
        $cliente = $this->cliente($clienteId);
        if (! $cliente) {
            return redirect()->to('/dashboard')->with('error', 'No tienes acceso al avance de este conjunto.');
        }

        $db = db_connect();
        $published = $this->publishedDocuments((int) $cliente['id']);
        $authorization = $published['autorizacion'] ?? null;
        $coverage = (new PrivacyHousingCoverage())->summarize((int) $cliente['id'], $authorization ? (int) $authorization['id'] : null);
        $program = $db->table('dp_programas')->select('public_token')->where('cliente_id', $cliente['id'])->get()->getRowArray();
        $portalReady = $program !== null && array_diff(self::PORTAL_REQUIRED_DOCUMENTS, array_keys($published)) === [];

        $this->recordView((int) $cliente['id'], $coverage);

        $isAdmin = $this->isProviderAdmin();
        $basePath = $isAdmin ? 'admin/clientes/' . $cliente['id'] . '/datos-personales/avance' : 'datos-personales/avance';

        return view('privacy/guard_board', [
            'cliente' => $cliente,
            'board' => PrivacyGuardBoard::build($coverage),
            'portalReady' => $portalReady,
            'portalUrl' => $portalReady ? base_url('privacidad/' . $program['public_token']) : null,
            'qrUrl' => base_url($basePath . '/qr.svg'),
            'authorizationVersion' => $authorization ? (int) $authorization['version'] : null,
            'backUrl' => $isAdmin ? base_url('admin/clientes/' . $cliente['id'] . '/datos-personales') : base_url('dashboard'),
            'rol' => (string) session()->get('rol'),
            'generatedAt' => date('Y-m-d H:i'),
        ]);
    }

    private function qr(?int $clienteId)
    {
        $cliente = $this->cliente($clienteId);
        if (! $cliente) {
            return $this->response->setStatusCode(404);
        }
        $published = $this->publishedDocuments((int) $cliente['id']);
        $program = db_connect()->table('dp_programas')->select('public_token')->where('cliente_id', $cliente['id'])->get()->getRowArray();
        if ($program === null || array_diff(self::PORTAL_REQUIRED_DOCUMENTS, array_keys($published)) !== []) {
            return $this->response->setStatusCode(404);
        }

        $svg = (new QrSvgService())->render(base_url('privacidad/' . $program['public_token']), $cliente['color_primario'] ?: '#111827', 420);

        return $this->response
            ->setHeader('Content-Type', 'image/svg+xml; charset=UTF-8')
            ->setHeader('Cache-Control', 'private, max-age=300')
            ->setBody($svg);
    }

    /** Ultima version publicada de cada tipo de documento, indexada por tipo. */
    private function publishedDocuments(int $clienteId): array
    {
        $rows = db_connect()->table('dp_documentos')->select('id, tipo, version')
            ->where('cliente_id', $clienteId)->where('estado', 'publicado')
            ->orderBy('version', 'DESC')->get()->getResultArray();
        $result = [];
        foreach ($rows as $row) {
            $result[$row['tipo']] ??= $row;
        }

        return $result;
    }

    private function cliente(?int $clienteId): ?array
    {
        if ($this->isProviderAdmin()) {
            return $clienteId ? (new ClienteModel())->find($clienteId) : null;
        }
        $ownId = (int) session()->get('cliente_id');
        if ($ownId < 1 || $clienteId !== null) {
            return null;
        }

        return (new ClienteModel())->find($ownId);
    }

    private function isProviderAdmin(): bool
    {
        return in_array((string) session()->get('rol'), ['superadmin', 'admin'], true);
    }

    /** Deja constancia de quien consulto el avance; un fallo de bitacora no bloquea la porteria. */
    private function recordView(int $clienteId, array $coverage): void
    {
        try {
            PrivacyAudit::record($clienteId, 'consulta_avance_unidades', 'cobertura_habitacional', null, null, [
                'rol' => (string) session()->get('rol'),
                'total_unidades' => (int) ($coverage['total'] ?? 0),
                'al_dia' => (int) ($coverage['gestionadas'] ?? 0),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'No fue posible auditar la consulta de avance por unidad: ' . $e->getMessage());
        }
    }
}
