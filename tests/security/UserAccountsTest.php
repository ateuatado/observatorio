<?php

declare(strict_types=1);

namespace Tests\Security;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\AuthTestHelper;
use Tests\Support\PostgresTestCase;

final class UserAccountsTest extends PostgresTestCase
{
    use AuthTestHelper;
    use FeatureTestTrait;

    private const PROFILES = ['usuario', 'curador', 'administrador', 'superadministrador'];

    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testPublicRegistrationIsClosed(): void
    {
        $form = $this->get('register');
        $form->assertRedirect();
        $this->post('register', $this->withToken([
            'username' => 'visitante', 'email' => 'visitante@example.test',
            'password' => 'Observa#Teste2026', 'password_confirm' => 'Observa#Teste2026',
        ]))->assertRedirect();
        self::assertSame(0, $this->db->table('users')->where('username', 'visitante')->countAllResults());
    }

    public function testAdministratorCreatesAccountsInEveryProfile(): void
    {
        $this->actingAsTestUser('administrador');
        $form = $this->get('painel/admin/usuarios/novo');
        $form->assertStatus(200);
        foreach (self::PROFILES as $index => $profile) {
            self::assertStringContainsString('value="' . $profile . '"', $form->getBody());
            $username = 'conta.nova' . $index;
            $this->post('painel/admin/usuarios/novo', $this->withToken([
                'username' => $username, 'email' => $username . '@example.test',
                'password' => 'Observa#Teste2026', 'group' => $profile,
            ]))->assertRedirectTo('/painel/usuarios');
            $id = (int) $this->db->table('users')->where('username', $username)->get()->getRow('id');
            self::assertSame([$profile], $this->groupsOf($id));
        }
        self::assertStringNotContainsString('value="voluntario"', $form->getBody());
    }

    public function testInvalidProfileCreatesNoAccountAndPasswordIsNotKept(): void
    {
        $this->actingAsTestUser('administrador');
        $this->post('painel/admin/usuarios/novo', $this->withToken([
            'username' => 'conta.invalida', 'email' => 'invalida@example.test',
            'password' => 'Observa#Teste2026', 'group' => 'voluntario',
        ]))->assertRedirect();
        self::assertSame(0, $this->db->table('users')->where('username', 'conta.invalida')->countAllResults());
        self::assertArrayHasKey('group', session('errors'));
        self::assertStringNotContainsString('Observa#Teste2026', json_encode(session('_ci_old_input'), JSON_THROW_ON_ERROR));
    }

    public function testPasswordIsComparedWithTheNewAccount(): void
    {
        $this->actingAsTestUser('administrador');
        $this->post('painel/admin/usuarios/novo', $this->withToken([
            'username' => 'girassol', 'email' => 'flor@example.test',
            'password' => 'Girassol#2026', 'group' => 'usuario',
        ]))->assertRedirect();
        self::assertArrayHasKey('password', session('errors'));
        self::assertSame(0, $this->db->table('users')->where('username', 'girassol')->countAllResults());
    }

    public function testChangingProfileKeepsAccessWhenValueIsInvalid(): void
    {
        $target = $this->createTestUser('curador');
        $this->actingAsTestUser('administrador');
        $path = 'painel/admin/usuarios/' . $target->id . '/editar';

        foreach (['voluntario', '', ['curador']] as $invalid) {
            $this->post($path, $this->withToken(['group' => $invalid]))->assertRedirect();
            self::assertSame(['curador'], $this->groupsOf((int) $target->id));
        }

        $form = $this->get($path);
        $form->assertStatus(200);
        self::assertMatchesRegularExpression('/value="curador"\s+checked/', $form->getBody());

        $this->post($path, $this->withToken(['group' => 'usuario']))->assertRedirectTo('/painel/usuarios');
        self::assertSame(['usuario'], $this->groupsOf((int) $target->id));
    }

    public function testEditingMultipleGroupsPreservesAndChangesOnlySelectedGroups(): void
    {
        $target = $this->createTestUser('administrador');
        $target->addGroup('superadministrador');
        $this->actingAsTestUser('administrador');
        $path = 'painel/admin/usuarios/' . $target->id . '/editar';
        $form = $this->get($path);
        $form->assertStatus(200);
        self::assertMatchesRegularExpression('/value="administrador"\s+checked/', $form->getBody());
        self::assertMatchesRegularExpression('/value="superadministrador"\s+checked/', $form->getBody());
        $current = ['administrador', 'superadministrador'];
        $this->post($path, $this->withToken(['versao_grupos' => '2', 'groups' => $current, 'grupos_atuais' => $current]))->assertRedirectTo('/painel/usuarios');
        $actual = $this->groupsOf((int) $target->id); sort($actual);
        self::assertSame($current, $actual);
        $this->post($path, $this->withToken(['group' => 'usuario']))->assertRedirect();
        $actual = $this->groupsOf((int) $target->id); sort($actual);
        self::assertSame($current, $actual);
        $this->post($path, $this->withToken(['versao_grupos' => '2', 'groups' => ['administrador'], 'grupos_atuais' => $current]))->assertRedirectTo('/painel/usuarios');
        self::assertSame(['administrador'], $this->groupsOf((int) $target->id));
    }

    public function testInvalidAndOutdatedGroupSelectionsDoNotChangeAccess(): void
    {
        $target = $this->createTestUser('curador');
        $this->actingAsTestUser('administrador');
        $path = 'painel/admin/usuarios/' . $target->id . '/editar';
        foreach ([[], ['perfil-invalido'], ['curador', ['usuario']]] as $groups) {
            $this->post($path, $this->withToken(['versao_grupos' => '2', 'groups' => $groups, 'grupos_atuais' => ['curador']]))->assertRedirect();
            self::assertSame(['curador'], $this->groupsOf((int) $target->id));
        }
        $this->post($path, $this->withToken(['versao_grupos' => '2', 'groups' => ['usuario'], 'grupos_atuais' => ['administrador']]))->assertRedirect();
        self::assertSame(['curador'], $this->groupsOf((int) $target->id));
    }

    public function testLegacyGroupIsPreservedWhenEditingKnownGroups(): void
    {
        $target = $this->createTestUser('curador');
        $this->db->table('auth_groups_users')->insert(['user_id' => $target->id, 'group' => 'perfil_legado', 'created_at' => date('Y-m-d H:i:s')]);
        $this->actingAsTestUser('administrador');
        $path = 'painel/admin/usuarios/' . $target->id . '/editar';
        $page = $this->get($path);
        $page->assertStatus(200);
        self::assertStringContainsString('perfis antigos', $page->getBody());
        $this->post($path, $this->withToken(['versao_grupos' => '2', 'groups' => ['usuario'], 'grupos_atuais' => ['curador', 'perfil_legado']]))->assertRedirectTo('/painel/usuarios');
        $actual = $this->groupsOf((int) $target->id); sort($actual);
        self::assertSame(['perfil_legado', 'usuario'], $actual);
    }

    /**
     * @return list<string>
     */
    private function groupsOf(int $userId): array
    {
        return array_column($this->db->table('auth_groups_users')->select('group')->where('user_id', $userId)->get()->getResultArray(), 'group');
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function withToken(array $data): array
    {
        return $data + [csrf_token() => csrf_hash()];
    }
}
