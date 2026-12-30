<?php

declare(strict_types=1);

namespace App\Services\Ocorrencias;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use RuntimeException;
use Throwable;

final class ViolationFormService
{
    private const FIELDS = ['tipo_violencia_id' => 'tipos_violencia', 'conduta_id' => 'condutas', 'classe_juridica_id' => 'classes_juridicas', 'tipo_juridico_id' => 'tipos_juridicos'];
    private const MANY = ['meios' => ['meios_instrumentos', 'violacao_meios_instrumentos', 'meio_instrumento_id'], 'corpo' => ['lesoes_corpo', 'violacao_lesoes_corpo', 'lesao_corpo_id']];

    public function __construct(private readonly BaseConnection $db) {}

    public function selected(int $id): array
    {
        $result = [];
        foreach (self::MANY as $name => [, $table, $field]) $result[$name] = array_map(static fn (array $row): int => (int) $row[$field], $this->db->table($table)->select($field)->where('violacao_id', $id)->get()->getResultArray());
        return $result;
    }

    public function save(object $actor, int $caseId, ?int $id, array $input): int
    {
        if (! $this->db->transBegin()) throw new RuntimeException('Não foi possível iniciar a operação.');
        try {
            $case = $this->db->query('SELECT status FROM ocorrencias WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$caseId])->getRowArray();
            if ($case === null || ! in_array($case['status'], ['rascunho', 'rejeitado'], true)) throw new DomainException('Esta ocorrência não pode ser alterada.');
            $old = $id === null ? [] : $this->db->table('violacoes')->where('id', $id)->where('ocorrencia_id', $caseId)->get()->getRowArray();
            if ($old === null) throw new DomainException('Violação não encontrada neste caso.');
            $oldMany = $id === null ? ['meios' => [], 'corpo' => []] : $this->selected($id);
            $values = [];
            foreach (self::FIELDS as $field => $table) {
                $raw = $input[$field] ?? '';
                if ($raw === '') {
                    $values[$field] = null;
                    if ($field === 'conduta_id' && ! empty($old['conduta_id'])) $values['conduta'] = null;
                    if ($field === 'tipo_juridico_id' && ! empty($old['tipo_juridico_id'])) $values['enquadramento_juridico'] = null;
                    continue;
                }
                if (! is_string($raw) || ! ctype_digit($raw) || (int) $raw < 1) throw new DomainException('Selecione opções válidas dos catálogos.');
                $item = $this->db->table($table)->where('id', (int) $raw)->get()->getRowArray();
                if ($item === null || (! in_array($item['ativo'], [true, 1, '1', 't'], true) && (int) ($old[$field] ?? 0) !== (int) $raw)) throw new DomainException('Selecione opções ativas dos catálogos.');
                if ($field === 'tipo_juridico_id' && $item['classe_juridica_id'] !== null && (int) $item['classe_juridica_id'] !== (int) ($values['classe_juridica_id'] ?? 0)) throw new DomainException('A tipificação deve pertencer à classificação jurídica selecionada.');
                $values[$field] = (int) $item['id'];
                if ($field === 'conduta_id') $values['conduta'] = $item['nome'];
                if ($field === 'tipo_juridico_id') $values['enquadramento_juridico'] = $item['nome'];
            }
            foreach (['justificativa', 'observacoes'] as $field) {
                $raw = $input[$field] ?? '';
                if (! is_string($raw) || mb_strlen($raw) > 10000) throw new DomainException('Confira os textos informados.');
                $values[$field] = trim($raw) === '' ? null : trim($raw);
            }
            $selected = [];
            foreach (self::MANY as $name => [$table]) {
                $raw = $input[$name] ?? [];
                if (! is_array($raw) || count($raw) > 1000) throw new DomainException('Selecione opções válidas dos catálogos.');
                $ids = [];
                foreach ($raw as $value) {
                    if (! is_string($value) || ! ctype_digit($value) || (int) $value < 1) throw new DomainException('Selecione opções válidas dos catálogos.');
                    $ids[(int) $value] = true;
                }
                if ($ids !== []) foreach ($this->db->table($table)->whereIn('id', array_keys($ids))->get()->getResultArray() as $item) {
                    $itemId = (int) $item['id'];
                    if (! in_array($item['ativo'], [true, 1, '1', 't'], true) && ! in_array($itemId, $oldMany[$name], true)) throw new DomainException('Selecione opções ativas dos catálogos.');
                    unset($ids[$itemId]);
                }
                if ($ids !== []) throw new DomainException('Selecione opções válidas dos catálogos.');
                $selected[$name] = array_values(array_unique(array_map('intval', $raw)));
            }
            if ($id === null) {
                if (! $this->db->table('violacoes')->insert($values + ['ocorrencia_id' => $caseId, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')])) throw new RuntimeException('Não foi possível salvar a violação.');
                $id = (int) $this->db->insertID();
            } elseif (! $this->db->table('violacoes')->where('id', $id)->where('ocorrencia_id', $caseId)->update($values + ['updated_at' => date('Y-m-d H:i:s')])) throw new RuntimeException('Não foi possível salvar a violação.');
            foreach (self::MANY as $name => [, $table, $field]) {
                $removed = array_diff($oldMany[$name], $selected[$name]);
                $added = array_diff($selected[$name], $oldMany[$name]);
                if ($removed !== [] && ! $this->db->table($table)->where('violacao_id', $id)->whereIn($field, $removed)->delete()) throw new RuntimeException('Não foi possível atualizar os vínculos.');
                foreach ($added as $item) if (! $this->db->table($table)->insert(['violacao_id' => $id, $field => $item])) throw new RuntimeException('Não foi possível atualizar os vínculos.');
            }
            if (! $this->db->table('violacao_alteracoes')->insert(['violacao_id' => $id, 'usuario_id' => $actor->id, 'dados_anteriores' => $old === [] ? null : json_encode(['violacao' => $old, 'selecoes' => $oldMany], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'dados_novos' => json_encode(['violacao' => $values, 'selecoes' => $selected], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)])) throw new RuntimeException('Não foi possível registrar o histórico.');
            if (! $this->db->table('ocorrencia_revisoes')->insert(['ocorrencia_id' => $caseId, 'user_id' => $actor->id, 'acao' => 'violacao_alterada', 'comentario' => 'Violação #' . $id . ' salva.', 'created_at' => date('Y-m-d H:i:s')])) throw new RuntimeException('Não foi possível registrar a auditoria.');
            if (! $this->db->transStatus() || ! $this->db->transCommit()) throw new RuntimeException('Não foi possível concluir a operação.');
            return $id;
        } catch (Throwable $e) { $this->db->transRollback(); throw $e; }
    }
}
