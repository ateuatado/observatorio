<?php

declare(strict_types=1);

namespace App\Services\Ocorrencias;

use App\Services\Identificacao\VictimRestrictedProfile;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Encryption\EncrypterInterface;
use Config\VictimCatalogs;
use DomainException;
use RuntimeException;
use Throwable;

final class VictimFormService
{
    public function __construct(private readonly BaseConnection $db) {}

    /** @return array<string, list<array<string, mixed>>> */
    public function choices(): array
    {
        $result = [];
        foreach (VictimCatalogs::DEFINITIONS as $table => $definition) {
            $result[$table] = $this->db->table($table)->select('id, nome, ativo')->orderBy('nome')->get()->getResultArray();
        }
        return $result;
    }

    /** @param array<string, mixed> $input */
    public function save(object $actor, int $caseId, ?int $victimId, array $input, ?EncrypterInterface $encrypter): int
    {
        $withRestricted = ($input['perfil_restrito'] ?? '') === '1';
        $profile = null;
        if ($withRestricted) {
            if ($encrypter === null || ! VictimRestrictedProfile::authorized($actor)) throw new DomainException('Acesso restrito indisponível.');
            $profile = new VictimRestrictedProfile($this->db, $encrypter);
            $protectedData = $profile->validate($actor, $input);
        }
        foreach (['condicao_social' => 100, 'desfecho' => 100] as $field => $length) {
            $value = $input[$field] ?? '';
            if (! is_string($value) || mb_strlen($value) > $length) throw new DomainException('Confira os campos informados.');
            $ordinary[$field] = trim($value) === '' ? null : trim($value);
        }
        $hasViolations = ($input['violacoes_presentes'] ?? '') === '1';
        $violationIds = [];
        if ($hasViolations) {
            $requested = $input['violacoes'] ?? [];
            if (! is_array($requested) || count($requested) > 1000) throw new DomainException('Selecione violações válidas deste caso.');
            foreach ($requested as $raw) {
                if (! is_string($raw) || ! ctype_digit($raw) || (int) $raw < 1) throw new DomainException('Selecione violações válidas deste caso.');
                $violationIds[(int) $raw] = true;
            }
        }
        if (! $this->db->transBegin()) throw new RuntimeException('Não foi possível iniciar a operação.');
        try {
            $case = $this->db->query('SELECT status FROM ocorrencias WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$caseId])->getRowArray();
            if ($case === null || ! in_array($case['status'], ['rascunho', 'rejeitado'], true)) throw new DomainException('Esta ocorrência não pode ser alterada.');
            if ($hasViolations && $violationIds !== []) {
                $count = $this->db->table('violacoes')->where('ocorrencia_id', $caseId)->whereIn('id', array_keys($violationIds))->countAllResults();
                if ($count !== count($violationIds)) throw new DomainException('Selecione somente violações desta ocorrência.');
            }
            $victim = $victimId === null ? [] : $this->db->table('vitimas')->where('id', $victimId)->where('ocorrencia_id', $caseId)->get()->getRowArray();
            if ($victim === null) throw new DomainException('Participação não encontrada.');
            foreach (VictimCatalogs::PUBLIC_FIELDS as $field => $table) {
                $raw = $input[$field] ?? '';
                if ($raw === 'legado' && $victim !== [] && ($victim[$field] ?? null) === null) {
                    $ordinary[$field] = null;
                    continue;
                }
                $item = $this->selected($table, $raw, $victim[$field] ?? null);
                $ordinary[$field] = $item === null ? null : (int) $item['id'];
                // Mantém compatibilidade com os relatórios que ainda leem texto.
                if ($field === 'genero_id') $ordinary['genero'] = $item['nome'] ?? null;
                if ($field === 'raca_cor_id') $ordinary['raca_etnia'] = $item['nome'] ?? null;
                if ($field === 'escolaridade_id') $ordinary['escolaridade'] = $item['nome'] ?? null;
            }
            $restrictedCatalogs = [];
            if ($withRestricted) {
                $protectedData['profissao_legado'] = '';
                $oldProfile = $victimId === null ? null : $this->db->table('vitima_perfil_restrito')->where('vitima_id', $victimId)->get()->getRowArray();
                foreach (VictimCatalogs::RESTRICTED_FIELDS as $field => $table) {
                    $raw = $input[$field] ?? '';
                    if ($field === 'ocupacao_id' && $raw === 'legado' && ! empty($victim['profissao']) && ($oldProfile[$field] ?? null) === null) {
                        $protectedData['profissao_legado'] = $victim['profissao'];
                        $restrictedCatalogs[$field] = null;
                        continue;
                    }
                    $item = $this->selected($table, $raw, $oldProfile[$field] ?? null);
                    $restrictedCatalogs[$field] = $item === null ? null : (int) $item['id'];
                }
            }
            if ($victimId === null) {
                if (! $this->db->table('vitimas')->insert($ordinary + ['ocorrencia_id' => $caseId, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')])) throw new RuntimeException('Não foi possível salvar a vítima.');
                $victimId = (int) $this->db->insertID();
            } elseif (! $this->db->table('vitimas')->where('id', $victimId)->where('ocorrencia_id', $caseId)->update($ordinary + ['updated_at' => date('Y-m-d H:i:s')])) {
                throw new RuntimeException('Não foi possível salvar a vítima.');
            }
            if ($profile !== null) $profile->save($actor, $caseId, $victimId, $protectedData, $restrictedCatalogs);
            if ($hasViolations) $this->saveViolations($actor, $caseId, $victimId, array_keys($violationIds));
            if (! $this->db->table('ocorrencia_revisoes')->insert([
                'ocorrencia_id' => $caseId, 'user_id' => $actor->id, 'acao' => 'vitima_alterada',
                'comentario' => 'Registro #' . $victimId . ' salvo.', 'created_at' => date('Y-m-d H:i:s'),
            ])) throw new RuntimeException('Não foi possível registrar a auditoria.');
            if (! $this->db->transCommit()) throw new RuntimeException('Não foi possível concluir a operação.');
            return $victimId;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /** @return array<string, mixed>|null */
    private function selected(string $table, mixed $raw, mixed $current): ?array
    {
        if ($raw === '') return null;
        if (! is_string($raw) || ! ctype_digit($raw) || (int) $raw < 1) throw new DomainException('Selecione uma opção válida do catálogo.');
        $item = $this->db->table($table)->select('id, nome, ativo')->where('id', (int) $raw)->get()->getRowArray();
        if ($item === null || (! in_array($item['ativo'], [true, 1, '1', 't'], true) && (int) $current !== (int) $raw)) throw new DomainException('Selecione uma opção ativa do catálogo.');
        return $item;
    }

    /** @param list<int> $ids */
    private function saveViolations(object $actor, int $caseId, int $victimId, array $ids): void
    {
        if ($ids !== []) {
            $count = $this->db->table('violacoes')->where('ocorrencia_id', $caseId)->whereIn('id', $ids)->countAllResults();
            if ($count !== count($ids)) throw new DomainException('Selecione somente violações desta ocorrência.');
        }
        $existing = $this->db->table('vitima_violacoes')->where('ocorrencia_id', $caseId)->where('vitima_id', $victimId)->get()->getResultArray();
        $selected = array_fill_keys($ids, true);
        foreach ($existing as $row) {
            $violationId = (int) $row['violacao_id'];
            $active = $row['removido_em'] === null;
            if (isset($selected[$violationId])) {
                if (! $active) {
                    if (! $this->db->table('vitima_violacoes')->where('vitima_id', $victimId)->where('violacao_id', $violationId)->update(['removido_em' => null])) throw new RuntimeException('Não foi possível restaurar o vínculo.');
                    $this->recordViolation($actor, $victimId, $violationId, 'vinculado');
                }
                unset($selected[$violationId]);
            } elseif ($active) {
                if ($this->db->tableExists('violacao_atribuicoes') && $this->db->table('violacao_atribuicoes')->where('violacao_id', $violationId)->where('vitima_id', $victimId)->where('removido_em', null)->countAllResults() > 0) throw new DomainException('Desfaça primeiro as relações entre esta vítima e agentes nesta violação.');
                if (! $this->db->table('vitima_violacoes')->where('vitima_id', $victimId)->where('violacao_id', $violationId)->set('removido_em', 'CURRENT_TIMESTAMP', false)->update()) throw new RuntimeException('Não foi possível alterar o vínculo.');
                $this->recordViolation($actor, $victimId, $violationId, 'desvinculado');
            }
        }
        foreach (array_keys($selected) as $violationId) {
            if (! $this->db->table('vitima_violacoes')->insert(['ocorrencia_id' => $caseId, 'vitima_id' => $victimId, 'violacao_id' => $violationId])) throw new RuntimeException('Não foi possível vincular a violação.');
            $this->recordViolation($actor, $victimId, $violationId, 'vinculado');
        }
    }

    private function recordViolation(object $actor, int $victimId, int $violationId, string $action): void
    {
        if (! $this->db->table('vitima_violacao_eventos')->insert(['vitima_id' => $victimId, 'violacao_id' => $violationId, 'usuario_id' => $actor->id, 'acao' => $action])) throw new RuntimeException('Não foi possível registrar o histórico do vínculo.');
    }
}
