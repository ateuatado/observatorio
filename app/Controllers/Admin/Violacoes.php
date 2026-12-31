<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\Ocorrencias\ViolationFormService;
use App\Services\Ocorrencias\SourceAccess;
use App\Services\Authorization\OccurrencePolicy;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;
use Config\ViolationCatalogs;
use Config\Permissions;
use DomainException;

final class Violacoes extends BaseController
{
    public function show(int $caseId, int $id): string
    {
        $db = Database::connect();
        $item = $db->table('violacoes v')->select('v.*, t.nome AS tipo, c.nome AS classe, j.nome AS juridico, j.artigo')->join('tipos_violencia t', 't.id = v.tipo_violencia_id', 'left')->join('classes_juridicas c', 'c.id = v.classe_juridica_id', 'left')->join('tipos_juridicos j', 'j.id = v.tipo_juridico_id', 'left')->where('v.ocorrencia_id', $caseId)->where('v.id', $id)->get()->getRowArray();
        if ($item === null) throw PageNotFoundException::forPageNotFound();
        $meios = $db->table('violacao_meios_instrumentos x')->select('m.nome')->join('meios_instrumentos m', 'm.id = x.meio_instrumento_id')->where('x.violacao_id', $id)->orderBy('m.nome')->get()->getResultArray();
        $corpo = $db->table('violacao_lesoes_corpo x')->select('c.nome')->join('lesoes_corpo c', 'c.id = x.lesao_corpo_id')->where('x.violacao_id', $id)->orderBy('c.nome')->get()->getResultArray();
        $case = $db->table('ocorrencias')->select('id, user_id, status')->where('id', $caseId)->where('deleted_at', null)->get()->getRowArray();
        if ($case === null) throw PageNotFoundException::forPageNotFound();
        $assignments = $db->tableExists('ocorrencia_atribuicoes') ? array_map(static fn (array $row): int => (int) $row['user_id'], $db->table('ocorrencia_atribuicoes')->select('user_id')->where('ocorrencia_id', $caseId)->where('fim_em', null)->get()->getResultArray()) : [];
        $permissions = auth()->user()->can(Permissions::OCORRENCIAS_EDITAR) ? [Permissions::OCORRENCIAS_EDITAR] : [];
        $canEdit = (new OccurrencePolicy())->decide((int) auth()->id(), $permissions, $case, OccurrencePolicy::EDIT, $assignments)['allowed'];
        $relations = $db->table('violacao_atribuicoes r')->select('r.id, r.vitima_id, r.agressor_id, a.tipo_agente, a.orgao')->join('agressores a', 'a.id = r.agressor_id')->where('r.ocorrencia_id', $caseId)->where('r.violacao_id', $id)->where('r.removido_em', null)->orderBy('r.id')->get()->getResultArray();
        $sourceLinks = [];
        if ($relations !== []) {
            $relationIds = array_map(static fn (array $row): int => (int) $row['id'], $relations);
            $rows = $db->table('atribuicao_fontes af')->select('af.atribuicao_id, f.id, f.restrita')->join('ocorrencia_fontes f', 'f.id = af.fonte_id')->whereIn('af.atribuicao_id', $relationIds)->where('af.removido_em', null)->orderBy('f.id')->get()->getResultArray();
            foreach ($rows as $row) $sourceLinks[(int) $row['atribuicao_id']][] = ['id' => (int) $row['id'], 'allowed' => SourceAccess::allowed(auth()->user(), $row)];
        }
        $this->response->setHeader('Cache-Control', 'no-store, private');
        $links = (new \App\Services\Ocorrencias\ViolationLinkSummary($db))->forCase($caseId)[$id] ?? ['vitimas' => 0, 'agentes' => 0, 'fontes' => 0];
        return view('admin/ocorrencias/violacao_show', ['title' => 'Violação — OVPDH', 'caseId' => $caseId, 'item' => $item, 'meios' => $meios, 'corpo' => $corpo, 'relations' => $relations, 'sourceLinks' => $sourceLinks, 'canEdit' => $canEdit, 'links' => $links]);
    }

    public function form(int $caseId, ?int $id = null, ?array $submitted = null, ?string $error = null): string
    {
        $db = Database::connect();
        $violation = $id === null ? [] : $db->table('violacoes')->where('ocorrencia_id', $caseId)->where('id', $id)->get()->getRowArray();
        if ($violation === null) throw PageNotFoundException::forPageNotFound();
        $selected = $id === null ? ['meios' => [], 'corpo' => []] : (new ViolationFormService($db))->selected($id);
        if ($submitted !== null) {
            foreach (['tipo_violencia_id', 'conduta_id', 'classe_juridica_id', 'tipo_juridico_id', 'justificativa', 'observacoes'] as $field) if (isset($submitted[$field]) && is_string($submitted[$field])) $violation[$field] = mb_substr($submitted[$field], 0, 10000);
            foreach (['meios', 'corpo'] as $field) $selected[$field] = array_map('intval', is_array($submitted[$field] ?? null) ? $submitted[$field] : []);
        }
        $choices = [];
        foreach (ViolationCatalogs::DEFINITIONS as $table => $definition) $choices[$table] = $db->table($table)->orderBy('nome')->get()->getResultArray();
        $this->response->setHeader('Cache-Control', 'no-store, private');
        return view('admin/ocorrencias/violacao_form', ['title' => 'Violação — OVPDH', 'caseId' => $caseId, 'id' => $id, 'violation' => $violation, 'selected' => $selected, 'choices' => $choices, 'error' => $error]);
    }

    public function save(int $caseId, ?int $id = null)
    {
        try {
            (new ViolationFormService(Database::connect()))->save(auth()->user(), $caseId, $id, $this->request->getPost());
            return redirect()->to('/painel/ocorrencias/' . $caseId)->with('success', 'Violação salva no caso.');
        } catch (DomainException $e) {
            $this->response->setStatusCode(422);
            return $this->form($caseId, $id, $this->request->getPost(), $e->getMessage());
        }
    }
}
