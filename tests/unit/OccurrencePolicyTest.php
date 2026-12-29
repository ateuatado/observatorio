<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Authorization\OccurrencePolicy;
use Config\Permissions;
use PHPUnit\Framework\TestCase;

final class OccurrencePolicyTest extends TestCase
{
    private OccurrencePolicy $policy;

    protected function setUp(): void
    {
        $this->policy = new OccurrencePolicy();
    }

    public function testUsuarioSoPodeEditarProprioRascunho(): void
    {
        $decision = $this->policy->decide(
            10,
            [Permissions::OCORRENCIAS_EDITAR],
            ['user_id' => 20, 'status' => 'rascunho'],
            OccurrencePolicy::EDIT,
        );

        self::assertFalse($decision['allowed']);
        self::assertSame('OBJECT_SCOPE_DENIED', $decision['code']);
    }

    public function testCuradorNaoDecideSobreRegistroProprio(): void
    {
        $decision = $this->policy->decide(
            10,
            [Permissions::OCORRENCIAS_REVISAR],
            ['user_id' => 10, 'status' => 'em_revisao'],
            OccurrencePolicy::REVIEW,
        );

        self::assertFalse($decision['allowed']);
        self::assertSame('SELF_REVIEW_FORBIDDEN', $decision['code']);
    }

    public function testAdministradorPrecisaJustificativaParaAutocuradoria(): void
    {
        $permissions = [Permissions::OCORRENCIAS_REVISAR, Permissions::USUARIOS_GERENCIAR];

        $denied = $this->policy->decide(10, $permissions, ['user_id' => 10], OccurrencePolicy::REVIEW);
        $allowed = $this->policy->decide(10, $permissions, ['user_id' => 10], OccurrencePolicy::REVIEW, [], 'Equipe indisponível.');

        self::assertSame('ADMIN_SELF_REVIEW_JUSTIFICATION_REQUIRED', $denied['code']);
        self::assertTrue($allowed['allowed']);
        self::assertTrue($allowed['audit']);
    }
}
