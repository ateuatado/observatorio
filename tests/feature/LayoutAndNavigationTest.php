<?php

declare(strict_types=1);

namespace Tests\Feature;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\AuthTestHelper;
use Tests\Support\PostgresTestCase;

final class LayoutAndNavigationTest extends PostgresTestCase
{
    use AuthTestHelper;
    use FeatureTestTrait;

    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testCommonUserMenuHidesCurationAndUserManagement(): void
    {
        $this->actingAsTestUser('usuario');
        $response = $this->get('painel');
        $response->assertStatus(200);
        self::assertStringContainsString('painel/ocorrencias/nova', $response->getBody());
        self::assertStringNotContainsString('painel/curadoria', $response->getBody());
        self::assertStringNotContainsString('painel/admin/usuarios', $response->getBody());
    }

    public function testAdministratorMenuShowsManagement(): void
    {
        $this->actingAsTestUser('administrador');
        $response = $this->get('painel');
        $response->assertStatus(200);
        self::assertStringContainsString('painel/curadoria', $response->getBody());
        self::assertStringContainsString('painel/admin/usuarios', $response->getBody());
    }

    public function testCuratorAndSuperadministratorMenusRespectTheirRoles(): void
    {
        $this->actingAsTestUser('curador');
        $curator = $this->get('painel');
        $curator->assertStatus(200);
        self::assertStringContainsString('painel/curadoria', $curator->getBody());
        self::assertStringNotContainsString('painel/admin/usuarios', $curator->getBody());
        auth()->logout();

        $this->actingAsTestUser('superadministrador');
        $superadmin = $this->get('painel');
        $superadmin->assertStatus(200);
        self::assertStringNotContainsString('painel/curadoria', $superadmin->getBody());
        self::assertStringNotContainsString('painel/admin/usuarios', $superadmin->getBody());
        self::assertStringNotContainsString('painel/ocorrencias/nova', $superadmin->getBody());
    }
}
