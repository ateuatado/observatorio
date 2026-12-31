<?php

declare(strict_types=1);

namespace App\Services\Ocorrencias;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use RuntimeException;
use Throwable;

final class CaseFormService
{
    public function __construct(private readonly BaseConnection $db) {}

    public function save(object $actor, ?int $id, array $input): int
    {
        $title = $input['titulo'] ?? '';
        if (! is_string($title) || mb_strlen(trim($title)) < 5 || mb_strlen($title) > 255) throw new DomainException('O título deve ter entre 5 e 255 caracteres.');
        $data = ['titulo' => trim($title)];
        foreach (['descricao' => 20000, 'data_ocorrencia' => 10, 'hora_ocorrencia' => 8, 'subtipo' => 100, 'local_descricao' => 255, 'bairro' => 100, 'fontes' => 20000, 'prioridade' => 20] as $field => $limit) {
            $value = $input[$field] ?? '';
            if (! is_string($value) || mb_strlen($value) > $limit) throw new DomainException('Confira os dados do caso.');
            $data[$field] = trim($value) === '' ? null : trim($value);
        }
        if ($data['data_ocorrencia'] !== null && (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['data_ocorrencia']) || ! checkdate((int) substr($data['data_ocorrencia'], 5, 2), (int) substr($data['data_ocorrencia'], 8, 2), (int) substr($data['data_ocorrencia'], 0, 4)))) throw new DomainException('Informe uma data válida.');
        if ($data['hora_ocorrencia'] !== null && ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $data['hora_ocorrencia'])) throw new DomainException('Informe uma hora válida.');
        if (! in_array($data['prioridade'], [null, 'normal', 'alta', 'urgente'], true)) throw new DomainException('Informe uma prioridade válida.');
        $data['prioridade'] ??= 'normal';
        if (! $this->db->transBegin()) throw new RuntimeException('Não foi possível iniciar a operação.');
        try {
            $old = $id === null ? [] : $this->db->query('SELECT * FROM ocorrencias WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$id])->getRowArray();
            if ($old === null || ($id !== null && ! in_array($old['status'], ['rascunho', 'rejeitado'], true))) throw new DomainException('Este caso não pode ser alterado.');
            // A classificação anterior é preservada; novas classificações vêm das violações.
            if ($id === null) $data['tipo_violencia'] = null;
            if (($input['catalogos_caso'] ?? '') === '1') {
                foreach (['uf_id' => 'ufs', 'municipio_id' => 'municipios', 'periodo_dia_id' => 'periodos_dia'] as $field => $table) {
                    $raw = $input[$field] ?? '';
                    if ($raw === 'legado' && $id !== null && ($old[$field] ?? null) === null && in_array($field, ['uf_id', 'municipio_id'], true)) {
                        if ($field === 'municipio_id' && isset($data['uf_id']) && (string) ($old['estado'] ?? '') !== (string) ($data['estado'] ?? '')) throw new DomainException('Selecione um município da UF escolhida ou deixe-o não informado.');
                        $data[$field] = null; continue;
                    }
                    if ($raw === '') { $data[$field] = null; if ($field === 'uf_id') $data['estado'] = null; if ($field === 'municipio_id') $data['cidade'] = null; continue; }
                    if (! is_string($raw) || ! ctype_digit($raw) || (int) $raw < 1) throw new DomainException('Selecione uma localização e período válidos.');
                    $item = $this->db->table($table)->where('id', (int) $raw)->get()->getRowArray();
                    if ($item === null || (! in_array($item['ativo'], [true, 1, '1', 't'], true) && (int) ($old[$field] ?? 0) !== (int) $raw)) throw new DomainException('Selecione opções ativas.');
                    if ($field === 'municipio_id' && (int) $item['uf_id'] !== (int) ($data['uf_id'] ?? 0)) throw new DomainException('O município deve pertencer à UF selecionada.');
                    $data[$field] = (int) $item['id'];
                    if ($field === 'uf_id') $data['estado'] = trim($item['sigla']);
                    if ($field === 'municipio_id') $data['cidade'] = $item['nome'];
                }
            } else {
                if (array_key_exists('cidade', $input) || array_key_exists('estado', $input)) throw new DomainException('Atualize a página para selecionar a UF e o município.');
                if ($id === null) { $data['cidade'] = null; $data['estado'] = null; }
            }
            $now = date('Y-m-d H:i:s');
            if ($id === null) {
                if (! $this->db->table('ocorrencias')->insert($data + ['status' => 'rascunho', 'user_id' => $actor->id, 'created_at' => $now, 'updated_at' => $now])) throw new RuntimeException('Não foi possível salvar o caso.');
                $id = (int) $this->db->insertID();
                $action = 'criado'; $comment = 'Ocorrência cadastrada.';
            } else {
                if (! $this->db->table('ocorrencias')->where('id', $id)->update($data + ['updated_at' => $now])) throw new RuntimeException('Não foi possível salvar o caso.');
                $labels = ['titulo' => 'título', 'descricao' => 'relato', 'data_ocorrencia' => 'data', 'hora_ocorrencia' => 'hora', 'periodo_dia_id' => 'período', 'tipo_violencia' => 'tipo anterior', 'subtipo' => 'subtipo', 'local_descricao' => 'local', 'bairro' => 'bairro', 'uf_id' => 'UF', 'municipio_id' => 'município', 'cidade' => 'cidade', 'estado' => 'estado', 'fontes' => 'fontes', 'prioridade' => 'prioridade'];
                $changed = [];
                foreach ($data as $field => $value) if ((string) ($old[$field] ?? '') !== (string) ($value ?? '')) $changed[] = $labels[$field] ?? $field;
                $action = 'caso_alterado'; $comment = $changed === [] ? 'Caso salvo sem alterações.' : 'Campos alterados: ' . implode(', ', $changed) . '.';
            }
            if (! $this->db->table('ocorrencia_revisoes')->insert(['ocorrencia_id' => $id, 'user_id' => $actor->id, 'acao' => $action, 'comentario' => $comment, 'created_at' => $now])) throw new RuntimeException('Não foi possível registrar a auditoria.');
            if (! $this->db->transStatus() || ! $this->db->transCommit()) throw new RuntimeException('Não foi possível concluir a operação.');
            return $id;
        } catch (Throwable $e) { $this->db->transRollback(); throw $e; }
    }
}
