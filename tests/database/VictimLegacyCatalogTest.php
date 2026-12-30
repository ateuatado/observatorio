<?php

declare(strict_types=1);

namespace Tests\Database;

use Config\VictimCatalogs;
use Tests\Support\PostgresTestCase;

final class VictimLegacyCatalogTest extends PostgresTestCase
{
    protected $migrate = true;
    protected $namespace = ['CodeIgniter\Settings', 'CodeIgniter\Shield', 'App'];

    public function testEveryLegacyOptionAndItsMappingArePreserved(): void
    {
        $fixture = json_decode((string) file_get_contents(APPPATH . 'Database/Data/catalogos_vitimas_legado.json'), true, 32, JSON_THROW_ON_ERROR);
        $count = 0;
        foreach (VictimCatalogs::DEFINITIONS as $table => [, , $source]) {
            foreach ($fixture[$source] as $legacy) {
                $item = $this->db->table($table)->where('codigo', 'legado_' . $legacy['id'])->get()->getRowArray();
                self::assertNotNull($item);
                self::assertSame($legacy['nome'], $item['nome']);
                $mapping = $this->db->table('catalogo_legado_mapeamentos')->where('catalogo_origem', $source)
                    ->where('identificador_origem', (string) $legacy['id'])->where('catalogo_destino', $table)->get()->getRowArray();
                self::assertNotNull($mapping);
                self::assertSame((string) $item['id'], (string) $mapping['identificador_destino']);
                $count++;
            }
        }
        self::assertSame(103, $count);
    }
}
