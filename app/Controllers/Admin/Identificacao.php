<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\Identificacao\PersonIdentificationService;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;
use Config\Permissions;
use Config\Services;
use DomainException;

/** Identificação é acessível apenas à curadoria independente e autorizada. */
final class Identificacao extends BaseController
{
    public function form(int $caseId, string $type, int $participantId)
    {
        $active = $this->requireAccess($caseId, $type, $participantId);
        $history = [];
        $identity = [];
        $error = null;
        if ($active !== null) {
            try {
                $service = new PersonIdentificationService(Database::connect(), Services::encrypter());
                $identity = $service->readIdentity(auth()->user(), $caseId, (int) $active['id']);
                $history = $service->history(auth()->user(), $caseId, (int) $active['id']);
            } catch (\CodeIgniter\Encryption\Exceptions\EncryptionException $e) {
                $error = 'A proteção de dados de identificação ainda não está configurada neste ambiente.';
            }
        }
        return $this->render($caseId, $type, $participantId, $active, [], null, $error, $history, $identity);
    }

    public function process(int $caseId, string $type, int $participantId)
    {
        $active = $this->requireAccess($caseId, $type, $participantId);
        $data = [];
        foreach (['nome', 'nome_mae', 'documento_tipo', 'documento', 'documento_uf', 'justificativa', 'fonte', 'acao', 'pessoa_id'] as $field) {
            $value = $this->request->getPost($field);
            if ($value !== null && ! is_string($value)) {
                throw PageNotFoundException::forPageNotFound();
            }
            $data[$field] = $value ?? '';
        }
        if (! in_array($data['acao'], ['buscar', 'confirmar', 'desfazer'], true)) {
            throw PageNotFoundException::forPageNotFound();
        }
        try {
            $service = new PersonIdentificationService(Database::connect(), Services::encrypter());
            $role = $type === 'vitimas' ? 'vitima' : 'agente';
            if ($data['acao'] === 'desfazer') {
                if ($active === null) throw PageNotFoundException::forPageNotFound();
                $service->undo(auth()->user(), $caseId, (int) $active['id'], $data['justificativa'], $data['fonte']);
                return redirect()->to('/painel/ocorrencias/' . $caseId)->with('success', 'Vínculo de identificação desfeito.');
            }
            if ($active !== null) throw PageNotFoundException::forPageNotFound();
            if ($data['acao'] === 'buscar') {
                $matches = $service->suggest(auth()->user(), $caseId, $data);
                return $this->render($caseId, $type, $participantId, null, $data, $matches);
            }
            if ($data['pessoa_id'] !== '' && ! ctype_digit($data['pessoa_id'])) throw PageNotFoundException::forPageNotFound();
            $personId = $data['pessoa_id'] === '' ? null : (int) $data['pessoa_id'];
            $service->confirm(auth()->user(), $caseId, $role, $participantId, $data, $data['justificativa'], $data['fonte'], $personId);
            return redirect()->to('/painel/ocorrencias/' . $caseId)->with('success', 'Identificação confirmada pela curadoria.');
        } catch (DomainException $e) {
            return $this->render($caseId, $type, $participantId, $active, $data, null, $e->getMessage());
        } catch (\CodeIgniter\Encryption\Exceptions\EncryptionException $e) {
            return $this->render($caseId, $type, $participantId, $active, [], null, 'A proteção de dados de identificação ainda não está configurada neste ambiente.');
        }
    }

    private function requireAccess(int $caseId, string $type, int $participantId): ?array
    {
        // O depurador pode persistir dados de formulário e variáveis da view.
        if (CI_DEBUG && ENVIRONMENT !== 'testing') throw PageNotFoundException::forPageNotFound();
        $actor = auth()->user();
        foreach ([Permissions::OCORRENCIAS_REVISAR, Permissions::OCORRENCIAS_LER_RESTRITAS, Permissions::OCORRENCIAS_CONSULTAR_TODAS] as $permission) {
            if ($actor === null || ! $actor->can($permission)) throw PageNotFoundException::forPageNotFound();
        }
        $db = Database::connect();
        $table = match ($type) { 'vitimas' => 'vitimas', 'agentes' => 'agressores', default => throw PageNotFoundException::forPageNotFound() };
        $column = $type === 'vitimas' ? 'vitima_id' : 'agressor_id';
        $case = $db->table('ocorrencias')->select('user_id')->where('id', $caseId)->where('deleted_at', null)->get()->getRowArray();
        if ($case === null || (int) ($case['user_id'] ?? 0) === (int) $actor->id || ! $db->tableExists('pessoa_participacoes')
            || $db->table($table)->where('id', $participantId)->where('ocorrencia_id', $caseId)->countAllResults() !== 1) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $db->table('pessoa_participacoes')->select('id')->where('ocorrencia_id', $caseId)->where($column, $participantId)->where('desfeito_em', null)->get()->getRowArray();
    }

    private function render(int $caseId, string $type, int $participantId, ?array $active, array $data = [], ?array $matches = null, ?string $error = null, array $history = [], array $identity = [])
    {
        $this->response->setHeader('Cache-Control', 'no-store, private');
        $this->response->setHeader('Referrer-Policy', 'no-referrer');
        return $this->response->setBody(view('admin/ocorrencias/identificacao', [
            'title' => 'Identificação — OVPDH', 'caseId' => $caseId, 'type' => $type,
            'participantId' => $participantId, 'active' => $active, 'data' => $data,
            'matches' => $matches, 'error' => $error, 'history' => $history, 'identity' => $identity,
        ]));
    }
}
