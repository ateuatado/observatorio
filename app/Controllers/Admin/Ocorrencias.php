<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\OcorrenciaModel;
use App\Models\VitimaModel;
use App\Models\AgressorModel;
use App\Models\RevisaoModel;
use App\Services\Authorization\OccurrencePolicy;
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

        $ocorrencias = $query->paginate(15);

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

        return view('admin/ocorrencias/show', [
            'title'      => 'Ocorrência #' . $id . ' — OVPDH',
            'ocorrencia' => $ocorrencia,
            'vitimas'    => $victims,
            'violacoes' => $db->table('violacoes v')->select('v.id, v.conduta, t.nome AS tipo')->join('tipos_violencia t', 't.id = v.tipo_violencia_id', 'left')->where('v.ocorrencia_id', $id)->orderBy('v.id')->get()->getResultArray(),
            'agressores' => $this->agressorModel->getByOcorrencia($id),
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
        ]);
    }

    public function store()
    {
        $rules = [
            'titulo'         => 'required|min_length[5]|max_length[255]',
            'tipo_violencia' => 'required',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $id = $this->model->insert([
            'titulo'          => $this->request->getPost('titulo'),
            'descricao'       => $this->request->getPost('descricao'),
            'data_ocorrencia' => $this->request->getPost('data_ocorrencia') ?: null,
            'hora_ocorrencia' => $this->request->getPost('hora_ocorrencia') ?: null,
            'tipo_violencia'  => $this->request->getPost('tipo_violencia'),
            'subtipo'         => $this->request->getPost('subtipo') ?: null,
            'local_descricao' => $this->request->getPost('local_descricao'),
            'bairro'          => $this->request->getPost('bairro'),
            'cidade'          => $this->request->getPost('cidade') ?: 'Belo Horizonte',
            'estado'          => $this->request->getPost('estado') ?: 'MG',
            'fontes'          => $this->request->getPost('fontes'),
            'status'          => 'rascunho',
            'prioridade'      => $this->request->getPost('prioridade') ?: 'normal',
            'user_id'         => auth()->id(),
        ]);

        // Log revisão
        $this->revisaoModel->insert([
            'ocorrencia_id' => $id,
            'user_id'       => auth()->id(),
            'acao'          => 'criado',
            'status_novo'   => 'rascunho',
            'comentario'    => 'Ocorrência cadastrada.',
        ]);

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
        ]);
    }

    public function update(int $id)
    {
        $ocorrencia = $this->model->find($id);
        if (! $ocorrencia) throw new \CodeIgniter\Exceptions\PageNotFoundException();

        $this->model->update($id, [
            'titulo'          => $this->request->getPost('titulo'),
            'descricao'       => $this->request->getPost('descricao'),
            'data_ocorrencia' => $this->request->getPost('data_ocorrencia') ?: null,
            'hora_ocorrencia' => $this->request->getPost('hora_ocorrencia') ?: null,
            'tipo_violencia'  => $this->request->getPost('tipo_violencia'),
            'subtipo'         => $this->request->getPost('subtipo') ?: null,
            'local_descricao' => $this->request->getPost('local_descricao'),
            'bairro'          => $this->request->getPost('bairro'),
            'cidade'          => $this->request->getPost('cidade') ?: 'Belo Horizonte',
            'estado'          => $this->request->getPost('estado') ?: 'MG',
            'fontes'          => $this->request->getPost('fontes'),
            'prioridade'      => $this->request->getPost('prioridade') ?: 'normal',
        ]);

        return redirect()->to('/painel/ocorrencias/' . $id)->with('success', 'Ocorrência atualizada.');
    }

    public function updateStatus(int $id)
    {
        $ocorrencia = $this->model->find($id);
        if (! $ocorrencia) throw new \CodeIgniter\Exceptions\PageNotFoundException();

        $novoStatus = $this->request->getPost('status');
        $statusValidos = ['rascunho', 'em_revisao', 'aprovado', 'publicado', 'arquivado'];

        if (! in_array($novoStatus, $statusValidos)) {
            return redirect()->back()->with('error', 'Status inválido.');
        }

        $update = ['status' => $novoStatus];
        if ($novoStatus === 'publicado') {
            $update['publicado_em'] = date('Y-m-d H:i:s');
        }
        if (in_array($novoStatus, ['aprovado','publicado'])) {
            $update['revisor_id']  = auth()->id();
            $update['revisado_em'] = date('Y-m-d H:i:s');
        }

        $this->model->update($id, $update);

        $this->revisaoModel->insert([
            'ocorrencia_id'  => $id,
            'user_id'        => auth()->id(),
            'acao'           => $novoStatus,
            'status_anterior'=> $ocorrencia['status'],
            'status_novo'    => $novoStatus,
            'comentario'     => $this->request->getPost('comentario') ?: null,
        ]);

        return redirect()->to('/painel/ocorrencias/' . $id)
            ->with('success', 'Status atualizado para: ' . $novoStatus);
    }
}
