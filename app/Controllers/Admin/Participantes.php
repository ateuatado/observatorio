<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;
use RuntimeException;

/** Dados da participação no caso, sem confirmação de identidade. */
final class Participantes extends BaseController
{
    private const TIPOS = [
        'vitimas' => ['tabela' => 'vitimas', 'rotulo' => 'vítima', 'campos' => [
            'genero' => ['Gênero', 50], 'raca_etnia' => ['Raça/cor', 50],
            'condicao_social' => ['Condição social', 100], 'desfecho' => ['Desfecho', 100],
        ]],
        'agentes' => ['tabela' => 'agressores', 'rotulo' => 'agente ou instituição', 'campos' => [
            'tipo_agente' => ['Tipo de agente', 100], 'orgao' => ['Órgão ou corporação', 150],
            'batalhao' => ['Unidade ou batalhão', 100], 'posto' => ['Cargo ou função', 100],
        ]],
    ];

    public function form(int $ocorrenciaId, string $tipo, ?int $id = null): string
    {
        $config = $this->configuracao($tipo);
        $participante = $id === null ? [] : $this->encontrar($config['tabela'], $ocorrenciaId, $id);

        return view('admin/ocorrencias/participante', [
            'title' => 'Participante — OVPDH', 'ocorrenciaId' => $ocorrenciaId,
            'tipo' => $tipo, 'config' => $config, 'participante' => $participante, 'id' => $id,
        ]);
    }

    public function save(int $ocorrenciaId, string $tipo, ?int $id = null)
    {
        $config = $this->configuracao($tipo);
        $dados = [];
        foreach ($config['campos'] as $campo => [$rotulo, $limite]) {
            $valor = $this->request->getPost($campo);
            if ($valor !== null && ! is_string($valor)) {
                return redirect()->back()->withInput()->with('error', 'Confira os dados informados.');
            }
            $valor = trim($valor ?? '');
            if (mb_strlen($valor) > $limite) {
                return redirect()->back()->withInput()->with('error', "O campo {$rotulo} excede {$limite} caracteres.");
            }
            $dados[$campo] = $valor === '' ? null : $valor;
        }
        $db = Database::connect();
        $db->transBegin();
        try {
            $ocorrencia = $db->query('SELECT status FROM ocorrencias WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$ocorrenciaId])->getRowArray();
            if ($ocorrencia === null || ! in_array($ocorrencia['status'], ['rascunho', 'rejeitado'], true)) {
                throw PageNotFoundException::forPageNotFound();
            }
            if ($id !== null) {
                $this->encontrar($config['tabela'], $ocorrenciaId, $id);
                $ok = $db->table($config['tabela'])->where('id', $id)->where('ocorrencia_id', $ocorrenciaId)->update($dados + ['updated_at' => date('Y-m-d H:i:s')]);
            } else {
                $ok = $db->table($config['tabela'])->insert($dados + ['ocorrencia_id' => $ocorrenciaId, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
                $id = (int) $db->insertID();
            }
            if (! $ok || ! $db->table('ocorrencia_revisoes')->insert([
                'ocorrencia_id' => $ocorrenciaId, 'user_id' => auth()->id(),
                'acao' => $tipo === 'vitimas' ? 'vitima_alterada' : 'agente_alterado',
                'comentario' => 'Registro #' . $id . ' salvo.', 'created_at' => date('Y-m-d H:i:s'),
            ])) {
                throw new RuntimeException('Não foi possível salvar o participante e sua auditoria.');
            }
            if (! $db->transCommit()) {
                throw new RuntimeException('Não foi possível concluir o registro.');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
        return redirect()->to('/painel/ocorrencias/' . $ocorrenciaId)->with('success', 'Participante salvo no caso.');
    }

    private function configuracao(string $tipo): array
    {
        return self::TIPOS[$tipo] ?? throw PageNotFoundException::forPageNotFound();
    }

    private function encontrar(string $tabela, int $ocorrenciaId, int $id): array
    {
        return Database::connect()->table($tabela)->where('ocorrencia_id', $ocorrenciaId)->where('id', $id)->get()->getRowArray()
            ?? throw PageNotFoundException::forPageNotFound();
    }
}
