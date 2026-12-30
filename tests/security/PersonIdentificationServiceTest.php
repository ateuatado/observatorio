<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Services\Identificacao\PersonIdentificationService;
use Config\Encryption;
use Config\Services;
use DomainException;
use Tests\Support\AuthTestHelper;
use Tests\Support\PostgresTestCase;

final class PersonIdentificationServiceTest extends PostgresTestCase
{
    use AuthTestHelper;

    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testCuratedIdentityIsEncryptedAuditedReusedAndReversible(): void
    {
        $author = $this->createTestUser();
        $curator = $this->createTestUser('curador');
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso A', 'user_id' => $author->id]);
        $first = (int) $this->db->insertID();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso B', 'user_id' => $author->id]);
        $second = (int) $this->db->insertID();
        $this->db->table('vitimas')->insert(['ocorrencia_id' => $first]);
        $victim = (int) $this->db->insertID();
        $this->db->table('agressores')->insert(['ocorrencia_id' => $second]);
        $agent = (int) $this->db->insertID();

        $config = new Encryption();
        $config->key = str_repeat('k', 32);
        $service = new PersonIdentificationService($this->db, Services::encrypter($config));
        $data = ['nome' => 'Pessoa de Teste', 'nome_mae' => 'Mãe de Teste', 'documento_tipo' => 'CPF', 'documento' => '123.456.789-00'];
        $person = $service->confirm($curator, $first, 'vitima', $victim, $data, 'Conferido', 'Documento fictício');
        $stored = $this->db->table('pessoa_identidade_restrita')->where('pessoa_id', $person)->get()->getRow('dados_cifrados');
        self::assertStringNotContainsString('Pessoa de Teste', $stored);
        self::assertStringNotContainsString('123.456.789-00', $stored);
        self::assertSame([$person], $service->suggest($curator, $second, $data));

        try {
            $service->confirm($curator, $second, 'agente', $agent, $data, 'Conferido', 'Documento fictício');
            self::fail('A correspondência não pode ser vinculada sem escolha humana.');
        } catch (DomainException $e) {
            self::assertStringContainsString('correspondência', $e->getMessage());
        }
        self::assertSame($person, $service->confirm($curator, $second, 'agente', $agent, $data, 'Conferido', 'Documento fictício', $person));
        self::assertSame(2, $this->db->table('pessoa_participacoes')->where('pessoa_id', $person)->countAllResults());
        $link = $this->db->table('pessoa_participacoes')->where('ocorrencia_id', $second)->get()->getRowArray();
        self::assertCount(2, $service->history($curator, $second, (int) $link['id']));
        $conflict = $data;
        $conflict['nome_mae'] = 'Outra pessoa';
        try {
            $service->suggest($curator, $second, $conflict);
            self::fail('Documento com dados conflitantes deve ser encaminhado para análise.');
        } catch (DomainException $e) {
            self::assertStringContainsString('divergentes', $e->getMessage());
        }
        $this->db->query('INSERT INTO pessoas DEFAULT VALUES');
        $duplicate = (int) $this->db->insertID();
        $this->db->table('pessoa_identidade_restrita')->insert(['pessoa_id' => $duplicate, 'dados_cifrados' => $stored]);
        self::assertCount(2, $service->suggest($curator, $second, $data));
        $this->db->table('vitimas')->insert(['ocorrencia_id' => $second]);
        $anotherVictim = (int) $this->db->insertID();
        try {
            $service->confirm($curator, $second, 'vitima', $anotherVictim, $data, 'Análise', 'Fonte', $person);
            self::fail('A confirmação deve ser bloqueada quando há duplicidade.');
        } catch (DomainException $e) {
            self::assertStringContainsString('duplicidade', $e->getMessage());
        }
        $service->undo($curator, $second, (int) $link['id'], 'Correção', 'Revisão da fonte');
        self::assertNotNull($this->db->table('pessoa_participacoes')->where('id', $link['id'])->get()->getRow('desfeito_em'));
        self::assertSame(3, $this->db->table('pessoa_identificacao_eventos')->countAllResults());
        self::assertSame(8, $this->db->table('ocorrencia_revisoes')->whereIn('ocorrencia_id', [$first, $second])->countAllResults());
    }

    public function testOnlyIndependentCuratorWithRestrictedAccessCanConfirm(): void
    {
        $curator = $this->createTestUser('curador');
        $ordinary = $this->createTestUser();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso do curador', 'user_id' => $curator->id]);
        $case = (int) $this->db->insertID();
        $this->db->table('vitimas')->insert(['ocorrencia_id' => $case]);
        $victim = (int) $this->db->insertID();
        $config = new Encryption();
        $config->key = str_repeat('k', 32);
        $service = new PersonIdentificationService($this->db, Services::encrypter($config));
        $data = ['nome' => 'Nome', 'nome_mae' => 'Mãe', 'documento_tipo' => 'CNH', 'documento' => '12345678901'];
        foreach ([$ordinary, $curator] as $actor) {
            try {
                $service->confirm($actor, $case, 'vitima', $victim, $data, 'Análise', 'Fonte');
                self::fail('Identificação não autorizada.');
            } catch (DomainException $e) {
                self::assertSame('Acesso não autorizado.', $e->getMessage());
            }
        }
        self::assertSame(0, $this->db->table('pessoas')->countAllResults());
    }
}
