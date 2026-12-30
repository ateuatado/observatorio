<?php

declare(strict_types=1);

namespace Tests\Security;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\AuthTestHelper;
use Tests\Support\PostgresTestCase;

final class OccurrenceRouteAccessTest extends PostgresTestCase
{
    use AuthTestHelper;
    use FeatureTestTrait;

    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testOtherUsersCannotReadOrChangeDraftByChangingId(): void
    {
        $author = $this->createTestUser();
        $this->db->table('ocorrencias')->insert([
            'titulo' => 'Conteúdo reservado para teste',
            'status' => 'rascunho',
            'user_id' => $author->id,
        ]);
        $id = (int) $this->db->insertID();
        $this->actingAsTestUser();

        $read = $this->get('painel/ocorrencias/' . $id);
        $read->assertStatus(404);
        self::assertStringNotContainsString('Conteúdo reservado para teste', $read->getBody());

        $write = $this->post('painel/ocorrencias/' . $id . '/editar', ['titulo' => 'Alteração indevida', csrf_token() => csrf_hash()]);
        $write->assertStatus(404);
        self::assertSame('Conteúdo reservado para teste', $this->db->table('ocorrencias')->where('id', $id)->get()->getRow('titulo'));
    }

    public function testAuthorCanOpenOwnDraftAndMissingRecordIsUnavailable(): void
    {
        $author = $this->actingAsTestUser();
        $this->db->table('ocorrencias')->insert([
            'titulo' => 'Rascunho do autor',
            'status' => 'rascunho',
            'user_id' => $author->id,
        ]);
        $id = (int) $this->db->insertID();

        $own = $this->get('painel/ocorrencias/' . $id . '/editar');
        $own->assertStatus(200);
        self::assertStringContainsString('Rascunho do autor', $own->getBody());

        $missing = $this->get('painel/ocorrencias/2147483647');
        $missing->assertStatus(404);
    }

    public function testLegacyVictimAndAgentRoutesAreUnavailable(): void
    {
        $this->actingAsTestUser('usuario');
        foreach (['painel/vitimas', 'painel/vitimas/nova', 'painel/vitimas/1/editar', 'painel/agressores', 'painel/agressores/novo', 'painel/agressores/1/editar'] as $path) {
            $this->assertRouteUnavailable('GET', $path);
        }
        foreach (['painel/vitimas/nova', 'painel/vitimas/1/editar', 'painel/agressores/novo', 'painel/agressores/1/editar'] as $path) {
            $this->assertRouteUnavailable('POST', $path);
        }
    }

    private function assertRouteUnavailable(string $method, string $path): void
    {
        try {
            $this->call($method, $path)->assertStatus(404);
        } catch (\CodeIgniter\Exceptions\PageNotFoundException $exception) {
            self::assertStringContainsString('route', $exception->getMessage());
        }
    }
}
