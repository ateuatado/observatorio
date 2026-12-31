<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $url = base_url('painel/ocorrencias/' . $caseId . '/violacoes/' . $violationId . '/relacoes/' . ($id === null ? 'nova' : $id . '/editar')); ?>
<div class="mb-4"><a href="<?= base_url('painel/ocorrencias/' . $caseId . '/violacoes/' . $violationId) ?>">← Voltar à violação</a><h1 class="page-title-admin mt-2"><?= $id === null ? 'Registrar' : 'Editar' ?> <span>relação documentada</span></h1><p class="text-muted">Caso #<?= (int) $caseId ?> · Violação #<?= (int) $violationId ?></p></div>
<?php if ($error !== null): ?><div class="alert-ovpdh-error mb-3" role="alert"><?= esc($error) ?></div><?php endif; ?>
<form method="post" action="<?= $url ?>" class="form-admin"><?= csrf_field() ?><input type="hidden" name="fontes_presentes" value="1">
    <div class="form-section"><h2 class="form-section-title"><span>1</span> Vítima e agente</h2>
        <p>Registre somente relações sustentadas pelas informações disponíveis. O registro é uma atribuição documentada e não estabelece conclusão jurídica.</p>
        <?php if ($id === null): ?>
            <?php if ($victims === [] || $agents === []): ?><p class="alert-ovpdh-error">Para registrar uma relação, primeiro vincule ao menos uma vítima e um agente a esta violação nas respectivas fichas do caso.</p><?php endif; ?>
            <div class="row g-3"><div class="col-md-6"><label for="vitima_id">Vítima</label><select id="vitima_id" name="vitima_id" class="form-select" required><option value="">Selecione</option><?php foreach ($victims as $v): ?><option value="<?= (int) $v['id'] ?>" <?= (string) ($submitted['vitima_id'] ?? '') === (string) $v['id'] ? 'selected' : '' ?>>Vítima #<?= (int) $v['id'] ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label for="agressor_id">Agente ou instituição</label><select id="agressor_id" name="agressor_id" class="form-select" required><option value="">Selecione</option><?php foreach ($agents as $a): ?><option value="<?= (int) $a['id'] ?>" <?= (string) ($submitted['agressor_id'] ?? '') === (string) $a['id'] ? 'selected' : '' ?>>Agente #<?= (int) $a['id'] ?><?= ! empty($a['tipo_agente']) ? ' — ' . esc($a['tipo_agente']) : '' ?><?= ! empty($a['orgao']) ? ' · ' . esc($a['orgao']) : '' ?></option><?php endforeach; ?></select></div></div>
        <?php else: ?><p>Vítima #<?= (int) $relation['vitima_id'] ?> · Agente #<?= (int) $relation['agressor_id'] ?></p><p class="text-muted">Para alterar as pessoas relacionadas, desfaça esta relação e registre outra.</p><?php endif; ?>
    </div>
    <div class="form-section"><h2 class="form-section-title"><span>2</span> Fontes que sustentam a relação</h2><p>Opcional. Selecione as fontes já vinculadas a esta violação.</p>
        <?php if ($hidden): ?><p class="text-muted">Há fontes restritas que não estão disponíveis nesta sessão; elas serão preservadas.</p><?php endif; ?>
        <?php if ($sources === []): ?><p class="text-muted">Nenhuma fonte disponível vinculada a esta violação. Você pode registrar a relação e indicar fontes depois.</p><?php endif; ?>
        <?php foreach ($sources as $source): ?><div class="form-check mb-2"><input type="checkbox" class="form-check-input" id="fonte-<?= (int) $source['id'] ?>" name="fontes[]" value="<?= (int) $source['id'] ?>" <?= in_array((int) $source['id'], $links, true) ? 'checked' : '' ?>><label class="form-check-label" for="fonte-<?= (int) $source['id'] ?>">Fonte #<?= (int) $source['id'] ?><?= (int) $source['restrita'] === 1 ? ' (restrita)' : (! empty($source['titulo']) ? ' — ' . esc($source['titulo']) : '') ?></label></div><?php endforeach; ?>
    </div>
    <div class="d-flex flex-wrap gap-2"><button class="btn-ovpdh-primary" type="submit" <?= $id === null && ($victims === [] || $agents === []) ? 'disabled' : '' ?>>Salvar relação</button><a class="btn-ovpdh-dark" href="<?= base_url('painel/ocorrencias/' . $caseId . '/violacoes/' . $violationId) ?>">Cancelar</a></div>
</form>
<?= $this->endSection() ?>
