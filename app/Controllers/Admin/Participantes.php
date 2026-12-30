<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\Identificacao\VictimRestrictedProfile;
use App\Services\Identificacao\AgentRestrictedProfile;
use App\Services\Ocorrencias\AgentFormService;
use App\Services\Ocorrencias\VictimFormService;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;
use Config\Permissions;
use Config\Services;
use Config\VictimCatalogs;
use DomainException;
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

    public function form(int $ocorrenciaId, string $tipo, ?int $id = null, ?array $submitted = null, ?string $formError = null): string
    {
        $config = $this->configuracao($tipo);
        if ($tipo === 'agentes' && Database::connect()->tableExists('agressor_perfil_restrito')) {
            $db = Database::connect();
            $participante = $id === null ? [] : $this->encontrar('agressores', $ocorrenciaId, $id);
            $profile = []; $protected = false; $message = null;
            if (auth()->user()->can(Permissions::USUARIOS_GERENCIAR) && ! VictimRestrictedProfile::authorized(auth()->user())) $message = 'Os dados restritos ficam indisponíveis enquanto a depuração estiver ativa.';
            if (VictimRestrictedProfile::authorized(auth()->user())) {
                try {
                    $service = new AgentRestrictedProfile($db, Services::encrypter());
                    $profile = $id === null ? [] : $service->read(auth()->user(), $ocorrenciaId, $id);
                    $protected = true;
                } catch (\CodeIgniter\Encryption\Exceptions\EncryptionException $e) {
                    $message = 'Os dados restritos estão indisponíveis. Verifique a configuração de proteção deste ambiente.';
                }
            }
            if ($submitted !== null) {
                foreach (['tipo_agente', 'posto', 'instituicao_classe_id', 'instituicao_tipo_id'] as $field) if (isset($submitted[$field]) && is_string($submitted[$field])) $participante[$field] = $submitted[$field];
                if ($protected && ($submitted['perfil_restrito'] ?? '') === '1') foreach (AgentRestrictedProfile::FIELDS as $field => $limit) if (isset($submitted[$field]) && is_string($submitted[$field])) $profile[$field] = mb_substr($submitted[$field], 0, $limit);
            }
            $violations = $db->table('violacoes v')->select('v.id, v.conduta, t.nome AS tipo')->join('tipos_violencia t', 't.id = v.tipo_violencia_id', 'left')->where('v.ocorrencia_id', $ocorrenciaId)->orderBy('v.id')->get()->getResultArray();
            $linked = $id === null ? [] : array_map(static fn (array $row): int => (int) $row['violacao_id'], $db->table('agressor_violacoes')->select('violacao_id')->where('agressor_id', $id)->where('ocorrencia_id', $ocorrenciaId)->where('removido_em', null)->get()->getResultArray());
            if ($submitted !== null && ($submitted['violacoes_presentes'] ?? '') === '1') $linked = array_map('intval', is_array($submitted['violacoes'] ?? null) ? $submitted['violacoes'] : []);
            $this->response->setHeader('Cache-Control', 'no-store, private');
            return view('admin/ocorrencias/agente_form', ['title' => 'Agente — OVPDH', 'ocorrenciaId' => $ocorrenciaId, 'id' => $id, 'participante' => $participante, 'profile' => $profile, 'protected' => $protected, 'message' => $message, 'formError' => $formError, 'classes' => $db->table('instituicao_classes')->orderBy('nome')->get()->getResultArray(), 'unidades' => $db->table('instituicao_tipos')->orderBy('nome')->get()->getResultArray(), 'violations' => $violations, 'linked' => $linked]);
        }
        if ($tipo === 'vitimas' && Database::connect()->tableExists('vitima_perfil_restrito')) {
            $db = Database::connect();
            $participante = $id === null ? [] : $db->table('vitimas')
                ->select('id, ocorrencia_id, tipo_entidade_id, raca_cor_id, genero_id, escolaridade_id, genero, raca_etnia, escolaridade, condicao_social, desfecho')
                ->where('ocorrencia_id', $ocorrenciaId)->where('id', $id)->get()->getRowArray();
            if ($participante === null) throw PageNotFoundException::forPageNotFound();
            $profile = [];
            $protected = false;
            $message = null;
            if (auth()->user()->can(Permissions::USUARIOS_GERENCIAR) && ! VictimRestrictedProfile::authorized(auth()->user())) {
                $message = 'Os dados restritos ficam indisponíveis enquanto a depuração estiver ativa.';
            }
            if (VictimRestrictedProfile::authorized(auth()->user())) {
                try {
                    $service = new VictimRestrictedProfile($db, Services::encrypter());
                    $profile = $id === null ? [] : $service->read(auth()->user(), $ocorrenciaId, $id);
                    $protected = true;
                } catch (\CodeIgniter\Encryption\Exceptions\EncryptionException $e) {
                    $message = 'Os dados restritos estão indisponíveis. Verifique a configuração de proteção deste ambiente.';
                }
            }
            if ($submitted !== null) {
                foreach (array_keys(VictimCatalogs::PUBLIC_FIELDS) as $field) {
                    if (isset($submitted[$field]) && is_string($submitted[$field])) {
                        $participante[$field] = $submitted[$field] === 'legado' ? null : $submitted[$field];
                        $legacyField = ['genero_id' => 'genero', 'raca_cor_id' => 'raca_etnia', 'escolaridade_id' => 'escolaridade'][$field] ?? null;
                        if ($submitted[$field] === '' && $legacyField !== null) $participante[$legacyField] = '';
                    }
                }
                foreach (['condicao_social', 'desfecho'] as $field) {
                    if (isset($submitted[$field]) && is_string($submitted[$field])) $participante[$field] = mb_substr($submitted[$field], 0, 100);
                }
                if ($protected && ($submitted['perfil_restrito'] ?? '') === '1') {
                    foreach (array_keys(VictimRestrictedProfile::TEXT_FIELDS + VictimCatalogs::RESTRICTED_FIELDS) as $field) {
                        if (isset($submitted[$field]) && is_string($submitted[$field])) $profile[$field] = $field === 'ocupacao_id' && $submitted[$field] === 'legado' ? null : mb_substr($submitted[$field], 0, 5000);
                    }
                }
            }
            $this->response->setHeader('Cache-Control', 'no-store, private');
            $violationLinksReady = $db->fieldExists('removido_em', 'vitima_violacoes');
            $violations = $violationLinksReady ? $db->table('violacoes v')->select('v.id, v.conduta, t.nome AS tipo')
                ->join('tipos_violencia t', 't.id = v.tipo_violencia_id', 'left')->where('v.ocorrencia_id', $ocorrenciaId)->orderBy('v.id')->get()->getResultArray() : [];
            $linked = $id === null || ! $violationLinksReady ? [] : array_map(
                static fn (array $row): int => (int) $row['violacao_id'],
                $db->table('vitima_violacoes')->select('violacao_id')->where('vitima_id', $id)->where('ocorrencia_id', $ocorrenciaId)->where('removido_em', null)->get()->getResultArray(),
            );
            if ($submitted !== null && ($submitted['violacoes_presentes'] ?? '') === '1') {
                $requested = is_array($submitted['violacoes'] ?? null) ? $submitted['violacoes'] : [];
                $available = array_map(static fn (array $row): int => (int) $row['id'], $violations);
                $linked = array_values(array_intersect($available, array_map(static fn ($value): int => is_string($value) && ctype_digit($value) ? (int) $value : 0, $requested)));
            }
            return view('admin/ocorrencias/vitima_form', [
                'title' => 'Vítima — OVPDH', 'ocorrenciaId' => $ocorrenciaId, 'id' => $id,
                'participante' => $participante, 'profile' => $profile, 'protected' => $protected,
                'message' => $message, 'choices' => (new VictimFormService($db))->choices(),
                'publicFields' => VictimCatalogs::PUBLIC_FIELDS, 'restrictedFields' => VictimCatalogs::RESTRICTED_FIELDS,
                'definitions' => VictimCatalogs::DEFINITIONS,
                'violations' => $violations, 'linked' => $linked, 'violationLinksReady' => $violationLinksReady,
                'formError' => $formError,
            ]);
        }
        $participante = $id === null ? [] : $this->encontrar($config['tabela'], $ocorrenciaId, $id);

        return view('admin/ocorrencias/participante', [
            'title' => 'Participante — OVPDH', 'ocorrenciaId' => $ocorrenciaId,
            'tipo' => $tipo, 'config' => $config, 'participante' => $participante, 'id' => $id,
        ]);
    }

    public function save(int $ocorrenciaId, string $tipo, ?int $id = null)
    {
        $config = $this->configuracao($tipo);
        if ($tipo === 'agentes' && $this->request->getPost('versao_ficha') === '2') {
            try {
                $encrypter = $this->request->getPost('perfil_restrito') === '1' ? Services::encrypter() : null;
                (new AgentFormService(Database::connect()))->save(auth()->user(), $ocorrenciaId, $id, $this->request->getPost(), $encrypter);
                return redirect()->to('/painel/ocorrencias/' . $ocorrenciaId)->with('success', 'Agente salvo no caso.');
            } catch (DomainException $e) {
                $this->response->setStatusCode(422);
                return $this->form($ocorrenciaId, $tipo, $id, $this->request->getPost(), $e->getMessage());
            } catch (\CodeIgniter\Encryption\Exceptions\EncryptionException $e) {
                return redirect()->back()->with('error', 'Não foi possível proteger os dados restritos. Verifique a configuração do ambiente.');
            }
        }
        if ($tipo === 'vitimas' && $this->request->getPost('versao_ficha') === '2') {
            try {
                $withRestricted = $this->request->getPost('perfil_restrito') === '1';
                $encrypter = $withRestricted ? Services::encrypter() : null;
                (new VictimFormService(Database::connect()))->save(auth()->user(), $ocorrenciaId, $id, $this->request->getPost(), $encrypter);
                return redirect()->to('/painel/ocorrencias/' . $ocorrenciaId)->with('success', 'Vítima salva no caso.');
            } catch (DomainException $e) {
                // Nunca grava dados identificáveis no flash/session de validação.
                $this->response->setStatusCode(422);
                return $this->form($ocorrenciaId, $tipo, $id, $this->request->getPost(), $e->getMessage());
            } catch (\CodeIgniter\Encryption\Exceptions\EncryptionException $e) {
                return redirect()->back()->with('error', 'Não foi possível proteger os dados restritos. Verifique a configuração do ambiente.');
            }
        }
        $dados = [];
        foreach ($config['campos'] as $campo => [$rotulo, $limite]) {
            $valor = $this->request->getPost($campo);
            if ($valor !== null && ! is_string($valor)) {
                return redirect()->back()->with('error', 'Confira os dados informados.');
            }
            $valor = trim($valor ?? '');
            if (mb_strlen($valor) > $limite) {
                return redirect()->back()->with('error', "O campo {$rotulo} excede {$limite} caracteres.");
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
