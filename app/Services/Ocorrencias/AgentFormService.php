<?php

declare(strict_types=1);

namespace App\Services\Ocorrencias;

use App\Services\Identificacao\AgentRestrictedProfile;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Encryption\EncrypterInterface;
use DomainException;
use RuntimeException;
use Throwable;

final class AgentFormService
{
    public function __construct(private readonly BaseConnection $db) {}

    public function save(object $actor, int $caseId, ?int $id, array $input, ?EncrypterInterface $encrypter): int
    {
        $profile = null;
        if (($input['perfil_restrito'] ?? '') === '1') {
            if ($encrypter === null) throw new DomainException('Acesso restrito indisponível.');
            $profile = new AgentRestrictedProfile($this->db, $encrypter);
            $protected = $profile->validate($actor, $input);
        }
        $ordinary = [];
        foreach (['tipo_agente' => 100, 'posto' => 100] as $field => $max) {
            $value = $input[$field] ?? '';
            if (! is_string($value) || mb_strlen($value) > $max) throw new DomainException('Confira os campos informados.');
            $ordinary[$field] = trim($value) === '' ? null : trim($value);
        }
        $this->db->transBegin();
        try {
            $case = $this->db->query('SELECT status FROM ocorrencias WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$caseId])->getRowArray();
            if ($case === null || ! in_array($case['status'], ['rascunho', 'rejeitado'], true)) throw new DomainException('Esta ocorrência não pode ser alterada.');
            $existing = $id === null ? [] : $this->db->table('agressores')->where('id', $id)->where('ocorrencia_id', $caseId)->get()->getRowArray();
            if ($existing === null) throw new DomainException('Participação não encontrada.');
            foreach (['instituicao_classe_id' => 'instituicao_classes', 'instituicao_tipo_id' => 'instituicao_tipos'] as $field => $table) {
                $raw = $input[$field] ?? '';
                if ($raw === 'legado' && $existing !== [] && ($existing[$field] ?? null) === null) {
                    $ordinary[$field] = null;
                    continue;
                }
                if ($raw === '') { $ordinary[$field] = null; $ordinary[$field === 'instituicao_classe_id' ? 'orgao' : 'batalhao'] = null; continue; }
                if (! is_string($raw) || ! ctype_digit($raw) || (int) $raw < 1) throw new DomainException('Selecione uma opção válida.');
                $item = $this->db->table($table)->where('id', (int) $raw)->get()->getRowArray();
                if ($item === null || (! in_array($item['ativo'], [true, 1, '1', 't'], true) && (int) ($existing[$field] ?? 0) !== (int) $raw)) throw new DomainException('Selecione uma opção ativa.');
                if ($field === 'instituicao_tipo_id' && (int) $item['instituicao_classe_id'] !== (int) ($ordinary['instituicao_classe_id'] ?? 0)) throw new DomainException('A unidade deve pertencer à instituição selecionada.');
                if (mb_strlen($item['nome']) > ($field === 'instituicao_classe_id' ? 150 : 100)) throw new DomainException('O nome desta opção excede o limite permitido no registro.');
                $ordinary[$field] = (int) $item['id'];
                $ordinary[$field === 'instituicao_classe_id' ? 'orgao' : 'batalhao'] = $item['nome'];
            }
            $requested = ($input['violacoes_presentes'] ?? '') === '1' ? ($input['violacoes'] ?? []) : null;
            $ids = [];
            if ($requested !== null) {
                if (! is_array($requested) || count($requested) > 1000) throw new DomainException('Selecione violações válidas.');
                foreach ($requested as $raw) {
                    if (! is_string($raw) || ! ctype_digit($raw) || (int) $raw < 1) throw new DomainException('Selecione violações válidas.');
                    $ids[(int) $raw] = true;
                }
                if ($ids !== [] && $this->db->table('violacoes')->where('ocorrencia_id', $caseId)->whereIn('id', array_keys($ids))->countAllResults() !== count($ids)) throw new DomainException('Selecione somente violações deste caso.');
            }
            if ($id === null) {
                if (! $this->db->table('agressores')->insert($ordinary + ['ocorrencia_id' => $caseId, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')])) throw new RuntimeException('Não foi possível salvar o agente.');
                $id = (int) $this->db->insertID();
            } elseif (! $this->db->table('agressores')->where('id', $id)->where('ocorrencia_id', $caseId)->update($ordinary + ['updated_at' => date('Y-m-d H:i:s')])) throw new RuntimeException('Não foi possível salvar o agente.');
            if ($profile !== null) $profile->save($actor, $caseId, $id, $protected);
            if ($requested !== null) $this->saveViolations($actor, $caseId, $id, $ids);
            if (! $this->db->table('ocorrencia_revisoes')->insert(['ocorrencia_id' => $caseId, 'user_id' => $actor->id, 'acao' => 'agente_alterado', 'comentario' => 'Registro #' . $id . ' salvo.', 'created_at' => date('Y-m-d H:i:s')])) throw new RuntimeException('Não foi possível registrar a auditoria.');
            if (! $this->db->transStatus() || ! $this->db->transCommit()) throw new RuntimeException('Não foi possível concluir a operação.');
            return $id;
        } catch (Throwable $e) { $this->db->transRollback(); throw $e; }
    }

    private function saveViolations(object $actor, int $caseId, int $id, array $selected): void
    {
        $existing = $this->db->table('agressor_violacoes')->where('ocorrencia_id', $caseId)->where('agressor_id', $id)->get()->getResultArray();
        foreach ($existing as $row) {
            $violation = (int) $row['violacao_id'];
            $wanted = isset($selected[$violation]);
            $active = $row['removido_em'] === null;
            if ($wanted !== $active) {
                if (! $wanted && $this->db->tableExists('violacao_atribuicoes') && $this->db->table('violacao_atribuicoes')->where('violacao_id', $violation)->where('agressor_id', $id)->where('removido_em', null)->countAllResults() > 0) throw new DomainException('Desfaça primeiro as relações entre este agente e vítimas nesta violação.');
                if (! $this->db->table('agressor_violacoes')->where('agressor_id', $id)->where('violacao_id', $violation)->update(['removido_em' => $wanted ? null : date('Y-m-d H:i:s')])) throw new RuntimeException('Não foi possível alterar o vínculo.');
                $this->event($actor, $id, $violation, $wanted ? 'vinculado' : 'desvinculado');
            }
            unset($selected[$violation]);
        }
        foreach (array_keys($selected) as $violation) {
            if (! $this->db->table('agressor_violacoes')->insert(['ocorrencia_id' => $caseId, 'agressor_id' => $id, 'violacao_id' => $violation])) throw new RuntimeException('Não foi possível vincular a violação.');
            $this->event($actor, $id, $violation, 'vinculado');
        }
    }

    private function event(object $actor, int $id, int $violation, string $action): void
    {
        if (! $this->db->table('agressor_violacao_eventos')->insert(['agressor_id' => $id, 'violacao_id' => $violation, 'usuario_id' => $actor->id, 'acao' => $action])) throw new RuntimeException('Não foi possível registrar o histórico.');
    }
}
