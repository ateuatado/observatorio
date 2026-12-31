<?php

declare(strict_types=1);

namespace App\Services\Ocorrencias;

use CodeIgniter\Database\BaseConnection;
use Config\Permissions;
use RuntimeException;

final class SourceAccess
{
    public static function canReadRestricted(object $actor): bool
    {
        return (! CI_DEBUG || ENVIRONMENT === 'testing') && $actor->can(Permissions::OCORRENCIAS_LER_RESTRITAS);
    }

    public static function allowed(object $actor, array $source): bool
    {
        return (int) $source['restrita'] === 0 || self::canReadRestricted($actor);
    }

    public static function auditRead(BaseConnection $db, object $actor, int $caseId, int $sourceId): void
    {
        if (! $db->table('ocorrencia_revisoes')->insert(['ocorrencia_id' => $caseId, 'user_id' => $actor->id, 'acao' => 'fonte_restrita_consultada', 'comentario' => 'Acesso à fonte #' . $sourceId . ' registrado.', 'created_at' => date('Y-m-d H:i:s')])) throw new RuntimeException('Não foi possível registrar o acesso à fonte.');
    }
}
