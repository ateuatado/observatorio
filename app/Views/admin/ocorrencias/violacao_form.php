<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$select = static function (string $field, string $table, string $label) use ($violation, $choices): void {
    $current = $violation[$field] ?? '';
    ?><label for="<?= esc($field, 'attr') ?>"><?= esc($label) ?></label><select id="<?= esc($field, 'attr') ?>" name="<?= esc($field, 'attr') ?>" class="form-select"><option value="">Não informada</option>
    <?php foreach ($choices[$table] as $item): ?><?php $active = in_array($item['ativo'], [true, 1, '1', 't'], true); ?><?php if ($active || (string) $current === (string) $item['id']): ?><option value="<?= (int) $item['id'] ?>" <?= $table === 'tipos_juridicos' && $item['classe_juridica_id'] !== null ? 'data-classe="' . (int) $item['classe_juridica_id'] . '"' : '' ?> <?= (string) $current === (string) $item['id'] ? 'selected' : '' ?>><?= esc($item['nome']) ?><?= ! empty($item['artigo']) ? ' — ' . esc($item['artigo']) : '' ?><?= $active ? '' : ' (inativa)' ?></option><?php endif; ?><?php endforeach; ?></select><?php
};
?>
<div class="mb-4"><a href="<?= base_url('painel/ocorrencias/' . $caseId) ?>" class="text-muted text-decoration-none">← Voltar ao caso</a><h1 class="page-title-admin mt-2"><?= $id === null ? 'Adicionar' : 'Editar' ?> <span>violação</span></h1><p class="text-muted">Caso #<?= (int) $caseId ?>. Preencha o que souber; o rascunho pode ficar incompleto.</p></div>
<?php if ($error !== null): ?><div class="alert-ovpdh-error mb-3" role="alert"><?= esc($error) ?></div><?php endif; ?>
<form method="post" class="form-admin" autocomplete="off" action="<?= base_url('painel/ocorrencias/' . $caseId . '/violacoes/' . ($id === null ? 'nova' : $id . '/editar')) ?>"><?= csrf_field() ?>
    <div class="form-section"><h2 class="form-section-title"><span>1</span> Violação e conduta</h2><div class="row g-3">
        <div class="col-md-6"><?php $select('tipo_violencia_id', 'tipos_violencia', 'Violação'); ?></div>
        <div class="col-md-6"><?php $select('conduta_id', 'condutas', 'Conduta'); ?></div>
        <div class="col-12"><label for="justificativa">Justificativa da conduta</label><textarea class="form-control" id="justificativa" name="justificativa" maxlength="10000" rows="3"><?= esc($violation['justificativa'] ?? '') ?></textarea></div>
    </div></div>
    <div class="form-section"><h2 class="form-section-title"><span>2</span> Classificação jurídica indicativa</h2><p class="text-muted">O enquadramento é indicativo e não representa uma conclusão judicial.</p><div class="row g-3">
        <div class="col-md-6"><?php $select('classe_juridica_id', 'classes_juridicas', 'Classificação jurídica'); ?></div>
        <div class="col-md-6"><?php $select('tipo_juridico_id', 'tipos_juridicos', 'Tipificação jurídica'); ?></div>
    </div></div>
    <div class="form-section"><h2 class="form-section-title"><span>3</span> Partes do corpo e meios</h2><p class="text-muted">Selecione todas as opções conhecidas.</p><div class="row g-4">
        <?php foreach (['corpo' => ['lesoes_corpo', 'Partes do corpo'], 'meios' => ['meios_instrumentos', 'Meios e instrumentos']] as $field => [$table, $label]): ?><fieldset class="col-md-6"><legend class="h6"><?= esc($label) ?></legend><?php foreach ($choices[$table] as $item): ?><?php $active = in_array($item['ativo'], [true, 1, '1', 't'], true); $checked = in_array((int) $item['id'], $selected[$field], true); ?><?php if ($active || $checked): ?><div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="<?= $field ?>-<?= (int) $item['id'] ?>" name="<?= $field ?>[]" value="<?= (int) $item['id'] ?>" <?= $checked ? 'checked' : '' ?>><label class="form-check-label" for="<?= $field ?>-<?= (int) $item['id'] ?>"><?= esc($item['nome']) ?><?= $active ? '' : ' (inativa)' ?></label></div><?php endif; ?><?php endforeach; ?></fieldset><?php endforeach; ?>
    </div></div>
    <div class="form-section"><h2 class="form-section-title"><span>4</span> Observações</h2><label for="observacoes">Observações sobre a violação</label><textarea class="form-control" id="observacoes" name="observacoes" maxlength="10000" rows="5"><?= esc($violation['observacoes'] ?? '') ?></textarea></div>
    <div class="d-flex flex-wrap gap-2"><button class="btn-ovpdh-primary" type="submit">Salvar violação</button><a class="btn-ovpdh-dark" href="<?= base_url('painel/ocorrencias/' . $caseId) ?>">Cancelar</a></div>
</form>
<script>
(() => {
    const category = document.getElementById('classe_juridica_id');
    const type = document.getElementById('tipo_juridico_id');
    function filter() { for (const option of type.options) { if (!option.dataset.classe) continue; option.hidden = option.dataset.classe !== category.value; option.disabled = option.hidden; if (option.hidden && option.selected) type.value = ''; } }
    category.addEventListener('change', () => { type.value = ''; filter(); });
    filter();
})();
</script>
<?= $this->endSection() ?>
