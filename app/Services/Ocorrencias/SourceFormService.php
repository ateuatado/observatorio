<?php

declare(strict_types=1);

namespace App\Services\Ocorrencias;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;
use RuntimeException;
use Throwable;

final class SourceFormService
{
    private const CATALOGS = ['tipo_fonte_id' => 'tipos_fonte', 'tipo_audiovisual_id' => 'tipos_audiovisual'];
    private const MIME = ['application/pdf', 'image/jpeg', 'image/png', 'audio/mpeg', 'audio/wav', 'audio/x-wav', 'video/mp4', 'text/plain'];
    public function __construct(private readonly BaseConnection $db) {}

    public function save(object $actor, int $caseId, ?int $id, array $input, ?UploadedFile $file): int
    {
        $values = [];
        foreach (['titulo' => 500, 'referencia' => 10000, 'url' => 2048, 'descricao' => 10000, 'acesso_audiovisual' => 10000, 'data_fonte' => 10, 'data_acesso' => 10] as $field => $max) {
            $raw = $input[$field] ?? '';
            if (! is_string($raw) || mb_strlen($raw) > $max) throw new DomainException('Confira os dados da fonte.');
            $values[$field] = trim($raw) === '' ? null : trim($raw);
        }
        foreach (['data_fonte', 'data_acesso'] as $field) if ($values[$field] !== null && (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $values[$field]) || ! checkdate((int) substr($values[$field], 5, 2), (int) substr($values[$field], 8, 2), (int) substr($values[$field], 0, 4)))) throw new DomainException('Informe datas válidas.');
        if ($values['url'] !== null && (! filter_var($values['url'], FILTER_VALIDATE_URL) || ! in_array(strtolower((string) parse_url($values['url'], PHP_URL_SCHEME)), ['http', 'https'], true))) throw new DomainException('Informe uma URL http ou https válida.');
        $restriction = $input['restrita'] ?? '1';
        if (! is_string($restriction) || ! in_array($restriction, ['0', '1'], true)) throw new DomainException('Selecione a classificação de acesso.');
        if ($restriction === '1' && ! SourceAccess::canReadRestricted($actor)) throw new DomainException('Os dados restritos exigem acesso autorizado e depuração desativada.');
        $values['restrita'] = (int) $restriction;
        $denuncia = $input['denuncia'] ?? '';
        if (! is_string($denuncia) || ! in_array($denuncia, ['', '0', '1'], true)) throw new DomainException('Confira a informação sobre denúncia.');
        $values['denuncia'] = $denuncia === '' ? null : $denuncia === '1';
        $fileInfo = null;
        if ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $file->isValid() || $file->hasMoved() || $file->getSize() < 1 || $file->getSize() > 20 * 1024 * 1024) throw new DomainException('O arquivo deve ter até 20 MB e estar completo.');
            $mime = $file->getMimeType();
            if (! in_array($mime, self::MIME, true)) throw new DomainException('Formato não aceito. Use PDF, JPEG, PNG, MP3, WAV, MP4 ou texto simples.');
            $original = basename(str_replace('\\', '/', $file->getClientName()));
            $original = preg_replace('/[\x00-\x1f\x7f]/u', '', $original) ?: 'arquivo';
            if (mb_strlen($original) > 255) throw new DomainException('O nome do arquivo excede 255 caracteres.');
            $hash = hash_file('sha256', $file->getTempName());
            if (! is_string($hash)) throw new RuntimeException('Não foi possível verificar o arquivo.');
            $fileInfo = ['nome_original' => $original, 'chave_armazenamento' => bin2hex(random_bytes(32)), 'mime_type' => $mime, 'tamanho_bytes' => $file->getSize(), 'sha256' => $hash, 'criado_por' => $actor->id];
        }
        if (! $this->db->transBegin()) throw new RuntimeException('Não foi possível iniciar a operação.');
        $movedPath = null;
        try {
            $case = $this->db->query('SELECT status FROM ocorrencias WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$caseId])->getRowArray();
            if ($case === null || ! in_array($case['status'], ['rascunho', 'rejeitado'], true)) throw new DomainException('Esta ocorrência não pode ser alterada.');
            $old = $id === null ? [] : $this->db->table('ocorrencia_fontes')->where('id', $id)->where('ocorrencia_id', $caseId)->get()->getRowArray();
            if ($old === null) throw new DomainException('Fonte não encontrada neste caso.');
            if ($old !== [] && ! SourceAccess::allowed($actor, $old)) throw new DomainException('Fonte restrita indisponível.');
            if ($old !== [] && (int) $old['restrita'] === 1 && $values['restrita'] === 0) throw new DomainException('A alteração de uma fonte restrita para acesso interno depende de curadoria e ainda não está disponível.');
            foreach (self::CATALOGS as $field => $table) {
                $raw = $input[$field] ?? '';
                if ($raw === '') { $values[$field] = null; if ($field === 'tipo_fonte_id' && ! empty($old[$field])) $values['tipo'] = null; continue; }
                if (! is_string($raw) || ! ctype_digit($raw) || (int) $raw < 1) throw new DomainException('Selecione opções válidas dos catálogos.');
                $item = $this->db->table($table)->where('id', (int) $raw)->get()->getRowArray();
                if ($item === null || (! in_array($item['ativo'], [true, 1, '1', 't'], true) && (int) ($old[$field] ?? 0) !== (int) $raw)) throw new DomainException('Selecione opções ativas dos catálogos.');
                if ($field === 'tipo_fonte_id' && mb_strlen($item['nome']) > 100) throw new DomainException('O nome do tipo de fonte excede o limite permitido.');
                $values[$field] = (int) $item['id'];
                if ($field === 'tipo_fonte_id') $values['tipo'] = $item['nome'];
            }
            $hasViolations = ($input['violacoes_presentes'] ?? '') === '1';
            $requested = $hasViolations ? ($input['violacoes'] ?? []) : [];
            if (! is_array($requested) || count($requested) > 1000) throw new DomainException('Selecione violações válidas.');
            $ids = [];
            foreach ($requested as $raw) { if (! is_string($raw) || ! ctype_digit($raw) || (int) $raw < 1) throw new DomainException('Selecione violações válidas.'); $ids[(int) $raw] = true; }
            if ($ids !== [] && $this->db->table('violacoes')->where('ocorrencia_id', $caseId)->whereIn('id', array_keys($ids))->countAllResults() !== count($ids)) throw new DomainException('Selecione somente violações deste caso.');
            $now = date('Y-m-d H:i:s');
            if ($id === null) {
                if (! $this->db->table('ocorrencia_fontes')->insert($values + ['ocorrencia_id' => $caseId, 'created_at' => $now, 'updated_at' => $now])) throw new RuntimeException('Não foi possível salvar a fonte.');
                $id = (int) $this->db->insertID();
            } elseif (! $this->db->table('ocorrencia_fontes')->where('id', $id)->where('ocorrencia_id', $caseId)->update($values + ['updated_at' => $now])) throw new RuntimeException('Não foi possível salvar a fonte.');
            if ($hasViolations) $this->saveLinks($actor, $caseId, $id, $ids);
            if ($fileInfo !== null) {
                $dir = WRITEPATH . 'evidencias_fontes';
                if (! is_dir($dir) && ! mkdir($dir, 0700, true) && ! is_dir($dir)) throw new RuntimeException('Não foi possível preparar o armazenamento.');
                $target = $dir . DIRECTORY_SEPARATOR . $fileInfo['chave_armazenamento'];
                if (file_exists($target)) throw new RuntimeException('Não foi possível reservar o arquivo.');
                $previousMask = umask(0077);
                try { $file->move($dir, $fileInfo['chave_armazenamento'], false); }
                finally { umask($previousMask); }
                $movedPath = $target;
                if (! is_file($movedPath)) throw new RuntimeException('Não foi possível salvar o arquivo.');
                if (DIRECTORY_SEPARATOR === '/' && (! chmod($dir, 0700) || ! chmod($movedPath, 0600))) throw new RuntimeException('Não foi possível proteger o arquivo.');
                if (! $this->db->table('arquivos')->insert($fileInfo)) throw new RuntimeException('Não foi possível registrar o arquivo.');
                $fileId = (int) $this->db->insertID();
                if (! $this->db->table('fonte_arquivos')->insert(['fonte_id' => $id, 'arquivo_id' => $fileId])) throw new RuntimeException('Não foi possível vincular o arquivo.');
            }
            $changed = [];
            foreach ($values as $field => $value) if ((string) ($old[$field] ?? '') !== (string) ($value ?? '')) $changed[] = $field;
            if ($fileInfo !== null) $changed[] = 'arquivo_adicionado';
            $description = $changed === [] ? 'Nenhum campo alterado.' : implode(', ', $changed);
            if (! $this->db->table('fonte_alteracoes')->insert(['fonte_id' => $id, 'usuario_id' => $actor->id, 'campos_alterados' => $description])) throw new RuntimeException('Não foi possível registrar o histórico.');
            if (! $this->db->table('ocorrencia_revisoes')->insert(['ocorrencia_id' => $caseId, 'user_id' => $actor->id, 'acao' => 'fonte_alterada', 'comentario' => 'Fonte #' . $id . ' salva.', 'created_at' => $now])) throw new RuntimeException('Não foi possível registrar a auditoria.');
            if (! $this->db->transStatus() || ! $this->db->transCommit()) throw new RuntimeException('Não foi possível concluir a operação.');
            return $id;
        } catch (Throwable $e) {
            $this->db->transRollback();
            if ($movedPath !== null && is_file($movedPath)) unlink($movedPath);
            throw $e;
        }
    }

    private function saveLinks(object $actor, int $caseId, int $id, array $selected): void
    {
        foreach ($this->db->table('fonte_violacoes')->where('ocorrencia_id', $caseId)->where('fonte_id', $id)->get()->getResultArray() as $row) {
            $violation = (int) $row['violacao_id']; $wanted = isset($selected[$violation]); $active = $row['removido_em'] === null;
            if ($wanted !== $active) {
                if (! $wanted && $this->db->tableExists('atribuicao_fontes') && $this->db->table('atribuicao_fontes af')->join('violacao_atribuicoes va', 'va.id = af.atribuicao_id')->where('af.fonte_id', $id)->where('af.violacao_id', $violation)->where('af.removido_em', null)->where('va.removido_em', null)->countAllResults() > 0) throw new DomainException('Retire primeiro esta fonte das relações entre vítimas e agentes nesta violação.');
                if (! $this->db->table('fonte_violacoes')->where('fonte_id', $id)->where('violacao_id', $violation)->update(['removido_em' => $wanted ? null : date('Y-m-d H:i:s')])) throw new RuntimeException('Não foi possível atualizar o vínculo.');
                $this->event($actor, $id, $violation, $wanted ? 'vinculado' : 'desvinculado');
            }
            unset($selected[$violation]);
        }
        foreach (array_keys($selected) as $violation) {
            if (! $this->db->table('fonte_violacoes')->insert(['ocorrencia_id' => $caseId, 'fonte_id' => $id, 'violacao_id' => $violation])) throw new RuntimeException('Não foi possível vincular a fonte.');
            $this->event($actor, $id, $violation, 'vinculado');
        }
    }

    private function event(object $actor, int $id, int $violation, string $action): void
    {
        if (! $this->db->table('fonte_violacao_eventos')->insert(['fonte_id' => $id, 'violacao_id' => $violation, 'usuario_id' => $actor->id, 'acao' => $action])) throw new RuntimeException('Não foi possível registrar o histórico.');
    }
}
