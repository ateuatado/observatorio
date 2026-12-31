<?php

declare(strict_types=1);

namespace App\Services\Ocorrencias;

/** Conferência informativa; não substitui a validação formal para curadoria. */
final class CaseChecklist
{
    public static function evaluate(array $case, array $violations, array $victims, array $agents, array $sources): array
    {
        $filled = static fn ($value): bool => is_string($value) && trim($value) !== '';
        return [
            ['label' => 'Data do fato', 'ok' => $filled($case['data_ocorrencia'] ?? null), 'anchor' => 'dados-caso'],
            ['label' => 'Município', 'ok' => $filled($case['cidade'] ?? null), 'anchor' => 'dados-caso'],
            ['label' => 'Relato dos fatos', 'ok' => $filled($case['descricao'] ?? null), 'anchor' => 'dados-caso'],
            ['label' => 'Violação detalhada', 'ok' => count($violations) > 0, 'anchor' => 'violacoes-caso'],
            ['label' => 'Vítima ou grupo', 'ok' => count($victims) > 0, 'anchor' => 'vitimas-caso'],
            ['label' => 'Agente ou instituição', 'ok' => count($agents) > 0, 'anchor' => 'agentes-caso'],
            ['label' => 'Fonte cadastrada', 'ok' => count($sources) > 0, 'anchor' => 'fontes-caso'],
        ];
    }
}
