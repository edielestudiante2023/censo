<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ApartmentGenerator;
use App\Models\ClienteModel;
use App\Models\InmuebleModel;
use App\Models\TorreModel;

class ClienteConfiguracionController extends BaseController
{
    private const MAX_GENERATE = 10000;

    public function show(int $clienteId)
    {
        $cliente = $this->findCliente($clienteId);
        if (! $cliente) {
            return redirect()->to('/admin/clientes')->with('error', 'Cliente no encontrado.');
        }

        $torreModel    = new TorreModel();
        $inmuebleModel = new InmuebleModel();
        $db            = db_connect();

        $totales = [
            'casas'         => (int) $inmuebleModel->forCliente($clienteId)->where('tipo', 'casa')->countAllResults(),
            'apartamentos'  => (int) $inmuebleModel->forCliente($clienteId)->where('tipo', 'apartamento')->countAllResults(),
            'torres'        => (int) $torreModel->forCliente($clienteId)->countAllResults(),
        ];
        $totales['inmuebles'] = $totales['casas'] + $totales['apartamentos'];

        $inmuebles = $db->table('inmuebles i')
            ->select('i.id, i.tipo, i.identificador, i.piso, i.created_at, t.nombre AS torre_nombre')
            ->join('torres t', 't.id = i.torre_id', 'left')
            ->where('i.cliente_id', $clienteId)
            ->where('i.deleted_at', null)
            ->orderBy('i.tipo', 'ASC')
            ->orderBy('t.nombre', 'ASC')
            ->orderBy('i.identificador', 'ASC')
            ->limit(200)
            ->get()
            ->getResultArray();

        return view('admin/clientes/configuracion', [
            'cliente'   => $cliente,
            'torres'    => $torreModel->forCliente($clienteId)->orderBy('nombre', 'ASC')->findAll(),
            'inmuebles' => $inmuebles,
            'totales'   => $totales,
        ]);
    }

    public function updateTipo(int $clienteId)
    {
        $cliente = $this->findCliente($clienteId);
        if (! $cliente) {
            return redirect()->to('/admin/clientes')->with('error', 'Cliente no encontrado.');
        }

        $tipo = (string) $this->request->getPost('tipo_conjunto');
        if (! in_array($tipo, ['casas', 'apartamentos', 'mixto'], true)) {
            return redirect()->back()->with('error', 'Selecciona un tipo de conjunto valido.');
        }

        (new ClienteModel())->update($clienteId, ['tipo_conjunto' => $tipo]);

        return redirect()->back()->with('success', 'Tipo de conjunto actualizado.');
    }

    public function createTorre(int $clienteId)
    {
        $cliente = $this->findCliente($clienteId);
        if (! $cliente) {
            return redirect()->to('/admin/clientes')->with('error', 'Cliente no encontrado.');
        }

        $data = [
            'cliente_id' => $clienteId,
            'nombre'     => trim((string) $this->request->getPost('nombre')),
            'num_pisos'  => $this->nullableInt('num_pisos'),
        ];

        if (! $this->validateData($data, [
            'cliente_id' => 'required|is_natural_no_zero',
            'nombre'     => 'required|max_length[100]',
            'num_pisos'  => 'permit_empty|is_natural_no_zero|less_than_equal_to[200]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($this->findTorreByName($clienteId, $data['nombre']) !== null) {
            return redirect()->back()->withInput()->with('error', 'Ya existe una torre con ese nombre.');
        }

        (new TorreModel())->insert($data);

        return redirect()->back()->with('success', 'Torre creada correctamente.');
    }

    public function deleteTorre(int $clienteId, int $torreId)
    {
        $torre = $this->findTorre($clienteId, $torreId);
        if (! $torre) {
            return redirect()->back()->with('error', 'Torre no encontrada.');
        }

        $inmuebles = (new InmuebleModel())->where('torre_id', $torreId)->countAllResults();
        if ($inmuebles > 0) {
            return redirect()->back()->with('error', 'No se puede archivar una torre con inmuebles asociados.');
        }

        (new TorreModel())->delete($torreId);

        return redirect()->back()->with('success', 'Torre archivada correctamente.');
    }

    public function generateCasas(int $clienteId)
    {
        $cliente = $this->findCliente($clienteId);
        if (! $cliente) {
            return redirect()->to('/admin/clientes')->with('error', 'Cliente no encontrado.');
        }

        $desde   = (int) $this->request->getPost('desde');
        $hasta   = (int) $this->request->getPost('hasta');
        $padding = (int) $this->request->getPost('padding');
        $prefijo = (string) $this->request->getPost('prefijo');
        $total   = $hasta - $desde + 1;

        if ($desde < 1 || $hasta < $desde || $padding < 0 || $padding > 10) {
            return redirect()->back()->withInput()->with('error', 'Revisa el rango de casas y el relleno numerico.');
        }

        if ($total > self::MAX_GENERATE) {
            return redirect()->back()->withInput()->with('error', 'El rango supera el maximo de ' . self::MAX_GENERATE . ' inmuebles por ejecucion.');
        }

        $inmuebleModel = new InmuebleModel();
        $created       = 0;
        $skipped       = 0;

        $db = db_connect();
        $db->transStart();

        for ($number = $desde; $number <= $hasta; $number++) {
            $identificador = $prefijo . ($padding > 0 ? str_pad((string) $number, $padding, '0', STR_PAD_LEFT) : (string) $number);

            if ($this->casaExists($clienteId, $identificador)) {
                $skipped++;
                continue;
            }

            $inmuebleModel->insert([
                'cliente_id'    => $clienteId,
                'torre_id'      => null,
                'tipo'          => 'casa',
                'identificador' => $identificador,
                'piso'          => null,
            ]);
            $created++;
        }

        $db->transComplete();

        return redirect()->back()->with('success', "Generacion de casas finalizada. Creadas: {$created}. Omitidas: {$skipped}.");
    }

    public function generateApartamentos(int $clienteId)
    {
        $cliente = $this->findCliente($clienteId);
        if (! $cliente) {
            return redirect()->to('/admin/clientes')->with('error', 'Cliente no encontrado.');
        }

        $torreId       = (int) $this->request->getPost('torre_id');
        $torreDesde    = (int) $this->request->getPost('torre_desde');
        $torreHasta    = (int) $this->request->getPost('torre_hasta');
        $pisos         = (int) $this->request->getPost('pisos');
        $aptosPorPiso  = (int) $this->request->getPost('aptos_por_piso');
        $aptoDesde     = (int) $this->request->getPost('apto_desde');
        $pisoInicial   = (int) ($this->request->getPost('piso_inicial') ?: 1);
        $prefijoTorre  = trim((string) $this->request->getPost('prefijo_torre')) ?: 'Torre';

        if ($pisos < 1 || $pisos > 200 || $aptosPorPiso < 1 || $aptosPorPiso > 200 || $aptoDesde < 1 || $pisoInicial < 1 || $pisoInicial > 200) {
            return redirect()->back()->withInput()->with('error', 'Revisa piso inicial, pisos, apartamentos por piso y apartamento inicial.');
        }

        // Freno al error mas comun: escribir el identificador completo (301) en "Apto inicial",
        // que es solo el numero del apto dentro del piso. Con piso inicial 3 + apto 301 saldrian
        // identificadores como 3301. El apto por piso rara vez pasa de dos digitos.
        if ($aptoDesde >= 100) {
            return redirect()->back()->withInput()->with('error', "El 'Apto inicial' es el numero del apartamento dentro del piso (por ejemplo 1), no el identificador completo. Para que el primero sea 301 usa Piso inicial 3 y Apto inicial 1.");
        }

        // Torre destino: una torre existente elegida en el selector, o crear varias por prefijo+numero.
        $torreDestino = null;
        if ($torreId > 0) {
            $torreDestino = $this->findTorre($clienteId, $torreId);
            if (! $torreDestino) {
                return redirect()->back()->withInput()->with('error', 'La torre destino seleccionada no existe.');
            }
            $torreCount = 1;
        } else {
            if ($torreDesde < 1 || $torreHasta < $torreDesde) {
                return redirect()->back()->withInput()->with('error', 'Revisa el rango de torres (Torre desde / Torre hasta).');
            }
            $torreCount = $torreHasta - $torreDesde + 1;
        }

        $total = $torreCount * $pisos * $aptosPorPiso;
        if ($total > self::MAX_GENERATE) {
            return redirect()->back()->withInput()->with('error', 'La generacion supera el maximo de ' . self::MAX_GENERATE . ' inmuebles por ejecucion.');
        }

        $db            = db_connect();
        $inmuebleModel = new InmuebleModel();
        $created       = 0;
        $skipped       = 0;
        $torresCreated = 0;

        $db->transStart();

        // Lista de torres a llenar: la elegida, o las nuevas por prefijo+numero.
        $torresObjetivo = [];
        if ($torreDestino) {
            $torresObjetivo[] = (int) $torreDestino['id'];
        } else {
            for ($torreNumber = $torreDesde; $torreNumber <= $torreHasta; $torreNumber++) {
                // Una sola torre: el nombre es tal cual (sin numero). Varias: se numeran.
                $torreName = $torreCount === 1 ? trim($prefijoTorre) : trim($prefijoTorre . ' ' . $torreNumber);
                $torre     = $this->findOrCreateTorre($clienteId, $torreName, $pisos);
                if ($torre['created']) {
                    $torresCreated++;
                }
                $torresObjetivo[] = (int) $torre['id'];
            }
        }

        foreach ($torresObjetivo as $torreObjetivoId) {
            foreach (ApartmentGenerator::plan($pisoInicial, $pisos, $aptosPorPiso, $aptoDesde) as $unit) {
                if ($this->apartamentoExists($clienteId, $torreObjetivoId, $unit['identificador'])) {
                    $skipped++;
                    continue;
                }

                $inmuebleModel->insert([
                    'cliente_id'    => $clienteId,
                    'torre_id'      => $torreObjetivoId,
                    'tipo'          => 'apartamento',
                    'identificador' => $unit['identificador'],
                    'piso'          => $unit['piso'],
                ]);
                $created++;
            }
        }

        $db->transComplete();

        return redirect()->back()->with('success', "Generacion de apartamentos finalizada. Torres nuevas: {$torresCreated}. Inmuebles creados: {$created}. Omitidos: {$skipped}.");
    }

    public function deleteInmueble(int $clienteId, int $inmuebleId)
    {
        $inmueble = (new InmuebleModel())
            ->where('cliente_id', $clienteId)
            ->where('id', $inmuebleId)
            ->first();

        if (! $inmueble) {
            return redirect()->back()->with('error', 'Inmueble no encontrado.');
        }

        (new InmuebleModel())->delete($inmuebleId);

        return redirect()->back()->with('success', 'Inmueble archivado correctamente.');
    }

    /**
     * Borra definitivamente los inmuebles seleccionados (checkboxes). Util para
     * limpiar una generacion equivocada y poder regenerar los mismos numeros.
     * Protege: nunca borra un inmueble con censos o consentimientos asociados.
     */
    public function bulkDeleteInmuebles(int $clienteId)
    {
        $cliente = $this->findCliente($clienteId);
        if (! $cliente) {
            return redirect()->to('/admin/clientes')->with('error', 'Cliente no encontrado.');
        }

        $ids = $this->request->getPost('ids');
        if (! is_array($ids) || $ids === []) {
            return redirect()->back()->with('error', 'Selecciona al menos un inmueble para eliminar.');
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));

        $result = $this->purgeInmuebles($clienteId, $ids);

        return redirect()->back()->with('success', $this->purgeMessage($result));
    }

    /**
     * Borra definitivamente todos los inmuebles de un tipo (apartamentos o casas)
     * del cliente, incluso mas alla de los 200 que muestra la pantalla. Aplica la
     * misma proteccion de inmuebles en uso.
     */
    public function deleteAllInmuebles(int $clienteId)
    {
        $cliente = $this->findCliente($clienteId);
        if (! $cliente) {
            return redirect()->to('/admin/clientes')->with('error', 'Cliente no encontrado.');
        }

        $tipo = (string) $this->request->getPost('tipo');
        if (! in_array($tipo, ['apartamento', 'casa'], true)) {
            return redirect()->back()->with('error', 'Selecciona un tipo valido para eliminar.');
        }

        $ids = (new InmuebleModel())->forCliente($clienteId)->where('tipo', $tipo)->findColumn('id') ?? [];
        $result = $this->purgeInmuebles($clienteId, array_map('intval', $ids));

        return redirect()->back()->with('success', $this->purgeMessage($result));
    }

    /**
     * @param list<int> $ids
     *
     * @return array{deleted: int, protected: int}
     */
    private function purgeInmuebles(int $clienteId, array $ids): array
    {
        $deleted   = 0;
        $protected = 0;
        if ($ids === []) {
            return ['deleted' => 0, 'protected' => 0];
        }

        $db = db_connect();
        $db->transStart();

        foreach ($ids as $id) {
            $inmueble = $db->table('inmuebles')->where('id', $id)->where('cliente_id', $clienteId)->get()->getRowArray();
            if (! $inmueble) {
                continue; // no existe o es de otro cliente: se ignora (aislamiento)
            }
            if ($this->inmuebleEnUso($id)) {
                $protected++;
                continue;
            }
            $db->table('inmuebles')->where('id', $id)->where('cliente_id', $clienteId)->delete();
            $deleted++;
        }

        $db->transComplete();

        return ['deleted' => $deleted, 'protected' => $protected];
    }

    /** Un inmueble esta en uso si tiene censos o consentimientos asociados. */
    private function inmuebleEnUso(int $inmuebleId): bool
    {
        $db = db_connect();
        foreach (['censos_poblacionales', 'censos_mascotas', 'dp_consentimientos'] as $table) {
            if ($db->tableExists($table) && $db->table($table)->where('inmueble_id', $inmuebleId)->countAllResults() > 0) {
                return true;
            }
        }

        return false;
    }

    /** @param array{deleted: int, protected: int} $result */
    private function purgeMessage(array $result): string
    {
        $message = "Inmuebles eliminados: {$result['deleted']}.";
        if ($result['protected'] > 0) {
            $message .= " Protegidos por tener censos o consentimientos asociados (no eliminados): {$result['protected']}.";
        }

        return $message;
    }

    private function findCliente(int $clienteId): ?array
    {
        return (new ClienteModel())->find($clienteId);
    }

    private function findTorre(int $clienteId, int $torreId): ?array
    {
        return (new TorreModel())
            ->where('cliente_id', $clienteId)
            ->where('id', $torreId)
            ->first();
    }

    private function findTorreByName(int $clienteId, string $name): ?array
    {
        return (new TorreModel())
            ->withDeleted()
            ->where('cliente_id', $clienteId)
            ->where('nombre', $name)
            ->first();
    }

    private function findOrCreateTorre(int $clienteId, string $name, int $pisos): array
    {
        $existing = $this->findTorreByName($clienteId, $name);
        if ($existing) {
            if (! empty($existing['deleted_at'])) {
                db_connect()->table('torres')->where('id', $existing['id'])->update([
                    'deleted_at' => null,
                    'num_pisos'  => $pisos,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            return ['id' => (int) $existing['id'], 'created' => false];
        }

        $torreModel = new TorreModel();
        $torreModel->insert([
            'cliente_id' => $clienteId,
            'nombre'     => $name,
            'num_pisos'  => $pisos,
        ]);

        return ['id' => (int) $torreModel->getInsertID(), 'created' => true];
    }

    private function casaExists(int $clienteId, string $identificador): bool
    {
        return (new InmuebleModel())
            ->withDeleted()
            ->where('cliente_id', $clienteId)
            ->where('torre_id', null)
            ->where('identificador', $identificador)
            ->first() !== null;
    }

    private function apartamentoExists(int $clienteId, int $torreId, string $identificador): bool
    {
        return (new InmuebleModel())
            ->withDeleted()
            ->where('cliente_id', $clienteId)
            ->where('torre_id', $torreId)
            ->where('identificador', $identificador)
            ->first() !== null;
    }

    private function nullableInt(string $key): ?int
    {
        $value = trim((string) $this->request->getPost($key));

        return $value === '' ? null : (int) $value;
    }
}
