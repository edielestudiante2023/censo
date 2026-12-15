<?php

use App\Libraries\CensusPrivacy;
use App\Libraries\PrivacyDocumentService;
use App\Libraries\PrivacyRequestWorkflow;
use CodeIgniter\Test\CIUnitTestCase;

final class CensusPrivacyTest extends CIUnitTestCase
{
    public function testAcceptanceBindsTenantUnitTextTimeAndExplicitDecision(): void
    {
        $bundle = ['cliente_id' => 12, 'hash' => str_repeat('a', 64)];
        $challenge = CensusPrivacy::challenge($bundle, 23, 1000);
        $this->assertTrue(CensusPrivacy::accepts($challenge, $bundle, 23, 1001, '1'));
        $this->assertFalse(CensusPrivacy::accepts(null, $bundle, 23, 1001, '1'));
        $this->assertFalse(CensusPrivacy::accepts($challenge, $bundle, 24, 1001, '1'));
        $this->assertFalse(CensusPrivacy::accepts($challenge, ['cliente_id' => 13, 'hash' => $bundle['hash']], 23, 1001, '1'));
        $this->assertFalse(CensusPrivacy::accepts($challenge, ['cliente_id' => 12, 'hash' => str_repeat('b', 64)], 23, 1001, '1'));
        $this->assertFalse(CensusPrivacy::accepts($challenge, $bundle, 23, 8201, '1'));
        $this->assertFalse(CensusPrivacy::accepts($challenge, $bundle, 23, 999, '1'));
        foreach ([null, '', '0', ['1'], true] as $decision) {
            $this->assertFalse(CensusPrivacy::accepts($challenge, $bundle, 23, 1001, $decision));
        }
    }

    public function testEvidencePreservesExactTextAndDetectsTampering(): void
    {
        $bundle = ['cliente_id' => 12, 'hash' => str_repeat('a', 64), 'autorizacion_html' => '<p>Texto aceptado</p>', 'politica_html' => '<p>Politica v1</p>'];
        $evidence = CensusPrivacy::evidence($bundle, ['nombre' => 'Prueba', 'documento' => '900', 'registro_id' => 1], 23, '2026-12-14 10:00:00');
        $this->assertSame($bundle, CensusPrivacy::verifiedEvidence($evidence)['contenido']);
        $evidence['privacidad_evidencia_json'] = str_replace('Texto aceptado', 'Texto alterado', $evidence['privacidad_evidencia_json']);
        $this->assertNull(CensusPrivacy::verifiedEvidence($evidence));
        $this->assertNull(CensusPrivacy::verifiedEvidence([]));
    }

    public function testLateIdentityReviewDoesNotRestartComplaintDeadline(): void
    {
        $request = ['tipo' => 'reclamo', 'estado' => 'pendiente_identidad', 'completa_at' => '2026-12-14 18:00:00',
            'vence_at' => '2027-01-06', 'recibida_at' => '2026-12-14 18:00:00'];
        $result = PrivacyRequestWorkflow::verificationState($request, '2026-12-22 09:00:00');
        $this->assertSame('2027-01-06', $result['vence_at']);
        $this->assertSame('2026-12-14 18:00:00', $result['completa_at']);
        $this->assertSame('2026-12-22 09:00:00', $result['identidad_verificada_at']);
        $request['completa_at'] = null; // Legacy request with no deadline.
        $request['vence_at'] = null;
        $this->assertSame('2027-01-06', PrivacyRequestWorkflow::verificationState($request, '2026-12-22 09:00:00')['vence_at']);
    }

    public function testCorrectionRequiresActualReceiptAndNeverExtendsExistingPreventiveDeadline(): void
    {
        $request = ['tipo' => 'reclamo', 'estado' => 'subsanacion', 'completa_at' => null,
            'subsanacion_solicitada_at' => '2026-12-15 09:00:00', 'vence_at' => '2027-01-06'];
        $result = PrivacyRequestWorkflow::verificationState($request, '2026-12-22 09:00:00', '2026-12-16T10:00');
        $this->assertSame((new DateTimeImmutable('2026-12-16 10:00:00', new DateTimeZone('America/Bogota')))->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('Y-m-d H:i:s'), $result['subsanada_at']);
        $this->assertSame('2027-01-06', $result['vence_at']);
        foreach ([null, '2026-12-14T10:00', '2027-01-01T10:00', '2026-02-31T10:00'] as $date) {
            try { PrivacyRequestWorkflow::verificationState($request, '2026-12-22 09:00:00', $date); $this->fail('Must reject invalid receipt'); }
            catch (InvalidArgumentException) { $this->addToAssertionCount(1); }
        }
    }

    public function testCensusAuthorizationIsNarrowAndEscapesClientData(): void
    {
        $html = (new PrivacyDocumentService())->censusAuthorization(['id' => 1, 'nombre_tercero' => '<script>x</script>',
            'email' => 'privacidad@example.test', 'telefono' => '123'], [], 'mascotas');
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('registrar mis mascotas', $html);
        $this->assertStringContainsString('no autoriza publicidad', $html);
        $this->assertStringContainsString('privacidad@example.test', $html);
    }
}
