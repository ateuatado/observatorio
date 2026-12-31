<?php

declare(strict_types=1);

namespace Tests\Security;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\AuthTestHelper;
use Tests\Support\PostgresTestCase;

final class ViolationAttributionTest extends PostgresTestCase
{
    use AuthTestHelper;
    use FeatureTestTrait;

    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testExplicitRelationsSupportMultiplePairsAndSourceHistory(): void
    {
        $user = $this->actingAsTestUser('administrador');
        [$case, $violation, $victim, $agent, $source] = $this->fixture((int) $user->id);
        $this->db->table('agressores')->insert(['ocorrencia_id' => $case, 'tipo_agente' => 'Outro agente']);
        $secondAgent = (int) $this->db->insertID();
        $this->db->table('agressor_violacoes')->insert(['ocorrencia_id' => $case, 'agressor_id' => $secondAgent, 'violacao_id' => $violation]);
        $path = "painel/ocorrencias/{$case}/violacoes/{$violation}/relacoes/nova";
        $this->get($path)->assertStatus(200);
        $data = ['vitima_id' => (string) $victim, 'agressor_id' => (string) $agent, 'fontes_presentes' => '1', 'fontes' => [(string) $source], csrf_token() => csrf_hash()];
        $this->post($path, $data)->assertRedirect();
        $first = $this->db->table('violacao_atribuicoes')->where('violacao_id', $violation)->get()->getRowArray();
        self::assertNotNull($first); $id = (int) $first['id'];
        self::assertSame(1, $this->db->table('atribuicao_fontes')->where('atribuicao_id', $id)->where('removido_em', null)->countAllResults());
        self::assertSame(2, $this->db->table('atribuicao_eventos')->where('atribuicao_id', $id)->countAllResults());
        $data['agressor_id'] = (string) $secondAgent; unset($data['fontes']); $data[csrf_token()] = csrf_hash();
        $this->post($path, $data)->assertRedirect();
        self::assertSame(2, $this->db->table('violacao_atribuicoes')->where('violacao_id', $violation)->where('removido_em', null)->countAllResults());
        $this->get("painel/ocorrencias/{$case}/violacoes/{$violation}")->assertStatus(200);
        $this->post("painel/ocorrencias/{$case}/violacoes/{$violation}/relacoes/{$id}/editar", ['fontes_presentes' => '1', csrf_token() => csrf_hash()])->assertRedirect();
        self::assertSame(0, $this->db->table('atribuicao_fontes')->where('atribuicao_id', $id)->where('removido_em', null)->countAllResults());
        $this->post("painel/ocorrencias/{$case}/violacoes/{$violation}/relacoes/{$id}/desfazer", [csrf_token() => csrf_hash()])->assertRedirect();
        self::assertNotNull($this->db->table('violacao_atribuicoes')->where('id', $id)->get()->getRow('removido_em'));
        self::assertSame(1, $this->db->table('atribuicao_eventos')->where('atribuicao_id', $id)->where('acao', 'removida')->countAllResults());
        $data['agressor_id'] = (string) $agent; $data[csrf_token()] = csrf_hash();
        $this->post($path, $data)->assertRedirect();
        self::assertNull($this->db->table('violacao_atribuicoes')->where('id', $id)->get()->getRow('removido_em'));
        self::assertSame(1, $this->db->table('atribuicao_eventos')->where('atribuicao_id', $id)->where('acao', 'restaurada')->countAllResults());
    }

    public function testInvalidLinksAndCrossCaseSourcesAreRejected(): void
    {
        $user = $this->actingAsTestUser();
        [$case, $violation, $victim, $agent] = $this->fixture((int) $user->id);
        [$otherCase, $otherViolation, $otherVictim, $otherAgent, $otherSource] = $this->fixture((int) $user->id);
        $path = "painel/ocorrencias/{$case}/violacoes/{$violation}/relacoes/nova";
        $this->post($path, ['vitima_id' => (string) $otherVictim, 'agressor_id' => (string) $agent, 'fontes_presentes' => '1', csrf_token() => csrf_hash()])->assertStatus(422);
        $this->post($path, ['vitima_id' => (string) $victim, 'agressor_id' => (string) $otherAgent, 'fontes_presentes' => '1', csrf_token() => csrf_hash()])->assertStatus(422);
        $this->post($path, ['vitima_id' => (string) $victim, 'agressor_id' => (string) $agent, 'fontes_presentes' => '1', 'fontes' => [(string) $otherSource], csrf_token() => csrf_hash()])->assertStatus(422);
        self::assertSame(0, $this->db->table('violacao_atribuicoes')->where('ocorrencia_id', $case)->countAllResults());
    }

    public function testExistingRelationsPreventRemovingTheirParticipantsAndSources(): void
    {
        $user = $this->actingAsTestUser('administrador');
        [$case, $violation, $victim, $agent, $source] = $this->fixture((int) $user->id);
        $path = "painel/ocorrencias/{$case}/violacoes/{$violation}/relacoes/nova";
        $this->post($path, ['vitima_id' => (string) $victim, 'agressor_id' => (string) $agent, 'fontes_presentes' => '1', 'fontes' => [(string) $source], csrf_token() => csrf_hash()])->assertRedirect();
        self::assertSame(1, $this->db->table('violacao_atribuicoes')->where('violacao_id', $violation)->where('removido_em', null)->countAllResults());
        $this->post("painel/ocorrencias/{$case}/participantes/vitimas/{$victim}/editar", ['versao_ficha' => '2', 'violacoes_presentes' => '1', csrf_token() => csrf_hash()])->assertStatus(422);
        $this->post("painel/ocorrencias/{$case}/participantes/agentes/{$agent}/editar", ['versao_ficha' => '2', 'violacoes_presentes' => '1', csrf_token() => csrf_hash()])->assertStatus(422);
        $this->post("painel/ocorrencias/{$case}/fontes/{$source}/editar", ['restrita' => '0', 'violacoes_presentes' => '1', csrf_token() => csrf_hash()])->assertStatus(422);
        self::assertSame(1, $this->db->table('vitima_violacoes')->where('vitima_id', $victim)->where('removido_em', null)->countAllResults());
        self::assertSame(1, $this->db->table('agressor_violacoes')->where('agressor_id', $agent)->where('removido_em', null)->countAllResults());
        self::assertSame(1, $this->db->table('fonte_violacoes')->where('fonte_id', $source)->where('removido_em', null)->countAllResults());
    }

    public function testRestrictedSourcesAreNotExposedOrDiscardedOnEdit(): void
    {
        $user = $this->actingAsTestUser();
        [$case, $violation, $victim, $agent, $source] = $this->fixture((int) $user->id, true);
        $this->db->table('violacao_atribuicoes')->insert(['ocorrencia_id' => $case, 'violacao_id' => $violation, 'vitima_id' => $victim, 'agressor_id' => $agent, 'criado_por' => $user->id]);
        $id = (int) $this->db->insertID();
        $this->db->table('atribuicao_fontes')->insert(['atribuicao_id' => $id, 'violacao_id' => $violation, 'fonte_id' => $source]);
        $path = "painel/ocorrencias/{$case}/violacoes/{$violation}/relacoes/{$id}/editar";
        $body = html_entity_decode($this->get($path)->getBody(), ENT_QUOTES, 'UTF-8');
        self::assertStringNotContainsString('Nome reservado da fonte', $body);
        self::assertStringNotContainsString('name="fontes[]"', $body);
        $this->post($path, ['fontes_presentes' => '1', csrf_token() => csrf_hash()])->assertRedirect();
        self::assertSame(1, $this->db->table('atribuicao_fontes')->where('atribuicao_id', $id)->where('removido_em', null)->countAllResults());
        $this->post("painel/ocorrencias/{$case}/violacoes/{$violation}/relacoes/{$id}/desfazer", [csrf_token() => csrf_hash()])->assertRedirect();
        self::assertNull($this->db->table('violacao_atribuicoes')->where('id', $id)->get()->getRow('removido_em'));
    }

    /** @return array{int, int, int, int, int} */
    private function fixture(int $userId, bool $restricted = false): array
    {
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso de vínculo', 'user_id' => $userId]); $case = (int) $this->db->insertID();
        $this->db->table('violacoes')->insert(['ocorrencia_id' => $case]); $violation = (int) $this->db->insertID();
        $this->db->table('vitimas')->insert(['ocorrencia_id' => $case]); $victim = (int) $this->db->insertID();
        $this->db->table('agressores')->insert(['ocorrencia_id' => $case, 'tipo_agente' => 'Agente fictício']); $agent = (int) $this->db->insertID();
        $this->db->table('ocorrencia_fontes')->insert(['ocorrencia_id' => $case, 'titulo' => 'Nome reservado da fonte', 'restrita' => $restricted ? 1 : 0]); $source = (int) $this->db->insertID();
        $this->db->table('vitima_violacoes')->insert(['ocorrencia_id' => $case, 'vitima_id' => $victim, 'violacao_id' => $violation]);
        $this->db->table('agressor_violacoes')->insert(['ocorrencia_id' => $case, 'agressor_id' => $agent, 'violacao_id' => $violation]);
        $this->db->table('fonte_violacoes')->insert(['ocorrencia_id' => $case, 'fonte_id' => $source, 'violacao_id' => $violation]);
        return [$case, $violation, $victim, $agent, $source];
    }
}
