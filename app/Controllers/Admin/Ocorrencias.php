<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\OcorrenciaModel;
use App\Models\VitimaModel;
use App\Models\AgressorModel;
use App\Models\RevisaoModel;
use App\Services\Authorization\OccurrencePolicy;
use App\Services\Ocorrencias\CaseFormService;
use App\Services\Ocorrencias\SourceAccess;
use Config\Permissions;

class Ocorrencias extends BaseController
{
    protected OcorrenciaModel $model;
    protected VitimaModel     $vitimaModel;
    protected AgressorModel   $agressorModel;
    protected RevisaoModel    $revisaoModel;

    public function __construct()
    {
        $this->model         = new OcorrenciaModel();
        $this->vitimaModel   = new VitimaModel();
        $this->agressorModel = new AgressorModel();
        $this->revisaoModel  = new RevisaoModel();
    }

    public function index(): string
    {
        $user = auth()->user();
        $query = $this->model->orderBy('created_at', 'DESC');

        // Voluntários veem apenas as próprias
        if (! $user->can('ocorrencias.view_all')) {
            $query->where('user_id', $user->id);
        }

        $status = $this->request->getGet('status');
        if ($status && in_array($status, ['rascunho','em_revisao','aprovado','publicado'])) {
            $query->where('status', $status);
        }

        $ocorrencias = $this->model->comResumoViolacoes($query->paginate(15));

        return view('admin/ocorrencias/index', [
            'title'       => 'Ocorrências — OVPDH',
            'ocorrencias' => $ocorrencias,
            'pager'       => $this->model->pager,
            'statusAtual' => $status,
            'user'        => $user,
        ]);
    }

    public function show(int $id): string
    {
        $ocorrencia = $this->model->find($id);
        if (! $ocorrencia) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException();
        }

        $db = db_connect();
        $atribuicoes = $db->tableExists('ocorrencia_atribuicoes')
            ? array_map(static fn (array $row): int => (int) $row['user_id'], $db->table('ocorrencia_atribuicoes')->select('user_id')->where('ocorrencia_id', $id)->where('fim_em', null)->get()->getResultArray())
            : [];
        $permissions = auth()->user()->can(Permissions::OCORRENCIAS_EDITAR) ? [Permissions::OCORRENCIAS_EDITAR] : [];
        $podeEditar = (new OccurrencePolicy())->decide((int) auth()->id(), $permissions, $ocorrencia, OccurrencePolicy::EDIT, $atribuicoes)['allowed'];
        $ator = auth()->user();
        $podeIdentificar = $db->tableExists('pessoa_participacoes')
            && (! CI_DEBUG || ENVIRONMENT === 'testing')
            && (int) ($ocorrencia['user_id'] ?? 0) !== (int) $ator->id
            && $ator->can(Permissions::OCORRENCIAS_REVISAR)
            && $ator->can(Permissions::OCORRENCIAS_LER_RESTRITAS)
            && $ator->can(Permissions::OCORRENCIAS_CONSULTAR_TODAS);
        $identificacoes = ['vitimas' => [], 'agentes' => []];
        if ($db->tableExists('pessoa_participacoes')) {
            foreach ($db->table('pessoa_participacoes')->select('vitima_id, agressor_id')->where('ocorrencia_id', $id)->where('desfeito_em', null)->get()->getResultArray() as $link) {
                if ($link['vitima_id'] !== null) $identificacoes['vitimas'][(int) $link['vitima_id']] = true;
                if ($link['agressor_id'] !== null) $identificacoes['agentes'][(int) $link['agressor_id']] = true;
            }
        }
        // Dados de identificação e idade exata são exibidos somente na seção restrita auditada.
        $victimQuery = $db->table('vitimas v')->select('v.id, v.ocorrencia_id, v.condicao_social, v.desfecho');
        if ($db->fieldExists('genero_id', 'vitimas')) {
            $victimQuery->select('COALESCE(g.nome, v.genero) AS genero, COALESCE(r.nome, v.raca_etnia) AS raca_etnia', false)
                ->join('generos g', 'g.id = v.genero_id', 'left')->join('racas_cores r', 'r.id = v.raca_cor_id', 'left');
        } else {
            $victimQuery->select('v.genero, v.raca_etnia');
        }
        $victims = $victimQuery->where('v.ocorrencia_id', $id)->get()->getResultArray();
        $ocorrencia = $this->model->comResumoViolacoes([$ocorrencia])[0];
        $periodo = empty($ocorrencia['periodo_dia_id']) ? null : $db->table('periodos_dia')->select('nome')->where('id', $ocorrencia['periodo_dia_id'])->get()->getRow('nome');
        // Não carrega títulos de fontes restritas na tela geral nem no depurador.
        $sources = $db->table('ocorrencia_fontes')->select('id, restrita, CASE WHEN restrita = 0 THEN titulo ELSE NULL END AS titulo', false)->where('ocorrencia_id', $id)->orderBy('id')->get()->getResultArray();

        $violations = $db->table('violacoes v')->select('v.id, v.conduta, t.nome AS tipo')->join('tipos_violencia t', 't.id = v.tipo_violencia_id', 'left')->where('v.ocorrencia_id', $id)->orderBy('v.id')->get()->getResultArray();
        $agents = $this->agressorModel->getByOcorrencia($id);
        $checklist = \App\Services\Ocorrencias\CaseChecklist::evaluate($ocorrencia, $violations, $victims, $agents, $sources);
        $links = (new \App\Services\Ocorrencias\ViolationLinkSummary($db))->forCase($id);
        $reviewIssues = (new \App\Services\Ocorrencias\EvaluateOccurrenceCompleteness())->forReview($ocorrencia, $violations, $victims, $sources, $links);

        return view('admin/ocorrencias/show', [
            'title'      => 'Ocorrência #' . $id . ' — OVPDH',
            'ocorrencia' => $ocorrencia,
            'periodo' => $periodo,
            'fontesEstruturadas' => $sources,
            'podeLerFontesRestritas' => SourceAccess::canReadRestricted($ator),
            'vitimas'    => $victims,
            'violacoes' => $violations,
            'resumoVinculos' => $links,
            'agressores' => $agents,
            'conferencia' => $checklist,
            'pendenciasCuradoria' => $reviewIssues,
            'revisoes'   => $this->revisaoModel->getByOcorrencia($id),
            'user'       => auth()->user(),
            'podeEditar' => $podeEditar,
            'podeIdentificar' => $podeIdentificar,
            'identificacoes' => $identificacoes,
        ]);
    }

    public function create(): string
    {
        return view('admin/ocorrencias/create', [
            'title' => 'Nova Ocorrência — OVPDH',
            'user'  => auth()->user(),
            'catalogos' => $this->caseCatalogs(),
        ]);
    }

    public function store()
    {
        try { $id = (new CaseFormService(db_connect()))->save(auth()->user(), null, $this->request->getPost()); }
        catch (\DomainException $e) { return redirect()->back()->withInput()->with('errors', [$e->getMessage()]); }

        return redirect()->to('/painel/ocorrencias/' . $id)
            ->with('success', 'Ocorrência cadastrada com sucesso! Status: Rascunho.');
    }

    public function edit(int $id): string
    {
        $ocorrencia = $this->model->find($id);
        if (! $ocorrencia) throw new \CodeIgniter\Exceptions\PageNotFoundException();

        return view('admin/ocorrencias/edit', [
            'title'      => 'Editar Ocorrência #' . $id,
            'ocorrencia' => $ocorrencia,
            'user'       => auth()->user(),
            'catalogos'  => $this->caseCatalogs(),
        ]);
    }

    public function update(int $id)
    {
        $ocorrencia = $this->model->find($id);
        if (! $ocorrencia) throw new \CodeIgniter\Exceptions\PageNotFoundException();

        try { (new CaseFormService(db_connect()))->save(auth()->user(), $id, $this->request->getPost()); }
        catch (\DomainException $e) { return redirect()->back()->withInput()->with('errors', [$e->getMessage()]); }

        return redirect()->to('/painel/ocorrencias/' . $id)->with('success', 'Ocorrência atualizada.');
    }

    private function caseCatalogs(): array
    {
        $db = db_connect(); $result = [];
        foreach (['ufs', 'municipios', 'periodos_dia'] as $table) $result[$table] = $db->table($table)->orderBy('nome')->get()->getResultArray();
        return $result;
    }

    public function updateStatus(int $id)
    {
        $ocorrencia = $this->model->find($id);
        if (! $ocorrencia) throw new \CodeIgniter\Exceptions\PageNotFoundException();

        return redirect()->to('/painel/ocorrencias/' . $id)
            ->with('error', 'A alteração direta de status está indisponível enquanto o fluxo de curadoria é concluído.');
    }
}
