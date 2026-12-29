<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Services\Authorization\OccurrencePolicy;
use Config\Permissions;
use PHPUnit\Framework\TestCase;

final class OccurrenceObjectAccessTest extends TestCase
{
    public function testPermissionDoesNotGrantAccessToAnotherUsersDraft(): void
    {
        $policy = new OccurrencePolicy();
        $occurrence = ['id' => 18, 'user_id' => 22, 'status' => 'rascunho'];

        $view = $policy->decide(7, [Permissions::OCORRENCIAS_CONSULTAR_TODAS], $occurrence, OccurrencePolicy::VIEW);
        $edit = $policy->decide(7, [Permissions::OCORRENCIAS_EDITAR], $occurrence, OccurrencePolicy::EDIT);

        self::assertTrue($view['allowed']);
        self::assertFalse($edit['allowed']);
        self::assertSame('OBJECT_SCOPE_DENIED', $edit['code']);
    }

    public function testAssignmentDoesNotGrantCurationPermission(): void
    {
        $policy = new OccurrencePolicy();
        $occurrence = ['id' => 18, 'user_id' => 22, 'status' => 'rascunho'];

        $edit = $policy->decide(7, [Permissions::OCORRENCIAS_EDITAR], $occurrence, OccurrencePolicy::EDIT, [7]);
        $review = $policy->decide(7, [Permissions::OCORRENCIAS_EDITAR], $occurrence, OccurrencePolicy::REVIEW, [7]);

        self::assertTrue($edit['allowed']);
        self::assertFalse($review['allowed']);
        self::assertSame('FORBIDDEN', $review['code']);
    }
}
