<?php

namespace App\Controllers;

use App\Libraries\CensusPrivacy;
use App\Libraries\ClientInstrumentAccess;
use App\Models\CensoArrendatarioModel;
use App\Models\CensoMascotaModel;
use App\Models\CensoPoblacionalModel;
use App\Models\CensoPropietarioModel;
use App\Models\CensoResidenteModel;
use App\Models\CensoTelefonoModel;
use App\Models\CensoVehiculoModel;
use App\Models\ClienteModel;
use App\Models\InmuebleModel;
use App\Models\MascotaModel;
use App\Models\ParentescoModel;
use App\Models\QrCodeModel;
use App\Models\TipoMascotaModel;
use App\Models\TipoVehiculoModel;

class QrPublicController extends BaseController
{
    private const IMAGE_UPLOAD_MAX_DIMENSION = 1600;
    private const IMAGE_UPLOAD_JPEG_QUALITY = 82;

    public function resolve(string $token)
    {
        $context = $this->context($token);
        if (! $context) {
            return view('public/qr_not_found');
        }

        $privacy = (new CensusPrivacy())->bundle($context['cliente'], $context['qr']['tipo_instrumento']);
        if (! $privacy) { return view('public/privacy_pending', $context); }
        return view('public/qr_select', $context + [
            'privacy' => $privacy,
            'inmuebles' => $this->inmuebles((int) $context['cliente']['id']),
        ]);
    }

    public function form(string $token)
    {
        $context = $this->context($token);
        if (! $context) {
            return view('public/qr_not_found');
        }

        $inmueble = $this->findInmueble((int) $context['cliente']['id'], (int) $this->request->getPost('inmueble_id'));
        if (! $inmueble) {
            return redirect()->to('/q/' . $token)->with('error', 'Selecciona un inmueble valido.');
        }

        $privacy = (new CensusPrivacy())->bundle($context['cliente'], $context['qr']['tipo_instrumento']);
        if (! $privacy) { return view('public/privacy_pending', $context); }
        $nonce = bin2hex(random_bytes(24));
        session()->set('census_privacy_' . $nonce, CensusPrivacy::challenge($privacy, (int) $inmueble['id'], time()));

        return view('public/form_' . $context['qr']['tipo_instrumento'], $context + [
            'inmueble' => $inmueble, 'privacy' => $privacy, 'privacyNonce' => $nonce,
            'catalogos' => $this->catalogos(),
        ]);
    }

    public function submit(string $token)
    {
        $context = $this->context($token);
        if (! $context) {
            return view('public/qr_not_found');
        }

        $clienteId = (int) $context['cliente']['id'];
        $qr        = $context['qr'];
        $inmueble  = $this->findInmueble($clienteId, (int) $this->request->getPost('inmueble_id'));

        if (! $inmueble) {
            return redirect()->to('/q/' . $token)->with('error', 'Selecciona un inmueble valido.');
        }

        $privacyService = new CensusPrivacy();
        $privacy = $privacyService->bundle($context['cliente'], $qr['tipo_instrumento']);
        $nonce = (string) $this->request->getPost('privacy_nonce');
        $challenge = preg_match('/^[a-f0-9]{48}$/', $nonce) ? session()->get('census_privacy_' . $nonce) : null;
        if (! $privacy || ! CensusPrivacy::accepts($challenge, $privacy, (int) $inmueble['id'], time(), $this->request->getPost('autorizacion_datos'))) {
            return redirect()->to('/q/' . $token)->with('error', 'Revisa la informacion vigente y confirma tu decision antes de enviar.');
        }
        $document = trim((string) $this->request->getPost('firmante_documento'));
        if ($document !== '' && $privacyService->hasPriorRestriction($clienteId, $document)) {
            return redirect()->to('/q/' . $token)->with('error', 'No podemos registrar este envio por este canal. Contacta a la administracion para revisar tu solicitud.');
        }

        $errors = $this->validateSubmission((string) $qr['tipo_instrumento']);
        if ($errors !== []) {
            return redirect()->to('/q/' . $token)->with('error', implode(' ', $errors));
        }

        $signature = null; // Acceptance is the explicit checkbox plus submission, not a drawing.

        $instrumento = (string) $qr['tipo_instrumento'];
        $anio        = (int) ($qr['anio'] ?? date('Y'));

        $db = db_connect();
        $db->transException(true)->transStart();
        try {
            if ($instrumento === 'poblacional') {
                $censoId = $this->savePoblacional($clienteId, (int) $qr['id'], $anio, (int) $inmueble['id'], $signature);
            } else {
                $censoId = $this->saveMascotas($clienteId, (int) $qr['id'], $anio, (int) $inmueble['id'], $signature);
            }

            if ($censoId <= 0) { throw new \RuntimeException('No se pudo guardar el censo.'); }
            $evidence = CensusPrivacy::evidence($privacy, [
                'nombre' => $this->nullablePost('firmante_nombre'), 'documento' => $document,
                'calidad' => 'titular_mayor_de_edad', 'registro_id' => $censoId,
                'ip' => $this->request->getIPAddress(), 'navegador' => substr((string) $this->request->getUserAgent(), 0, 255),
            ], (int) $inmueble['id'], date('Y-m-d H:i:s'));
            $table = $instrumento === 'poblacional' ? 'censos_poblacionales' : 'censos_mascotas';
            $db->table($table)->where('cliente_id', $clienteId)->where('id', $censoId)->update($evidence);
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Censo: no se completo el registro con su evidencia.');
            return redirect()->to('/q/' . $token)->with('error', 'No se guardo el envio. Intenta nuevamente.');
        }

        if (! $db->transStatus()) {
            return redirect()->to('/q/' . $token)->with('error', 'No fue posible guardar el formulario. Intenta nuevamente.');
        }

        session()->remove('census_privacy_' . $nonce);

        // Generar PDF (fuera de la transaccion). Si falla, el censo igual quedo guardado.
        $pdfReady = false;
        $path     = null;
        try {
            $path = (new \App\Libraries\CensoPdf())->generate($instrumento, $censoId);
            if ($path !== null) {
                session()->set('censo_pdf_' . $token, ['instrumento' => $instrumento, 'id' => $censoId]);
                $pdfReady = true;
            }
        } catch (\Throwable $e) {
            log_message('error', 'PDF censo {id}: {msg}', ['id' => $censoId, 'msg' => $e->getMessage()]);
        }

        // Enviar el PDF por correo al diligenciador y al cliente (Hito 10).
        if ($pdfReady && $path !== null) {
            try {
                $recipients    = [];
                $diligenciador = $instrumento === 'mascotas'
                    ? $this->nullablePost('responsable_correo')
                    : $this->nullablePost('correo_contacto');
                if ($diligenciador !== null) {
                    $recipients[] = $diligenciador;
                }
                if (! empty($context['cliente']['email'])) {
                    $recipients[] = $context['cliente']['email'];
                }

                $sent = (new \App\Libraries\EmailService())->sendCensoPdf(
                    $recipients,
                    $context['cliente'],
                    $instrumento,
                    WRITEPATH . $path
                );

                if ($sent > 0) {
                    $table = $instrumento === 'poblacional' ? 'censos_poblacionales' : 'censos_mascotas';
                    db_connect()->table($table)->where('id', $censoId)->update([
                        'pdf_enviado' => 1,
                        'fecha_envio' => date('Y-m-d H:i:s'),
                    ]);
                }
            } catch (\Throwable $e) {
                log_message('error', 'Email censo {id}: {msg}', ['id' => $censoId, 'msg' => $e->getMessage()]);
            }
        }

        return view('public/thanks', $context + ['inmueble' => $inmueble, 'pdfReady' => $pdfReady]);
    }

    public function pdf(string $token)
    {
        $context = $this->context($token);
        if (! $context) {
            return view('public/qr_not_found');
        }

        $ref = session()->get('censo_pdf_' . $token);
        if (! $ref || ! in_array($ref['instrumento'] ?? '', ['poblacional', 'mascotas'], true)) {
            return redirect()->to('/q/' . $token)->with('error', 'No hay un PDF disponible para descargar.');
        }

        $table = $ref['instrumento'] === 'poblacional' ? 'censos_poblacionales' : 'censos_mascotas';
        $censo = db_connect()->table($table)
            ->where('id', (int) $ref['id'])
            ->where('cliente_id', (int) $context['cliente']['id'])
            ->get()->getRowArray();

        if (! $censo || empty($censo['pdf_ruta']) || ! is_file(WRITEPATH . $censo['pdf_ruta'])) {
            return redirect()->to('/q/' . $token)->with('error', 'El PDF no esta disponible.');
        }

        return $this->response->download(WRITEPATH . $censo['pdf_ruta'], null)
            ->setFileName('censo-' . $ref['instrumento'] . '-' . $ref['id'] . '.pdf');
    }

    private function savePoblacional(int $clienteId, int $qrId, int $anio, int $inmuebleId, ?string $signature): int
    {
        $intOrNull    = fn (string $k) => (($v = $this->request->getPost($k)) === null || $v === '') ? null : (int) $v;
        $numMascotas  = $intOrNull('num_mascotas');
        $numVehiculos = $intOrNull('num_vehiculos');

        $model = new CensoPoblacionalModel();
        $model->insert([
            'cliente_id' => $clienteId,
            'qr_id' => $qrId,
            'anio' => $anio,
            'inmueble_id' => $inmuebleId,
            'autorizacion_datos' => 1,
            'fecha_autorizacion' => date('Y-m-d H:i:s'),
            'vive_en_copropiedad' => $this->nullableBoolPost('vive_en_copropiedad'),
            'direccion_notificacion' => $this->nullablePost('direccion_notificacion'),
            'quien_vive' => $this->nullablePost('quien_vive'),
            'num_adultos' => $intOrNull('num_adultos'),
            'num_menores' => $intOrNull('num_menores'),
            'num_mascotas' => $numMascotas,
            'num_vehiculos' => $numVehiculos,
            'propietario_nombre' => $this->request->getPost('calidad_titular') === 'propietario' ? $this->nullablePost('firmante_nombre') : null,
            'arrendatario_telefono' => null,
            'administrado_por' => null,
            'inmobiliaria_nombre' => null,
            'inmobiliaria_telefono' => null,
            'inmobiliaria_correo' => null,
            'correo_contacto' => $this->nullablePost('correo_contacto'),
            'discapacidad_descripcion' => null,
            'tiene_mascotas' => $numMascotas === null ? null : ($numMascotas > 0 ? 1 : 0),
            'tiene_parqueadero' => $numVehiculos === null ? null : ($numVehiculos > 0 ? 1 : 0),
            'observaciones' => null,
            'firmante_nombre' => $this->nullablePost('firmante_nombre'),
            'firma_imagen' => $signature,
            'ip' => $this->request->getIPAddress(),
            'user_agent' => substr((string) $this->request->getUserAgent(), 0, 255),
        ]);

        $censoId = (int) $model->getInsertID();
        if ($censoId > 0) {
            (new CensoResidenteModel())->insert(['censo_id' => $censoId,
                'nombre' => $this->nullablePost('firmante_nombre'), 'documento' => $this->nullablePost('firmante_documento'), 'es_menor' => 0]);
        }
        $this->savePetRows($clienteId, null, $censoId);
        $this->saveVehicles($censoId);
        $this->savePhones($censoId);

        return $censoId;
    }

    private function validateSubmission(string $type): array
    {
        $errors = [];

        if ($this->nullablePost('firmante_nombre') === null) {
            $errors[] = 'El nombre de quien firma es obligatorio.';
        }

        foreach ($this->request->getFiles() as $key => $file) {
            if (! preg_match('/^foto(_carne|_poliza)?_\d+$/', (string) $key)) {
                continue;
            }

            if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if (! $file->isValid() || $file->getSize() > 4 * 1024 * 1024) {
                $errors[] = 'Cada archivo debe ser valido y pesar maximo 4 MB.';
                break;
            }

            if (! in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) {
                $errors[] = 'Los archivos deben ser imagen o PDF.';
                break;
            }
        }

        if (! $this->validateData((array) $this->request->getPost(), [
            'firmante_nombre' => 'required|max_length[191]',
            'firmante_documento' => 'required|max_length[30]|regex_match[/^[a-zA-Z0-9 .-]+$/]',
            'correo_contacto' => 'permit_empty|valid_email|max_length[191]',
            'responsable_correo' => 'permit_empty|valid_email|max_length[191]',
            'num_adultos' => 'permit_empty|integer|greater_than_equal_to[0]|less_than_equal_to[50]',
            'num_menores' => 'permit_empty|integer|greater_than_equal_to[0]|less_than_equal_to[50]',
            'num_mascotas' => 'permit_empty|integer|greater_than_equal_to[0]|less_than_equal_to[50]',
            'num_vehiculos' => 'permit_empty|integer|greater_than_equal_to[0]|less_than_equal_to[50]',
        ])) {
            $errors = array_merge($errors, array_values($this->validator->getErrors()));
        }
        if ($type !== 'mascotas') { return $errors; }

        if (! $this->hasPetRow()) {
            $errors[] = 'Registra al menos una mascota.';
        }

        return $errors;
    }

    private function hasPetRow(): bool
    {
        $names = (array) $this->request->getPost('mascota_nombre');
        $types = (array) $this->request->getPost('tipo_mascota_id');

        foreach ($names as $index => $name) {
            if (trim((string) $name) !== '' || ! empty($types[$index])) {
                return true;
            }
        }

        return false;
    }

    private function saveMascotas(int $clienteId, int $qrId, int $anio, int $inmuebleId, ?string $signature): int
    {
        $model = new CensoMascotaModel();
        $model->insert([
            'cliente_id' => $clienteId,
            'qr_id' => $qrId,
            'anio' => $anio,
            'inmueble_id' => $inmuebleId,
            'autorizacion_datos' => 1,
            'fecha_autorizacion' => date('Y-m-d H:i:s'),
            'responsable_nombre' => $this->nullablePost('firmante_nombre'),
            'responsable_documento' => $this->nullablePost('firmante_documento'),
            'responsable_telefono' => $this->nullablePost('responsable_telefono'),
            'responsable_correo' => $this->nullablePost('responsable_correo'),
            'firmante_nombre' => $this->nullablePost('firmante_nombre'),
            'firma_imagen' => $signature,
            'ip' => $this->request->getIPAddress(),
            'user_agent' => substr((string) $this->request->getUserAgent(), 0, 255),
        ]);

        $censoId = (int) $model->getInsertID();
        $this->savePetRows($clienteId, $censoId, null);

        return $censoId;
    }

    private function savePetRows(int $clienteId, ?int $censoMascotaId, ?int $censoPoblacionalId): void
    {
        $names   = (array) $this->request->getPost('mascota_nombre');
        $types   = (array) $this->request->getPost('tipo_mascota_id');
        $ages    = (array) $this->request->getPost('mascota_edad');
        $raza    = (array) $this->request->getPost('raza_color');
        $vacunas = (array) $this->request->getPost('vacunacion_completa');
        $esteril = (array) $this->request->getPost('esterilizada');

        foreach ($names as $index => $name) {
            $name = trim((string) $name);
            if (
                $name === ''
                && empty($types[$index])
                && empty($raza[$index])
                && ! $this->hasUploadedPetFile((int) $index)
            ) {
                continue;
            }

            (new MascotaModel())->insert([
                'censo_mascota_id' => $censoMascotaId,
                'censo_poblacional_id' => $censoPoblacionalId,
                'nombre' => $name ?: null,
                'tipo_mascota_id' => ! empty($types[$index]) ? (int) $types[$index] : null,
                'edad' => $this->arrayValue($ages, $index),
                'raza_color' => $this->arrayValue($raza, $index),
                'vacunacion_completa' => isset($vacunas[$index]) ? (int) $vacunas[$index] : null,
                'esterilizada' => isset($esteril[$index]) ? (int) $esteril[$index] : null,
                'foto_ruta' => $this->saveUpload('foto_' . $index, $clienteId),
                'foto_carne_ruta' => $this->saveUpload('foto_carne_' . $index, $clienteId),
                'foto_poliza_ruta' => $this->saveUpload('foto_poliza_' . $index, $clienteId),
            ]);
        }
    }

    private function savePeopleRows($model, int $censoId, string $prefix): void
    {
        $names = (array) $this->request->getPost($prefix . '_nombre');
        $docs  = (array) $this->request->getPost($prefix . '_documento');
        $tels  = (array) $this->request->getPost($prefix . '_telefono');
        $mails = (array) $this->request->getPost($prefix . '_correo');

        foreach ($names as $index => $name) {
            $name = trim((string) $name);
            if ($name === '' && empty($docs[$index])) {
                continue;
            }

            $model->insert([
                'censo_id' => $censoId,
                'nombre' => $name ?: null,
                'documento' => $this->arrayValue($docs, $index),
                'telefono' => $this->arrayValue($tels, $index),
                'correo' => $this->arrayValue($mails, $index),
            ]);
        }
    }

    private function saveResidentsGroup(int $censoId, string $prefix, bool $esMenor): void
    {
        $names = (array) $this->request->getPost($prefix . '_nombre');
        $docs  = (array) $this->request->getPost($prefix . '_documento');
        $sexos = (array) $this->request->getPost($prefix . '_sexo');
        $ages  = (array) $this->request->getPost($prefix . '_edad');

        foreach ($names as $index => $name) {
            $name = trim((string) $name);
            if ($name === '' && empty($docs[$index])) {
                continue;
            }

            $sexo = (string) ($sexos[$index] ?? '');

            (new CensoResidenteModel())->insert([
                'censo_id'  => $censoId,
                'nombre'    => $name ?: null,
                'documento' => $this->arrayValue($docs, $index),
                'sexo'      => in_array($sexo, ['M', 'F', 'Otro', 'NR'], true) ? $sexo : null,
                'edad'      => ! empty($ages[$index]) ? (int) $ages[$index] : null,
                'es_menor'  => $esMenor ? 1 : 0,
            ]);
        }
    }

    private function saveVehicles(int $censoId): void
    {
        $types = (array) $this->request->getPost('vehiculos_tipo_vehiculo_id');
        $marca = (array) $this->request->getPost('vehiculos_marca');
        $linea = (array) $this->request->getPost('vehiculos_linea');
        $model = (array) $this->request->getPost('vehiculos_modelo');
        $color = (array) $this->request->getPost('vehiculos_color');
        $placa = (array) $this->request->getPost('vehiculos_placa');

        foreach ($types as $index => $type) {
            if (empty($type) && empty($placa[$index])) {
                continue;
            }

            (new CensoVehiculoModel())->insert([
                'censo_id' => $censoId,
                'tipo_vehiculo_id' => ! empty($type) ? (int) $type : null,
                'marca' => $this->arrayValue($marca, $index),
                'linea' => $this->arrayValue($linea, $index),
                'modelo' => $this->arrayValue($model, $index),
                'color' => $this->arrayValue($color, $index),
                'placa' => $this->arrayValue($placa, $index),
            ]);
        }
    }

    private function savePhones(int $censoId): void
    {
        foreach ((array) $this->request->getPost('telefonos_numero') as $index => $number) {
            $number = trim((string) $number);
            if ($number === '') {
                continue;
            }

            (new CensoTelefonoModel())->insert([
                'censo_id' => $censoId,
                'numero' => $number,
                'orden' => $index + 1,
            ]);
        }
    }

    private function hasUploadedPetFile(int $index): bool
    {
        foreach (['foto_', 'foto_carne_', 'foto_poliza_'] as $prefix) {
            $file = $this->request->getFile($prefix . $index);
            if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                return true;
            }
        }

        return false;
    }

    private function context(string $token): ?array
    {
        $qr = (new QrCodeModel())->findByToken($token);
        if (! $qr) {
            return null;
        }

        $cliente = (new ClienteModel())->find((int) $qr['cliente_id']);
        if (! $cliente || (int) $cliente['activo'] !== 1) {
            return null;
        }
        $instrument = $qr['tipo_instrumento'] === 'poblacional'
            ? ClientInstrumentAccess::POBLACIONAL
            : ClientInstrumentAccess::MASCOTAS;
        if (! (new ClientInstrumentAccess())->enabled((int) $cliente['id'], $instrument)) {
            return null;
        }

        return ['cliente' => $cliente, 'qr' => $qr, 'token' => $token];
    }

    private function inmuebles(int $clienteId): array
    {
        return db_connect()->table('inmuebles i')
            ->select('i.id, i.tipo, i.identificador, i.piso, t.nombre AS torre_nombre')
            ->join('torres t', 't.id = i.torre_id', 'left')
            ->where('i.cliente_id', $clienteId)
            ->where('i.deleted_at', null)
            ->orderBy('i.tipo', 'ASC')
            ->orderBy('t.nombre', 'ASC')
            ->orderBy('i.identificador', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function findInmueble(int $clienteId, int $inmuebleId): ?array
    {
        return (new InmuebleModel())
            ->where('cliente_id', $clienteId)
            ->where('id', $inmuebleId)
            ->first();
    }

    private function catalogos(): array
    {
        return [
            'parentescos' => (new ParentescoModel())->where('activo', 1)->orderBy('nombre', 'ASC')->findAll(),
            'tiposVehiculo' => (new TipoVehiculoModel())->where('activo', 1)->orderBy('nombre', 'ASC')->findAll(),
            'tiposMascota' => (new TipoMascotaModel())->where('activo', 1)->orderBy('nombre', 'ASC')->findAll(),
        ];
    }

    private function saveSignature(string $dataUri, int $clienteId): ?string
    {
        if (! preg_match('/^data:image\/png;base64,/', $dataUri)) {
            return null;
        }

        $binary = base64_decode(substr($dataUri, strpos($dataUri, ',') + 1), true);
        if ($binary === false || strlen($binary) < 200) {
            return null;
        }

        $dir = 'uploads/censos/' . date('Ymd') . '/cliente-' . $clienteId;
        $absoluteDir = WRITEPATH . $dir;
        if (! is_dir($absoluteDir)) {
            mkdir($absoluteDir, 0775, true);
        }

        $path = $dir . '/firma-' . bin2hex(random_bytes(12)) . '.png';
        file_put_contents(WRITEPATH . $path, $binary);

        return $path;
    }

    private function saveUpload(string $key, int $clienteId): ?string
    {
        $file = $this->request->getFile($key);
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (! $file->isValid() || $file->getSize() > 4 * 1024 * 1024) {
            return null;
        }

        if (! in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) {
            return null;
        }

        $dir = 'uploads/censos/' . date('Ymd') . '/cliente-' . $clienteId;
        $absoluteDir = WRITEPATH . $dir;
        if (! is_dir($absoluteDir)) {
            mkdir($absoluteDir, 0775, true);
        }

        if (str_starts_with((string) $file->getMimeType(), 'image/')) {
            return $this->storeOptimizedImage((string) $file->getTempName(), $dir, $absoluteDir);
        }

        $name = $file->getRandomName();
        $file->move($absoluteDir, $name);

        return $dir . '/' . $name;
    }

    private function storeOptimizedImage(string $sourcePath, string $relativeDir, string $absoluteDir): ?string
    {
        $raw = @file_get_contents($sourcePath);
        if ($raw === false) {
            return null;
        }

        $image = @imagecreatefromstring($raw);
        if ($image === false) {
            return null;
        }

        $image = $this->applyJpegOrientation($image, $sourcePath);
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, self::IMAGE_UPLOAD_MAX_DIMENSION / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        $white = imagecolorallocate($target, 255, 255, 255);
        imagefilledrectangle($target, 0, 0, $targetWidth, $targetHeight, $white);
        imagecopyresampled($target, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        $name = bin2hex(random_bytes(12)) . '.jpg';
        $absolutePath = $absoluteDir . DIRECTORY_SEPARATOR . $name;
        $saved = imagejpeg($target, $absolutePath, self::IMAGE_UPLOAD_JPEG_QUALITY);

        imagedestroy($image);
        imagedestroy($target);

        return $saved ? $relativeDir . '/' . $name : null;
    }

    /**
     * Corrige la orientacion EXIF comun de fotos tomadas desde celular.
     *
     * @param resource|\GdImage $image
     *
     * @return resource|\GdImage
     */
    private function applyJpegOrientation($image, string $sourcePath)
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($sourcePath);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $rotated ?: $image;
    }

    private function nullablePost(string $key): ?string
    {
        $value = trim((string) $this->request->getPost($key));

        return $value === '' ? null : $value;
    }

    private function nullableBoolPost(string $key): ?int
    {
        $value = $this->request->getPost($key);

        return $value === null || $value === '' ? null : (int) $value;
    }

    private function arrayValue(array $items, int|string $index): ?string
    {
        $value = trim((string) ($items[$index] ?? ''));

        return $value === '' ? null : $value;
    }
}
