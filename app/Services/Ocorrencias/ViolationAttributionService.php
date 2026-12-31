<?php

declare(strict_types=1);

namespace App\Services\Ocorrencias;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use RuntimeException;
use Throwable;

final class ViolationAttributionService
{
    public function __construct(private readonly BaseConnection $db) {}

    public function save(object $actor, int $caseId, int $violationId, ?int $id, array $input): int
    {
        if (($input['fontes_presentes'] ?? '') !== '1') throw new DomainException('Atualize a página antes de salvar a relação.');
        $requested = $input['fontes'] ?? [];
        if (! is_array($requested) || count($requested) > 1000) throw new DomainException('Selecione fontes válidas.');
        $selected = [];
        foreach ($requested as $raw) {
            if (! is_string($raw) || ! ctype_digit($raw) || (int) $raw < 1) throw new DomainException('Selecione fontes válidas.');
            $selected[(int) $raw] = true;
        }
        if (! $this->db->transBegin()) throw new RuntimeException('Não foi possível iniciar a operação.');
        try {
            $this->lockCase($caseId, $violationId);
            if ($selected !== []) {
                $rows = $this->db->table('fonte_violacoes fv')->select('f.id, f.restrita')->join('ocorrencia_fontes f', 'f.id = fv.fonte_id')->where('fv.ocorrencia_id', $caseId)->where('fv.violacao_id', $violationId)->where('fv.removido_em', null)->whereIn('f.id', array_keys($selected))->get()->getResultArray();
                if (count($rows) !== count($selected)) throw new DomainException('Selecione somente fontes vinculadas a esta violação.');
                foreach ($rows as $row) if (! SourceAccess::allowed($actor, $row)) throw new DomainException('Selecione somente fontes disponíveis para sua conta.');
            }
            if ($id === null) {
                $victim = $this->validId($input['vitima_id'] ?? null);
                $agent = $this->validId($input['agressor_id'] ?? null);
                $victimLink = $this->db->table('vitima_violacoes')->where('ocorrencia_id', $caseId)->where('violacao_id', $violationId)->where('vitima_id', $victim)->where('removido_em', null)->countAllResults();
                $agentLink = $this->db->table('agressor_violacoes')->where('ocorrencia_id', $caseId)->where('violacao_id', $violationId)->where('agressor_id', $agent)->where('removido_em', null)->countAllResults();
                if ($victimLink !== 1 || $agentLink !== 1) throw new DomainException('Vincule a vítima e o agente a esta violação antes de relacioná-los.');
                $existing = $this->db->table('violacao_atribuicoes')->where('ocorrencia_id', $caseId)->where('violacao_id', $violationId)->where('vitima_id', $victim)->where('agressor_id', $agent)->get()->getRowArray();
                if ($existing !== null && $existing['removido_em'] === null) throw new DomainException('Esta relação já está registrada para a violação.');
                if ($existing === null) {
                    if (! $this->db->table('violacao_atribuicoes')->insert(['ocorrencia_id' => $caseId, 'violacao_id' => $violationId, 'vitima_id' => $victim, 'agressor_id' => $agent, 'criado_por' => $actor->id])) throw new RuntimeException('Não foi possível registrar a relação.');
                    $id = (int) $this->db->insertID();
                    $this->event($actor, $id, 'criada');
                } else {
                    $id = (int) $existing['id'];
                    if (! $this->db->table('violacao_atribuicoes')->where('id', $id)->update(['removido_em' => null])) throw new RuntimeException('Não foi possível restaurar a relação.');
                    $this->event($actor, $id, 'restaurada');
                }
            } else {
                $relation = $this->db->table('violacao_atribuicoes')->where('id', $id)->where('ocorrencia_id', $caseId)->where('violacao_id', $violationId)->where('removido_em', null)->get()->getRowArray();
                if ($relation === null) throw new DomainException('Relação não encontrada nesta violação.');
            }
            $existingSources = $this->db->table('atribuicao_fontes af')->select('af.fonte_id, af.removido_em, f.restrita')->join('ocorrencia_fontes f', 'f.id = af.fonte_id')->where('af.atribuicao_id', $id)->get()->getResultArray();
            foreach ($existingSources as $row) {
                $source = (int) $row['fonte_id']; $active = $row['removido_em'] === null;
                if (! SourceAccess::allowed($actor, $row)) { unset($selected[$source]); continue; }
                $wanted = isset($selected[$source]);
                if ($wanted !== $active) {
                    if (! $this->db->table('atribuicao_fontes')->where('atribuicao_id', $id)->where('fonte_id', $source)->update(['removido_em' => $wanted ? null : date('Y-m-d H:i:s')])) throw new RuntimeException('Não foi possível atualizar as fontes.');
                    $this->event($actor, $id, $wanted ? 'fonte_adicionada' : 'fonte_removida', $source);
                }
                unset($selected[$source]);
            }
            foreach (array_keys($selected) as $source) {
                if (! $this->db->table('atribuicao_fontes')->insert(['atribuicao_id' => $id, 'violacao_id' => $violationId, 'fonte_id' => $source])) throw new RuntimeException('Não foi possível vincular a fonte.');
                $this->event($actor, $id, 'fonte_adicionada', $source);
            }
            $this->caseAudit($actor, $caseId, $id, 'Relação registrada ou atualizada.');
            if (! $this->db->transStatus() || ! $this->db->transCommit()) throw new RuntimeException('Não foi possível concluir a operação.');
            return $id;
        } catch (Throwable $e) { $this->db->transRollback(); throw $e; }
    }

    public function remove(object $actor, int $caseId, int $violationId, int $id): void
    {
        if (! $this->db->transBegin()) throw new RuntimeException('Não foi possível iniciar a operação.');
        try {
            $this->lockCase($caseId, $violationId);
            $relation = $this->db->table('violacao_atribuicoes')->where('id', $id)->where('ocorrencia_id', $caseId)->where('violacao_id', $violationId)->where('removido_em', null)->get()->getRowArray();
            if ($relation === null) throw new DomainException('Relação não encontrada nesta violação.');
            $sources = $this->db->table('atribuicao_fontes af')->select('af.fonte_id, f.restrita')->join('ocorrencia_fontes f', 'f.id = af.fonte_id')->where('af.atribuicao_id', $id)->where('af.removido_em', null)->get()->getResultArray();
            foreach ($sources as $source) if (! SourceAccess::allowed($actor, $source)) throw new DomainException('Esta relação possui fontes restritas e deve ser desfeita por pessoa autorizada.');
            foreach ($sources as $source) {
                $sourceId = (int) $source['fonte_id'];
                if (! $this->db->table('atribuicao_fontes')->where('atribuicao_id', $id)->where('fonte_id', $sourceId)->update(['removido_em' => date('Y-m-d H:i:s')])) throw new RuntimeException('Não foi possível atualizar as fontes.');
                $this->event($actor, $id, 'fonte_removida', $sourceId);
            }
            if (! $this->db->table('violacao_atribuicoes')->where('id', $id)->update(['removido_em' => date('Y-m-d H:i:s')])) throw new RuntimeException('Não foi possível desfazer a relação.');
            $this->event($actor, $id, 'removida');
            $this->caseAudit($actor, $caseId, $id, 'Relação desfeita; histórico preservado.');
            if (! $this->db->transStatus() || ! $this->db->transCommit()) throw new RuntimeException('Não foi possível concluir a operação.');
        } catch (Throwable $e) { $this->db->transRollback(); throw $e; }
    }

    private function validId(mixed $raw): int
    {
        if (! is_string($raw) || ! ctype_digit($raw) || (int) $raw < 1) throw new DomainException('Selecione uma vítima e um agente válidos.');
        return (int) $raw;
    }

    private function lockCase(int $caseId, int $violationId): void
    {
        $case = $this->db->query('SELECT status FROM ocorrencias WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$caseId])->getRowArray();
        if ($case === null || ! in_array($case['status'], ['rascunho', 'rejeitado'], true)) throw new DomainException('Esta ocorrência não pode ser alterada.');
        if ($this->db->table('violacoes')->where('id', $violationId)->where('ocorrencia_id', $caseId)->countAllResults() !== 1) throw new DomainException('Violação não encontrada neste caso.');
    }

    private function event(object $actor, int $id, string $action, ?int $source = null): void
    {
        if (! $this->db->table('atribuicao_eventos')->insert(['atribuicao_id' => $id, 'usuario_id' => $actor->id, 'acao' => $action, 'fonte_id' => $source])) throw new RuntimeException('Não foi possível registrar o histórico da relação.');
    }

    private function caseAudit(object $actor, int $caseId, int $id, string $message): void
    {
        if (! $this->db->table('ocorrencia_revisoes')->insert(['ocorrencia_id' => $caseId, 'user_id' => $actor->id, 'acao' => 'relacao_alterada', 'comentario' => $message . ' Registro #' . $id . '.', 'created_at' => date('Y-m-d H:i:s')])) throw new RuntimeException('Não foi possível registrar a auditoria.');
    }
}
