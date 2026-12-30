<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="mb-4">
    <a href="<?= base_url('painel/ocorrencias/' . $ocorrenciaId) ?>" class="text-muted text-decoration-none">← Voltar ao caso</a>
    <h1 class="page-title-admin mt-2"><?= $id === null ? 'Adicionar' : 'Editar' ?> <span>agente ou instituição</span></h1>
    <p class="text-muted">Caso #<?= (int) $ocorrenciaId ?>. Preencha o que souber; o rascunho pode ficar incompleto.</p>
</div>
<?php if ($formError !== null): ?><div class="alert-ovpdh-error mb-3" role="alert"><?= esc($formError) ?></div><?php endif; ?>
<form method="post" class="form-admin" autocomplete="off" action="<?= base_url('painel/ocorrencias/' . $ocorrenciaId . '/participantes/agentes/' . ($id === null ? 'novo' : $id . '/editar')) ?>">
    <?= csrf_field() ?><input type="hidden" name="versao_ficha" value="2">
    <div class="form-section">
        <h2 class="form-section-title"><span>1</span> Agente ou instituição</h2>
        <p>O registro descreve uma participação neste caso. A atribuição não confirma, por si só, a identidade ou responsabilidade de uma pessoa.</p>
        <div class="row g-3">
            <div class="col-md-6"><label for="tipo_agente">Tipo de agente</label><input id="tipo_agente" name="tipo_agente" maxlength="100" class="form-control" value="<?= esc($participante['tipo_agente'] ?? '', 'attr') ?>"></div>
            <div class="col-md-6"><label for="instituicao_classe_id">Instituição</label><select id="instituicao_classe_id" name="instituicao_classe_id" class="form-select"><option value="">Não informada</option>
                <?php if (empty($participante['instituicao_classe_id']) && ! empty($participante['orgao'])): ?><option value="legado" selected>Valor anterior: <?= esc($participante['orgao']) ?></option><?php endif; ?>
                <?php foreach ($classes as $item): ?><?php $active = in_array($item['ativo'], [true, 1, '1', 't'], true); ?><?php if ($active || (string) ($participante['instituicao_classe_id'] ?? '') === (string) $item['id']): ?><option value="<?= (int) $item['id'] ?>" <?= (string) ($participante['instituicao_classe_id'] ?? '') === (string) $item['id'] ? 'selected' : '' ?>><?= esc($item['nome']) ?><?= $active ? '' : ' (inativa)' ?></option><?php endif; ?><?php endforeach; ?>
            </select></div>
            <div class="col-md-6"><label for="instituicao_tipo_id">Unidade ou subunidade</label><select id="instituicao_tipo_id" name="instituicao_tipo_id" class="form-select"><option value="">Não informada</option>
                <?php if (empty($participante['instituicao_tipo_id']) && ! empty($participante['batalhao'])): ?><option value="legado" selected>Valor anterior: <?= esc($participante['batalhao']) ?></option><?php endif; ?>
                <?php foreach ($unidades as $item): ?><?php $active = in_array($item['ativo'], [true, 1, '1', 't'], true); ?><?php if ($active || (string) ($participante['instituicao_tipo_id'] ?? '') === (string) $item['id']): ?><option data-classe="<?= (int) $item['instituicao_classe_id'] ?>" value="<?= (int) $item['id'] ?>" <?= (string) ($participante['instituicao_tipo_id'] ?? '') === (string) $item['id'] ? 'selected' : '' ?>><?= esc($item['nome']) ?><?= $active ? '' : ' (inativa)' ?></option><?php endif; ?><?php endforeach; ?>
            </select><small class="text-muted">Selecione primeiro a instituição.</small></div>
            <div class="col-md-6"><label for="posto">Cargo, função ou patente</label><input id="posto" name="posto" maxlength="100" class="form-control" value="<?= esc($participante['posto'] ?? '', 'attr') ?>"></div>
        </div>
    </div>
    <?php if ($message !== null): ?><div class="alert-ovpdh-error mb-3" role="alert"><?= esc($message) ?></div><?php endif; ?>
    <?php if ($protected): ?><div class="form-section"><h2 class="form-section-title"><span>2</span> Dados restritos</h2>
        <p>Disponível a administradores autorizados. Estes dados não confirmam a identidade nem vinculam automaticamente outros casos.</p>
        <input type="hidden" name="perfil_restrito" value="1"><div class="row g-3">
            <?php foreach (['nome' => 'Nome conhecido', 'nome_mae' => 'Nome da mãe'] as $field => $label): ?><div class="col-md-6"><label for="<?= $field ?>"><?= esc($label) ?></label><input class="form-control" id="<?= $field ?>" name="<?= $field ?>" maxlength="255" value="<?= esc($profile[$field] ?? '', 'attr') ?>"></div><?php endforeach; ?>
            <div class="col-md-4"><label for="documento_tipo">Tipo de documento</label><select id="documento_tipo" name="documento_tipo" class="form-select"><option value="">Não informado</option><?php foreach (['CPF', 'RG', 'CNH'] as $option): ?><option value="<?= $option ?>" <?= ($profile['documento_tipo'] ?? '') === $option ? 'selected' : '' ?>><?= $option ?></option><?php endforeach; ?></select></div>
            <div class="col-md-4"><label for="documento">Número do documento</label><input id="documento" name="documento" maxlength="255" class="form-control" value="<?= esc($profile['documento'] ?? '', 'attr') ?>"></div>
            <div class="col-md-4"><label for="documento_uf">UF de emissão do RG</label><input id="documento_uf" name="documento_uf" maxlength="2" class="form-control" value="<?= esc($profile['documento_uf'] ?? '', 'attr') ?>"></div>
            <div class="col-12"><label for="observacoes">Observações restritas</label><textarea id="observacoes" name="observacoes" maxlength="5000" rows="4" class="form-control"><?= esc($profile['observacoes'] ?? '') ?></textarea></div>
        </div></div><?php elseif ($message === null): ?><p class="text-muted">Os dados de identificação e observações restritas são acessíveis a administradores autorizados.</p><?php endif; ?>
    <div class="form-section"><h2 class="form-section-title"><span>3</span> Violações relacionadas</h2>
        <input type="hidden" name="violacoes_presentes" value="1">
        <?php if ($violations === []): ?><p class="text-muted mb-0">Nenhuma violação detalhada foi cadastrada neste caso. É possível salvar o agente e fazer o vínculo depois.</p><?php else: ?>
        <p>Selecione as violações deste caso relacionadas a esta participação.</p>
        <?php foreach ($violations as $violation): ?><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="violacoes[]" id="violacao-<?= (int) $violation['id'] ?>" value="<?= (int) $violation['id'] ?>" <?= in_array((int) $violation['id'], $linked, true) ? 'checked' : '' ?>><label class="form-check-label" for="violacao-<?= (int) $violation['id'] ?>">#<?= (int) $violation['id'] ?> — <?= esc($violation['tipo'] ?: ($violation['conduta'] ?: 'Violação sem classificação')) ?></label></div><?php endforeach; ?><?php endif; ?>
    </div>
    <div class="d-flex flex-wrap gap-2"><button class="btn-ovpdh-primary" type="submit">Salvar agente</button><a class="btn-ovpdh-dark" href="<?= base_url('painel/ocorrencias/' . $ocorrenciaId) ?>">Cancelar</a></div>
</form>
<script>
(() => {
    const institution = document.getElementById('instituicao_classe_id');
    const unit = document.getElementById('instituicao_tipo_id');
    function filterUnits() {
        for (const option of unit.options) {
            if (!option.dataset.classe) continue;
            option.hidden = option.dataset.classe !== institution.value;
            option.disabled = option.hidden;
            if (option.hidden && option.selected) unit.value = '';
        }
    }
    institution.addEventListener('change', () => { unit.value = ''; filterUnits(); });
    filterUnits();
})();
</script>
<?= $this->endSection() ?>
