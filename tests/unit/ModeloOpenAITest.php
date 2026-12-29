<?php

use App\Libraries\OpenAiPrivacyService;
use CodeIgniter\Test\CIUnitTestCase;

/** gpt-4o y gpt-4o-mini se apagan el 14/01/2027: nada puede volver a pedirlos. */
final class ModeloOpenAITest extends CIUnitTestCase
{
    public function testUnModeloRetiradoOVacioUsaElVigente(): void
    {
        foreach ([null, false, '', ' ', 'gpt-4o', 'gpt-4o-mini', 'gpt-3.5-turbo'] as $valor) {
            $this->assertSame('gpt-6-luna', OpenAiPrivacyService::resolverModelo($valor));
        }
        $this->assertSame('gpt-6.1-terra', OpenAiPrivacyService::resolverModelo('gpt-6.1-terra'));
    }

    public function testLaLlamadaUsaElModeloVigenteYLosParametrosNuevos(): void
    {
        $codigo = file_get_contents(APPPATH . 'Libraries/OpenAiPrivacyService.php');
        $this->assertStringContainsString("self::resolverModelo(env('openai.model'))", $codigo);
        $this->assertStringNotContainsString("'max_tokens'", $codigo);
        $this->assertDoesNotMatchRegularExpression("/'gpt-[34]/", $codigo);
    }
}
