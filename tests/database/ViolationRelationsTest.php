<?php

declare(strict_types=1);

namespace Tests\Database;

use Tests\Support\PostgresTestCase;

final class ViolationRelationsTest extends PostgresTestCase
{
    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testRelationsAreUniqueAndCannotCrossOccurrencesOrDeleteEvidence(): void
    {
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso de teste A']);
        $first = (int) $this->db->insertID();
        $this->db->table('ocorrencias')->insert(['titulo' => 'Caso de teste B']);
        $second = (int) $this->db->insertID();
        $this->db->table('violacoes')->insert(['ocorrencia_id' => $first]);
        $violation = (int) $this->db->insertID();
        $this->db->table('violacoes')->insert(['ocorrencia_id' => $second]);
        $otherViolation = (int) $this->db->insertID();

        foreach ([
            ['vitimas', 'vitima_violacoes', 'vitima_id'],
            ['agressores', 'agressor_violacoes', 'agressor_id'],
            ['ocorrencia_fontes', 'fonte_violacoes', 'fonte_id'],
        ] as [$entity, $relation, $column]) {
            $this->db->table($entity)->insert(['ocorrencia_id' => $first]);
            $id = (int) $this->db->insertID();
            $values = ['ocorrencia_id' => $first, $column => $id, 'violacao_id' => $violation];
            self::assertTrue($this->db->table($relation)->insert($values));
            self::assertSame(1, $this->db->table($relation)->where($values)->countAllResults());

            // Subtransações PostgreSQL mantêm o teste íntegro após cada violação esperada.
            $result = pg_query($this->db->connID, "DO \$\$ BEGIN
                BEGIN
                    INSERT INTO {$relation} (ocorrencia_id, {$column}, violacao_id) VALUES ({$first}, {$id}, {$violation});
                    RAISE EXCEPTION 'duplicate accepted';
                EXCEPTION WHEN unique_violation THEN NULL; END;
                BEGIN
                    INSERT INTO {$relation} (ocorrencia_id, {$column}, violacao_id) VALUES ({$first}, {$id}, {$otherViolation});
                    RAISE EXCEPTION 'cross-occurrence link accepted';
                EXCEPTION WHEN foreign_key_violation THEN NULL; END;
                BEGIN
                    DELETE FROM {$entity} WHERE id = {$id};
                    RAISE EXCEPTION 'linked record deleted';
                EXCEPTION WHEN foreign_key_violation OR restrict_violation THEN NULL; END;
            END \$\$");
            self::assertNotFalse($result);
        }

        self::assertSame(1, $this->db->table('violacoes')->where('id', $violation)->countAllResults());
    }
}
