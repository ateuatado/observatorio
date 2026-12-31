<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\Ocorrencias\SourceAccess;
use App\Services\Ocorrencias\SourceFormService;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;
use Config\SourceCatalogs;
use DomainException;

final class Fontes extends BaseController
{
    public function show(int $caseId, int $id): string
    {
        $db = Database::connect();
        $source = $this->accessible($caseId, $id);
        if ((int) $source['restrita'] === 1) SourceAccess::auditRead($db, auth()->user(), $caseId, $id);
        $source['tipo_audiovisual_nome'] = empty($source['tipo_audiovisual_id']) ? null : $db->table('tipos_audiovisual')->select('nome')->where('id', $source['tipo_audiovisual_id'])->get()->getRow('nome');
        $files = $db->table('fonte_arquivos f')->select('a.id, a.nome_original, a.tamanho_bytes')->join('arquivos a', 'a.id = f.arquivo_id')->where('f.fonte_id', $id)->orderBy('a.id')->get()->getResultArray();
        $violations = $db->table('fonte_violacoes f')->select('v.id, v.conduta, t.nome AS tipo')->join('violacoes v', 'v.id = f.violacao_id')->join('tipos_violencia t', 't.id = v.tipo_violencia_id', 'left')->where('f.fonte_id', $id)->where('f.ocorrencia_id', $caseId)->where('f.removido_em', null)->get()->getResultArray();
        $this->response->setHeader('Cache-Control', 'no-store, private')->setHeader('Referrer-Policy', 'no-referrer');
        return view('admin/ocorrencias/fonte_show', ['title' => 'Fonte — OVPDH', 'caseId' => $caseId, 'source' => $source, 'files' => $files, 'violations' => $violations]);
    }

    public function form(int $caseId, ?int $id = null, ?array $submitted = null, ?string $error = null): string
    {
        $db = Database::connect();
        $source = $id === null ? ['restrita' => 1] : $this->accessible($caseId, $id);
        if ($id !== null && (int) $source['restrita'] === 1) SourceAccess::auditRead($db, auth()->user(), $caseId, $id);
        $links = $id === null ? [] : array_map(static fn (array $row): int => (int) $row['violacao_id'], $db->table('fonte_violacoes')->select('violacao_id')->where('ocorrencia_id', $caseId)->where('fonte_id', $id)->where('removido_em', null)->get()->getResultArray());
        if ($submitted !== null) {
            foreach (['titulo', 'tipo_fonte_id', 'tipo_audiovisual_id', 'referencia', 'url', 'descricao', 'acesso_audiovisual', 'data_fonte', 'data_acesso', 'restrita', 'denuncia'] as $field) if (isset($submitted[$field]) && is_string($submitted[$field])) $source[$field] = mb_substr($submitted[$field], 0, 10000);
            if (($submitted['violacoes_presentes'] ?? '') === '1') $links = array_map('intval', is_array($submitted['violacoes'] ?? null) ? $submitted['violacoes'] : []);
        }
        $catalogs = [];
        foreach (SourceCatalogs::DEFINITIONS as $table => $definition) $catalogs[$table] = $db->table($table)->orderBy('nome')->get()->getResultArray();
        $violations = $db->table('violacoes v')->select('v.id, v.conduta, t.nome AS tipo')->join('tipos_violencia t', 't.id = v.tipo_violencia_id', 'left')->where('v.ocorrencia_id', $caseId)->orderBy('v.id')->get()->getResultArray();
        $this->response->setHeader('Cache-Control', 'no-store, private')->setHeader('Referrer-Policy', 'no-referrer');
        return view('admin/ocorrencias/fonte_form', ['title' => 'Fonte — OVPDH', 'caseId' => $caseId, 'id' => $id, 'source' => $source, 'catalogs' => $catalogs, 'violations' => $violations, 'links' => $links, 'error' => $error, 'canRestricted' => SourceAccess::canReadRestricted(auth()->user())]);
    }

    public function save(int $caseId, ?int $id = null)
    {
        try {
            if ($id !== null) $this->accessible($caseId, $id);
            (new SourceFormService(Database::connect()))->save(auth()->user(), $caseId, $id, $this->request->getPost(), $this->request->getFile('arquivo'));
            return redirect()->to('/painel/ocorrencias/' . $caseId)->with('success', 'Fonte salva no caso.');
        } catch (DomainException $e) {
            $this->response->setStatusCode(422);
            return $this->form($caseId, $id, $this->request->getPost(), $e->getMessage());
        }
    }

    public function download(int $caseId, int $sourceId, int $fileId)
    {
        $source = $this->accessible($caseId, $sourceId);
        $db = Database::connect();
        $file = $db->table('fonte_arquivos f')->select('a.*')->join('arquivos a', 'a.id = f.arquivo_id')->where('f.fonte_id', $sourceId)->where('a.id', $fileId)->get()->getRowArray();
        if ($file === null || ! preg_match('/^[a-f0-9]{64}$/', $file['chave_armazenamento'])) throw PageNotFoundException::forPageNotFound();
        $path = WRITEPATH . 'evidencias_fontes' . DIRECTORY_SEPARATOR . $file['chave_armazenamento'];
        if (! is_file($path)) throw PageNotFoundException::forPageNotFound();
        if ((int) $source['restrita'] === 1) SourceAccess::auditRead($db, auth()->user(), $caseId, $sourceId);
        return $this->response->download($path, null)->setFileName($file['nome_original'])->setHeader('Cache-Control', 'no-store, private')->setHeader('X-Content-Type-Options', 'nosniff');
    }

    private function accessible(int $caseId, int $id): array
    {
        $source = Database::connect()->table('ocorrencia_fontes')->where('ocorrencia_id', $caseId)->where('id', $id)->get()->getRowArray();
        if ($source === null || ! SourceAccess::allowed(auth()->user(), $source)) throw PageNotFoundException::forPageNotFound();
        return $source;
    }
}
