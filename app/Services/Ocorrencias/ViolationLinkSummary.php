<?php

declare(strict_types=1);

namespace App\Services\Ocorrencias;

use CodeIgniter\Database\BaseConnection;

/** Conta somente vínculos ativos, sem consultar dados pessoais ou nomes de fontes. */
final class ViolationLinkSummary
{
    public function __construct(private readonly BaseConnection $db) {}

    /** @return array<int, array{vitimas: int, agentes: int, fontes: int}> */
    public function forCase(int $caseId): array
    {
        $result = [];
        foreach (['vitimas' => 'vitima_violacoes', 'agentes' => 'agressor_violacoes', 'fontes' => 'fonte_violacoes'] as $label => $table) {
            $rows = $this->db->table($table)->select('violacao_id, COUNT(*) AS total', false)
                ->where('ocorrencia_id', $caseId)->where('removido_em', null)->groupBy('violacao_id')->get()->getResultArray();
            foreach ($rows as $row) {
                $id = (int) $row['violacao_id'];
                $result[$id] ??= ['vitimas' => 0, 'agentes' => 0, 'fontes' => 0];
                $result[$id][$label] = (int) $row['total'];
            }
        }
        return $result;
    }
}
