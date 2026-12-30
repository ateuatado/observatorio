<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Identificacao\IdentityEvidence;
use PHPUnit\Framework\TestCase;

final class IdentityEvidenceTest extends TestCase
{
    public function testAllThreeElementsAreNecessaryAndMatchingIsOnlyASuggestion(): void
    {
        $policy = new IdentityEvidence();
        $first = ['nome' => 'Ana Maria', 'nome_mae' => 'Joana Silva', 'documento_tipo' => 'CPF', 'documento' => '111.222.333-44'];
        $second = ['nome' => ' ana  maria ', 'nome_mae' => 'JOANA SILVA', 'documento_tipo' => 'cpf', 'documento' => '11122233344'];
        self::assertTrue($policy->complete($first));
        self::assertTrue($policy->suggestsSamePerson($first, $second));
        unset($second['nome_mae']);
        self::assertFalse($policy->complete($second));
        self::assertFalse($policy->suggestsSamePerson($first, $second));
        $second = $first;
        $second['nome_mae'] = 'Pessoa diferente';
        self::assertFalse($policy->suggestsSamePerson($first, $second));
    }

    public function testRgRequiresMatchingStateAndDocumentsHaveDifferentTypes(): void
    {
        $policy = new IdentityEvidence();
        $rg = ['nome' => 'Carlos', 'nome_mae' => 'Maria', 'documento_tipo' => 'RG', 'documento' => '1234'];
        self::assertFalse($policy->complete($rg));
        $rg['documento_uf'] = 'SP';
        self::assertTrue($policy->complete($rg));
        $other = $rg;
        $other['documento_uf'] = 'MG';
        self::assertFalse($policy->suggestsSamePerson($rg, $other));
        $other['documento_tipo'] = 'CNH';
        self::assertFalse($policy->suggestsSamePerson($rg, $other));
    }
}
