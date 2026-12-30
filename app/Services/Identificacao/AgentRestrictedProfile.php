<?php

declare(strict_types=1);

namespace App\Services\Identificacao;

use App\Services\Authorization\OccurrencePolicy;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Encryption\EncrypterInterface;
use Config\Permissions;
use DomainException;
use RuntimeException;

final class AgentRestrictedProfile
{
    public const FIELDS = ['nome' => 255, 'nome_mae' => 255, 'documento_tipo' => 10, 'documento' => 255, 'documento_uf' => 2, 'observacoes' => 5000];

    public function __construct(private readonly BaseConnection $db, private readonly EncrypterInterface $encrypter) {}

    public function validate(object $actor, array $input): array
    {
        if (! VictimRestrictedProfile::authorized($actor)) throw new DomainException('Acesso restrito indisponível.');
        $data = [];
        foreach (self::FIELDS as $field => $max) {
            $value = $input[$field] ?? '';
            if (! is_string($value) || mb_strlen($value) > $max) throw new DomainException('Confira os dados restritos informados.');
            $data[$field] = trim($value);
        }
        if (! in_array($data['documento_tipo'], ['', 'CPF', 'RG', 'CNH'], true)) throw new DomainException('Confira o tipo de documento.');
        return $data;
    }

    public function read(object $actor, int $caseId, int $agentId): array
    {
        $this->authorizeCase($actor, $caseId);
        $agent = $this->db->table('agressores')->select('identificacao, observacoes')->where('ocorrencia_id', $caseId)->where('id', $agentId)->get()->getRowArray();
        if ($agent === null) throw new DomainException('Agente não encontrado.');
        $row = $this->db->table('agressor_perfil_restrito')->where('agressor_id', $agentId)->get()->getRowArray();
        if ($row === null) $data = ['nome' => $agent['identificacao'] ?? '', 'observacoes' => $agent['observacoes'] ?? ''];
        else {
            $ciphertext = base64_decode($row['dados_cifrados'], true);
            if ($ciphertext === false) throw new RuntimeException('Não foi possível ler os dados protegidos.');
            $data = json_decode($this->encrypter->decrypt($ciphertext), true, 32, JSON_THROW_ON_ERROR);
            if (! is_array($data)) throw new RuntimeException('Não foi possível ler os dados protegidos.');
        }
        if (! $this->db->table('ocorrencia_revisoes')->insert(['ocorrencia_id' => $caseId, 'user_id' => $actor->id, 'acao' => 'agente_restrito_consultado', 'comentario' => 'Acesso a dados restritos registrado.', 'created_at' => date('Y-m-d H:i:s')])) throw new RuntimeException('Não foi possível registrar a consulta.');
        return $data;
    }

    public function save(object $actor, int $caseId, int $agentId, array $data): void
    {
        $this->authorizeCase($actor, $caseId);
        if ($this->db->table('agressores')->where('id', $agentId)->where('ocorrencia_id', $caseId)->countAllResults() !== 1) throw new DomainException('Agente não encontrado.');
        $encrypted = base64_encode($this->encrypter->encrypt(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)));
        $exists = $this->db->table('agressor_perfil_restrito')->where('agressor_id', $agentId)->countAllResults() > 0;
        $ok = $exists ? $this->db->table('agressor_perfil_restrito')->where('agressor_id', $agentId)->update(['dados_cifrados' => $encrypted]) : $this->db->table('agressor_perfil_restrito')->insert(['agressor_id' => $agentId, 'dados_cifrados' => $encrypted]);
        if (! $ok) throw new RuntimeException('Não foi possível salvar os dados restritos.');
    }

    private function authorizeCase(object $actor, int $caseId): void
    {
        if (! VictimRestrictedProfile::authorized($actor)) throw new DomainException('Acesso restrito.');
        $case = $this->db->table('ocorrencias')->select('id, user_id, status')->where('id', $caseId)->where('deleted_at', null)->get()->getRowArray();
        if ($case === null) throw new DomainException('Acesso restrito.');
        $assignments = $this->db->tableExists('ocorrencia_atribuicoes') ? array_map(static fn (array $row): int => (int) $row['user_id'], $this->db->table('ocorrencia_atribuicoes')->select('user_id')->where('ocorrencia_id', $caseId)->where('fim_em', null)->get()->getResultArray()) : [];
        $permissions = $actor->can(Permissions::OCORRENCIAS_EDITAR) ? [Permissions::OCORRENCIAS_EDITAR] : [];
        $decision = (new OccurrencePolicy())->decide((int) $actor->id, $permissions, $case, OccurrencePolicy::EDIT, $assignments);
        if (! $decision['allowed'] || $decision['audit']) throw new DomainException('Acesso restrito.');
    }
}
