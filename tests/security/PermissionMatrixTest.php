<?php

declare(strict_types=1);

namespace Tests\Security;

use Config\AuthGroups;
use Config\Permissions;
use PHPUnit\Framework\TestCase;

final class PermissionMatrixTest extends TestCase
{
    public function testCanonicalProfilesReceiveOnlyTheirExpectedPermissions(): void
    {
        $groups = new AuthGroups();

        self::assertSame(['usuario', 'curador', 'administrador', 'superadministrador'], array_keys($groups->groups));
        self::assertContains(Permissions::OCORRENCIAS_CRIAR, $groups->matrix['usuario']);
        self::assertNotContains(Permissions::OCORRENCIAS_REVISAR, $groups->matrix['usuario']);
        self::assertContains(Permissions::OCORRENCIAS_REVISAR, $groups->matrix['curador']);
        self::assertContains(Permissions::USUARIOS_GERENCIAR, $groups->matrix['administrador']);
        self::assertSame([Permissions::ADMIN_CONFIGURAR], $groups->matrix['superadministrador']);
    }

    public function testEveryGrantedPermissionIsPartOfTheCatalog(): void
    {
        $groups = new AuthGroups();
        $catalog = array_keys(Permissions::CATALOG);

        foreach ($groups->matrix as $profile => $permissions) {
            foreach ($permissions as $permission) {
                self::assertContains($permission, $catalog, "A permissão {$permission} do perfil {$profile} não está catalogada.");
            }
        }
    }
}
