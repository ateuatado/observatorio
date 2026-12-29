<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/** Acrescenta códigos sem alterar nem classificar dados existentes. */
final class ExtendExistingCatalogs extends Migration
{
    private const TABLES = ['condicoes_vitima', 'meios_instrumentos', 'lesoes_corpo'];

    public function up(): void
    {
        if ($this->db->getPlatform() !== 'Postgre') {
            throw new RuntimeException('Os catálogos canônicos exigem PostgreSQL.');
        }

        foreach (self::TABLES as $table) {
            // Códigos antigos permanecem ausentes até homologação; valores
            // preenchidos são únicos, sem gerar classificações artificiais.
            $this->db->query("ALTER TABLE {$table} ADD COLUMN codigo varchar(80) NULL");
            $this->db->query("CREATE UNIQUE INDEX {$table}_codigo_unique ON {$table} (codigo)");
        }
    }

    public function down(): void
    {
        throw new RuntimeException('A reversão dos catálogos exige um plano de restauração de dados.');
    }
}
