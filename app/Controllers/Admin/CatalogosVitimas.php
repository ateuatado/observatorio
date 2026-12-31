<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;
use Config\VictimCatalogs;
use Config\ViolationCatalogs;
use Config\CaseCatalogs;
use Config\SourceCatalogs;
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
        return view('admin/catalogos/index', ['title' => 'Catálogos — OVPDH', 'catalogos' => VictimCatalogs::DEFINITIONS + self::AGENT_CATALOGS + ViolationCatalogs::DEFINITIONS + CaseCatalogs::DEFINITIONS + SourceCatalogs::DEFINITIONS]);
    }

    public function show(string $table): string
    {
        $definition = $this->definition($table);
        $page = max(1, (int) ($this->request->getGet('pagina') ?? 1));
        $total = Database::connect()->table($table)->countAllResults();
        $page = min($page, max(1, (int) ceil($total / 100)));
        $items = Database::connect()->table($table)->orderBy('nome')->get(100, ($page - 1) * 100)->getResultArray();
        $parentTable = ['instituicao_tipos' => 'instituicao_classes', 'tipos_juridicos' => 'classes_juridicas', 'municipios' => 'ufs'][$table] ?? null;
        $classes = $parentTable === null ? [] : Database::connect()->table($parentTable)->orderBy('nome')->get()->getResultArray();
        return view('admin/catalogos/show', ['title' => 'Catálogo — OVPDH', 'table' => $table, 'definition' => $definition, 'items' => $items, 'classes' => $classes, 'page' => $page, 'total' => $total]);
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
        if ($table === 'municipios' && in_array($action, ['criar', 'editar'], true) && mb_strlen($name) > 100) return redirect()->back()->with('error', 'O município deve ter no máximo 100 caracteres.');
        if ($table === 'tipos_fonte' && in_array($action, ['criar', 'editar'], true) && mb_strlen($name) > 100) return redirect()->back()->with('error', 'O tipo de fonte deve ter no máximo 100 caracteres.');
        if ($action !== 'criar' && ($rawId === null || ! ctype_digit($rawId) || (int) $rawId < 1)) throw PageNotFoundException::forPageNotFound();
        $db = Database::connect();
        if (! $db->transBegin()) throw new RuntimeException('Não foi possível iniciar a operação.');
        try {
            $before = null;
            if ($action === 'criar') {
                $integerActive = in_array($table, ['tipos_violencia', 'meios_instrumentos', 'lesoes_corpo'], true);
                $new = ['codigo' => 'manual_' . bin2hex(random_bytes(12)), 'nome' => $name, 'ativo' => $integerActive ? 1 : true];
                if ($table === 'instituicao_tipos') {
                    $parent = $this->request->getPost('instituicao_classe_id');
                    if (! is_string($parent) || ! ctype_digit($parent) || (int) $parent < 1 || $db->table('instituicao_classes')->where('id', (int) $parent)->where('ativo', true)->countAllResults() !== 1) throw new DomainException('Selecione uma instituição ativa.');
                    $new['instituicao_classe_id'] = (int) $parent;
                }
                if ($table === 'tipos_juridicos') {
                    $parent = $this->request->getPost('classe_juridica_id');
                    if ($parent !== '' && (! is_string($parent) || ! ctype_digit($parent) || (int) $parent < 1 || $db->table('classes_juridicas')->where('id', (int) $parent)->where('ativo', true)->countAllResults() !== 1)) throw new DomainException('Selecione uma classificação jurídica ativa.');
                    $article = $this->request->getPost('artigo');
                    if (! is_string($article) || mb_strlen($article) > 255) throw new DomainException('Confira o artigo informado.');
                    $new['classe_juridica_id'] = $parent === '' ? null : (int) $parent;
                    $new['artigo'] = trim($article) === '' ? null : trim($article);
                }
                if ($table === 'ufs') {
                    $sigla = $this->request->getPost('sigla');
                    if (! is_string($sigla) || ! preg_match('/^[A-Z]{2}$/', $sigla) || $db->table('ufs')->where('sigla', $sigla)->countAllResults() > 0) throw new DomainException('Informe uma sigla de UF válida e ainda não cadastrada.');
                    $new['sigla'] = $sigla;
                }
                if ($table === 'municipios') {
                    $parent = $this->request->getPost('uf_id');
                    if (! is_string($parent) || ! ctype_digit($parent) || (int) $parent < 1 || $db->table('ufs')->where('id', (int) $parent)->where('ativo', true)->countAllResults() !== 1) throw new DomainException('Selecione uma UF ativa.');
                    if ($db->table('municipios')->where('uf_id', (int) $parent)->where('nome', $name)->countAllResults() > 0) throw new DomainException('Esse município já existe nesta UF.');
                    $new['uf_id'] = (int) $parent;
                }
                if (! $db->table($table)->insert($new)) throw new RuntimeException('Não foi possível criar a opção.');
                $id = (int) $db->insertID();
            } else {
                $id = (int) $rawId;
                $before = $db->query("SELECT * FROM {$table} WHERE id = ? FOR UPDATE", [$id])->getRowArray();
                if ($before === null) throw PageNotFoundException::forPageNotFound();
                if ($action === 'excluir') {
                    if (str_starts_with((string) $before['codigo'], 'legado_') || $this->isUsed($table, $id)) {
                        throw new DomainException('Esta opção é legada ou está em uso. Utilize a inativação para preservar o histórico.');
                    }
                    if (! $db->table($table)->where('id', $id)->delete()) throw new RuntimeException('Não foi possível excluir a opção.');
                    $new = null;
                } else {
                    if ($action === 'editar' && ($name !== $before['nome'] || $table === 'tipos_juridicos') && $this->isUsed($table, $id)) {
                        throw new DomainException('Esta opção já está em uso. Para preservar o histórico, inative-a e crie outra opção.');
                    }
                    $integerActive = in_array($table, ['tipos_violencia', 'meios_instrumentos', 'lesoes_corpo'], true);
                    $update = $action === 'editar' ? ['nome' => $name] : ['ativo' => $integerActive ? (int) ($action === 'ativar') : $action === 'ativar'];
                    if ($action === 'editar' && $table === 'tipos_juridicos') {
                        $article = $this->request->getPost('artigo');
                        $parent = $this->request->getPost('classe_juridica_id');
                        if (! is_string($article) || mb_strlen($article) > 255) throw new DomainException('Confira o artigo informado.');
                        if (! is_string($parent) || ($parent !== '' && (! ctype_digit($parent) || (int) $parent < 1 || $db->table('classes_juridicas')->where('id', (int) $parent)->countAllResults() !== 1))) throw new DomainException('Selecione uma classificação jurídica válida.');
                        $update['artigo'] = trim($article) === '' ? null : trim($article);
                        $update['classe_juridica_id'] = $parent === '' ? null : (int) $parent;
                    }
                    if ($action === 'editar' && $table === 'ufs') {
                        $sigla = $this->request->getPost('sigla');
                        if (! is_string($sigla) || ! preg_match('/^[A-Z]{2}$/', $sigla) || $db->table('ufs')->where('sigla', $sigla)->where('id !=', $id)->countAllResults() > 0) throw new DomainException('Informe uma sigla de UF válida e ainda não cadastrada.');
                        if ($sigla !== trim($before['sigla']) && $this->isUsed($table, $id)) throw new DomainException('Esta UF está em uso. Inative-a e crie outra.');
                        $update['sigla'] = $sigla;
                    }
                    if ($action === 'editar' && $table === 'municipios') {
                        $parent = $this->request->getPost('uf_id');
                        if (! is_string($parent) || ! ctype_digit($parent) || $db->table('ufs')->where('id', (int) $parent)->countAllResults() !== 1) throw new DomainException('Selecione uma UF válida.');
                        if ((int) $parent !== (int) $before['uf_id'] && $this->isUsed($table, $id)) throw new DomainException('Este município está em uso. Inative-o e crie outro.');
                        if ($db->table('municipios')->where('uf_id', (int) $parent)->where('nome', $name)->where('id !=', $id)->countAllResults() > 0) throw new DomainException('Esse município já existe nesta UF.');
                        $update['uf_id'] = (int) $parent;
                    }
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
        return (VictimCatalogs::DEFINITIONS + self::AGENT_CATALOGS + ViolationCatalogs::DEFINITIONS + CaseCatalogs::DEFINITIONS + SourceCatalogs::DEFINITIONS)[$table] ?? throw PageNotFoundException::forPageNotFound();
    }

    private function isUsed(string $table, int $id): bool
    {
        $db = Database::connect();
        if ($table === 'tipos_fonte' && $db->table('ocorrencia_fontes')->where('tipo_fonte_id', $id)->countAllResults() > 0) return true;
        if ($table === 'tipos_audiovisual' && $db->table('ocorrencia_fontes')->where('tipo_audiovisual_id', $id)->countAllResults() > 0) return true;
        if ($table === 'ufs' && ($db->table('municipios')->where('uf_id', $id)->countAllResults() > 0 || $db->table('ocorrencias')->where('uf_id', $id)->countAllResults() > 0)) return true;
        if ($table === 'municipios' && $db->table('ocorrencias')->where('municipio_id', $id)->countAllResults() > 0) return true;
        if ($table === 'periodos_dia' && $db->table('ocorrencias')->where('periodo_dia_id', $id)->countAllResults() > 0) return true;
        $violationFields = ['tipos_violencia' => 'tipo_violencia_id', 'condutas' => 'conduta_id', 'classes_juridicas' => 'classe_juridica_id', 'tipos_juridicos' => 'tipo_juridico_id'];
        if (isset($violationFields[$table]) && $db->table('violacoes')->where($violationFields[$table], $id)->countAllResults() > 0) return true;
        if ($table === 'classes_juridicas' && $db->table('tipos_juridicos')->where('classe_juridica_id', $id)->countAllResults() > 0) return true;
        if ($table === 'meios_instrumentos' && $db->table('violacao_meios_instrumentos')->where('meio_instrumento_id', $id)->countAllResults() > 0) return true;
        if ($table === 'lesoes_corpo' && $db->table('violacao_lesoes_corpo')->where('lesao_corpo_id', $id)->countAllResults() > 0) return true;
        if ($table === 'tipos_violencia' && $db->table('ocorrencia_tipos_violencia')->where('tipo_violencia_id', $id)->countAllResults() > 0) return true;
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
