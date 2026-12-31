<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class AddPublicDraft extends Migration
{
    public function up(): void
    {
        if ($this->db->getPlatform() !== 'Postgre') throw new RuntimeException('A preparação pública exige PostgreSQL.');
        $this->db->query("ALTER TABLE ocorrencias ADD COLUMN resumo_publico text NULL, ADD COLUMN localizacao_publica_tipo varchar(20) NULL CHECK (localizacao_publica_tipo IN ('municipio', 'bairro', 'area'))");
    }

    public function down(): void
    {
        throw new RuntimeException('A reversão exige um plano de preservação dos dados.');
    }
}
