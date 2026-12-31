<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;

final class PrivacidadeCaso extends BaseController
{
    public function show(int $id): string
    {
        $db = db_connect();
        $case = $db->table('ocorrencias')->select("id, status, CASE WHEN resumo_publico IS NOT NULL AND btrim(resumo_publico) <> '' THEN 1 ELSE 0 END AS tem_resumo, CASE WHEN localizacao_publica_tipo IS NOT NULL THEN 1 ELSE 0 END AS tem_localizacao", false)->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($case === null) throw PageNotFoundException::forPageNotFound();
        // Conta as fontes sem ler os nomes ou o conteúdo das fontes restritas.
        $rows = $db->table('ocorrencia_fontes')->select('restrita, COUNT(*) AS total', false)->where('ocorrencia_id', $id)->groupBy('restrita')->get()->getResultArray();
        $counts = ['interna' => 0, 'restrita' => 0];
        foreach ($rows as $row) $counts[(int) $row['restrita'] === 1 ? 'restrita' : 'interna'] = (int) $row['total'];
        $this->response->setHeader('Cache-Control', 'no-store, private');
        return view('admin/ocorrencias/privacidade_caso', ['title' => 'Privacidade — OVPDH', 'case' => $case, 'counts' => $counts]);
    }
}
