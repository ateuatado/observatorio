<?php

declare(strict_types=1);

namespace App\Services\Authorization;

use Config\Permissions;

/**
 * Decide o acesso de uma conta a uma ocorrência sem carregar conteúdo sensível.
 *
 * A camada que chama esta política fornece somente o identificador do ator,
 * suas permissões efetivas, metadados da ocorrência e IDs de atribuições
 * vigentes. A decisão não substitui a checagem de existência no repositório.
 */
final class OccurrencePolicy
{
    public const VIEW = 'view';
    public const EDIT = 'edit';
    public const SUBMIT = 'submit';
    public const ASSIGN = 'assign';
    public const REVIEW = 'review';
    public const PUBLISH = 'publish';
    public const UNPUBLISH = 'unpublish';
    public const ARCHIVE = 'archive';
    public const READ_RESTRICTED = 'read_restricted';

    /**
     * @var array<string, string>
     */
    private const REQUIRED_PERMISSIONS = [
        self::VIEW => Permissions::OCORRENCIAS_CONSULTAR_TODAS,
        self::EDIT => Permissions::OCORRENCIAS_EDITAR,
        self::SUBMIT => Permissions::OCORRENCIAS_ENVIAR_REVISAO,
        self::ASSIGN => Permissions::OCORRENCIAS_ATRIBUIR,
        self::REVIEW => Permissions::OCORRENCIAS_REVISAR,
        self::PUBLISH => Permissions::OCORRENCIAS_PUBLICAR,
        self::UNPUBLISH => Permissions::OCORRENCIAS_DESPUBLICAR,
        self::ARCHIVE => Permissions::OCORRENCIAS_ARQUIVAR,
        self::READ_RESTRICTED => Permissions::OCORRENCIAS_LER_RESTRITAS,
    ];

    /**
     * @var list<string>
     */
    private const EDITABLE_STATUSES = ['rascunho', 'rejeitado'];

    /**
     * @param list<string> $actorPermissions
     * @param array{id?: int, user_id?: int|string|null, status?: string|null} $occurrence
     * @param list<int> $assignedUserIds
     * @return array{allowed: bool, code: string, audit: bool}
     */
    public function decide(
        int $actorId,
        array $actorPermissions,
        array $occurrence,
        string $action,
        array $assignedUserIds = [],
        ?string $exceptionJustification = null,
    ): array {
        if (! isset(self::REQUIRED_PERMISSIONS[$action])) {
            return $this->deny('UNKNOWN_ACTION');
        }

        $isAuthor   = isset($occurrence['user_id']) && (int) $occurrence['user_id'] === $actorId;
        $isAssigned = in_array($actorId, $assignedUserIds, true);
        $status     = (string) ($occurrence['status'] ?? '');

        if ($action === self::VIEW && ($isAuthor || $isAssigned)) {
            return $this->allow();
        }

        if (! in_array(self::REQUIRED_PERMISSIONS[$action], $actorPermissions, true)) {
            return $this->deny('FORBIDDEN');
        }

        return match ($action) {
            self::EDIT => $this->decideEdit($isAuthor, $isAssigned, $status),
            self::SUBMIT => $this->decideSubmit($isAuthor, $isAssigned, $status),
            self::REVIEW, self::PUBLISH, self::UNPUBLISH => $this->decideCuration(
                $isAuthor,
                $actorPermissions,
                $exceptionJustification,
            ),
            self::ARCHIVE => $status === 'publicado'
                ? $this->deny('INVALID_STATE')
                : $this->allow(),
            self::READ_RESTRICTED => $this->allow(true),
            default => $this->allow(),
        };
    }

    /**
     * @param list<string> $actorPermissions
     * @return array{allowed: bool, code: string, audit: bool}
     */
    private function decideCuration(bool $isAuthor, array $actorPermissions, ?string $exceptionJustification): array
    {
        if (! $isAuthor) {
            return $this->allow();
        }

        $isAdministrator = in_array(Permissions::USUARIOS_GERENCIAR, $actorPermissions, true);

        if (! $isAdministrator) {
            return $this->deny('SELF_REVIEW_FORBIDDEN');
        }

        if (trim((string) $exceptionJustification) === '') {
            return $this->deny('ADMIN_SELF_REVIEW_JUSTIFICATION_REQUIRED');
        }

        return $this->allow(true);
    }

    /**
     * @return array{allowed: bool, code: string, audit: bool}
     */
    private function decideEdit(bool $isAuthor, bool $isAssigned, string $status): array
    {
        if (! $isAuthor && ! $isAssigned) {
            return $this->deny('OBJECT_SCOPE_DENIED');
        }

        return in_array($status, self::EDITABLE_STATUSES, true)
            ? $this->allow()
            : $this->deny('INVALID_STATE');
    }

    /**
     * @return array{allowed: bool, code: string, audit: bool}
     */
    private function decideSubmit(bool $isAuthor, bool $isAssigned, string $status): array
    {
        if (! $isAuthor && ! $isAssigned) {
            return $this->deny('OBJECT_SCOPE_DENIED');
        }

        return $status === 'rascunho'
            ? $this->allow()
            : $this->deny('INVALID_STATE');
    }

    /**
     * @return array{allowed: true, code: 'ALLOWED', audit: bool}
     */
    private function allow(bool $audit = false): array
    {
        return ['allowed' => true, 'code' => 'ALLOWED', 'audit' => $audit];
    }

    /**
     * @return array{allowed: false, code: string, audit: false}
     */
    private function deny(string $code): array
    {
        return ['allowed' => false, 'code' => $code, 'audit' => false];
    }
}
