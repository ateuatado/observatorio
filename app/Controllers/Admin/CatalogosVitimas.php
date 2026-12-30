<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;
use Config\VictimCatalogs;
use DomainException;
use RuntimeException;
use Throwable;

/** Administração de catálogos sem remover valores legados ou em uso. */
final class CatalogosVitimas extends BaseController
{
    private const AGENT_CATALOGS = [
        'instituicao_classes' => ['Instituições', 'Identifica o órgão ou corporação atribuído à participação.', 'ovpdh_instituicaoclasse', false],
        'instituicao_tipos' => ['Unidades ou subunidades', 'Identifica unidades vinculadas a uma instituição.', 'ovpdh_instituicaotipo', false],
    ];
    public function index(): string
    {
        return view('admin/catalogos/index', ['title' => 'Catálogos — OVPDH', 'catalogos' => VictimCatalogs::DEFINITIONS + self::AGENT_CATALOGS]);
    }

    public function show(string $table): string
    {
        $definition = $this->definition($table);
        $items = Database::connect()->table($table)->orderBy('nome')->get()->getResultArray();
        $classes = $table === 'instituicao_tipos' ? Database::connect()->table('instituicao_classes')->orderBy('nome')->get()->getResultArray() : [];
        return view('admin/catalogos/show', ['title' => 'Catálogo — OVPDH', 'table' => $table, 'definition' => $definition, 'items' => $items, 'classes' => $classes]);
    }

    public function save(string $table)
    {
        $this->definition($table);
        $action = $this->request->getPost('acao');
        $rawId = $this->request->getPost('id');
        $name = $this->request->getPost('nome');
        $reason = $this->request->getPost('motivo');
        if (! is_string($action) || ! in_array($action, ['criar', 'editar', 'ativar', 'inativar', 'excluir'], true)
            || ($rawId !== null && ! is_string($rawId)) || ($name !== null && ! is_string($name)) || ! is_string($reason)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $name = trim($name ?? '');
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 1000 || (in_array($action, ['criar', 'editar'], true) && ($name === '' || mb_strlen($name) > 255))) {
            return redirect()->back()->with('error', 'Informe o nome válido e uma justificativa de até 1.000 caracteres.');
        }
        if ($action !== 'criar' && ($rawId === null || ! ctype_digit($rawId) || (int) $rawId < 1)) throw PageNotFoundException::forPageNotFound();
        $db = Database::connect();
        if (! $db->transBegin()) throw new RuntimeException('Não foi possível iniciar a operação.');
        try {
            $before = null;
            if ($action === 'criar') {
                $new = ['codigo' => 'manual_' . bin2hex(random_bytes(12)), 'nome' => $name, 'ativo' => true];
                if ($table === 'instituicao_tipos') {
                    $parent = $this->request->getPost('instituicao_classe_id');
                    if (! is_string($parent) || ! ctype_digit($parent) || (int) $parent < 1 || $db->table('instituicao_classes')->where('id', (int) $parent)->where('ativo', true)->countAllResults() !== 1) throw new DomainException('Selecione uma instituição ativa.');
                    $new['instituicao_classe_id'] = (int) $parent;
                }
                if (! $db->table($table)->insert($new)) throw new RuntimeException('Não foi possível criar a opção.');
                $id = (int) $db->insertID();
            } else {
                $id = (int) $rawId;
                $before = $db->query("SELECT id, codigo, nome, ativo FROM {$table} WHERE id = ? FOR UPDATE", [$id])->getRowArray();
                if ($before === null) throw PageNotFoundException::forPageNotFound();
                if ($action === 'excluir') {
                    if (str_starts_with((string) $before['codigo'], 'legado_') || $this->isUsed($table, $id)) {
                        throw new DomainException('Esta opção é legada ou está em uso. Utilize a inativação para preservar o histórico.');
                    }
                    if (! $db->table($table)->where('id', $id)->delete()) throw new RuntimeException('Não foi possível excluir a opção.');
                    $new = null;
                } else {
                    if ($action === 'editar' && $name !== $before['nome'] && $this->isUsed($table, $id)) {
                        throw new DomainException('Esta opção já está em uso. Para preservar o histórico, inative-a e crie outra opção.');
                    }
                    $update = $action === 'editar' ? ['nome' => $name] : ['ativo' => $action === 'ativar'];
                    if (! $db->table($table)->where('id', $id)->update($update)) throw new RuntimeException('Não foi possível alterar a opção.');
                    $new = $db->table($table)->where('id', $id)->get()->getRowArray();
                }
            }
            if (! $db->table('catalogo_alteracoes')->insert([
                'tabela' => $table, 'item_id' => $id, 'usuario_id' => auth()->id(), 'acao' => $action,
                'antes' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'depois' => $new === null ? null : json_encode($new, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'motivo' => $reason,
            ])) throw new RuntimeException('Não foi possível registrar a auditoria.');
            if (! $db->transCommit()) throw new RuntimeException('Não foi possível concluir a operação.');
        } catch (DomainException $e) {
            $db->transRollback();
            return redirect()->back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            $db->transRollback();
            throw $e;
        }
        return redirect()->to('/painel/admin/catalogos/' . $table)->with('success', 'Catálogo atualizado.');
    }

    private function definition(string $table): array
    {
        return (VictimCatalogs::DEFINITIONS + self::AGENT_CATALOGS)[$table] ?? throw PageNotFoundException::forPageNotFound();
    }

    private function isUsed(string $table, int $id): bool
    {
        $db = Database::connect();
        if ($table === 'instituicao_classes' && ($db->table('instituicao_tipos')->where('instituicao_classe_id', $id)->countAllResults() > 0 || $db->table('agressores')->where('instituicao_classe_id', $id)->countAllResults() > 0)) return true;
        if ($table === 'instituicao_tipos' && $db->table('agressores')->where('instituicao_tipo_id', $id)->countAllResults() > 0) return true;
        foreach ([['vitimas', VictimCatalogs::PUBLIC_FIELDS], ['vitima_perfil_restrito', VictimCatalogs::RESTRICTED_FIELDS]] as [$target, $fields]) {
            foreach ($fields as $field => $catalog) {
                if ($catalog === $table && $db->table($target)->where($field, $id)->countAllResults() > 0) return true;
            }
        }
        $legacyFields = ['generos' => 'genero', 'racas_cores' => 'raca_etnia', 'escolaridades' => 'escolaridade', 'ocupacoes' => 'profissao'];
        if (isset($legacyFields[$table])) {
            $name = $db->table($table)->select('nome')->where('id', $id)->get()->getRow('nome');
            if ($name !== null && $db->table('vitimas')->where($legacyFields[$table], $name)->countAllResults() > 0) return true;
        }
        return false;
    }
}
