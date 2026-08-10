<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\EmailService;
use App\Models\RolModel;
use App\Models\UsuarioModel;

class UsuariosController extends BaseController
{
    private const INTERNAL_ROLES = ['superadmin', 'admin'];

    public function index()
    {
        return view('admin/usuarios/index', [
            'usuarios' => $this->usersQuery()->orderBy('u.nombre', 'ASC')->get()->getResultArray(),
        ]);
    }

    public function new()
    {
        return view('admin/usuarios/form', [
            'usuario' => $this->emptyUsuario(),
            'roles'   => $this->internalRoles(),
            'action'  => base_url('admin/usuarios'),
            'title'   => 'Nuevo usuario interno',
            'isEdit'  => false,
        ]);
    }

    public function create()
    {
        $data = $this->usuarioData();
        $password = (string) $this->request->getPost('password');

        if (! $this->validateUsuario($data, $password)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        $userModel = new UsuarioModel();
        $usuarioId = $userModel->insert($data, true);
        if (! $usuarioId) {
            return redirect()->back()->withInput()->with('error', 'No fue posible crear el usuario interno.');
        }

        $role = $this->roleName((int) $data['rol_id']);
        $sent = (new EmailService())->sendInternalUserCredentials(
            (string) $data['email'],
            (string) $data['nombre'],
            $role,
            $password
        );
        if (! $sent) {
            $userModel->delete((int) $usuarioId, true);

            return redirect()->back()->withInput()->with('error', 'No se pudo enviar el correo de credenciales. El usuario no fue creado; verifica la configuracion de correo e intenta de nuevo.');
        }

        return redirect()->to('/admin/usuarios')->with('success', 'Usuario interno creado y credenciales enviadas por correo.');
    }

    public function edit(int $usuarioId)
    {
        $usuario = $this->findUsuario($usuarioId);
        if (! $usuario) {
            return redirect()->to('/admin/usuarios')->with('error', 'Usuario interno no encontrado.');
        }

        return view('admin/usuarios/form', [
            'usuario' => $usuario,
            'roles'   => $this->internalRoles(),
            'action'  => base_url('admin/usuarios/' . $usuarioId),
            'title'   => 'Editar usuario interno',
            'isEdit'  => true,
        ]);
    }

    public function update(int $usuarioId)
    {
        $usuario = $this->findUsuario($usuarioId);
        if (! $usuario) {
            return redirect()->to('/admin/usuarios')->with('error', 'Usuario interno no encontrado.');
        }

        $data = $this->usuarioData();
        $password = (string) $this->request->getPost('password');

        if (! $this->validateUsuario($data, $password, $usuarioId, true)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (! $this->canChangeAccess($usuario, $data)) {
            return redirect()->back()->withInput()->with('error', 'No puedes quitar tu propio acceso de superadministrador ni dejar el aplicativo sin un superadministrador activo.');
        }

        if ($password !== '') {
            $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        (new UsuarioModel())->update($usuarioId, $data);

        return redirect()->to('/admin/usuarios')->with('success', 'Usuario interno actualizado correctamente.');
    }

    public function delete(int $usuarioId)
    {
        $usuario = $this->findUsuario($usuarioId);
        if (! $usuario) {
            return redirect()->back()->with('error', 'Usuario interno no encontrado.');
        }

        if ((int) $usuario['id'] === (int) session()->get('user_id')) {
            return redirect()->back()->with('error', 'No puedes archivar tu propio usuario.');
        }

        if ($usuario['rol'] === 'superadmin' && (int) $usuario['activo'] === 1 && $this->activeSuperadmins() <= 1) {
            return redirect()->back()->with('error', 'No puedes archivar el ultimo superadministrador activo.');
        }

        (new UsuarioModel())->delete($usuarioId);

        return redirect()->back()->with('success', 'Usuario interno archivado correctamente.');
    }

    private function usuarioData(): array
    {
        return [
            'cliente_id' => null,
            'rol_id'     => (int) $this->request->getPost('rol_id'),
            'nombre'     => trim((string) $this->request->getPost('nombre')),
            'email'      => strtolower(trim((string) $this->request->getPost('email'))),
            'telefono'   => $this->nullablePost('telefono'),
            'activo'     => $this->request->getPost('activo') ? 1 : 0,
        ];
    }

    private function validateUsuario(array $data, string $password, ?int $usuarioId = null, bool $isEdit = false): bool
    {
        if (! $this->roleIsInternal((int) $data['rol_id'])) {
            $this->validator = service('validation');
            $this->validator->setError('rol_id', 'Selecciona un rol interno valido.');

            return false;
        }

        $emailRule = 'required|valid_email|max_length[191]|is_unique[usuarios.email';
        if ($usuarioId !== null) {
            $emailRule .= ',id,' . $usuarioId;
        }
        $emailRule .= ']';

        $rules = [
            'rol_id'   => 'required|is_natural_no_zero',
            'nombre'   => 'required|max_length[191]',
            'email'    => $emailRule,
            'telefono' => 'permit_empty|max_length[50]',
            'activo'   => 'required|in_list[0,1]',
        ];

        if (! $this->validateData($data, $rules)) {
            return false;
        }

        if (! $isEdit && strlen($password) < 12) {
            $this->validator->setError('password', 'La contrasena debe tener minimo 12 caracteres.');

            return false;
        }

        if ($isEdit && $password !== '' && strlen($password) < 12) {
            $this->validator->setError('password', 'La nueva contrasena debe tener minimo 12 caracteres.');

            return false;
        }

        return true;
    }

    private function canChangeAccess(array $usuario, array $data): bool
    {
        $newRole = $this->roleName((int) $data['rol_id']);
        $removesSuperadminAccess = $usuario['rol'] === 'superadmin'
            && ($newRole !== 'superadmin' || (int) $data['activo'] !== 1);

        if (! $removesSuperadminAccess) {
            return true;
        }

        if ((int) $usuario['id'] === (int) session()->get('user_id')) {
            return false;
        }

        return $this->activeSuperadmins() > 1;
    }

    private function usersQuery()
    {
        return db_connect()->table('usuarios u')
            ->select('u.id, u.nombre, u.email, u.telefono, u.activo, u.last_login, u.rol_id, r.nombre AS rol')
            ->join('roles r', 'r.id = u.rol_id')
            ->where('u.cliente_id', null)
            ->whereIn('r.nombre', self::INTERNAL_ROLES)
            ->where('u.deleted_at', null)
            ->where('r.deleted_at', null);
    }

    private function findUsuario(int $usuarioId): ?array
    {
        $usuario = $this->usersQuery()->where('u.id', $usuarioId)->get()->getRowArray();

        return $usuario ?: null;
    }

    private function internalRoles(): array
    {
        return (new RolModel())
            ->whereIn('nombre', self::INTERNAL_ROLES)
            ->orderBy('nombre', 'DESC')
            ->findAll();
    }

    private function roleIsInternal(int $roleId): bool
    {
        return in_array($this->roleName($roleId), self::INTERNAL_ROLES, true);
    }

    private function roleName(int $roleId): string
    {
        $role = (new RolModel())->find($roleId);

        return (string) ($role['nombre'] ?? '');
    }

    private function activeSuperadmins(): int
    {
        return $this->usersQuery()
            ->where('r.nombre', 'superadmin')
            ->where('u.activo', 1)
            ->countAllResults();
    }

    private function nullablePost(string $key): ?string
    {
        $value = trim((string) $this->request->getPost($key));

        return $value === '' ? null : $value;
    }

    private function emptyUsuario(): array
    {
        return [
            'rol_id'   => '',
            'nombre'   => '',
            'email'    => '',
            'telefono' => '',
            'activo'   => 1,
        ];
    }
}
