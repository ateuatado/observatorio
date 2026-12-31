<?php

namespace App\Models;

use CodeIgniter\Model;

class OcorrenciaModel extends Model
{
    protected $table            = 'ocorrencias';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;

    protected $allowedFields = [
        'titulo', 'descricao', 'data_ocorrencia', 'hora_ocorrencia',
        'tipo_violencia', 'subtipo', 'local_descricao', 'bairro',
        'cidade', 'estado', 'latitude', 'longitude', 'fontes',
        'evidencias', 'status', 'prioridade', 'user_id', 'revisor_id',
        'revisado_em', 'publicado_em',
    ];

    protected $validationRules = [
        'titulo'         => 'required|min_length[5]|max_length[255]',
        'tipo_violencia' => 'permit_empty|max_length[100]',
        'data_ocorrencia'=> 'permit_empty|valid_date',
    ];

    protected $validationMessages = [
        'titulo' => [
            'required'   => 'O título é obrigatório.',
            'min_length' => 'O título deve ter pelo menos 5 caracteres.',
        ],
        'tipo_violencia' => [
            'required' => 'O tipo de violência é obrigatório.',
        ],
    ];

    public function getComVitimas(int $id): ?array
    {
        return $this->db->table('ocorrencias o')
            ->select("o.*, STRING_AGG(v.nome, ', ' ORDER BY v.nome) AS nomes_vitimas", false)
            ->join('vitimas v', 'v.ocorrencia_id = o.id', 'left')
            ->where('o.id', $id)
            ->where('o.deleted_at IS NULL')
            ->groupBy('o.id')
            ->get()->getRowArray();
    }

    public function getPublicadas(int $limit = 10, int $offset = 0): array
    {
        return $this->where('status', 'publicado')
            ->orderBy('data_ocorrencia', 'DESC')
            ->findAll($limit, $offset);
    }

    public function countByStatus(): array
    {
        $results = $this->db->table('ocorrencias')
            ->select('status, COUNT(*) as total')
            ->whereNotIn('status', ['arquivado'])
            ->where('deleted_at IS NULL')
            ->groupBy('status')
            ->get()->getResultArray();

        $counts = ['rascunho' => 0, 'em_revisao' => 0, 'aprovado' => 0, 'publicado' => 0];
        foreach ($results as $r) {
            $counts[$r['status']] = (int)$r['total'];
        }
        return $counts;
    }

    public function countByTipo(): array
    {
        return $this->db->query("SELECT tipo_violencia, COUNT(*) AS total FROM (
            SELECT DISTINCT o.id, t.nome AS tipo_violencia FROM ocorrencias o
            JOIN violacoes v ON v.ocorrencia_id = o.id JOIN tipos_violencia t ON t.id = v.tipo_violencia_id
            WHERE o.status = 'publicado' AND o.deleted_at IS NULL
            UNION ALL
            SELECT o.id, o.tipo_violencia FROM ocorrencias o
            WHERE o.status = 'publicado' AND o.deleted_at IS NULL AND o.tipo_violencia IS NOT NULL AND btrim(o.tipo_violencia) <> ''
            AND NOT EXISTS (SELECT 1 FROM violacoes v WHERE v.ocorrencia_id = o.id AND v.tipo_violencia_id IS NOT NULL)
        ) AS classificacoes GROUP BY tipo_violencia ORDER BY total DESC, tipo_violencia")->getResultArray();
    }

    /** Resume as violações detalhadas; preserva a classificação antiga quando ainda não há violação classificada. */
    public function comResumoViolacoes(array $casos): array
    {
        if ($casos === []) return [];
        $ids = array_map(static fn (array $caso): int => (int) $caso['id'], $casos);
        $rows = $this->db->table('violacoes v')->distinct()->select('v.ocorrencia_id, t.nome')
            ->join('tipos_violencia t', 't.id = v.tipo_violencia_id')->whereIn('v.ocorrencia_id', $ids)
            ->orderBy('t.nome')->get()->getResultArray();
        $nomes = [];
        foreach ($rows as $row) $nomes[(int) $row['ocorrencia_id']][] = $row['nome'];
        foreach ($casos as &$caso) $caso['classificacao_resumo'] = isset($nomes[(int) $caso['id']]) ? implode(', ', $nomes[(int) $caso['id']]) : ($caso['tipo_violencia'] ?: 'Não informada');
        unset($caso);
        return $casos;
    }

    public function countByMes(int $meses = 12): array
    {
        return $this->db->table('ocorrencias')
            ->select("TO_CHAR(data_ocorrencia, 'YYYY-MM') AS mes, COUNT(*) AS total", false)
            ->where('data_ocorrencia >=', date('Y-m-d', strtotime("-{$meses} months")))
            ->where('deleted_at IS NULL')
            ->groupBy("TO_CHAR(data_ocorrencia, 'YYYY-MM')", false)
            ->orderBy('mes', 'ASC')
            ->get()->getResultArray();
    }
}
