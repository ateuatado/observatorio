<?php

declare(strict_types=1);

namespace App\Services\Identificacao;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Encryption\EncrypterInterface;
use Config\Permissions;
use DomainException;
use RuntimeException;

/** Serviço interno de curadoria; não publica nem confirma uma alegação de autoria. */
final class PersonIdentificationService
{
    public function __construct(
        private readonly BaseConnection $db,
        private readonly EncrypterInterface $encrypter,
        private readonly IdentityEvidence $evidence = new IdentityEvidence(),
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @return list<int> Identificadores de possíveis correspondências, nunca confirmações.
     */
    public function suggest(object $actor, int $caseId, #[\SensitiveParameter] array $data): array
    {
        $this->authorize($actor, $caseId);
        $data = $this->validateEvidence($data);
        $this->begin();
        $conflict = null;
        try {
            try {
                $ids = $this->matchingPeople($data);
            } catch (DomainException $e) {
                $ids = [];
                $conflict = $e;
            }
            $this->auditCase($caseId, (int) $actor->id, $conflict === null ? 'identidade_consultada' : 'identidade_conflito');
            if (! $this->db->transCommit()) {
                throw new RuntimeException('Não foi possível registrar a consulta.');
            }
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
        if ($conflict !== null) throw $conflict;
        return $ids;
    }

    /** @param array<string, mixed> $data */
    public function confirm(object $actor, int $caseId, string $role, int $participantId, #[\SensitiveParameter] array $data, string $reason, string $source, ?int $personId = null): int
    {
        $this->authorize($actor, $caseId);
        $data = $this->validateEvidence($data);
        $reason = $this->validateText($reason);
        $source = $this->validateText($source);
        [$table, $column] = $this->participantType($role);

        $this->begin();
        try {
            // Serializa a análise e a criação para evitar duplicação concorrente.
            $this->db->query('LOCK TABLE pessoas IN SHARE ROW EXCLUSIVE MODE');
            $participant = $this->db->query("SELECT id FROM {$table} WHERE id = ? AND ocorrencia_id = ? FOR UPDATE", [$participantId, $caseId])->getRowArray();
            if ($participant === null) {
                throw new DomainException('Participação não encontrada.');
            }
            if ($this->db->table('pessoa_participacoes')->where($column, $participantId)->where('desfeito_em', null)->countAllResults() > 0) {
                throw new DomainException('A participação já possui identificação confirmada.');
            }
            $matches = $this->matchingPeople($data);
            if (count($matches) > 1) {
                throw new DomainException('Há mais de uma correspondência. Resolva a duplicidade antes de confirmar.');
            }
            if ($personId === null) {
                if ($matches !== []) {
                    throw new DomainException('Há uma possível correspondência para análise.');
                }
                $ciphertext = base64_encode($this->encrypter->encrypt(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)));
                $this->db->query('INSERT INTO pessoas DEFAULT VALUES');
                $personId = (int) $this->db->insertID();
                if (! $this->db->table('pessoa_identidade_restrita')->insert(['pessoa_id' => $personId, 'dados_cifrados' => $ciphertext])) {
                    throw new RuntimeException('Não foi possível proteger os dados de identidade.');
                }
            } elseif (! in_array($personId, $matches, true)) {
                throw new DomainException('A correspondência não pôde ser confirmada.');
            }
            if (! $this->db->table('pessoa_participacoes')->insert([
                'pessoa_id' => $personId, 'ocorrencia_id' => $caseId, $column => $participantId,
                'confirmado_por' => (int) $actor->id,
            ])) {
                throw new RuntimeException('Não foi possível criar o vínculo.');
            }
            $linkId = (int) $this->db->insertID();
            $this->recordDecision($linkId, (int) $actor->id, 'confirmado', $reason, $source);
            $this->auditCase($caseId, (int) $actor->id, 'identidade_confirmada');
            if (! $this->db->transCommit()) {
                throw new RuntimeException('Não foi possível concluir a identificação.');
            }
            return $personId;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function undo(object $actor, int $caseId, int $linkId, string $reason, string $source): void
    {
        $this->authorize($actor, $caseId);
        $reason = $this->validateText($reason);
        $source = $this->validateText($source);
        $this->begin();
        try {
            $link = $this->db->query('SELECT id FROM pessoa_participacoes WHERE id = ? AND ocorrencia_id = ? AND desfeito_em IS NULL FOR UPDATE', [$linkId, $caseId])->getRowArray();
            if ($link === null) {
                throw new DomainException('Vínculo ativo não encontrado.');
            }
            if (! $this->db->table('pessoa_participacoes')->where('id', $linkId)->set('desfeito_em', 'CURRENT_TIMESTAMP', false)->update()) {
                throw new RuntimeException('Não foi possível desfazer o vínculo.');
            }
            $this->recordDecision($linkId, (int) $actor->id, 'desfeito', $reason, $source);
            $this->auditCase($caseId, (int) $actor->id, 'identidade_desfeita');
            if (! $this->db->transCommit()) {
                throw new RuntimeException('Não foi possível concluir a operação.');
            }
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /** @return list<array<string, mixed>> Casos autorizados com vínculos ativos. */
    public function history(object $actor, int $caseId, int $linkId): array
    {
        $this->authorize($actor, $caseId);
        $this->begin();
        try {
            $link = $this->db->table('pessoa_participacoes')->select('pessoa_id')
                ->where('id', $linkId)->where('ocorrencia_id', $caseId)->where('desfeito_em', null)->get()->getRowArray();
            if ($link === null) throw new DomainException('Vínculo ativo não encontrado.');
            $rows = $this->db->table('pessoa_participacoes p')
                ->select('p.ocorrencia_id, p.vitima_id, p.agressor_id, o.titulo')
                ->join('ocorrencias o', 'o.id = p.ocorrencia_id')
                ->where('p.pessoa_id', $link['pessoa_id'])->where('p.desfeito_em', null)->where('o.deleted_at', null)
                ->orderBy('p.ocorrencia_id')->get()->getResultArray();
            $allowed = [];
            $audited = [];
            foreach ($rows as $row) {
                $otherCase = (int) $row['ocorrencia_id'];
                try {
                    $this->authorize($actor, $otherCase);
                } catch (DomainException $e) {
                    continue;
                }
                $allowed[] = $row;
                if (! isset($audited[$otherCase])) {
                    $this->auditCase($otherCase, (int) $actor->id, 'identidade_historico');
                    $audited[$otherCase] = true;
                }
            }
            if (! $this->db->transCommit()) throw new RuntimeException('Não foi possível registrar a consulta.');
            return $allowed;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /** @return array<string, string> Identidade restrita, com acesso auditado. */
    public function readIdentity(object $actor, int $caseId, int $linkId): array
    {
        $this->authorize($actor, $caseId);
        $this->begin();
        try {
            $row = $this->db->table('pessoa_participacoes p')
                ->select('r.dados_cifrados')->join('pessoa_identidade_restrita r', 'r.pessoa_id = p.pessoa_id')
                ->where('p.id', $linkId)->where('p.ocorrencia_id', $caseId)->where('p.desfeito_em', null)->get()->getRowArray();
            if ($row === null) throw new DomainException('Vínculo ativo não encontrado.');
            $ciphertext = base64_decode($row['dados_cifrados'], true);
            if ($ciphertext === false) throw new RuntimeException('Não foi possível examinar dados protegidos.');
            $data = json_decode($this->encrypter->decrypt($ciphertext), true, 32, JSON_THROW_ON_ERROR);
            if (! is_array($data) || ! $this->evidence->complete($data)) throw new RuntimeException('Não foi possível examinar dados protegidos.');
            $this->auditCase($caseId, (int) $actor->id, 'identidade_visualizada');
            if (! $this->db->transCommit()) throw new RuntimeException('Não foi possível registrar a consulta.');
            return $data;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function authorize(object $actor, int $caseId): void
    {
        foreach ([Permissions::OCORRENCIAS_REVISAR, Permissions::OCORRENCIAS_LER_RESTRITAS, Permissions::OCORRENCIAS_CONSULTAR_TODAS] as $permission) {
            if (! isset($actor->id) || ! method_exists($actor, 'can') || ! $actor->can($permission)) {
                throw new DomainException('Acesso não autorizado.');
            }
        }
        $case = $this->db->table('ocorrencias')->select('id, user_id')->where('id', $caseId)->where('deleted_at', null)->get()->getRowArray();
        if ($case === null || (int) ($case['user_id'] ?? 0) === (int) $actor->id) {
            throw new DomainException('Acesso não autorizado.');
        }
    }

    /** @param array<string, mixed> $data @return array<string, string> */
    private function validateEvidence(#[\SensitiveParameter] array $data): array
    {
        $clean = [];
        foreach (['nome', 'nome_mae', 'documento_tipo', 'documento', 'documento_uf'] as $field) {
            $value = $data[$field] ?? '';
            if (! is_string($value) || mb_strlen($value) > 255) {
                throw new DomainException('Dados de identificação inválidos.');
            }
            $clean[$field] = trim($value);
        }
        if (! $this->evidence->complete($clean)) {
            throw new DomainException('Informe nome, nome da mãe e documento; para RG, informe também a UF.');
        }
        return $clean;
    }

    /** @param array<string, string> $data @return list<int> */
    private function matchingPeople(#[\SensitiveParameter] array $data): array
    {
        $matches = [];
        foreach ($this->db->table('pessoa_identidade_restrita')->select('pessoa_id, dados_cifrados')->get()->getResultArray() as $row) {
            $ciphertext = base64_decode($row['dados_cifrados'], true);
            if ($ciphertext === false) {
                throw new RuntimeException('Não foi possível examinar dados protegidos.');
            }
            $identity = json_decode($this->encrypter->decrypt($ciphertext), true, 32, JSON_THROW_ON_ERROR);
            if (! is_array($identity) || ! $this->evidence->complete($identity)) {
                throw new RuntimeException('Não foi possível examinar dados protegidos.');
            }
            if ($this->evidence->suggestsSamePerson($data, $identity)) {
                $matches[] = (int) $row['pessoa_id'];
            } elseif ($this->evidence->sameDocument($data, $identity)) {
                throw new DomainException('Documento já registrado com dados divergentes. Encaminhe o conflito para análise.');
            }
        }
        return $matches;
    }

    private function participantType(string $role): array
    {
        return match ($role) {
            'vitima' => ['vitimas', 'vitima_id'],
            'agente' => ['agressores', 'agressor_id'],
            default => throw new DomainException('Tipo de participação inválido.'),
        };
    }

    private function begin(): void
    {
        if (! $this->db->transBegin()) throw new RuntimeException('Não foi possível iniciar a transação de auditoria.');
    }

    private function validateText(string $text): string
    {
        $text = trim($text);
        if ($text === '' || mb_strlen($text) > 2000) {
            throw new DomainException('Informe a justificativa e a fonte da decisão.');
        }
        return $text;
    }

    private function recordDecision(int $linkId, int $actorId, string $action, string $reason, string $source): void
    {
        if (! $this->db->table('pessoa_identificacao_eventos')->insert([
            'participacao_id' => $linkId, 'usuario_id' => $actorId, 'acao' => $action,
            'justificativa' => $reason, 'fonte' => $source,
        ])) {
            throw new RuntimeException('Não foi possível registrar a decisão.');
        }
    }

    private function auditCase(int $caseId, int $actorId, string $action): void
    {
        if (! $this->db->table('ocorrencia_revisoes')->insert([
            'ocorrencia_id' => $caseId, 'user_id' => $actorId, 'acao' => $action,
            'comentario' => 'Operação de identificação registrada.', 'created_at' => date('Y-m-d H:i:s'),
        ])) {
            throw new RuntimeException('Não foi possível registrar a auditoria.');
        }
    }
}
