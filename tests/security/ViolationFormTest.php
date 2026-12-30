<?php

declare(strict_types=1);

namespace Tests\Security;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\AuthTestHelper;
use Tests\Support\PostgresTestCase;

final class ViolationFormTest extends PostgresTestCase
{
    use AuthTestHelper;
    use FeatureTestTrait;

    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testCreateEditAndLinkToVictimAndAgentWithHistory(): void
    {
        $user = $this->actingAsTestUser('administrador');
        foreach (['tipos_violencia' => 28, 'condutas' => 17, 'meios_instrumentos' => 17, 'lesoes_corpo' => 7, 'classes_juridicas' => 26, 'tipos_juridicos' => 111] as $table => $count) self::assertSame($count, $this->db->table($table)->like('codigo', 'legado_', 'after')->countAllResults());
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso de teste', 'user_id' => $user->id]);
        $case = (int) $this->db->insertID();
        $ids = [];
        foreach (['tipos_violencia', 'condutas', 'meios_instrumentos', 'lesoes_corpo', 'classes_juridicas'] as $table) $ids[$table] = (int) $this->db->table($table)->where('codigo', 'legado_1')->get()->getRow('id');
        $juridical = (int) $this->db->table('tipos_juridicos')->where('codigo', 'legado_1')->get()->getRow('id');
        $path = "painel/ocorrencias/{$case}/violacoes/nova";
        $this->get($path)->assertStatus(200);
        $payload = ['tipo_violencia_id' => (string) $ids['tipos_violencia'], 'conduta_id' => (string) $ids['condutas'], 'classe_juridica_id' => (string) $ids['classes_juridicas'], 'tipo_juridico_id' => (string) $juridical, 'meios' => [(string) $ids['meios_instrumentos']], 'corpo' => [(string) $ids['lesoes_corpo']], 'observacoes' => 'Informação de teste', csrf_token() => csrf_hash()];
        $this->post($path, $payload)->assertRedirect();
        $violation = $this->db->table('violacoes')->where('ocorrencia_id', $case)->get()->getRowArray();
        self::assertNotNull($violation);
        $id = (int) $violation['id'];
        self::assertSame(1, $this->db->table('violacao_meios_instrumentos')->where('violacao_id', $id)->countAllResults());
        self::assertSame(1, $this->db->table('violacao_lesoes_corpo')->where('violacao_id', $id)->countAllResults());
        $this->get("painel/ocorrencias/{$case}/violacoes/{$id}")->assertStatus(200);
        $this->post("painel/ocorrencias/{$case}/participantes/vitimas/novo", ['versao_ficha' => '2', 'violacoes_presentes' => '1', 'violacoes' => [(string) $id], csrf_token() => csrf_hash()])->assertRedirect();
        $this->post("painel/ocorrencias/{$case}/participantes/agentes/novo", ['versao_ficha' => '2', 'violacoes_presentes' => '1', 'violacoes' => [(string) $id], csrf_token() => csrf_hash()])->assertRedirect();
        self::assertSame(1, $this->db->table('vitima_violacoes')->where('violacao_id', $id)->countAllResults());
        self::assertSame(1, $this->db->table('agressor_violacoes')->where('violacao_id', $id)->countAllResults());
        unset($payload['meios'], $payload['corpo']);
        $payload[csrf_token()] = csrf_hash();
        $this->post("painel/ocorrencias/{$case}/violacoes/{$id}/editar", $payload)->assertRedirect();
        self::assertSame(0, $this->db->table('violacao_meios_instrumentos')->where('violacao_id', $id)->countAllResults());
        self::assertSame(2, $this->db->table('violacao_alteracoes')->where('violacao_id', $id)->countAllResults());
    }

    public function testCannotUseMismatchedLegalClassificationOrAnotherCase(): void
    {
        $user = $this->actingAsTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso um', 'user_id' => $user->id]);
        $case = (int) $this->db->insertID();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso dois', 'user_id' => $user->id]);
        $other = (int) $this->db->insertID();
        $this->db->table('violacoes')->insert(['ocorrencia_id' => $other]);
        $id = (int) $this->db->insertID();
        $this->post("painel/ocorrencias/{$case}/participantes/vitimas/novo", ['versao_ficha' => '2', 'violacoes_presentes' => '1', 'violacoes' => [(string) $id], csrf_token() => csrf_hash()])->assertStatus(422);
        $class = (int) $this->db->table('classes_juridicas')->where('codigo', 'legado_2')->get()->getRow('id');
        $type = (int) $this->db->table('tipos_juridicos')->where('codigo', 'legado_1')->get()->getRow('id');
        $this->post("painel/ocorrencias/{$case}/violacoes/nova", ['classe_juridica_id' => (string) $class, 'tipo_juridico_id' => (string) $type, csrf_token() => csrf_hash()])->assertStatus(422);
        self::assertSame(0, $this->db->table('violacoes')->where('ocorrencia_id', $case)->countAllResults());
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->get("painel/ocorrencias/{$case}/violacoes/{$id}");
    }

    public function testDraftCanBeIncompleteAndCatalogAdministrationPreservesUsedItems(): void
    {
        $user = $this->actingAsTestUser('administrador');
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso incompleto', 'user_id' => $user->id]);
        $case = (int) $this->db->insertID();
        $this->post("painel/ocorrencias/{$case}/violacoes/nova", [csrf_token() => csrf_hash()])->assertRedirect();
        self::assertSame(1, $this->db->table('violacoes')->where('ocorrencia_id', $case)->countAllResults());
        $this->get('painel/admin/catalogos/meios_instrumentos')->assertStatus(200);
        $this->post('painel/admin/catalogos/meios_instrumentos', ['acao' => 'criar', 'nome' => 'Meio para teste', 'motivo' => 'Teste', csrf_token() => csrf_hash()])->assertRedirect();
        $id = (int) $this->db->table('meios_instrumentos')->where('nome', 'Meio para teste')->get()->getRow('id');
        self::assertGreaterThan(0, $id);
        $this->post('painel/admin/catalogos/meios_instrumentos', ['acao' => 'excluir', 'id' => (string) $id, 'motivo' => 'Teste', csrf_token() => csrf_hash()])->assertRedirect();
        self::assertSame(0, $this->db->table('meios_instrumentos')->where('id', $id)->countAllResults());
        $this->get('painel/admin/catalogos/tipos_juridicos')->assertStatus(200);
        $class = (string) $this->db->table('classes_juridicas')->where('codigo', 'legado_1')->get()->getRow('id');
        $this->post('painel/admin/catalogos/tipos_juridicos', ['acao' => 'criar', 'nome' => 'Tipo de teste', 'classe_juridica_id' => $class, 'artigo' => 'Art. teste', 'motivo' => 'Teste', csrf_token() => csrf_hash()])->assertRedirect();
        $type = $this->db->table('tipos_juridicos')->where('nome', 'Tipo de teste')->get()->getRowArray();
        self::assertSame('Art. teste', $type['artigo']);
    }
}
