<?php

declare(strict_types=1);

namespace Tests\Security;

use CodeIgniter\Test\FeatureTestTrait;
use Config\Encryption;
use Tests\Support\AuthTestHelper;
use Tests\Support\PostgresTestCase;

final class IdentificationFlowTest extends PostgresTestCase
{
    use AuthTestHelper;
    use FeatureTestTrait;

    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testIndependentCuratorCanSuggestConfirmAndUndo(): void
    {
        config(Encryption::class)->key = str_repeat('z', 32);
        $author = $this->createTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso de identificação', 'user_id' => $author->id]);
        $case = (int) $this->db->insertID();
        $this->db->table('vitimas')->insert(['ocorrencia_id' => $case]);
        $victim = (int) $this->db->insertID();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Outro caso', 'user_id' => $author->id]);
        $otherCase = (int) $this->db->insertID();
        $this->db->table('agressores')->insert(['ocorrencia_id' => $otherCase]);
        $agent = (int) $this->db->insertID();
        $path = "painel/ocorrencias/{$case}/participantes/vitimas/{$victim}/identificacao";
        $this->actingAs($author);
        try {
            $this->get($path)->assertStatus(404);
        } catch (\CodeIgniter\Exceptions\PageNotFoundException $exception) {
            self::assertNotSame('', $exception->getMessage());
        }
        $this->actingAsTestUser('curador');
        $form = $this->get($path);
        $form->assertStatus(200);
        self::assertStringContainsString('no-store', $form->response()->getHeaderLine('Cache-Control'));

        $data = ['nome' => 'Pessoa Teste', 'nome_mae' => 'Mãe Teste', 'documento_tipo' => 'CPF', 'documento' => '12345678900'];
        $response = $this->post($path, $data + ['acao' => 'buscar', csrf_token() => csrf_hash()]);
        $response->assertStatus(200);
        self::assertStringContainsString('pessoa_id', $response->getBody());
        $response = $this->post($path, $data + ['acao' => 'confirmar', 'justificativa' => 'Conferido', 'fonte' => 'Fonte', csrf_token() => csrf_hash()]);
        $response->assertRedirect();
        self::assertSame(1, $this->db->table('pessoa_participacoes')->where('ocorrencia_id', $case)->countAllResults());
        $person = (int) $this->db->table('pessoa_participacoes')->where('ocorrencia_id', $case)->get()->getRow('pessoa_id');
        $otherPath = "painel/ocorrencias/{$otherCase}/participantes/agentes/{$agent}/identificacao";
        $matches = $this->post($otherPath, $data + ['acao' => 'buscar', csrf_token() => csrf_hash()]);
        $matches->assertStatus(200);
        self::assertStringContainsString('Pessoa #' . $person, $matches->getBody());
        $this->post($otherPath, $data + ['acao' => 'confirmar', 'pessoa_id' => (string) $person, 'justificativa' => 'Conferido', 'fonte' => 'Fonte', csrf_token() => csrf_hash()])->assertRedirect();
        self::assertSame(2, $this->db->table('pessoa_participacoes')->where('pessoa_id', $person)->countAllResults());
        $history = $this->get($path);
        $history->assertStatus(200);
        self::assertStringContainsString('Outro caso', $history->getBody());
        self::assertStringContainsString('Pessoa Teste', $history->getBody());
        self::assertStringContainsString('no-store', $history->response()->getHeaderLine('Cache-Control'));
        $this->post($path, ['acao' => 'desfazer', 'justificativa' => 'Correção', 'fonte' => 'Revisão', csrf_token() => csrf_hash()])->assertRedirect();
        self::assertNotNull($this->db->table('pessoa_participacoes')->where('ocorrencia_id', $case)->get()->getRow('desfeito_em'));
    }

    public function testCannotAttachAnotherCasesParticipantOrConfirmWithoutRequiredData(): void
    {
        config(Encryption::class)->key = str_repeat('z', 32);
        $author = $this->createTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso A', 'user_id' => $author->id]);
        $first = (int) $this->db->insertID();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso B', 'user_id' => $author->id]);
        $second = (int) $this->db->insertID();
        $this->db->table('vitimas')->insert(['ocorrencia_id' => $second]);
        $victim = (int) $this->db->insertID();
        $this->actingAsTestUser('curador');
        $wrongPath = "painel/ocorrencias/{$first}/participantes/vitimas/{$victim}/identificacao";
        try {
            $this->get($wrongPath)->assertStatus(404);
        } catch (\CodeIgniter\Exceptions\PageNotFoundException $exception) {
            self::assertNotSame('', $exception->getMessage());
        }
        $path = "painel/ocorrencias/{$second}/participantes/vitimas/{$victim}/identificacao";
        $response = $this->post($path, ['acao' => 'confirmar', 'nome' => 'Nome', 'documento_tipo' => 'CPF', 'documento' => '12345678900', 'justificativa' => 'Análise', 'fonte' => 'Fonte', csrf_token() => csrf_hash()]);
        $response->assertStatus(200);
        self::assertSame(0, $this->db->table('pessoas')->countAllResults());
    }
}
