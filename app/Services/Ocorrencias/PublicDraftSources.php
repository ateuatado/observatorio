<?php

declare(strict_types=1);

namespace App\Services\Ocorrencias;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use RuntimeException;
use Throwable;

final class PublicDraftSources
{
    public function __construct(private readonly BaseConnection $db) {}

    public function save(object $actor, int $caseId, array $input): void
    {
        if (($input['fontes_presentes'] ?? '') !== '1' || ! is_array($input['fontes'] ?? []) || count($input['fontes'] ?? []) > 1000) throw new DomainException('Atualize a página e selecione fontes válidas.');
        $selected = [];
        foreach ($input['fontes'] ?? [] as $raw) {
            if (! is_string($raw) || ! ctype_digit($raw) || (int) $raw < 1) throw new DomainException('Selecione fontes válidas.');
            $selected[(int) $raw] = true;
        }
        if (! $this->db->transBegin()) throw new RuntimeException('Não foi possível iniciar a operação.');
        try {
            $case = $this->db->query('SELECT status FROM ocorrencias WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$caseId])->getRowArray();
            if ($case === null || ! in_array($case['status'], ['rascunho', 'rejeitado'], true)) throw new DomainException('Este caso não pode ser alterado.');
            if ($selected !== []) {
                $rows = $this->db->table('ocorrencia_fontes')->select('id, restrita')->where('ocorrencia_id', $caseId)->whereIn('id', array_keys($selected))->get()->getResultArray();
                if (count($rows) !== count($selected)) throw new DomainException('Selecione somente fontes deste caso.');
                foreach ($rows as $row) if (! SourceAccess::allowed($actor, $row)) throw new DomainException('Selecione somente fontes disponíveis para sua conta.');
            }
            $existing = $this->db->table('resumo_publico_fontes r')->select('r.fonte_id, r.removido_em, f.restrita')->join('ocorrencia_fontes f', 'f.id = r.fonte_id')->where('r.ocorrencia_id', $caseId)->get()->getResultArray();
            foreach ($existing as $row) {
                $source = (int) $row['fonte_id'];
                if (! SourceAccess::allowed($actor, $row)) { unset($selected[$source]); continue; }
                $wanted = isset($selected[$source]); $active = $row['removido_em'] === null;
                if ($wanted !== $active) {
                    if (! $this->db->table('resumo_publico_fontes')->where('ocorrencia_id', $caseId)->where('fonte_id', $source)->update(['removido_em' => $wanted ? null : date('Y-m-d H:i:s')])) throw new RuntimeException('Não foi possível atualizar o vínculo.');
                    $this->event($actor, $caseId, $source, $wanted ? 'vinculada' : 'removida');
                }
                unset($selected[$source]);
            }
            foreach (array_keys($selected) as $source) {
                if (! $this->db->table('resumo_publico_fontes')->insert(['ocorrencia_id' => $caseId, 'fonte_id' => $source])) throw new RuntimeException('Não foi possível vincular a fonte.');
                $this->event($actor, $caseId, $source, 'vinculada');
            }
            if (! $this->db->transStatus() || ! $this->db->transCommit()) throw new RuntimeException('Não foi possível concluir a operação.');
        } catch (Throwable $e) { $this->db->transRollback(); throw $e; }
    }

    private function event(object $actor, int $caseId, int $source, string $action): void
    {
        if (! $this->db->table('resumo_publico_fonte_eventos')->insert(['ocorrencia_id' => $caseId, 'fonte_id' => $source, 'usuario_id' => $actor->id, 'acao' => $action])) throw new RuntimeException('Não foi possível registrar o histórico.');
        if (! $this->db->table('ocorrencia_revisoes')->insert(['ocorrencia_id' => $caseId, 'user_id' => $actor->id, 'acao' => 'fonte_resumo_alterada', 'comentario' => 'Vínculo de fonte #' . $source . ' alterado.', 'created_at' => date('Y-m-d H:i:s')])) throw new RuntimeException('Não foi possível registrar a auditoria.');
    }
}
