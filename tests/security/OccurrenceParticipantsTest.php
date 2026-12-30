<?php

declare(strict_types=1);

namespace Tests\Security;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\AuthTestHelper;
use Tests\Support\PostgresTestCase;

final class OccurrenceParticipantsTest extends PostgresTestCase
{
    use AuthTestHelper;
    use FeatureTestTrait;

    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testAuthorCanAddAndEditParticipantsWithAudit(): void
    {
        $author = $this->actingAsTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso de teste', 'status' => 'rascunho', 'user_id' => $author->id]);
        $case = (int) $this->db->insertID();
        $base = 'painel/ocorrencias/' . $case . '/participantes/';

        $details = $this->get('painel/ocorrencias/' . $case);
        $details->assertStatus(200);
        self::assertStringContainsString('/participantes/vitimas/novo', $details->getBody());
        self::assertStringContainsString('/participantes/agentes/novo', $details->getBody());
        $this->get($base . 'vitimas/novo')->assertStatus(200);
        $this->post($base . 'vitimas/novo', $this->withToken(['genero' => 'Feminino']))->assertRedirect();
        $this->post($base . 'vitimas/novo', $this->withToken(['raca_etnia' => 'Parda']))->assertRedirect();
        $this->post($base . 'vitimas/novo', $this->withToken([]))->assertRedirect();
        $this->post($base . 'agentes/novo', $this->withToken(['orgao' => 'Instituição de teste']))->assertRedirect();
        $victims = $this->db->table('vitimas')->where('ocorrencia_id', $case)->get()->getResultArray();
        self::assertCount(3, $victims);
        self::assertSame(1, $this->db->table('agressores')->where('ocorrencia_id', $case)->countAllResults());

        $this->post($base . 'vitimas/' . $victims[0]['id'] . '/editar', $this->withToken(['desfecho' => 'Em apuração']))->assertRedirect();
        self::assertSame('Em apuração', $this->db->table('vitimas')->where('id', $victims[0]['id'])->get()->getRow('desfecho'));
        self::assertSame(5, $this->db->table('ocorrencia_revisoes')->where('ocorrencia_id', $case)->countAllResults());
    }

    public function testScopePreventsCrossCaseEditingAndUnauthorisedAccess(): void
    {
        $author = $this->actingAsTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso autorizado', 'status' => 'rascunho', 'user_id' => $author->id]);
        $own = (int) $this->db->insertID();
        $other = $this->createTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso de outra pessoa', 'status' => 'rascunho', 'user_id' => $other->id]);
        $foreign = (int) $this->db->insertID();
        $this->db->table('vitimas')->insert(['ocorrencia_id' => $foreign, 'genero' => 'Outro']);
        $victim = (int) $this->db->insertID();

        $this->get("painel/ocorrencias/{$foreign}/participantes/vitimas/novo")->assertStatus(404);
        try {
            $this->get("painel/ocorrencias/{$own}/participantes/vitimas/{$victim}/editar")->assertStatus(404);
        } catch (\CodeIgniter\Exceptions\PageNotFoundException $exception) {
            self::assertNotSame('', $exception->getMessage());
        }
        $this->post("painel/ocorrencias/{$foreign}/participantes/agentes/novo", $this->withToken(['orgao' => 'Indevido']))->assertStatus(404);
        self::assertSame(0, $this->db->table('agressores')->where('ocorrencia_id', $foreign)->countAllResults());
    }

    public function testClosedOccurrenceAndRequestsWithoutCsrfCannotBeChanged(): void
    {
        $author = $this->actingAsTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso protegido', 'status' => 'rascunho', 'user_id' => $author->id]);
        $case = (int) $this->db->insertID();
        $path = "painel/ocorrencias/{$case}/participantes/agentes/novo";
        try {
            $this->post($path, ['orgao' => 'Sem proteção'])->assertStatus(403);
        } catch (\CodeIgniter\Security\Exceptions\SecurityException $exception) {
            self::assertNotSame('', $exception->getMessage());
        }
        self::assertSame(0, $this->db->table('agressores')->where('ocorrencia_id', $case)->countAllResults());
        $this->db->table('ocorrencias')->where('id', $case)->update(['status' => 'em_revisao']);
        $this->post($path, $this->withToken(['orgao' => 'Alteração indevida']))->assertStatus(404);
        self::assertSame(0, $this->db->table('agressores')->where('ocorrencia_id', $case)->countAllResults());
    }

    private function withToken(array $data): array
    {
        return $data + [csrf_token() => csrf_hash()];
    }
}
