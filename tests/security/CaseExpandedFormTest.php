<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Models\OcorrenciaModel;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\AuthTestHelper;
use Tests\Support\PostgresTestCase;

final class CaseExpandedFormTest extends PostgresTestCase
{
    use AuthTestHelper;
    use FeatureTestTrait;

    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testDraftLocationPeriodAndAuditedEditing(): void
    {
        $user = $this->actingAsTestUser('administrador');
        $sp = (int) $this->db->table('ufs')->where('sigla', 'SP')->get()->getRow('id');
        $city = (int) $this->db->table('municipios')->where('uf_id', $sp)->where('nome', 'São Paulo')->get()->getRow('id');
        $period = (int) $this->db->table('periodos_dia')->where('nome', 'Noite')->get()->getRow('id');
        self::assertGreaterThan(0, $city);
        $page = $this->get('painel/ocorrencias/nova');
        $page->assertStatus(200);
        self::assertStringContainsString('periodo_dia_id', $page->getBody());
        self::assertStringNotContainsString('name="tipo_violencia"', $page->getBody());
        $this->post('painel/ocorrencias/nova', ['titulo' => 'Caso para teste', 'catalogos_caso' => '1', 'uf_id' => (string) $sp, 'municipio_id' => (string) $city, 'periodo_dia_id' => (string) $period, csrf_token() => csrf_hash()])->assertRedirect();
        $case = $this->db->table('ocorrencias')->where('titulo', 'Caso para teste')->get()->getRowArray();
        self::assertSame('SP', $case['estado']);
        self::assertSame('São Paulo', $case['cidade']);
        self::assertNull($case['tipo_violencia']);
        self::assertSame($period, (int) $case['periodo_dia_id']);
        $id = (int) $case['id'];
        $this->post("painel/ocorrencias/{$id}/editar", ['titulo' => 'Caso atualizado', 'catalogos_caso' => '1', 'uf_id' => (string) $sp, 'municipio_id' => (string) $city, 'periodo_dia_id' => (string) $period, 'descricao' => 'Texto que não deve constar da auditoria', csrf_token() => csrf_hash()])->assertRedirect();
        $audit = $this->db->table('ocorrencia_revisoes')->where('ocorrencia_id', $id)->where('acao', 'caso_alterado')->get()->getRowArray();
        self::assertSame((int) $user->id, (int) $audit['user_id']);
        self::assertStringContainsString('título', $audit['comentario']);
        self::assertStringContainsString('relato', $audit['comentario']);
        self::assertStringNotContainsString('Texto que não deve constar', $audit['comentario']);
        $this->get("painel/ocorrencias/{$id}")->assertStatus(200);
    }

    public function testIncompleteDraftAndMismatchedLocation(): void
    {
        $this->actingAsTestUser();
        $this->post('painel/ocorrencias/nova', ['titulo' => 'Caso sem localização', 'catalogos_caso' => '1', csrf_token() => csrf_hash()])->assertRedirect();
        $case = $this->db->table('ocorrencias')->where('titulo', 'Caso sem localização')->get()->getRowArray();
        self::assertNull($case['estado']); self::assertNull($case['cidade']);
        $sp = (int) $this->db->table('ufs')->where('sigla', 'SP')->get()->getRow('id');
        $mg = (int) $this->db->table('ufs')->where('sigla', 'MG')->get()->getRow('id');
        $city = (int) $this->db->table('municipios')->where('uf_id', $mg)->where('nome', 'Belo Horizonte')->get()->getRow('id');
        $this->post('painel/ocorrencias/nova', ['titulo' => 'Caso inconsistente', 'catalogos_caso' => '1', 'uf_id' => (string) $sp, 'municipio_id' => (string) $city, csrf_token() => csrf_hash()])->assertRedirect();
        self::assertSame(0, $this->db->table('ocorrencias')->where('titulo', 'Caso inconsistente')->countAllResults());
        self::assertNotEmpty(session('errors'));
    }

    public function testExistingTextAndLegacyTypeSurviveEditing(): void
    {
        $user = $this->actingAsTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso antigo', 'user_id' => $user->id, 'cidade' => 'Cidade histórica', 'estado' => 'SP', 'tipo_violencia' => 'Classificação antiga']);
        $id = (int) $this->db->insertID();
        $page = $this->get("painel/ocorrencias/{$id}/editar");
        $page->assertStatus(200);
        self::assertStringContainsString('Cidade histórica', html_entity_decode($page->getBody(), ENT_QUOTES, 'UTF-8'));
        $this->post("painel/ocorrencias/{$id}/editar", ['titulo' => 'Caso antigo', 'catalogos_caso' => '1', 'uf_id' => 'legado', 'municipio_id' => 'legado', csrf_token() => csrf_hash()])->assertRedirect();
        $row = $this->db->table('ocorrencias')->where('id', $id)->get()->getRowArray();
        self::assertSame('Cidade histórica', $row['cidade']);
        self::assertSame('SP', $row['estado']);
        self::assertSame('Classificação antiga', $row['tipo_violencia']);
    }

    public function testReportsCountDistinctCasesByDetailedViolationAndKeepLegacyFallback(): void
    {
        $this->actingAsTestUser('administrador');
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso publicado', 'status' => 'publicado', 'tipo_violencia' => 'Resumo antigo']);
        $id = (int) $this->db->insertID();
        $type = (int) $this->db->table('tipos_violencia')->where('codigo', 'legado_1')->get()->getRow('id');
        $name = $this->db->table('tipos_violencia')->where('id', $type)->get()->getRow('nome');
        $this->db->table('violacoes')->insert(['ocorrencia_id' => $id, 'tipo_violencia_id' => $type]);
        $this->db->table('violacoes')->insert(['ocorrencia_id' => $id, 'tipo_violencia_id' => $type]);
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso legado', 'status' => 'publicado', 'tipo_violencia' => 'Legado exclusivo']);
        $rows = (new OcorrenciaModel())->countByTipo();
        $counts = array_column($rows, 'total', 'tipo_violencia');
        self::assertSame(1, (int) $counts[$name]);
        self::assertSame(1, (int) $counts['Legado exclusivo']);
        self::assertArrayNotHasKey('Resumo antigo', $counts);
    }

    public function testAdministratorManagesTerritorialCatalogsWithPagination(): void
    {
        $this->actingAsTestUser('administrador');
        $response = $this->get('painel/admin/catalogos/municipios');
        $response->assertStatus(200);
        self::assertStringContainsString('pagina=2', $response->getBody());
        $uf = (int) $this->db->table('ufs')->where('sigla', 'SP')->get()->getRow('id');
        $this->post('painel/admin/catalogos/municipios', ['acao' => 'criar', 'nome' => 'Município fictício de teste', 'uf_id' => (string) $uf, 'motivo' => 'Teste', csrf_token() => csrf_hash()])->assertRedirect();
        $item = $this->db->table('municipios')->where('nome', 'Município fictício de teste')->get()->getRowArray();
        self::assertNotNull($item);
        self::assertSame($uf, (int) $item['uf_id']);
        $this->post('painel/admin/catalogos/municipios', ['acao' => 'excluir', 'id' => (string) $item['id'], 'motivo' => 'Teste', csrf_token() => csrf_hash()])->assertRedirect();
        self::assertSame(0, $this->db->table('municipios')->where('id', $item['id'])->countAllResults());
    }
}
