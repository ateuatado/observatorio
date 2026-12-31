<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$select = static function (string $field, string $table, string $label) use ($source, $catalogs): void {
    $current = (string) ($source[$field] ?? '');
    ?><label for="<?= esc($field, 'attr') ?>"><?= esc($label) ?></label><select id="<?= esc($field, 'attr') ?>" name="<?= esc($field, 'attr') ?>" class="form-select"><option value="">Não informado</option>
    <?php foreach ($catalogs[$table] as $item): ?><?php $active = in_array($item['ativo'], [true, 1, '1', 't'], true); ?><?php if ($active || $current === (string) $item['id']): ?><option value="<?= (int) $item['id'] ?>" <?= $current === (string) $item['id'] ? 'selected' : '' ?>><?= esc($item['nome']) ?><?= $active ? '' : ' (inativo)' ?></option><?php endif; ?><?php endforeach; ?></select><?php
};
?>
<div class="mb-4"><a href="<?= base_url('painel/ocorrencias/' . $caseId) ?>">← Voltar ao caso</a><h1 class="page-title-admin mt-2"><?= $id === null ? 'Adicionar' : 'Editar' ?> <span>fonte</span></h1><p class="text-muted">Caso #<?= (int) $caseId ?>. Registre as informações disponíveis; o rascunho pode ficar incompleto.</p></div>
<?php if ($error !== null): ?><div class="alert-ovpdh-error mb-3" role="alert"><?= esc($error) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="form-admin" autocomplete="off" action="<?= base_url('painel/ocorrencias/' . $caseId . '/fontes/' . ($id === null ? 'nova' : $id . '/editar')) ?>"><?= csrf_field() ?>
    <div class="form-section"><h2 class="form-section-title"><span>1</span> Dados da fonte</h2><div class="row g-3">
        <div class="col-md-6"><?php $select('tipo_fonte_id', 'tipos_fonte', 'Tipo de fonte'); ?><?php if (empty($source['tipo_fonte_id']) && ! empty($source['tipo'])): ?><small class="text-muted">Tipo anterior preservado: <?= esc($source['tipo']) ?></small><?php endif; ?></div>
        <div class="col-md-6"><label for="titulo">Título</label><input id="titulo" name="titulo" maxlength="500" class="form-control" value="<?= esc($source['titulo'] ?? '', 'attr') ?>"></div>
        <div class="col-md-6"><label for="url">Link da fonte</label><input type="url" id="url" name="url" maxlength="2048" class="form-control" value="<?= esc($source['url'] ?? '', 'attr') ?>"><small class="text-muted">Opcional. Fontes físicas, entrevistas e processos podem ser descritos abaixo.</small></div>
        <div class="col-md-3"><label for="data_fonte">Data da fonte</label><input type="date" id="data_fonte" name="data_fonte" class="form-control" value="<?= esc($source['data_fonte'] ?? '', 'attr') ?>"></div>
        <div class="col-md-3"><label for="data_acesso">Data de acesso</label><input type="date" id="data_acesso" name="data_acesso" class="form-control" value="<?= esc($source['data_acesso'] ?? '', 'attr') ?>"></div>
        <div class="col-12"><label for="referencia">Referência ou forma de acesso</label><textarea id="referencia" name="referencia" maxlength="10000" rows="3" class="form-control"><?= esc($source['referencia'] ?? '') ?></textarea></div>
        <div class="col-12"><label for="descricao">Observações sobre a fonte</label><textarea id="descricao" name="descricao" maxlength="10000" rows="4" class="form-control"><?= esc($source['descricao'] ?? '') ?></textarea></div>
    </div></div>
    <div class="form-section"><h2 class="form-section-title"><span>2</span> Conteúdo audiovisual e denúncia</h2><div class="row g-3">
        <div class="col-md-6"><?php $select('tipo_audiovisual_id', 'tipos_audiovisual', 'Tipo de conteúdo audiovisual'); ?></div>
        <div class="col-md-6"><label for="denuncia">A fonte é uma denúncia?</label><select id="denuncia" name="denuncia" class="form-select"><option value="">Não informado</option><option value="1" <?= in_array($source['denuncia'] ?? null, [true, 1, '1', 't'], true) ? 'selected' : '' ?>>Sim</option><option value="0" <?= in_array($source['denuncia'] ?? null, [false, 0, '0', 'f'], true) ? 'selected' : '' ?>>Não</option></select></div>
        <div class="col-12"><label for="acesso_audiovisual">Referência ou acesso ao conteúdo audiovisual</label><textarea id="acesso_audiovisual" name="acesso_audiovisual" maxlength="10000" rows="3" class="form-control"><?= esc($source['acesso_audiovisual'] ?? '') ?></textarea></div>
    </div></div>
    <div class="form-section"><h2 class="form-section-title"><span>3</span> Acesso e arquivo</h2>
        <p>A fonte é de trabalho e não é publicada automaticamente. Selecione “Restrita” para dados sensíveis: o acesso exige permissão específica e é registrado.</p>
        <?php if (! $canRestricted): ?><p class="text-muted">Dados restritos exigem permissão específica e depuração desativada. Para registrar uma fonte sem dados sensíveis neste ambiente, selecione “Interna”.</p><?php endif; ?>
        <div class="row g-3"><div class="col-md-6"><label for="restrita">Classificação de acesso</label><select id="restrita" name="restrita" class="form-select"><option value="1" <?= (string) ($source['restrita'] ?? '1') === '1' ? 'selected' : '' ?>>Restrita</option><?php if ($id === null || (int) ($source['restrita'] ?? 1) === 0): ?><option value="0" <?= (string) ($source['restrita'] ?? '') === '0' ? 'selected' : '' ?>>Interna ao caso</option><?php endif; ?></select></div>
        <div class="col-md-6"><label for="arquivo">Adicionar arquivo</label><input type="file" id="arquivo" name="arquivo" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.mp3,.wav,.mp4,.txt"><small class="text-muted">PDF, imagem, MP3, WAV, MP4 ou texto; até 20 MB, sujeito ao limite do servidor.</small></div></div>
        <?php if ($id !== null): ?><p class="text-muted mt-2 mb-0">Arquivos já adicionados ficam preservados. Consulte a fonte para baixá-los.</p><?php endif; ?>
    </div>
    <div class="form-section"><h2 class="form-section-title"><span>4</span> Violações relacionadas</h2><input type="hidden" name="violacoes_presentes" value="1">
        <?php if ($violations === []): ?><p class="text-muted mb-0">Nenhuma violação detalhada foi cadastrada neste caso. O vínculo pode ser feito depois.</p><?php else: ?><p>Selecione as violações deste caso sustentadas pela fonte.</p>
        <?php foreach ($violations as $violation): ?><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="violacoes[]" id="violacao-<?= (int) $violation['id'] ?>" value="<?= (int) $violation['id'] ?>" <?= in_array((int) $violation['id'], $links, true) ? 'checked' : '' ?>><label class="form-check-label" for="violacao-<?= (int) $violation['id'] ?>">#<?= (int) $violation['id'] ?> — <?= esc($violation['tipo'] ?: ($violation['conduta'] ?: 'Violação sem classificação')) ?></label></div><?php endforeach; ?><?php endif; ?>
    </div>
    <div class="d-flex flex-wrap gap-2"><button class="btn-ovpdh-primary" type="submit">Salvar fonte</button><a class="btn-ovpdh-dark" href="<?= base_url('painel/ocorrencias/' . $caseId) ?>">Cancelar</a></div>
</form>
<?= $this->endSection() ?>
