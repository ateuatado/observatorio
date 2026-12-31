<?php

declare(strict_types=1);

namespace App\Services\Ocorrencias;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use RuntimeException;
use Throwable;

final class PublicDraftService
{
    public function __construct(private readonly BaseConnection $db) {}

    public function save(object $actor, int $id, array $input): void
    {
        $summary = $input['resumo_publico'] ?? '';
        $location = $input['localizacao_publica_tipo'] ?? '';
        if (! is_string($summary) || mb_strlen($summary) > 10000 || ! is_string($location) || ! in_array($location, ['', 'municipio', 'bairro', 'area'], true)) throw new DomainException('Confira o resumo e a opção de localização.');
        if (! $this->db->transBegin()) throw new RuntimeException('Não foi possível iniciar a operação.');
        try {
            $case = $this->db->query('SELECT status FROM ocorrencias WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$id])->getRowArray();
            if ($case === null || ! in_array($case['status'], ['rascunho', 'rejeitado'], true)) throw new DomainException('Este caso não pode ser alterado.');
            if (! $this->db->table('ocorrencias')->where('id', $id)->update(['resumo_publico' => trim($summary) === '' ? null : trim($summary), 'localizacao_publica_tipo' => $location === '' ? null : $location, 'updated_at' => date('Y-m-d H:i:s')])) throw new RuntimeException('Não foi possível salvar a preparação pública.');
            if (! $this->db->table('ocorrencia_revisoes')->insert(['ocorrencia_id' => $id, 'user_id' => $actor->id, 'acao' => 'preparacao_publica_alterada', 'comentario' => 'Preparação pública atualizada.', 'created_at' => date('Y-m-d H:i:s')])) throw new RuntimeException('Não foi possível registrar a alteração.');
            if (! $this->db->transStatus() || ! $this->db->transCommit()) throw new RuntimeException('Não foi possível concluir a operação.');
        } catch (Throwable $e) { $this->db->transRollback(); throw $e; }
    }
}
