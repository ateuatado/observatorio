<?php

declare(strict_types=1);

namespace Tests\Security;

use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\AuthTestHelper;
use Tests\Support\PostgresTestCase;

final class CsrfProtectionTest extends PostgresTestCase
{
    use AuthTestHelper;
    use FeatureTestTrait;

    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testCriticalMutationsWithoutTokenAreRejected(): void
    {
        $author = $this->createTestUser();
        $case = $this->createCase((int) $author->id, 'em_revisao');
        $target = $this->createTestUser();
        $this->actingAsTestUser('administrador');

        $requests = [
            'login' => ['email' => 'a@example.test', 'password' => 'x'],
            'painel/ocorrencias/nova' => ['titulo' => 'Caso sem token', 'tipo_violencia' => 'Tortura'],
            "painel/ocorrencias/{$case}/editar" => ['titulo' => 'Título sem token'],
            "painel/ocorrencias/{$case}/status" => ['status' => 'aprovado'],
            "painel/curadoria/{$case}/acao" => ['acao' => 'aprovar'],
            'painel/admin/usuarios/novo' => ['username' => 'semtoken'],
            "painel/admin/usuarios/{$target->id}/editar" => ['group' => 'curador'],
            "painel/admin/usuarios/{$target->id}/toggle" => [],
            'painel/editorial/acervo/novo' => ['titulo' => 'Acervo sem token'],
            'painel/editorial/producoes/nova' => ['titulo' => 'Produção sem token'],
        ];
        foreach ($requests as $path => $data) {
            $this->assertRejected($path, $data);
        }

        $row = $this->db->table('ocorrencias')->where('id', $case)->get()->getRowArray();
        self::assertSame('em_revisao', $row['status']);
        self::assertSame('Caso para teste de CSRF', $row['titulo']);
        self::assertSame(0, $this->db->table('ocorrencias')->where('titulo', 'Caso sem token')->countAllResults());
        self::assertSame(0, $this->db->table('historico')->where('titulo', 'Acervo sem token')->countAllResults());
        self::assertSame(0, $this->db->table('produtos')->where('titulo', 'Produção sem token')->countAllResults());
        self::assertSame(1, $this->db->table('auth_groups_users')->where('user_id', $target->id)->where('group', 'usuario')->countAllResults());
    }

    public function testInvalidTokenIsRejected(): void
    {
        $this->actingAsTestUser();
        $this->assertRejected('painel/ocorrencias/nova', ['titulo' => 'Caso token falso', 'tipo_violencia' => 'Tortura', csrf_token() => str_repeat('0', 32)]);
        self::assertSame(0, $this->db->table('ocorrencias')->where('titulo', 'Caso token falso')->countAllResults());
    }

    public function testSameTokenWorksForFormsOpenInTwoTabs(): void
    {
        $this->actingAsTestUser();
        $token = [csrf_token() => csrf_hash()];
        foreach (['Primeira aba aberta', 'Segunda aba aberta'] as $title) {
            $this->post('painel/ocorrencias/nova', ['titulo' => $title, 'tipo_violencia' => 'Tortura'] + $token)->assertRedirect();
            self::assertSame(1, $this->db->table('ocorrencias')->where('titulo', $title)->countAllResults());
        }
    }

    /**
     * @param array<string, string> $data
     */
    private function assertRejected(string $path, array $data): void
    {
        try {
            $this->post($path, $data);
            self::fail('A requisição sem token válido foi aceita: ' . $path);
        } catch (SecurityException $exception) {
            self::assertSame(403, $exception->getCode(), $path);
        }
    }

    private function createCase(int $authorId, string $status): int
    {
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso para teste de CSRF', 'status' => $status, 'user_id' => $authorId]);

        return (int) $this->db->insertID();
    }
}
