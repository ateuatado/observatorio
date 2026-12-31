<?php

declare(strict_types=1);

namespace Tests\Security;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\AuthTestHelper;
use Tests\Support\PostgresTestCase;

final class CurationTransitionTest extends PostgresTestCase
{
    use AuthTestHelper;
    use FeatureTestTrait;

    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testDirectChangesAndPrematurePublicationAreBlocked(): void
    {
        $author = $this->createTestUser();
        $this->actingAsTestUser('administrador');
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso em revisão', 'status' => 'em_revisao', 'user_id' => $author->id]);
        $id = (int) $this->db->insertID();
        foreach (['aprovado', 'publicado', 'rascunho', 'em_revisao'] as $status) {
            $this->post("painel/ocorrencias/{$id}/status", ['status' => $status, csrf_token() => csrf_hash()])->assertRedirect();
            self::assertSame('em_revisao', $this->db->table('ocorrencias')->where('id', $id)->get()->getRow('status'));
        }
        foreach (['aprovar', 'publicar'] as $action) {
            $this->post("painel/curadoria/{$id}/acao", ['acao' => $action, csrf_token() => csrf_hash()])->assertRedirect();
            self::assertSame('em_revisao', $this->db->table('ocorrencias')->where('id', $id)->get()->getRow('status'));
        }
        self::assertSame(0, $this->db->table('ocorrencia_revisoes')->where('ocorrencia_id', $id)->countAllResults());
    }

    public function testReviewerCanReturnOnlyAReviewCaseWithJustification(): void
    {
        $author = $this->createTestUser();
        $reviewer = $this->actingAsTestUser('administrador');
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso para devolução', 'status' => 'em_revisao', 'user_id' => $author->id]);
        $id = (int) $this->db->insertID();
        $path = "painel/curadoria/{$id}/acao";
        $this->post($path, ['acao' => 'rejeitar', 'comentario' => ' ', csrf_token() => csrf_hash()])->assertRedirect();
        self::assertSame('em_revisao', $this->db->table('ocorrencias')->where('id', $id)->get()->getRow('status'));
        $this->post($path, ['acao' => 'rejeitar', 'comentario' => 'Rever as fontes.', csrf_token() => csrf_hash()])->assertRedirect();
        self::assertSame('rascunho', $this->db->table('ocorrencias')->where('id', $id)->get()->getRow('status'));
        $audit = $this->db->table('ocorrencia_revisoes')->where('ocorrencia_id', $id)->get()->getRowArray();
        self::assertSame('em_revisao', $audit['status_anterior']);
        self::assertSame('rascunho', $audit['status_novo']);
        self::assertSame('Rever as fontes.', $audit['comentario']);
        self::assertSame((int) $reviewer->id, (int) $audit['user_id']);
        $this->post($path, ['acao' => 'rejeitar', 'comentario' => 'Outra devolução', csrf_token() => csrf_hash()])->assertRedirect();
        self::assertSame(1, $this->db->table('ocorrencia_revisoes')->where('ocorrencia_id', $id)->countAllResults());
    }
}
