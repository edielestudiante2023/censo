<?php

namespace App\Controllers;

use App\Libraries\PrivacyImplementationPlan;
use App\Models\ClienteModel;

/**
 * Acciones de la pestana Implementacion. Cycloid (superadmin/admin) programa fechas
 * y meta; la administracion del conjunto marca sus hitos manuales con evidencia.
 */
class PrivacyPlanController extends BaseController
{
    public function schedule(?int $clienteId = null)
    {
        return $this->run($clienteId, true, function (array $cliente, PrivacyImplementationPlan $plan): string {
            $plan->schedule(
                (int) $cliente['id'],
                (string) $this->request->getPost('fecha_inicio'),
                (int) $this->request->getPost('meta_cobertura'),
                (int) session()->get('user_id') ?: null
            );

            return 'Plan programado: las fechas de los hitos pendientes se calcularon desde la fecha de inicio.';
        });
    }

    public function dueDate(?int $clienteId = null)
    {
        return $this->run($clienteId, true, function (array $cliente, PrivacyImplementationPlan $plan): string {
            $date = trim((string) $this->request->getPost('fecha_compromiso'));
            $plan->setDueDate((int) $cliente['id'], (string) $this->request->getPost('codigo'), $date === '' ? null : $date);

            return 'Fecha comprometida actualizada.';
        });
    }

    public function complete(?int $clienteId = null)
    {
        return $this->run($clienteId, false, function (array $cliente, PrivacyImplementationPlan $plan): string {
            $plan->complete(
                (int) $cliente['id'],
                (string) $this->request->getPost('codigo'),
                (string) $this->request->getPost('evidencia'),
                $this->request->getPost('nota'),
                (int) session()->get('user_id') ?: null,
                (string) session()->get('rol')
            );

            return 'Hito marcado como cumplido.';
        });
    }

    public function reopen(?int $clienteId = null)
    {
        return $this->run($clienteId, true, function (array $cliente, PrivacyImplementationPlan $plan): string {
            $plan->reopen((int) $cliente['id'], (string) $this->request->getPost('codigo'), (string) $this->request->getPost('motivo'));

            return 'Hito reabierto.';
        });
    }

    private function run(?int $clienteId, bool $providerOnly, callable $action)
    {
        $isProvider = in_array((string) session()->get('rol'), ['superadmin', 'admin'], true);
        $cliente = $this->cliente($clienteId, $isProvider);
        if (! $cliente) {
            return redirect()->to('/dashboard')->with('error', 'No tienes acceso a ese programa de datos personales.');
        }
        $back = ($isProvider ? base_url('admin/clientes/' . $cliente['id'] . '/datos-personales') : base_url('datos-personales')) . '#implementacion';
        if ($providerOnly && ! $isProvider) {
            return redirect()->to($back)->with('error', 'Solo Cycloid puede programar fechas o reabrir hitos.');
        }

        try {
            $message = $action($cliente, new PrivacyImplementationPlan());
        } catch (\InvalidArgumentException $e) {
            return redirect()->to($back)->with('error', $e->getMessage());
        }

        return redirect()->to($back)->with('success', $message);
    }

    private function cliente(?int $clienteId, bool $isProvider): ?array
    {
        if ($isProvider) {
            return $clienteId ? (new ClienteModel())->find($clienteId) : null;
        }
        $ownId = (int) session()->get('cliente_id');
        if ($ownId < 1 || $clienteId !== null) {
            return null;
        }

        return (new ClienteModel())->find($ownId);
    }
}
