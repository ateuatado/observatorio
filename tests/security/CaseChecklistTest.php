<?php

declare(strict_types=1);

namespace Tests\Security;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\AuthTestHelper;
use Tests\Support\PostgresTestCase;

final class CaseChecklistTest extends PostgresTestCase
{
    use AuthTestHelper;
    use FeatureTestTrait;

    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testChecklistReflectsRecordsWithoutExposingRestrictedSource(): void
    {
        $user = $this->actingAsTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso de conferência', 'user_id' => $user->id]);
        $id = (int) $this->db->insertID();
        $page = $this->get("painel/ocorrencias/{$id}");
        $page->assertStatus(200);
        $body = html_entity_decode($page->getBody(), ENT_QUOTES, 'UTF-8');
        self::assertStringContainsString('Conferência do caso', $body);
        self::assertStringContainsString('a conferir', $body);
        $this->db->table('ocorrencias')->where('id', $id)->update(['data_ocorrencia' => '2026-12-01', 'cidade' => 'São Paulo', 'descricao' => 'Relato de teste']);
        $this->db->table('violacoes')->insert(['ocorrencia_id' => $id]);
        $this->db->table('vitimas')->insert(['ocorrencia_id' => $id]);
        $this->db->table('agressores')->insert(['ocorrencia_id' => $id]);
        $this->db->table('ocorrencia_fontes')->insert(['ocorrencia_id' => $id, 'titulo' => 'Título privado de teste', 'restrita' => 1]);
        $body = html_entity_decode($this->get("painel/ocorrencias/{$id}")->getBody(), ENT_QUOTES, 'UTF-8');
        self::assertStringContainsString('Fonte cadastrada', $body);
        self::assertStringNotContainsString('Título privado de teste', $body);
        self::assertStringNotContainsString('a conferir', $body);
        self::assertStringContainsString('precisam de avaliação pela curadoria', $body);
    }

    public function testViolationCountsOnlyActiveLinksForItsOwnCase(): void
    {
        $user = $this->actingAsTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso de vínculos', 'user_id' => $user->id]);
        $id = (int) $this->db->insertID();
        $this->db->table('violacoes')->insert(['ocorrencia_id' => $id]);
        $violation = (int) $this->db->insertID();
        $this->db->table('vitimas')->insert(['ocorrencia_id' => $id]);
        $victim = (int) $this->db->insertID();
        $this->db->table('vitima_violacoes')->insert(['ocorrencia_id' => $id, 'violacao_id' => $violation, 'vitima_id' => $victim]);
        $this->db->table('ocorrencia_fontes')->insert(['ocorrencia_id' => $id, 'titulo' => 'Fonte confidencial', 'restrita' => 1]);
        $source = (int) $this->db->insertID();
        $this->db->table('fonte_violacoes')->insert(['ocorrencia_id' => $id, 'violacao_id' => $violation, 'fonte_id' => $source, 'removido_em' => '2026-12-01 12:00:00']);
        $body = html_entity_decode($this->get("painel/ocorrencias/{$id}")->getBody(), ENT_QUOTES, 'UTF-8');
        self::assertStringContainsString('1 vítima(s), 0 agente(s), 0 fonte(s)', $body);
        self::assertStringNotContainsString('Fonte confidencial', $body);
        $this->db->table('fonte_violacoes')->where('fonte_id', $source)->update(['removido_em' => null]);
        $body = html_entity_decode($this->get("painel/ocorrencias/{$id}/violacoes/{$violation}")->getBody(), ENT_QUOTES, 'UTF-8');
        self::assertStringContainsString('1 vítima(s), 0 agente(s) e 1 fonte(s)', $body);
        self::assertStringNotContainsString('Fonte confidencial', $body);
    }
}
