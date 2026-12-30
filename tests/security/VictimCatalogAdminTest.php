<?php

declare(strict_types=1);

namespace Tests\Security;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\AuthTestHelper;
use Tests\Support\PostgresTestCase;

final class VictimCatalogAdminTest extends PostgresTestCase
{
    use AuthTestHelper;
    use FeatureTestTrait;

    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testAdminCreatesChangesDisablesAndDeletesUnusedCustomOption(): void
    {
        $this->actingAsTestUser('administrador');
        $path = 'painel/admin/catalogos/generos';
        $this->get($path)->assertStatus(200);
        $this->post($path, $this->data(['acao' => 'criar', 'nome' => 'Opção de teste']))->assertRedirect();
        $item = $this->db->table('generos')->where('nome', 'Opção de teste')->get()->getRowArray();
        $id = (string) $item['id'];
        $this->post($path, $this->data(['acao' => 'editar', 'id' => $id, 'nome' => 'Opção alterada']))->assertRedirect();
        $this->post($path, $this->data(['acao' => 'inativar', 'id' => $id]))->assertRedirect();
        $this->post($path, $this->data(['acao' => 'ativar', 'id' => $id]))->assertRedirect();
        $this->post($path, $this->data(['acao' => 'excluir', 'id' => $id]))->assertRedirect();
        self::assertSame(0, $this->db->table('generos')->where('id', $id)->countAllResults());
        self::assertSame(5, $this->db->table('catalogo_alteracoes')->where('tabela', 'generos')->where('item_id', $id)->countAllResults());
    }

    public function testLegacyOptionIsPreservedAndOrdinaryUserCannotAdminister(): void
    {
        $this->actingAsTestUser('administrador');
        $legacy = (int) $this->db->table('generos')->where('codigo', 'legado_1')->get()->getRow('id');
        $this->post('painel/admin/catalogos/generos', $this->data(['acao' => 'excluir', 'id' => (string) $legacy]))->assertRedirect();
        self::assertSame(1, $this->db->table('generos')->where('id', $legacy)->countAllResults());
        auth()->logout();
        $this->actingAsTestUser();
        $this->get('painel/admin/catalogos/generos')->assertRedirect();
    }

    public function testUsedOptionCanBeInactivatedButNotDeleted(): void
    {
        $admin = $this->actingAsTestUser('administrador');
        $path = 'painel/admin/catalogos/generos';
        $this->post($path, $this->data(['acao' => 'criar', 'nome' => 'Usada no caso']))->assertRedirect();
        $item = $this->db->table('generos')->where('nome', 'Usada no caso')->get()->getRowArray();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso', 'user_id' => $admin->id]);
        $case = (int) $this->db->insertID();
        $this->db->table('vitimas')->insert(['ocorrencia_id' => $case, 'genero_id' => $item['id']]);
        $victim = (int) $this->db->insertID();
        $this->post($path, $this->data(['acao' => 'editar', 'id' => (string) $item['id'], 'nome' => 'Nome diferente']))->assertRedirect();
        self::assertSame('Usada no caso', $this->db->table('generos')->where('id', $item['id'])->get()->getRow('nome'));
        $this->post($path, $this->data(['acao' => 'excluir', 'id' => (string) $item['id']]))->assertRedirect();
        self::assertSame(1, $this->db->table('generos')->where('id', $item['id'])->countAllResults());
        $this->post($path, $this->data(['acao' => 'inativar', 'id' => (string) $item['id']]))->assertRedirect();
        $edit = $this->get("painel/ocorrencias/{$case}/participantes/vitimas/{$victim}/editar");
        $edit->assertStatus(200);
        self::assertStringContainsString('Usada no caso (inativa)', $edit->getBody());
    }

    private function data(array $values): array
    {
        return $values + ['motivo' => 'Teste de administração', csrf_token() => csrf_hash()];
    }
}
