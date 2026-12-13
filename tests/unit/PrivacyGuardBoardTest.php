<?php

use App\Filters\RoleFilter;
use App\Libraries\PrivacyGuardBoard;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\Test\CIUnitTestCase;

final class PrivacyGuardBoardTest extends CIUnitTestCase
{
    protected function tearDown(): void
    {
        session()->remove(['isLoggedIn', 'rol', 'cliente_id']);
        parent::tearDown();
    }

    private function coverage(): array
    {
        return [
            'total' => 4, 'gestionadas' => 2, 'desactualizadas' => 1, 'pendientes' => 1, 'porcentaje' => 50,
            'unidades' => [
                ['id' => 9, 'tipo' => 'apartamento', 'torre_nombre' => 'Torre 10', 'identificador' => '1002', 'status' => 'gestionada',
                    'total_decisiones' => 3, 'autorizadas' => 0, 'negadas' => 1, 'ultima_decision_at' => '2026-12-01 10:00:00'],
                ['id' => 3, 'tipo' => 'apartamento', 'torre_nombre' => 'Torre 2', 'identificador' => '1001', 'status' => 'pendiente'],
                ['id' => 4, 'tipo' => 'apartamento', 'torre_nombre' => 'Torre 2', 'identificador' => '201', 'status' => 'desactualizada'],
                ['id' => 7, 'tipo' => 'casa', 'torre_nombre' => null, 'identificador' => 'Casa 1', 'status' => 'gestionada'],
            ],
        ];
    }

    public function testGuardBoardExposesOnlyUnitAndStatus(): void
    {
        $board = PrivacyGuardBoard::build($this->coverage());

        foreach ($board['grupos'] as $group) {
            foreach ($group['unidades'] as $unit) {
                $this->assertSame(['unidad', 'status', 'status_label'], array_keys($unit));
            }
        }
        $encoded = json_encode($board);
        $this->assertStringNotContainsString('negadas', $encoded);
        $this->assertStringNotContainsString('autorizadas', $encoded);
        $this->assertStringNotContainsString('ultima_decision', $encoded);
    }

    public function testGroupsAreNaturallySortedWithTowerProgress(): void
    {
        $board = PrivacyGuardBoard::build($this->coverage());

        $this->assertSame(['Casas', 'Torre 2', 'Torre 10'], array_column($board['grupos'], 'nombre'));
        $tower2 = $board['grupos'][1];
        $this->assertSame(['201', '1001'], array_column($tower2['unidades'], 'unidad'));
        $this->assertSame(0, $tower2['porcentaje']);
        $this->assertSame(100, $board['grupos'][2]['porcentaje']);
        $this->assertSame('Debe actualizar', $tower2['unidades'][0]['status_label']);
        $this->assertSame(2, $board['al_dia']);
        $this->assertSame(50, $board['porcentaje']);
    }

    public function testUnknownStatusIsShownAsPending(): void
    {
        $board = PrivacyGuardBoard::build(['unidades' => [['tipo' => 'casa', 'identificador' => 'Casa 9', 'status' => 'otro']]]);

        $this->assertSame('pendiente', $board['grupos'][0]['unidades'][0]['status']);
    }

    public function testVigilanciaRoleOnlyReachesProgressRoutes(): void
    {
        $lines = preg_grep('/vigilancia/', file(APPPATH . 'Config/Routes.php'));

        $this->assertNotEmpty($lines);
        foreach ($lines as $line) {
            if (str_starts_with(trim($line), '//')) {
                continue;
            }
            $this->assertMatchesRegularExpression('#\'datos-personales/avance(/qr\.svg)?\'#', $line);
            $this->assertStringContainsString("->get(", $line);
        }
    }

    public function testRoleFilterBlocksVigilanciaFromFullPrivacyModule(): void
    {
        session()->set(['isLoggedIn' => true, 'rol' => 'vigilancia', 'cliente_id' => 0]);

        $response = (new RoleFilter())->before(service('request'), ['cliente', 'consejo', 'comite']);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertStringEndsWith('/dashboard', $response->getHeaderLine('Location'));
    }
}
