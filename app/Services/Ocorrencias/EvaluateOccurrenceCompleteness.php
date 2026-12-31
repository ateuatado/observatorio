<?php

declare(strict_types=1);

namespace App\Services\Ocorrencias;

/** Avaliação preliminar de revisão. Nunca valida publicação nem libera envio. */
final class EvaluateOccurrenceCompleteness
{
    /** @return list<array{code: string, severity: string, message: string, anchor: string|null}> */
    public function forReview(array $case, array $violations, array $victims, array $sources, array $links): array
    {
        $issues = [];
        $filled = static fn ($value): bool => is_string($value) && trim($value) !== '';
        $add = static function (string $code, string $severity, string $message, ?string $anchor = null) use (&$issues): void {
            $issues[] = compact('code', 'severity', 'message', 'anchor');
        };
        if (! $filled($case['data_ocorrencia'] ?? null)) $add('data_ausente', 'error', 'Informe a data do fato. O período do dia, sozinho, não informa a data.', 'dados-caso');
        if (! $filled($case['cidade'] ?? null)) $add('municipio_ausente', 'error', 'Informe o município.', 'dados-caso');
        if (! $filled($case['descricao'] ?? null)) $add('relato_ausente', 'error', 'Registre o relato dos fatos.', 'dados-caso');
        if ($violations === []) $add('violacao_ausente', 'error', 'Cadastre ao menos uma violação detalhada.', 'violacoes-caso');
        elseif (! array_filter($violations, static fn (array $v): bool => $filled($v['tipo'] ?? null))) $add('violacao_sem_tipo', 'error', 'Informe o tipo de ao menos uma violação.', 'violacoes-caso');
        if ($victims === []) $add('vitima_ausente', 'error', 'Cadastre a vítima ou grupo com as informações disponíveis.', 'vitimas-caso');
        if ($sources === []) $add('fonte_ausente', 'error', 'Cadastre ao menos uma fonte.', 'fontes-caso');
        foreach ($violations as $violation) {
            $id = (int) $violation['id'];
            $counts = $links[$id] ?? ['vitimas' => 0, 'agentes' => 0, 'fontes' => 0];
            if ($counts['vitimas'] === 0 || $counts['agentes'] === 0 || $counts['fontes'] === 0) {
                $add('vinculos_pendentes_' . $id, 'warning', 'Confira os vínculos da violação #' . $id . ' com vítimas, agentes e fontes disponíveis.', 'violacoes-caso');
            }
        }
        $add('privacidade_indisponivel', 'error', 'A classificação completa de privacidade do caso ainda precisa ser implementada.', 'privacidade-caso');
        $add('versao_indisponivel', 'error', 'A preservação da versão enviada à curadoria ainda precisa ser implementada.');
        return $issues;
    }
}
