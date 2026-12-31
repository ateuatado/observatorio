<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Services\Ocorrencias\PublicTextWarnings;
use PHPUnit\Framework\TestCase;

final class PublicTextWarningsTest extends TestCase
{
    public function testPossibleIdentifiersAreReportedWithoutRepeatingTheirValues(): void
    {
        $text = 'Contato teste@example.org, CPF 123.456.789-00, telefone (11) 99999-1234, Rua das Flores, 123.';
        $warnings = (new PublicTextWarnings())->inspect($text);
        self::assertCount(4, $warnings);
        self::assertStringNotContainsString('123.456.789-00', implode(' ', $warnings));
        self::assertStringNotContainsString('teste@example.org', implode(' ', $warnings));
    }

    public function testEmptyOrPlainTextHasNoAutomaticWarnings(): void
    {
        $service = new PublicTextWarnings();
        self::assertSame([], $service->inspect(''));
        self::assertSame([], $service->inspect('Um caso ocorrido na cidade foi documentado.'));
    }
}
