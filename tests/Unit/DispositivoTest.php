<?php

namespace Tests\Unit;

use App\Support\Dispositivo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DispositivoTest extends TestCase
{
    public static function agentes(): array
    {
        return [
            'Android (Chrome)' => ['Mozilla/5.0 (Linux; Android 14; SM-A546E) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Mobile Safari/537.36', true],
            'iPhone (Safari)' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1', true],
            'iPad antigo' => ['Mozilla/5.0 (iPad; CPU OS 12_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148', true],
            'Samsung Internet' => ['Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/25.0 Chrome/121.0 Mobile Safari/537.36', true],
            'Windows (Chrome)' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36', false],
            'Mac (Safari)' => ['Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Safari/605.1.15', false],
            'Linux (Firefox)' => ['Mozilla/5.0 (X11; Linux x86_64; rv:131.0) Gecko/20100101 Firefox/131.0', false],
            'sem User-Agent' => [null, false],
        ];
    }

    #[DataProvider('agentes')]
    public function test_reconhece_celular_pelo_user_agent(?string $agente, bool $esperado): void
    {
        $this->assertSame($esperado, Dispositivo::ehMovel($agente));
    }
}
