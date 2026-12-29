<?php

declare(strict_types=1);

namespace Tests\Database;

use Tests\Support\PostgresTestCase;

final class CanonicalCatalogsTest extends PostgresTestCase
{
    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testTerritorialCatalogsEnforceUniquenessAndReferences(): void
    {
        $this->db->table('ufs')->insert(['codigo' => 'uf-teste', 'nome' => 'Unidade teste', 'sigla' => 'ZZ']);
        $ufId = (int) $this->db->insertID();
        $this->db->table('municipios')->insert(['codigo' => 'municipio-teste', 'nome' => 'Município teste', 'uf_id' => $ufId]);
        $municipio = $this->db->table('municipios')->where('codigo', 'municipio-teste')->get()->getRowArray();

        self::assertSame($ufId, (int) $municipio['uf_id']);
        $constraints = $this->db->query("SELECT contype, pg_get_constraintdef(oid) AS definition FROM pg_constraint WHERE conrelid = 'municipios'::regclass")->getResultArray();
        $definitions = array_column($constraints, 'definition');
        self::assertContains('UNIQUE (uf_id, nome)', $definitions);
        self::assertNotEmpty(array_filter($definitions, static fn (string $definition): bool => str_contains($definition, 'REFERENCES ufs(id) ON DELETE RESTRICT')));
    }

    public function testGeographicPrecisionDefaultsToNonPublic(): void
    {
        $this->db->table('precisoes_geograficas')->insert(['codigo' => 'teste', 'nome' => 'Teste']);
        $row = $this->db->table('precisoes_geograficas')->where('codigo', 'teste')->get()->getRowArray();
        self::assertContains($row['pode_publicar'], [false, 0, '0', 'f']);
    }

    public function testExistingCatalogsAcceptUnclassifiedEntriesAndEnforceUniqueCodes(): void
    {
        foreach (['condicoes_vitima', 'meios_instrumentos', 'lesoes_corpo'] as $table) {
            $this->db->table($table)->insert(['nome' => 'Existente sem código']);
            $id = (int) $this->db->insertID();
            $row = $this->db->table($table)->where('id', $id)->get()->getRowArray();
            self::assertNull($row['codigo']);
            self::assertSame('Existente sem código', $row['nome']);
            $indexes = $this->db->query('SELECT indexdef FROM pg_indexes WHERE schemaname = current_schema() AND tablename = ?', [$table])->getResultArray();
            self::assertNotEmpty(array_filter(array_column($indexes, 'indexdef'), static fn (string $index): bool => str_contains($index, 'UNIQUE INDEX') && str_contains($index, '(codigo)')));
        }
    }
}
