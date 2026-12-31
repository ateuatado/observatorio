<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\Ocorrencias\SourceAccess;
use App\Services\Ocorrencias\ViolationAttributionService;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;
use DomainException;

final class Atribuicoes extends BaseController
{
    public function form(int $caseId, int $violationId, ?int $id = null, ?array $submitted = null, ?string $error = null): string
    {
        $db = Database::connect();
        if ($db->table('violacoes')->where('id', $violationId)->where('ocorrencia_id', $caseId)->countAllResults() !== 1) throw PageNotFoundException::forPageNotFound();
        $relation = $id === null ? null : $db->table('violacao_atribuicoes')->where('id', $id)->where('ocorrencia_id', $caseId)->where('violacao_id', $violationId)->where('removido_em', null)->get()->getRowArray();
        if ($id !== null && $relation === null) throw PageNotFoundException::forPageNotFound();
        $victims = $db->table('vitima_violacoes x')->select('v.id')->join('vitimas v', 'v.id = x.vitima_id')->where('x.ocorrencia_id', $caseId)->where('x.violacao_id', $violationId)->where('x.removido_em', null)->orderBy('v.id')->get()->getResultArray();
        $agents = $db->table('agressor_violacoes x')->select('a.id, a.tipo_agente, a.orgao')->join('agressores a', 'a.id = x.agressor_id')->where('x.ocorrencia_id', $caseId)->where('x.violacao_id', $violationId)->where('x.removido_em', null)->orderBy('a.id')->get()->getResultArray();
        // Não carrega títulos de fontes restritas no formulário ou no depurador.
        $sources = $db->table('fonte_violacoes x')->select('f.id, f.restrita, CASE WHEN f.restrita = 0 THEN f.titulo ELSE NULL END AS titulo', false)->join('ocorrencia_fontes f', 'f.id = x.fonte_id')->where('x.ocorrencia_id', $caseId)->where('x.violacao_id', $violationId)->where('x.removido_em', null)->orderBy('f.id')->get()->getResultArray();
        $sources = array_values(array_filter($sources, static fn (array $source): bool => SourceAccess::allowed(auth()->user(), $source)));
        $links = []; $hidden = false;
        if ($id !== null) {
            $rows = $db->table('atribuicao_fontes af')->select('af.fonte_id, f.restrita')->join('ocorrencia_fontes f', 'f.id = af.fonte_id')->where('af.atribuicao_id', $id)->where('af.removido_em', null)->get()->getResultArray();
            foreach ($rows as $row) { if (SourceAccess::allowed(auth()->user(), $row)) $links[] = (int) $row['fonte_id']; else $hidden = true; }
        }
        if ($submitted !== null) $links = array_map('intval', is_array($submitted['fontes'] ?? null) ? $submitted['fontes'] : []);
        $this->response->setHeader('Cache-Control', 'no-store, private');
        return view('admin/ocorrencias/atribuicao_form', ['title' => 'Relação — OVPDH', 'caseId' => $caseId, 'violationId' => $violationId, 'id' => $id, 'relation' => $relation, 'victims' => $victims, 'agents' => $agents, 'sources' => $sources, 'links' => $links, 'hidden' => $hidden, 'submitted' => $submitted ?? [], 'error' => $error]);
    }

    public function save(int $caseId, int $violationId, ?int $id = null)
    {
        try {
            (new ViolationAttributionService(Database::connect()))->save(auth()->user(), $caseId, $violationId, $id, $this->request->getPost());
            return redirect()->to('/painel/ocorrencias/' . $caseId . '/violacoes/' . $violationId)->with('success', 'Relação registrada na violação.');
        } catch (DomainException $e) {
            $this->response->setStatusCode(422);
            return $this->form($caseId, $violationId, $id, $this->request->getPost(), $e->getMessage());
        }
    }

    public function remove(int $caseId, int $violationId, int $id)
    {
        try {
            (new ViolationAttributionService(Database::connect()))->remove(auth()->user(), $caseId, $violationId, $id);
            return redirect()->to('/painel/ocorrencias/' . $caseId . '/violacoes/' . $violationId)->with('success', 'Relação desfeita; histórico preservado.');
        } catch (DomainException $e) {
            return redirect()->to('/painel/ocorrencias/' . $caseId . '/violacoes/' . $violationId)->with('error', $e->getMessage());
        }
    }
}
