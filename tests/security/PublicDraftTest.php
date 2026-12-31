<?php

declare(strict_types=1);

namespace Tests\Security;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\AuthTestHelper;
use Tests\Support\PostgresTestCase;

final class PublicDraftTest extends PostgresTestCase
{
    use AuthTestHelper;
    use FeatureTestTrait;

    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testDraftIsSeparateAuditedAndCannotPublish(): void
    {
        $user = $this->actingAsTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso público', 'descricao' => 'Relato interno reservado', 'user_id' => $user->id]);
        $id = (int) $this->db->insertID();
        $path = "painel/ocorrencias/{$id}/preparacao-publica";
        $page = $this->get($path);
        $page->assertStatus(200);
        self::assertStringNotContainsString('Relato interno reservado', $page->getBody());
        $this->post($path, ['resumo_publico' => 'Resumo sujeito a revisão', 'localizacao_publica_tipo' => 'bairro', csrf_token() => csrf_hash()])->assertRedirect();
        $case = $this->db->table('ocorrencias')->where('id', $id)->get()->getRowArray();
        self::assertSame('Resumo sujeito a revisão', $case['resumo_publico']);
        self::assertSame('Relato interno reservado', $case['descricao']);
        self::assertSame('bairro', $case['localizacao_publica_tipo']);
        self::assertSame('rascunho', $case['status']);
        $audit = $this->db->table('ocorrencia_revisoes')->where('ocorrencia_id', $id)->get()->getRowArray();
        self::assertSame('preparacao_publica_alterada', $audit['acao']);
        self::assertStringNotContainsString('Resumo sujeito', $audit['comentario']);
        $this->post($path, ['resumo_publico' => 'Tentativa inválida', 'localizacao_publica_tipo' => 'endereco', csrf_token() => csrf_hash()])->assertStatus(422);
        self::assertSame('Resumo sujeito a revisão', $this->db->table('ocorrencias')->where('id', $id)->get()->getRow('resumo_publico'));
        $this->db->table('ocorrencias')->where('id', $id)->update(['status' => 'em_revisao']);
        $this->post($path, ['resumo_publico' => 'Alteração proibida', 'localizacao_publica_tipo' => 'municipio', csrf_token() => csrf_hash()])->assertStatus(404);
        self::assertSame('Resumo sujeito a revisão', $this->db->table('ocorrencias')->where('id', $id)->get()->getRow('resumo_publico'));
    }

    public function testAnotherUserCannotEditTheDraft(): void
    {
        $author = $this->createTestUser();
        $this->actingAsTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso de outra pessoa', 'user_id' => $author->id]);
        $id = (int) $this->db->insertID();
        $this->get("painel/ocorrencias/{$id}/preparacao-publica")->assertStatus(404);
        $this->post("painel/ocorrencias/{$id}/preparacao-publica", ['resumo_publico' => 'Não autorizado', csrf_token() => csrf_hash()])->assertStatus(404);
        self::assertNull($this->db->table('ocorrencias')->where('id', $id)->get()->getRow('resumo_publico'));
    }

    public function testPrivacyOverviewShowsClassificationsWithoutRestrictedContent(): void
    {
        $user = $this->actingAsTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso para privacidade', 'user_id' => $user->id, 'resumo_publico' => 'Resumo confidencial de teste']);
        $id = (int) $this->db->insertID();
        $this->db->table('ocorrencia_fontes')->insert(['ocorrencia_id' => $id, 'titulo' => 'Fonte confidencial de teste', 'restrita' => 1]);
        $this->db->table('ocorrencia_fontes')->insert(['ocorrencia_id' => $id, 'titulo' => 'Fonte interna', 'restrita' => 0]);
        $page = $this->get("painel/ocorrencias/{$id}/privacidade");
        $page->assertStatus(200);
        $body = html_entity_decode($page->getBody(), ENT_QUOTES, 'UTF-8');
        self::assertStringContainsString('1 interna(s) e 1 restrita(s)', $body);
        self::assertStringContainsString('não é uma aprovação para publicar', $body);
        self::assertStringNotContainsString('Fonte confidencial de teste', $body);
        self::assertStringNotContainsString('Resumo confidencial de teste', $body);
        $this->actingAsTestUser();
        $this->get("painel/ocorrencias/{$id}/privacidade")->assertStatus(404);
    }

    public function testSavedSummaryDisplaysIndicativeWarnings(): void
    {
        $user = $this->actingAsTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso para alerta', 'user_id' => $user->id, 'resumo_publico' => 'Contato: teste@example.org']);
        $id = (int) $this->db->insertID();
        $body = html_entity_decode($this->get("painel/ocorrencias/{$id}/preparacao-publica")->getBody(), ENT_QUOTES, 'UTF-8');
        self::assertStringContainsString('Possível endereço de e-mail.', $body);
        self::assertStringContainsString('A ausência de alertas não significa que o texto esteja seguro', $body);
        self::assertStringContainsString('A revisão humana deve examinar todo o texto', $body);
    }
}
