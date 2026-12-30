<?php

declare(strict_types=1);

namespace Tests\Database;

use Tests\Support\AuthTestHelper;
use Tests\Support\PostgresTestCase;

final class PeopleIdentificationTest extends PostgresTestCase
{
    use AuthTestHelper;

    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testSamePersonMayHaveDifferentRolesAcrossCasesWithoutChangingLegacyRecords(): void
    {
        $curator = $this->createTestUser('curador');
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso A']);
        $first = (int) $this->db->insertID();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso B']);
        $second = (int) $this->db->insertID();
        $this->db->table('vitimas')->insert(['ocorrencia_id' => $first]);
        $victim = (int) $this->db->insertID();
        $this->db->table('vitimas')->insert(['ocorrencia_id' => $first]);
        $unlinkedVictim = (int) $this->db->insertID();
        $this->db->table('agressores')->insert(['ocorrencia_id' => $second]);
        $agent = (int) $this->db->insertID();
        $this->db->query('INSERT INTO pessoas DEFAULT VALUES');
        $person = (int) $this->db->insertID();
        $this->db->table('pessoa_identidade_restrita')->insert(['pessoa_id' => $person, 'dados_cifrados' => 'conteudo-ficticio']);

        $this->db->table('pessoa_participacoes')->insert(['pessoa_id' => $person, 'ocorrencia_id' => $first, 'vitima_id' => $victim, 'confirmado_por' => $curator->id]);
        $link = (int) $this->db->insertID();
        $this->db->table('pessoa_participacoes')->insert(['pessoa_id' => $person, 'ocorrencia_id' => $second, 'agressor_id' => $agent, 'confirmado_por' => $curator->id]);
        self::assertSame(2, $this->db->table('pessoa_participacoes')->where('pessoa_id', $person)->countAllResults());
        $this->db->table('pessoa_identificacao_eventos')->insert(['participacao_id' => $link, 'usuario_id' => $curator->id, 'acao' => 'confirmado', 'justificativa' => 'Conferência', 'fonte' => 'Fonte de teste']);
        self::assertSame(1, $this->db->table('pessoa_identificacao_eventos')->where('participacao_id', $link)->countAllResults());
        self::assertSame('0', (string) $this->db->table('agressores')->where('id', $agent)->get()->getRow('identificado'));

        $userId = (int) $curator->id;
        $result = pg_query($this->db->connID, "DO \$\$ BEGIN
            BEGIN
                INSERT INTO pessoa_participacoes (pessoa_id, ocorrencia_id, vitima_id, confirmado_por) VALUES ({$person}, {$first}, {$victim}, {$userId});
                RAISE EXCEPTION 'duplicate accepted';
            EXCEPTION WHEN unique_violation THEN NULL; END;
            BEGIN
                INSERT INTO pessoa_participacoes (pessoa_id, ocorrencia_id, vitima_id, confirmado_por) VALUES ({$person}, {$second}, {$unlinkedVictim}, {$userId});
                RAISE EXCEPTION 'cross-case link accepted';
            EXCEPTION WHEN foreign_key_violation THEN NULL; END;
            BEGIN
                INSERT INTO pessoa_participacoes (pessoa_id, ocorrencia_id, confirmado_por) VALUES ({$person}, {$first}, {$userId});
                RAISE EXCEPTION 'missing participant accepted';
            EXCEPTION WHEN check_violation THEN NULL; END;
        END \$\$");
        self::assertNotFalse($result);
    }
}
