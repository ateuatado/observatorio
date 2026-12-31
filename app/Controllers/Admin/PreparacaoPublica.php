<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\Ocorrencias\PublicDraftService;
use App\Services\Ocorrencias\PublicTextWarnings;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

final class PreparacaoPublica extends BaseController
{
    public function form(int $id, ?string $error = null, ?array $submitted = null): string
    {
        $case = db_connect()->table('ocorrencias')->select('id, resumo_publico, localizacao_publica_tipo')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if ($case === null) throw PageNotFoundException::forPageNotFound();
        if ($submitted !== null) foreach (['resumo_publico', 'localizacao_publica_tipo'] as $field) if (isset($submitted[$field]) && is_string($submitted[$field])) $case[$field] = mb_substr($submitted[$field], 0, 10000);
        $this->response->setHeader('Cache-Control', 'no-store, private');
        $warnings = (new PublicTextWarnings())->inspect((string) ($case['resumo_publico'] ?? ''));
        return view('admin/ocorrencias/preparacao_publica', ['title' => 'Preparação pública — OVPDH', 'case' => $case, 'error' => $error, 'warnings' => $warnings]);
    }

    public function save(int $id)
    {
        try {
            (new PublicDraftService(db_connect()))->save(auth()->user(), $id, $this->request->getPost());
        } catch (DomainException $e) {
            $this->response->setStatusCode(422);
            return $this->form($id, $e->getMessage(), $this->request->getPost());
        }
        return redirect()->to('/painel/ocorrencias/' . $id)->with('success', 'Preparação pública salva para revisão.');
    }
}
