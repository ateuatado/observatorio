<?php

declare(strict_types=1);

namespace Tests\Security;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\AuthTestHelper;
use Tests\Support\PostgresTestCase;

final class PublicDraftSourcesTest extends PostgresTestCase
{
    use AuthTestHelper;
    use FeatureTestTrait;
    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testSelectionHistoryAndCaseIsolation(): void
    {
        $user = $this->actingAsTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso com fonte', 'user_id' => $user->id]); $case = (int) $this->db->insertID();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Outro caso', 'user_id' => $user->id]); $other = (int) $this->db->insertID();
        $this->db->table('ocorrencia_fontes')->insert(['ocorrencia_id' => $case, 'titulo' => 'Fonte interna', 'restrita' => 0]); $source = (int) $this->db->insertID();
        $this->db->table('ocorrencia_fontes')->insert(['ocorrencia_id' => $other, 'titulo' => 'Fonte de outro caso', 'restrita' => 0]); $foreign = (int) $this->db->insertID();
        $path = "painel/ocorrencias/{$case}/preparacao-publica/fontes";
        $this->get($path)->assertStatus(200);
        $this->post($path, ['fontes_presentes' => '1', 'fontes' => [(string) $foreign], csrf_token() => csrf_hash()])->assertStatus(422);
        self::assertSame(0, $this->db->table('resumo_publico_fontes')->where('ocorrencia_id', $case)->countAllResults());
        $this->post($path, ['fontes_presentes' => '1', 'fontes' => [(string) $source], csrf_token() => csrf_hash()])->assertRedirect();
        self::assertSame(1, $this->db->table('resumo_publico_fontes')->where('ocorrencia_id', $case)->where('removido_em', null)->countAllResults());
        $this->post($path, ['fontes_presentes' => '1', csrf_token() => csrf_hash()])->assertRedirect();
        self::assertSame(0, $this->db->table('resumo_publico_fontes')->where('ocorrencia_id', $case)->where('removido_em', null)->countAllResults());
        $this->post($path, ['fontes_presentes' => '1', 'fontes' => [(string) $source], csrf_token() => csrf_hash()])->assertRedirect();
        self::assertSame(3, $this->db->table('resumo_publico_fonte_eventos')->where('ocorrencia_id', $case)->countAllResults());
        self::assertSame('rascunho', $this->db->table('ocorrencias')->where('id', $case)->get()->getRow('status'));
    }

    public function testRestrictedSourceIsNotExposedOrRemovedByUnauthorizedUser(): void
    {
        $user = $this->actingAsTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso restrito', 'user_id' => $user->id]); $case = (int) $this->db->insertID();
        $this->db->table('ocorrencia_fontes')->insert(['ocorrencia_id' => $case, 'titulo' => 'Nome secreto da fonte', 'restrita' => 1]); $source = (int) $this->db->insertID();
        $this->db->table('resumo_publico_fontes')->insert(['ocorrencia_id' => $case, 'fonte_id' => $source]);
        $path = "painel/ocorrencias/{$case}/preparacao-publica/fontes";
        $body = html_entity_decode($this->get($path)->getBody(), ENT_QUOTES, 'UTF-8');
        self::assertStringNotContainsString('Nome secreto da fonte', $body);
        self::assertStringNotContainsString('name="fontes[]"', $body);
        $this->post($path, ['fontes_presentes' => '1', csrf_token() => csrf_hash()])->assertRedirect();
        self::assertSame(1, $this->db->table('resumo_publico_fontes')->where('fonte_id', $source)->where('removido_em', null)->countAllResults());
        $this->post($path, ['fontes_presentes' => '1', 'fontes' => [(string) $source], csrf_token() => csrf_hash()])->assertStatus(422);
        self::assertSame(1, $this->db->table('resumo_publico_fontes')->where('fonte_id', $source)->where('removido_em', null)->countAllResults());
    }
}
