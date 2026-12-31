<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\Ocorrencias\PublicDraftSources;
use App\Services\Ocorrencias\SourceAccess;
use DomainException;

final class FontesResumo extends BaseController
{
    public function form(int $id, ?string $error = null, ?array $submitted = null): string
    {
        $db = db_connect();
        $sources = $db->table('ocorrencia_fontes')->select('id, restrita, CASE WHEN restrita = 0 THEN titulo ELSE NULL END AS titulo', false)->where('ocorrencia_id', $id)->orderBy('id')->get()->getResultArray();
        $links = array_map('intval', array_column($db->table('resumo_publico_fontes')->select('fonte_id')->where('ocorrencia_id', $id)->where('removido_em', null)->get()->getResultArray(), 'fonte_id'));
        if ($submitted !== null && ($submitted['fontes_presentes'] ?? '') === '1') $links = array_map('intval', is_array($submitted['fontes'] ?? null) ? $submitted['fontes'] : []);
        $visible = []; $hidden = false;
        foreach ($sources as $source) {
            if (SourceAccess::allowed(auth()->user(), $source)) $visible[] = $source;
            else $hidden = true;
        }
        $this->response->setHeader('Cache-Control', 'no-store, private');
        return view('admin/ocorrencias/fontes_resumo', ['title' => 'Fontes do resumo — OVPDH', 'caseId' => $id, 'sources' => $visible, 'links' => $links, 'hidden' => $hidden, 'error' => $error]);
    }

    public function save(int $id)
    {
        try { (new PublicDraftSources(db_connect()))->save(auth()->user(), $id, $this->request->getPost()); }
        catch (DomainException $e) { $this->response->setStatusCode(422); return $this->form($id, $e->getMessage(), $this->request->getPost()); }
        return redirect()->to('/painel/ocorrencias/' . $id . '/preparacao-publica')->with('success', 'Fontes do resumo atualizadas.');
    }
}
