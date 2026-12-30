<?php

declare(strict_types=1);

namespace App\Services\Identificacao;

/** Compara evidências para sugerir revisão; nunca confirma uma identidade. */
final class IdentityEvidence
{
    /** @param array<string, mixed> $data */
    public function complete(array $data): bool
    {
        $type = $this->type($data['documento_tipo'] ?? null);
        $name = $this->name($data['nome'] ?? null);
        $mother = $this->name($data['nome_mae'] ?? null);
        $document = $this->document($data['documento'] ?? null);
        return preg_match('/\p{L}/u', $name) === 1
            && preg_match('/\p{L}/u', $mother) === 1
            && $type !== ''
            && ($type === 'RG' ? strlen($document) >= 4 && strlen($document) <= 20 && ctype_alnum($document) : strlen($document) === 11 && ctype_digit($document))
            && ($type !== 'RG' || $this->uf($data['documento_uf'] ?? null) !== '');
    }

    /** @param array<string, mixed> $first @param array<string, mixed> $second */
    public function suggestsSamePerson(array $first, array $second): bool
    {
        if (! $this->complete($first) || ! $this->complete($second)) {
            return false;
        }
        $type = $this->type($first['documento_tipo']);
        return $type === $this->type($second['documento_tipo'])
            && $this->name($first['nome']) === $this->name($second['nome'])
            && $this->name($first['nome_mae']) === $this->name($second['nome_mae'])
            && $this->document($first['documento']) === $this->document($second['documento'])
            && ($type !== 'RG' || $this->uf($first['documento_uf'] ?? null) === $this->uf($second['documento_uf'] ?? null));
    }

    /** @param array<string, mixed> $first @param array<string, mixed> $second */
    public function sameDocument(array $first, array $second): bool
    {
        if (! $this->complete($first) || ! $this->complete($second)) return false;
        $type = $this->type($first['documento_tipo']);
        return $type === $this->type($second['documento_tipo'])
            && $this->document($first['documento']) === $this->document($second['documento'])
            && ($type !== 'RG' || $this->uf($first['documento_uf'] ?? null) === $this->uf($second['documento_uf'] ?? null));
    }

    private function name(mixed $value): string
    {
        return is_string($value) ? mb_strtoupper(trim((string) preg_replace('/\s+/u', ' ', $value)), 'UTF-8') : '';
    }

    private function document(mixed $value): string
    {
        return is_string($value) ? mb_strtoupper((string) preg_replace('/[\s.\-\/]/u', '', $value), 'UTF-8') : '';
    }

    private function type(mixed $value): string
    {
        $type = is_string($value) ? strtoupper(trim($value)) : '';
        return in_array($type, ['CPF', 'RG', 'CNH'], true) ? $type : '';
    }

    private function uf(mixed $value): string
    {
        $uf = is_string($value) ? strtoupper(trim($value)) : '';
        return in_array($uf, ['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'], true) ? $uf : '';
    }
}
