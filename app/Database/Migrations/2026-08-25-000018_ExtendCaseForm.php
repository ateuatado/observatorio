<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class ExtendCaseForm extends Migration
{
    public function up(): void
    {
        if ($this->db->getPlatform() !== 'Postgre') throw new RuntimeException('A ficha de casos exige PostgreSQL.');
        if (! $this->db->transBegin()) throw new RuntimeException('Não foi possível iniciar a migração.');
        try {
            $this->db->query('ALTER TABLE ocorrencias ADD COLUMN uf_id bigint NULL REFERENCES ufs(id) ON DELETE RESTRICT, ADD COLUMN municipio_id bigint NULL REFERENCES municipios(id) ON DELETE RESTRICT, ADD COLUMN periodo_dia_id bigint NULL REFERENCES periodos_dia(id) ON DELETE RESTRICT');
            $data = json_decode((string) file_get_contents(APPPATH . 'Database/Data/catalogos_casos_legado.json'), true, 32, JSON_THROW_ON_ERROR);
            $ufs = [];
            foreach ($data['main_uf'] as $row) {
                $source = $row['id'];
                $code = 'legado_' . $source;
                $existing = $this->db->table('ufs')->where('codigo', $code)->get()->getRowArray();
                if ($existing === null) {
                    if ($this->db->table('ufs')->where('sigla', $source)->countAllResults() > 0) throw new RuntimeException('UF já existente sem mapeamento legado: ' . $source);
                    if (! $this->db->table('ufs')->insert(['codigo' => $code, 'sigla' => $source, 'nome' => $row['nome']])) throw new RuntimeException('Falha ao importar UF.');
                    $id = (int) $this->db->insertID();
                } else {
                    if ($existing['nome'] !== $row['nome'] || trim($existing['sigla']) !== $source) throw new RuntimeException('Conflito no catálogo de UFs.');
                    $id = (int) $existing['id'];
                }
                $ufs[$source] = $id;
                $this->map('main_uf', $source, $row['nome'], 'ufs', $id);
            }
            foreach ($data['main_municipio'] as $row) {
                $code = 'legado_' . $row['id'];
                $uf = $ufs[$row['uf']] ?? throw new RuntimeException('UF legada não encontrada.');
                $existing = $this->db->table('municipios')->where('codigo', $code)->get()->getRowArray();
                if ($existing === null) {
                    if ($this->db->table('municipios')->where('uf_id', $uf)->where('nome', $row['nome'])->countAllResults() > 0) throw new RuntimeException('Município já existente sem mapeamento legado: ' . $row['nome']);
                    if (! $this->db->table('municipios')->insert(['codigo' => $code, 'nome' => $row['nome'], 'uf_id' => $uf])) throw new RuntimeException('Falha ao importar município.');
                    $id = (int) $this->db->insertID();
                } else {
                    if ($existing['nome'] !== $row['nome'] || (int) $existing['uf_id'] !== $uf) throw new RuntimeException('Conflito no catálogo de municípios.');
                    $id = (int) $existing['id'];
                }
                $this->map('main_municipio', $row['id'], $row['nome'], 'municipios', $id);
            }
            foreach ($data['main_periododia'] as $row) {
                $code = 'legado_' . $row['id'];
                $existing = $this->db->table('periodos_dia')->where('codigo', $code)->get()->getRowArray();
                if ($existing === null) {
                    if (! $this->db->table('periodos_dia')->insert(['codigo' => $code, 'nome' => $row['nome']])) throw new RuntimeException('Falha ao importar período.');
                    $id = (int) $this->db->insertID();
                } else {
                    if ($existing['nome'] !== $row['nome']) throw new RuntimeException('Conflito no catálogo de períodos.');
                    $id = (int) $existing['id'];
                }
                $this->map('main_periododia', $row['id'], $row['nome'], 'periodos_dia', $id);
            }
            if (! $this->db->transStatus() || ! $this->db->transCommit()) throw new RuntimeException('Não foi possível concluir a migração.');
        } catch (\Throwable $e) { $this->db->transRollback(); throw $e; }
    }

    private function map(string $source, string $sourceId, string $name, string $target, int $id): void
    {
        $this->db->query('INSERT INTO catalogo_legado_mapeamentos (catalogo_origem, identificador_origem, valor_origem, catalogo_destino, identificador_destino) VALUES (?, ?, ?, ?, ?) ON CONFLICT (catalogo_origem, identificador_origem, catalogo_destino) DO NOTHING', [$source, $sourceId, $name, $target, (string) $id]);
        $map = $this->db->table('catalogo_legado_mapeamentos')->where('catalogo_origem', $source)->where('identificador_origem', $sourceId)->where('catalogo_destino', $target)->get()->getRowArray();
        if ($map === null || (string) $map['identificador_destino'] !== (string) $id || $map['valor_origem'] !== $name) throw new RuntimeException('Conflito no mapeamento: ' . $source);
    }

    public function down(): void { throw new RuntimeException('A reversão exige plano de preservação dos dados.'); }
}
