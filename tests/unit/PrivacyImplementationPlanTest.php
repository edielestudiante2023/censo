<?php

use App\Libraries\PrivacyImplementationPlan as Plan;
use CodeIgniter\Test\CIUnitTestCase;

final class PrivacyImplementationPlanTest extends CIUnitTestCase
{
    public function testSemaphoreStates(): void
    {
        $today = '2026-12-14';
        $this->assertSame('cumplido', Plan::semaphore(true, '2026-01-01', $today));
        $this->assertSame('sin_fecha', Plan::semaphore(false, null, $today));
        $this->assertSame('vencido', Plan::semaphore(false, '2026-12-13', $today));
        $this->assertSame('en_riesgo', Plan::semaphore(false, '2026-12-14', $today));
        $this->assertSame('en_riesgo', Plan::semaphore(false, '2026-12-21', $today));
        $this->assertSame('a_tiempo', Plan::semaphore(false, '2026-12-22', $today));
    }

    public function testCatalogIsConsistent(): void
    {
        foreach (Plan::MILESTONES as $code => [$phase, $title, $description, $owner, $mode, $offset]) {
            $this->assertArrayHasKey($phase, Plan::PHASES, $code);
            $this->assertArrayHasKey($owner, Plan::RESPONSABLES, $code);
            $this->assertContains($mode, ['auto', 'manual'], $code);
            $this->assertGreaterThanOrEqual(0, $offset, $code);
            $this->assertNotSame('', $title);
            $this->assertNotSame('', $description);
        }
        foreach (array_keys(Plan::PHASES) as $phase) {
            $this->assertNotEmpty(array_filter(Plan::MILESTONES, static fn (array $m): bool => $m[0] === $phase), 'Fase sin hitos: ' . $phase);
        }
    }

    public function testAutoMilestonesUseFactsAndManualOnesUseState(): void
    {
        $state = [
            'arranque_reunion' => ['completado_at' => '2026-12-14 09:00:00', 'evidencia' => 'Acta de arranque 001', 'fecha_compromiso' => '2026-12-14'],
            'diag_bases' => ['logrado_at' => '2026-12-20 10:00:00', 'fecha_compromiso' => '2026-12-28'],
        ];
        $facts = ['arranque_habilitado' => true, 'diag_bases' => false, 'doc_aprobacion' => true];
        $milestones = array_column(Plan::buildMilestones($state, $facts, '2026-12-30'), null, 'codigo');

        $this->assertTrue($milestones['arranque_reunion']['cumplido']);
        $this->assertSame('Acta de arranque 001', $milestones['arranque_reunion']['evidencia']);
        $this->assertTrue($milestones['arranque_habilitado']['cumplido']);
        // Un hecho con el mismo codigo no marca un hito manual.
        $this->assertFalse($milestones['doc_aprobacion']['cumplido']);
        // Se habia logrado y retrocedio: queda pendiente, vencido y senalado.
        $this->assertFalse($milestones['diag_bases']['cumplido']);
        $this->assertTrue($milestones['diag_bases']['antes_logrado']);
        $this->assertSame('vencido', $milestones['diag_bases']['semaforo']);
        $this->assertNull($milestones['diag_bases']['cumplido_at']);
    }

    public function testSummaryCountsPhasesAndUpcoming(): void
    {
        $state = [];
        foreach (Plan::MILESTONES as $code => $definition) {
            $state[$code] = ['fecha_compromiso' => date('Y-m-d', strtotime('2026-12-14 +' . $definition[5] . ' days'))];
        }
        $facts = ['arranque_habilitado' => true];
        $summary = Plan::summarize(Plan::buildMilestones($state, $facts, '2026-12-14'), '2026-12-14');

        $this->assertSame(count(Plan::MILESTONES), $summary['total']);
        $this->assertSame(1, $summary['cumplidos']);
        $this->assertSame('Arranque', $summary['fase_actual']);
        $this->assertCount(6, $summary['fases']);
        $this->assertCount(5, $summary['proximos']);
        $this->assertSame('arranque_reunion', $summary['proximos'][0]['codigo']);
        $this->assertSame(count(Plan::MILESTONES), array_sum($summary['conteos']));
    }

    public function testWhoCanMarkManualMilestones(): void
    {
        $this->assertTrue(Plan::canMark('superadmin', 'cycloid'));
        $this->assertTrue(Plan::canMark('admin', 'consejo'));
        $this->assertTrue(Plan::canMark('cliente', 'administracion'));
        $this->assertTrue(Plan::canMark('cliente', 'consejo'));
        $this->assertFalse(Plan::canMark('cliente', 'cycloid'));
        $this->assertFalse(Plan::canMark('consejo', 'consejo'));
        $this->assertFalse(Plan::canMark('vigilancia', 'vigilancia'));
    }

    public function testPlanRoutesRespectRoles(): void
    {
        $routes = file_get_contents(APPPATH . 'Config/Routes.php');
        preg_match_all("#->post\\('([^']*plan/[^']*)', '[^']+'(?:, \\['filter' => '([^']+)'\\])?#", $routes, $matches, PREG_SET_ORDER);

        $this->assertCount(5, $matches);
        foreach ($matches as $match) {
            if (str_starts_with($match[1], 'clientes/')) {
                $this->assertArrayNotHasKey(2, $match, 'Las rutas admin heredan el filtro del grupo admin.');
            } else {
                $this->assertSame('datos-personales/plan/hitos/cumplir', $match[1]);
                $this->assertSame('role:cliente', $match[2]);
            }
        }
    }
}
