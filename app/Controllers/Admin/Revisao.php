<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\OcorrenciaModel;
use App\Models\VitimaModel;
use App\Models\AgressorModel;
use App\Models\RevisaoModel;

class Revisao extends BaseController
{
    protected OcorrenciaModel $model;
    protected RevisaoModel    $revisaoModel;

    public function __construct()
    {
        $this->model       = new OcorrenciaModel();
        $this->revisaoModel = new RevisaoModel();
    }

    public function index(): string
    {
        $pendentes = $this->model->comResumoViolacoes($this->model
            ->where('status', 'em_revisao')
            ->orderBy('created_at', 'ASC')
            ->findAll());

        return view('admin/revisao/index', [
            'title'     => 'Fila de Revisão — OVPDH',
            'pendentes' => $pendentes,
            'user'      => auth()->user(),
        ]);
    }

    public function show(int $id): string
    {
        $ocorrencia = $this->model->find($id);
        if (! $ocorrencia) throw new \CodeIgniter\Exceptions\PageNotFoundException();
        $ocorrencia = $this->model->comResumoViolacoes([$ocorrencia])[0];

        return view('admin/revisao/show', [
            'title'      => 'Revisão #' . $id . ' — OVPDH',
            'ocorrencia' => $ocorrencia,
            'vitimas'    => (new VitimaModel())->getByOcorrencia($id),
            'agressores' => (new AgressorModel())->getByOcorrencia($id),
            'historico'  => $this->revisaoModel->getByOcorrencia($id),
            'user'       => auth()->user(),
        ]);
    }

    public function acao(int $id)
    {
        $ocorrencia = $this->model->find($id);
        if (! $ocorrencia) throw new \CodeIgniter\Exceptions\PageNotFoundException();

        if ($this->request->getPost('acao') !== 'rejeitar') {
            return redirect()->back()->with('error', 'Aprovação e publicação estão indisponíveis até a conclusão das verificações de curadoria e privacidade.');
        }
        $comment = $this->request->getPost('comentario');
        if (! is_string($comment) || trim($comment) === '' || mb_strlen($comment) > 5000) {
            return redirect()->back()->with('error', 'Informe uma justificativa de até 5.000 caracteres para devolver o caso.');
        }

        $db = db_connect();
        if (! $db->transBegin()) throw new \RuntimeException('Não foi possível iniciar a operação.');
        try {
            $case = $db->query('SELECT status FROM ocorrencias WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$id])->getRowArray();
            if ($case === null || $case['status'] !== 'em_revisao') {
                $db->transRollback();
                return redirect()->back()->with('error', 'Somente casos em revisão podem ser devolvidos para correção.');
            }
            if (! $db->table('ocorrencias')->where('id', $id)->update(['status' => 'rascunho', 'revisor_id' => auth()->id(), 'revisado_em' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')])
                || ! $db->table('ocorrencia_revisoes')->insert(['ocorrencia_id' => $id, 'user_id' => auth()->id(), 'acao' => 'rejeitar', 'status_anterior' => 'em_revisao', 'status_novo' => 'rascunho', 'comentario' => trim($comment), 'created_at' => date('Y-m-d H:i:s')])
                || ! $db->transStatus() || ! $db->transCommit()) throw new \RuntimeException('Não foi possível devolver o caso.');
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
        return redirect()->to('/painel/revisao')->with('success', 'Caso devolvido para correção.');
    }
}
