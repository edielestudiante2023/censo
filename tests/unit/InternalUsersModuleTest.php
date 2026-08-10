<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class InternalUsersModuleTest extends CIUnitTestCase
{
    public function testRoutesRestrictInternalUsersModuleToSuperadmin(): void
    {
        $routes = file_get_contents(APPPATH . 'Config/Routes.php');

        $this->assertStringContainsString("['filter' => 'role:superadmin']", $routes);
        $this->assertStringContainsString("get('usuarios', 'Admin\\UsuariosController::index')", $routes);
        $this->assertStringContainsString("post('usuarios', 'Admin\\UsuariosController::create')", $routes);
    }

    public function testControllerLimitsRolesAndProtectsSuperadminAccess(): void
    {
        $controller = file_get_contents(APPPATH . 'Controllers/Admin/UsuariosController.php');

        $this->assertStringContainsString("private const INTERNAL_ROLES = ['superadmin', 'admin']", $controller);
        $this->assertStringContainsString("'cliente_id' => null", $controller);
        $this->assertStringContainsString('sendInternalUserCredentials', $controller);
        $this->assertStringContainsString('delete((int) $usuarioId, true)', $controller);
        $this->assertStringContainsString('No puedes archivar tu propio usuario.', $controller);
        $this->assertStringContainsString('ultimo superadministrador activo', $controller);
    }

    public function testDashboardShowsInternalUsersOnlyToSuperadmin(): void
    {
        $dashboard = file_get_contents(APPPATH . 'Views/dashboard/index.php');

        $this->assertStringContainsString("(\$rol ?? '') === 'superadmin'", $dashboard);
        $this->assertStringContainsString("base_url('admin/usuarios')", $dashboard);
        $this->assertStringContainsString('Usuarios internos', $dashboard);
    }
}
