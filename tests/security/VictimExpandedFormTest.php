<?php

declare(strict_types=1);

namespace Tests\Security;

use CodeIgniter\Test\FeatureTestTrait;
use Config\Encryption;
use Tests\Support\AuthTestHelper;
use Tests\Support\PostgresTestCase;

final class VictimExpandedFormTest extends PostgresTestCase
{
    use AuthTestHelper;
    use FeatureTestTrait;

    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testAdminCanSavePartialProtectedDataAndLegacyCatalogOptions(): void
    {
        config(Encryption::class)->key = str_repeat('z', 32);
        $author = $this->actingAsTestUser('administrador');
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso para formulário', 'user_id' => $author->id]);
        $case = (int) $this->db->insertID();
        $path = "painel/ocorrencias/{$case}/participantes/vitimas/novo";
        $page = $this->get($path);
        $page->assertStatus(200);
        self::assertStringContainsString('tipo_entidade_id', $page->getBody());
        self::assertStringContainsString('nome_mae', $page->getBody());
        self::assertStringContainsString('no-store', $page->response()->getHeaderLine('Cache-Control'));

        $gender = (int) $this->db->table('generos')->where('codigo', 'legado_1')->get()->getRow('id');
        $race = (int) $this->db->table('racas_cores')->where('codigo', 'legado_1')->get()->getRow('id');
        $housing = (int) $this->db->table('habitacoes')->where('codigo', 'legado_2')->get()->getRow('id');
        $this->post($path, [
            'versao_ficha' => '2', 'perfil_restrito' => '1', 'genero_id' => (string) $gender,
            'raca_cor_id' => (string) $race, 'habitacao_id' => (string) $housing,
            'nome' => 'Nome fictício', 'nome_mae' => 'Mãe fictícia', 'idade' => '25',
            'idade_precisao' => 'estimada', 'tutela_estado' => 'sim', csrf_token() => csrf_hash(),
        ])->assertRedirect();
        $victim = $this->db->table('vitimas')->where('ocorrencia_id', $case)->get()->getRowArray();
        self::assertSame('Feminino', $victim['genero']);
        self::assertSame('Negra', $victim['raca_etnia']);
        $restricted = $this->db->table('vitima_perfil_restrito')->where('vitima_id', $victim['id'])->get()->getRowArray();
        self::assertSame($housing, (int) $restricted['habitacao_id']);
        self::assertStringNotContainsString('Nome fictício', $restricted['dados_cifrados']);
        $details = $this->get("painel/ocorrencias/{$case}");
        self::assertStringNotContainsString('Nome fictício', $details->getBody());
        $edit = $this->get("painel/ocorrencias/{$case}/participantes/vitimas/{$victim['id']}/editar");
        $edit->assertStatus(200);
        self::assertStringContainsString('Nome fict', $edit->getBody());
        self::assertSame(1, $this->db->table('ocorrencia_revisoes')->where('ocorrencia_id', $case)->where('acao', 'vitima_restrita_consultada')->countAllResults());
    }

    public function testOrdinaryUserCannotWriteRestrictedFieldsOrChooseInactiveCatalog(): void
    {
        config(Encryption::class)->key = str_repeat('z', 32);
        $author = $this->actingAsTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso de acesso', 'user_id' => $author->id]);
        $case = (int) $this->db->insertID();
        $path = "painel/ocorrencias/{$case}/participantes/vitimas/novo";
        $page = $this->get($path);
        $page->assertStatus(200);
        self::assertStringNotContainsString('nome_mae', $page->getBody());
        $this->post($path, ['versao_ficha' => '2', 'perfil_restrito' => '1', 'nome' => 'Acesso negado', csrf_token() => csrf_hash()])->assertStatus(422);
        self::assertSame(0, $this->db->table('vitimas')->where('ocorrencia_id', $case)->countAllResults());
        $this->db->table('generos')->insert(['codigo' => 'teste_inativo', 'nome' => 'Inativo', 'ativo' => false]);
        $inactive = (int) $this->db->insertID();
        $this->post($path, ['versao_ficha' => '2', 'genero_id' => (string) $inactive, csrf_token() => csrf_hash()])->assertStatus(422);
        self::assertSame(0, $this->db->table('vitimas')->where('ocorrencia_id', $case)->countAllResults());
    }

    public function testEditingKeepsLegacyTextAndDoesNotExposeLegacyIdentity(): void
    {
        $author = $this->actingAsTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso antigo', 'user_id' => $author->id]);
        $case = (int) $this->db->insertID();
        $this->db->table('vitimas')->insert(['ocorrencia_id' => $case, 'nome' => 'Nome privado antigo', 'idade' => 32, 'genero' => 'Valor histórico', 'raca_etnia' => 'Outro legado']);
        $victim = (int) $this->db->insertID();
        $path = "painel/ocorrencias/{$case}/participantes/vitimas/{$victim}/editar";
        $page = $this->get($path);
        $page->assertStatus(200);
        self::assertStringNotContainsString('Nome privado antigo', $page->getBody());
        $this->post($path, ['versao_ficha' => '2', 'genero_id' => 'legado', 'raca_cor_id' => 'legado', 'desfecho' => 'Pendente', csrf_token() => csrf_hash()])->assertRedirect();
        $row = $this->db->table('vitimas')->where('id', $victim)->get()->getRowArray();
        self::assertSame('Valor histórico', $row['genero']);
        self::assertSame('Outro legado', $row['raca_etnia']);
        self::assertSame('Nome privado antigo', $row['nome']);
        self::assertSame('32', (string) $row['idade']);
    }

    public function testInvalidRestrictedDataRemainsInNoStoreResponseAndIsNotSaved(): void
    {
        config(Encryption::class)->key = str_repeat('z', 32);
        $author = $this->actingAsTestUser('administrador');
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso de validação', 'user_id' => $author->id]);
        $case = (int) $this->db->insertID();
        $response = $this->post("painel/ocorrencias/{$case}/participantes/vitimas/novo", [
            'versao_ficha' => '2', 'perfil_restrito' => '1', 'nome' => 'Nome de teste', 'idade' => '121', csrf_token() => csrf_hash(),
        ]);
        $response->assertStatus(422);
        self::assertStringContainsString('Nome de teste', $response->getBody());
        self::assertStringContainsString('no-store', $response->response()->getHeaderLine('Cache-Control'));
        self::assertSame(0, $this->db->table('vitimas')->where('ocorrencia_id', $case)->countAllResults());
    }

    public function testAdministratorCanPreserveLegacyOccupationInProtectedForm(): void
    {
        config(Encryption::class)->key = str_repeat('z', 32);
        $author = $this->actingAsTestUser('administrador');
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso legado', 'user_id' => $author->id]);
        $case = (int) $this->db->insertID();
        $this->db->table('vitimas')->insert(['ocorrencia_id' => $case, 'profissao' => 'Profissão histórica']);
        $victim = (int) $this->db->insertID();
        $path = "painel/ocorrencias/{$case}/participantes/vitimas/{$victim}/editar";
        self::assertStringContainsString('Profissão histórica', html_entity_decode($this->get($path)->getBody(), ENT_QUOTES, 'UTF-8'));
        $this->post($path, ['versao_ficha' => '2', 'perfil_restrito' => '1', 'ocupacao_id' => 'legado', csrf_token() => csrf_hash()])->assertRedirect();
        $page = $this->get($path);
        $page->assertStatus(200);
        self::assertStringContainsString('Profissão histórica', html_entity_decode($page->getBody(), ENT_QUOTES, 'UTF-8'));
        self::assertSame('Profissão histórica', $this->db->table('vitimas')->where('id', $victim)->get()->getRow('profissao'));
    }

    public function testViolationLinksAreCaseScopedAndKeepRemovalHistory(): void
    {
        $author = $this->actingAsTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso com violações', 'user_id' => $author->id]);
        $case = (int) $this->db->insertID();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Outro caso', 'user_id' => $author->id]);
        $other = (int) $this->db->insertID();
        $this->db->table('violacoes')->insert(['ocorrencia_id' => $case, 'conduta' => 'Violação A']);
        $first = (int) $this->db->insertID();
        $this->db->table('violacoes')->insert(['ocorrencia_id' => $case, 'conduta' => 'Violação B']);
        $second = (int) $this->db->insertID();
        $this->db->table('violacoes')->insert(['ocorrencia_id' => $other, 'conduta' => 'Outra ocorrência']);
        $foreign = (int) $this->db->insertID();
        $path = "painel/ocorrencias/{$case}/participantes/vitimas/novo";
        $this->post($path, ['versao_ficha' => '2', 'violacoes_presentes' => '1', 'violacoes' => [(string) $first, (string) $second], csrf_token() => csrf_hash()])->assertRedirect();
        $victim = (int) $this->db->table('vitimas')->where('ocorrencia_id', $case)->get()->getRow('id');
        self::assertSame(2, $this->db->table('vitima_violacoes')->where('vitima_id', $victim)->where('removido_em', null)->countAllResults());
        $edit = "painel/ocorrencias/{$case}/participantes/vitimas/{$victim}/editar";
        $this->post($edit, ['versao_ficha' => '2', 'violacoes_presentes' => '1', 'violacoes' => [(string) $second], csrf_token() => csrf_hash()])->assertRedirect();
        self::assertNotNull($this->db->table('vitima_violacoes')->where('vitima_id', $victim)->where('violacao_id', $first)->get()->getRow('removido_em'));
        self::assertSame(3, $this->db->table('vitima_violacao_eventos')->where('vitima_id', $victim)->countAllResults());
        $this->post($edit, ['versao_ficha' => '2', 'condicao_social' => 'Alteração indevida', 'violacoes_presentes' => '1', 'violacoes' => [(string) $foreign], csrf_token() => csrf_hash()])->assertStatus(422);
        self::assertNull($this->db->table('vitimas')->where('id', $victim)->get()->getRow('condicao_social'));
        self::assertSame(0, $this->db->table('vitima_violacoes')->where('vitima_id', $victim)->where('violacao_id', $foreign)->countAllResults());
        self::assertSame(1, $this->db->table('vitima_violacoes')->where('vitima_id', $victim)->where('violacao_id', $second)->where('removido_em', null)->countAllResults());
        $this->post($edit, ['versao_ficha' => '2', 'violacoes_presentes' => '1', 'violacoes' => [(string) $first, (string) $second], csrf_token() => csrf_hash()])->assertRedirect();
        self::assertSame(2, $this->db->table('vitima_violacoes')->where('vitima_id', $victim)->where('removido_em', null)->countAllResults());
        self::assertSame(4, $this->db->table('vitima_violacao_eventos')->where('vitima_id', $victim)->countAllResults());
    }

    public function testCurationListDoesNotExposeLegacyUnconfirmedIdentity(): void
    {
        $author = $this->createTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso em revisão', 'status' => 'em_revisao', 'user_id' => $author->id]);
        $case = (int) $this->db->insertID();
        $this->db->table('vitimas')->insert(['ocorrencia_id' => $case, 'nome' => 'Identidade privada legada', 'idade' => 37]);
        $this->actingAsTestUser('curador');
        $response = $this->get('painel/curadoria/' . $case);
        $response->assertStatus(200);
        self::assertStringNotContainsString('Identidade privada legada', $response->getBody());
    }
}
