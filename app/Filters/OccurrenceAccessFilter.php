<?php

declare(strict_types=1);

namespace App\Filters;

use App\Services\Authorization\OccurrencePolicy;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Permissions;

/**
 * Aplica permissão e escopo antes que um Controller leia uma ocorrência.
 *
 * Uso nas rotas: occurrence-access:edit ou occurrence-access:review,3.
 * O segundo argumento opcional informa o segmento da URI que contém o ID.
 */
final class OccurrenceAccessFilter implements FilterInterface
{
    private OccurrencePolicy $policy;

    public function __construct(?OccurrencePolicy $policy = null)
    {
        $this->policy = $policy ?? new OccurrencePolicy();
    }

    /**
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $action = $arguments[0] ?? null;
        $occurrenceId = $this->occurrenceId($request, $arguments[1] ?? null);
        $actor = auth()->user();

        if ($action === null || $occurrenceId === null || $actor === null || auth()->id() === null) {
            return $this->notFound();
        }

        $occurrence = db_connect()->table('ocorrencias')
            ->select('id, user_id, status')
            ->where('id', $occurrenceId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if ($occurrence === null) {
            return $this->notFound();
        }

        $decision = $this->policy->decide(
            (int) auth()->id(),
            $this->permissionsFor($actor),
            $occurrence,
            $action,
            $this->assignedUserIds($occurrenceId),
            method_exists($request, 'getPost') ? $request->getPost('exception_justification') : null,
        );

        // O fluxo legado não registra a auditoria exigida pela política.
        // Uma decisão que exige auditoria deve passar por um serviço que a
        // persista na mesma transação, não por este filtro.
        return $decision['allowed'] && ! $decision['audit'] ? null : $this->notFound();
    }

    /**
     * @param list<string>|null $arguments
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    /**
     * @return list<string>
     */
    private function permissionsFor(object $actor): array
    {
        $permissions = [];

        foreach (array_keys(Permissions::CATALOG) as $permission) {
            if (method_exists($actor, 'can') && $actor->can($permission)) {
                $permissions[] = $permission;
            }
        }

        return $permissions;
    }

    /**
     * @return list<int>
     */
    private function assignedUserIds(int $occurrenceId): array
    {
        $db = db_connect();

        // A tabela é introduzida na migration de fluxo. Antes dela, somente a
        // autoria pode ampliar o escopo, o que mantém o comportamento seguro.
        if (! $db->tableExists('ocorrencia_atribuicoes')) {
            return [];
        }

        return array_map(
            static fn (array $assignment): int => (int) $assignment['user_id'],
            $db->table('ocorrencia_atribuicoes')
                ->select('user_id')
                ->where('ocorrencia_id', $occurrenceId)
                ->where('fim_em', null)
                ->get()
                ->getResultArray(),
        );
    }

    private function occurrenceId(RequestInterface $request, ?string $segment = null): ?int
    {
        if ($segment !== null && ctype_digit($segment)) {
            $id = $request->getUri()->getSegment((int) $segment);

            return ctype_digit($id) ? (int) $id : null;
        }

        foreach ($request->getUri()->getSegments() as $value) {
            if (ctype_digit($value)) {
                return (int) $value;
            }
        }

        return null;
    }

    private function notFound(): ResponseInterface
    {
        return service('response')->setStatusCode(404);
    }
}
