<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Services\Ocorrencias\SourceFormService;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\AuthTestHelper;
use Tests\Support\PostgresTestCase;

final class SourceFormTest extends PostgresTestCase
{
    use AuthTestHelper;
    use FeatureTestTrait;

    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testSourceCanBeLinkedAndUnlinkedWithAuditedHistory(): void
    {
        $user = $this->actingAsTestUser('administrador');
        self::assertSame(262, $this->db->table('tipos_fonte')->like('codigo', 'legado_', 'after')->countAllResults());
        self::assertSame(4, $this->db->table('tipos_audiovisual')->like('codigo', 'legado_', 'after')->countAllResults());
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso de fontes', 'user_id' => $user->id, 'fontes' => 'Referência anterior']);
        $case = (int) $this->db->insertID();
        $this->db->table('violacoes')->insert(['ocorrencia_id' => $case]);
        $violation = (int) $this->db->insertID();
        $type = (int) $this->db->table('tipos_fonte')->where('codigo', 'legado_1')->get()->getRow('id');
        $path = "painel/ocorrencias/{$case}/fontes/nova";
        $this->get($path)->assertStatus(200);
        $data = ['titulo' => 'Fonte de teste', 'tipo_fonte_id' => (string) $type, 'referencia' => 'Processo fictício', 'restrita' => '1', 'denuncia' => '0', 'violacoes_presentes' => '1', 'violacoes' => [(string) $violation], csrf_token() => csrf_hash()];
        $this->post($path, $data)->assertRedirect();
        $source = $this->db->table('ocorrencia_fontes')->where('ocorrencia_id', $case)->get()->getRowArray();
        self::assertNotNull($source);
        $id = (int) $source['id'];
        self::assertSame(1, (int) $source['restrita']);
        self::assertSame(1, $this->db->table('fonte_violacoes')->where('fonte_id', $id)->where('removido_em', null)->countAllResults());
        $details = $this->get("painel/ocorrencias/{$case}/fontes/{$id}");
        $details->assertStatus(200);
        self::assertSame(1, $this->db->table('ocorrencia_revisoes')->where('ocorrencia_id', $case)->where('acao', 'fonte_restrita_consultada')->countAllResults());
        $downgrade = $data; $downgrade['restrita'] = '0'; $downgrade[csrf_token()] = csrf_hash();
        $this->post("painel/ocorrencias/{$case}/fontes/{$id}/editar", $downgrade)->assertStatus(422);
        self::assertSame(1, (int) $this->db->table('ocorrencia_fontes')->where('id', $id)->get()->getRow('restrita'));
        unset($data['violacoes']); $data[csrf_token()] = csrf_hash();
        $this->post("painel/ocorrencias/{$case}/fontes/{$id}/editar", $data)->assertRedirect();
        self::assertSame(0, $this->db->table('fonte_violacoes')->where('fonte_id', $id)->where('removido_em', null)->countAllResults());
        self::assertSame(2, $this->db->table('fonte_violacao_eventos')->where('fonte_id', $id)->countAllResults());
        self::assertSame('Referência anterior', $this->db->table('ocorrencias')->where('id', $case)->get()->getRow('fontes'));
    }

    public function testInvalidUrlAndCrossCaseViolationCannotBeSaved(): void
    {
        $user = $this->actingAsTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso fonte', 'user_id' => $user->id]); $case = (int) $this->db->insertID();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Outro caso', 'user_id' => $user->id]); $other = (int) $this->db->insertID();
        $this->db->table('violacoes')->insert(['ocorrencia_id' => $other]); $violation = (int) $this->db->insertID();
        $path = "painel/ocorrencias/{$case}/fontes/nova";
        $this->post($path, ['url' => 'javascript:alert(1)', 'restrita' => '0', csrf_token() => csrf_hash()])->assertStatus(422);
        $this->post($path, ['restrita' => '0', 'violacoes_presentes' => '1', 'violacoes' => [(string) $violation], csrf_token() => csrf_hash()])->assertStatus(422);
        $this->post($path, ['restrita' => '1', csrf_token() => csrf_hash()])->assertStatus(422);
        self::assertSame(0, $this->db->table('ocorrencia_fontes')->where('ocorrencia_id', $case)->countAllResults());
    }

    public function testRestrictedSourceIsNotExposedToOrdinaryCaseAuthor(): void
    {
        $user = $this->actingAsTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso restrito', 'user_id' => $user->id]); $case = (int) $this->db->insertID();
        $this->db->table('ocorrencia_fontes')->insert(['ocorrencia_id' => $case, 'titulo' => 'Título reservado de teste', 'restrita' => 1]); $id = (int) $this->db->insertID();
        $body = $this->get("painel/ocorrencias/{$case}")->getBody();
        self::assertStringNotContainsString('Título reservado de teste', html_entity_decode($body, ENT_QUOTES, 'UTF-8'));
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->get("painel/ocorrencias/{$case}/fontes/{$id}");
    }

    public function testFileUploadStoresMetadataOutsidePublicDirectory(): void
    {
        $user = $this->actingAsTestUser('administrador');
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso arquivo', 'user_id' => $user->id]); $case = (int) $this->db->insertID();
        $temporary = tempnam(sys_get_temp_dir(), 'ovpdh-test-');
        file_put_contents($temporary, 'Documento fictício para testes.');
        $file = $this->getMockBuilder(UploadedFile::class)->disableOriginalConstructor()->onlyMethods(['getError', 'isValid', 'hasMoved', 'getSize', 'getMimeType', 'getClientName', 'getTempName', 'move'])->getMock();
        $file->method('getError')->willReturn(UPLOAD_ERR_OK);
        $file->method('isValid')->willReturn(true);
        $file->method('hasMoved')->willReturn(false);
        $file->method('getSize')->willReturn(filesize($temporary));
        $file->method('getMimeType')->willReturn('text/plain');
        $file->method('getClientName')->willReturn('teste.txt');
        $file->method('getTempName')->willReturn($temporary);
        $file->method('move')->willReturnCallback(static function ($directory, $name) use ($temporary): bool { return copy($temporary, $directory . DIRECTORY_SEPARATOR . $name); });
        $id = (new SourceFormService($this->db))->save($user, $case, null, ['restrita' => '0'], $file);
        $record = $this->db->table('fonte_arquivos f')->select('a.*')->join('arquivos a', 'a.id = f.arquivo_id')->where('f.fonte_id', $id)->get()->getRowArray();
        self::assertNotNull($record);
        $path = WRITEPATH . 'evidencias_fontes' . DIRECTORY_SEPARATOR . $record['chave_armazenamento'];
        try {
            self::assertFileExists($path);
            self::assertSame(hash_file('sha256', $temporary), $record['sha256']);
            self::assertStringNotContainsString(realpath(FCPATH), realpath($path));
            $this->get("painel/ocorrencias/{$case}/fontes/{$id}")->assertStatus(200);
            $this->get("painel/ocorrencias/{$case}/fontes/{$id}/arquivos/{$record['id']}")->assertStatus(200);
        } finally { if (is_file($path)) unlink($path); unlink($temporary); }
    }

    public function testAdministratorCanManageSourceCatalogAndSeePagination(): void
    {
        $this->actingAsTestUser('administrador');
        $page = $this->get('painel/admin/catalogos/tipos_fonte');
        $page->assertStatus(200);
        self::assertStringContainsString('pagina=2', $page->getBody());
        $this->post('painel/admin/catalogos/tipos_fonte', ['acao' => 'criar', 'nome' => 'Fonte de catálogo fictícia', 'motivo' => 'Teste', csrf_token() => csrf_hash()])->assertRedirect();
        $item = $this->db->table('tipos_fonte')->where('nome', 'Fonte de catálogo fictícia')->get()->getRowArray();
        self::assertNotNull($item);
        $this->post('painel/admin/catalogos/tipos_fonte', ['acao' => 'excluir', 'id' => (string) $item['id'], 'motivo' => 'Teste', csrf_token() => csrf_hash()])->assertRedirect();
        self::assertSame(0, $this->db->table('tipos_fonte')->where('id', $item['id'])->countAllResults());
    }
}
