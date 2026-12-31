<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="mb-4"><a href="<?= base_url('painel/ocorrencias/' . $caseId . '/preparacao-publica') ?>">← Voltar à preparação pública</a><h1 class="page-title-admin mt-2">Fontes <span>do resumo</span></h1><p class="text-muted">Caso #<?= (int) $caseId ?>. Selecione as fontes a considerar na revisão do resumo público.</p></div>
<?php if ($error !== null): ?><div class="alert alert-danger" role="alert"><?= esc($error) ?></div><?php endif; ?>
<form method="post" action="<?= base_url('painel/ocorrencias/' . $caseId . '/preparacao-publica/fontes') ?>" class="form-admin">
    <?= csrf_field() ?><input type="hidden" name="fontes_presentes" value="1">
    <div class="form-section"><h2 class="form-section-title">Fontes do caso</h2>
        <p>O vínculo ajuda na conferência, mas não confirma que cada afirmação esteja sustentada nem torna a fonte pública.</p>
        <?php if ($sources === []): ?><p class="text-muted">Nenhuma fonte disponível para seleção. Cadastre fontes no caso para vinculá-las.</p><?php endif; ?>
        <?php foreach ($sources as $source): ?><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="fontes[]" id="fonte-<?= (int) $source['id'] ?>" value="<?= (int) $source['id'] ?>" <?= in_array((int) $source['id'], $links, true) ? 'checked' : '' ?>><label class="form-check-label" for="fonte-<?= (int) $source['id'] ?>">Fonte #<?= (int) $source['id'] ?> — <?= (int) $source['restrita'] === 1 ? 'restrita' : esc($source['titulo'] ?: 'sem título') ?></label></div><?php endforeach; ?>
        <?php if ($hidden): ?><p class="text-muted">Fontes restritas indisponíveis para sua conta não são alteradas por este formulário.</p><?php endif; ?>
    </div>
    <div class="d-flex flex-wrap gap-2"><button type="submit" class="btn-ovpdh-primary">Salvar fontes</button><a class="btn-ovpdh-dark" href="<?= base_url('painel/ocorrencias/' . $caseId . '/preparacao-publica') ?>">Cancelar</a></div>
</form>
<?= $this->endSection() ?>
