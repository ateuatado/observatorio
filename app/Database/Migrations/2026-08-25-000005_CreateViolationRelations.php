<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/** Vínculos probatórios entre registros da mesma ocorrência. */
final class CreateViolationRelations extends Migration
{
    public function up(): void
    {
        if ($this->db->getPlatform() !== 'Postgre') {
            throw new RuntimeException('Os vínculos de violações exigem PostgreSQL.');
        }

        foreach (['violacoes', 'vitimas', 'agressores', 'ocorrencia_fontes'] as $table) {
            $this->db->query("CREATE UNIQUE INDEX {$table}_ocorrencia_id_id_unique ON {$table} (ocorrencia_id, id)");
        }

        foreach ([
            'vitima_violacoes' => ['vitima_id', 'vitimas'],
            'agressor_violacoes' => ['agressor_id', 'agressores'],
            'fonte_violacoes' => ['fonte_id', 'ocorrencia_fontes'],
        ] as $table => [$participantColumn, $participantTable]) {
            $this->db->query("CREATE TABLE {$table} (
                ocorrencia_id integer NOT NULL,
                {$participantColumn} integer NOT NULL,
                violacao_id integer NOT NULL,
                created_at timestamp with time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY ({$participantColumn}, violacao_id),
                FOREIGN KEY (ocorrencia_id, {$participantColumn}) REFERENCES {$participantTable} (ocorrencia_id, id) ON DELETE RESTRICT,
                FOREIGN KEY (ocorrencia_id, violacao_id) REFERENCES violacoes (ocorrencia_id, id) ON DELETE RESTRICT
            )");
            $this->db->query("CREATE INDEX {$table}_violacao_idx ON {$table} (ocorrencia_id, violacao_id)");
        }
    }

    public function down(): void
    {
        throw new RuntimeException('A reversão dos vínculos exige um plano de preservação dos dados.');
    }
}
