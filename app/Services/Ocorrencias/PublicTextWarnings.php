<?php

declare(strict_types=1);

namespace App\Services\Ocorrencias;

/** Alertas indicativos, sem reproduzir os trechos encontrados. */
final class PublicTextWarnings
{
    /** @return list<string> */
    public function inspect(string $text): array
    {
        $warnings = [];
        if (preg_match('/(?<![\pL\pN._%+\-])[\pL\pN._%+\-]+@[\pL\pN.\-]+\.[\pL]{2,}(?![\pL\pN])/u', $text)) $warnings[] = 'Possível endereço de e-mail.';
        if (preg_match('/(?<!\d)\d{3}\.\d{3}\.\d{3}-\d{2}(?!\d)/u', $text)) $warnings[] = 'Possível número de CPF.';
        if (preg_match('/(?<!\d)\(\d{2}\)\s*\d{4,5}[\s-]?\d{4}(?!\d)/u', $text)) $warnings[] = 'Possível número de telefone.';
        if (preg_match('/\b(?:rua|avenida|av\.|travessa|alameda|rodovia)\s+[^\n,;]{2,80},\s*(?:n[ºo°.]\s*)?\d{1,6}\b/iu', $text)) $warnings[] = 'Possível endereço com número.';
        return $warnings;
    }
}
