<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Lê os padrões do código em outro processo, sem carregar o .env local.
 */
final class SecureTransportConfigTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function environments(): array
    {
        return [
            'produção'        => ['production', true],
            'desenvolvimento' => ['development', false],
            'testes'          => ['testing', false],
        ];
    }

    #[DataProvider('environments')]
    public function testHttpsAndSecureCookiesOnlyInProduction(string $environment, bool $expected): void
    {
        $code = 'define("ENVIRONMENT", $argv[1]); require $argv[2] . "/vendor/autoload.php";'
            . 'require $argv[2] . "/app/Config/App.php"; require $argv[2] . "/app/Config/Cookie.php";'
            . '$app = (new ReflectionClass("Config\\\\App"))->getDefaultProperties();'
            . '$cookie = (new ReflectionClass("Config\\\\Cookie"))->getDefaultProperties();'
            . 'echo json_encode([$app["forceGlobalSecureRequests"], $cookie["secure"], $cookie["httponly"], $cookie["samesite"]]);';
        $process = proc_open([PHP_BINARY, '-r', $code, '--', $environment, dirname(__DIR__, 2)], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        self::assertIsResource($process);
        $output = (string) stream_get_contents($pipes[1]);
        $errors = (string) stream_get_contents($pipes[2]);
        proc_close($process);

        self::assertSame([$expected, $expected, true, 'Lax'], json_decode($output, true), $output . $errors);
    }
}
