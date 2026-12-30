<?php

declare(strict_types=1);

namespace App\Services\Identificacao;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Encryption\EncrypterInterface;
use App\Services\Authorization\OccurrencePolicy;
use Config\Permissions;
use Config\VictimCatalogs;
use DomainException;
use RuntimeException;

/** Dados parciais de vítima; não alteram nem confirmam uma identidade compartilhada. */
final class VictimRestrictedProfile
{
    public const TEXT_FIELDS = [
        'nome' => 255, 'nome_mae' => 255, 'documento' => 255,
        'documento_tipo' => 10, 'documento_uf' => 2, 'idade' => 3,
        'idade_precisao' => 20, 'tutela_estado' => 3, 'deficiencia' => 3,
        'observacoes' => 5000,
    ];

    public function __construct(private readonly BaseConnection $db, private readonly EncrypterInterface $encrypter)
    {
    }

    public static function authorized(object $actor): bool
    {
        return (! CI_DEBUG || ENVIRONMENT === 'testing') && $actor->can(Permissions::USUARIOS_GERENCIAR);
    }

    /** @return array<string, mixed> */
    public function read(object $actor, int $caseId, int $victimId): array
    {
        $this->authorizeCase($actor, $caseId);
        $victim = $this->db->table('vitimas')->select('id, nome, idade, relato, profissao')->where('ocorrencia_id', $caseId)->where('id', $victimId)->get()->getRowArray();
        if ($victim === null) throw new DomainException('Vítima não encontrada.');
        $row = $this->db->table('vitima_perfil_restrito')->where('vitima_id', $victimId)->get()->getRowArray();
        if ($row === null) {
            $data = ['nome' => $victim['nome'] ?? '', 'idade' => $victim['idade'] ?? '', 'observacoes' => $victim['relato'] ?? '', 'profissao_legado' => $victim['profissao'] ?? ''];
        } else {
            $ciphertext = base64_decode($row['dados_cifrados'], true);
            if ($ciphertext === false) throw new RuntimeException('Não foi possível ler os dados protegidos.');
            $data = json_decode($this->encrypter->decrypt($ciphertext), true, 32, JSON_THROW_ON_ERROR);
            if (! is_array($data)) throw new RuntimeException('Não foi possível ler os dados protegidos.');
            foreach (VictimCatalogs::RESTRICTED_FIELDS as $field => $table) $data[$field] = $row[$field] ?? null;
        }
        $this->audit($actor, $caseId, 'vitima_restrita_consultada');
        return $data;
    }

    /** @param array<string, mixed> $input @return array<string, string> */
    public function validate(object $actor, array $input): array
    {
        if (! self::authorized($actor)) throw new DomainException('Acesso restrito.');
        $data = [];
        foreach (self::TEXT_FIELDS as $field => $max) {
            $value = $input[$field] ?? '';
            if (! is_string($value) || mb_strlen($value) > $max) throw new DomainException('Confira os dados restritos informados.');
            $data[$field] = trim($value);
        }
        if ($data['idade'] !== '' && (! ctype_digit($data['idade']) || (int) $data['idade'] > 120)) throw new DomainException('A idade deve estar entre 0 e 120 anos.');
        if (! in_array($data['idade_precisao'], ['', 'informada', 'estimada'], true)
            || ! in_array($data['documento_tipo'], ['', 'CPF', 'RG', 'CNH'], true)
            || ! in_array($data['tutela_estado'], ['', 'sim', 'nao'], true)
            || ! in_array($data['deficiencia'], ['', 'sim', 'nao'], true)) throw new DomainException('Confira os dados restritos informados.');
        return $data;
    }

    /** Deve ser chamada na mesma transação que salva a vítima e sua auditoria. @param array<string, string> $data @param array<string, int|null> $catalogs */
    public function save(object $actor, int $caseId, int $victimId, array $data, array $catalogs): void
    {
        $this->authorizeCase($actor, $caseId);
        if ($this->db->table('vitimas')->where('id', $victimId)->where('ocorrencia_id', $caseId)->countAllResults() !== 1) throw new DomainException('Vítima não encontrada.');
        $ciphertext = base64_encode($this->encrypter->encrypt(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)));
        $record = ['dados_cifrados' => $ciphertext] + $catalogs;
        $exists = $this->db->table('vitima_perfil_restrito')->where('vitima_id', $victimId)->countAllResults() > 0;
        $ok = $exists
            ? $this->db->table('vitima_perfil_restrito')->where('vitima_id', $victimId)->update($record)
            : $this->db->table('vitima_perfil_restrito')->insert(['vitima_id' => $victimId] + $record);
        if (! $ok) throw new RuntimeException('Não foi possível salvar os dados restritos.');
    }

    private function authorizeCase(object $actor, int $caseId): void
    {
        if (! self::authorized($actor)) throw new DomainException('Acesso restrito.');
        $case = $this->db->table('ocorrencias')->select('id, user_id, status')->where('id', $caseId)->where('deleted_at', null)->get()->getRowArray();
        if ($case === null) throw new DomainException('Acesso restrito.');
        $assignments = $this->db->tableExists('ocorrencia_atribuicoes')
            ? array_map(static fn (array $row): int => (int) $row['user_id'], $this->db->table('ocorrencia_atribuicoes')->select('user_id')->where('ocorrencia_id', $caseId)->where('fim_em', null)->get()->getResultArray())
            : [];
        $permissions = $actor->can(Permissions::OCORRENCIAS_EDITAR) ? [Permissions::OCORRENCIAS_EDITAR] : [];
        $decision = (new OccurrencePolicy())->decide((int) $actor->id, $permissions, $case, OccurrencePolicy::EDIT, $assignments);
        if (! $decision['allowed'] || $decision['audit']) throw new DomainException('Acesso restrito.');
    }

    private function audit(object $actor, int $caseId, string $action): void
    {
        if (! $this->db->table('ocorrencia_revisoes')->insert([
            'ocorrencia_id' => $caseId, 'user_id' => $actor->id, 'acao' => $action,
            'comentario' => 'Acesso a dados restritos registrado.', 'created_at' => date('Y-m-d H:i:s'),
        ])) throw new RuntimeException('Não foi possível registrar a consulta.');
    }
}
