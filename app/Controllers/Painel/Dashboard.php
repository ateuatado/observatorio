<?php

declare(strict_types=1);

namespace App\Controllers\Painel;

use App\Controllers\BaseController;
use App\Models\OcorrenciaModel;

final class Dashboard extends BaseController
{
    public function index(): string
    {
        $occurrences = new OcorrenciaModel();

        $user = auth()->user();
        $canSeeAll = $user && $user->can('ocorrencias.view_all');

        $recentes = $occurrences->orderBy('created_at', 'DESC');
        if (! $canSeeAll) {
            $recentes->where('user_id', auth()->id());
        }
        $recentes = $recentes->findAll(8);

        return view('painel/dashboard', [
            'title' => 'Visão geral — OVPDH',
            'counts' => $canSeeAll ? $occurrences->countByStatus() : [],
            'recentes' => $recentes,
            'pendentes' => $user && $user->can('ocorrencias.review')
                ? $occurrences->where('status', 'em_revisao')->orderBy('created_at', 'ASC')->findAll(5)
                : [],
            'canSeeAll' => $canSeeAll,
            'canReview' => $user && $user->can('ocorrencias.review'),
            'breadcrumbs' => [['label' => 'Visão geral']],
        ]);
    }
}
