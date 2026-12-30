<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$select = static function (string $field, string $table, array $values, ?string $legacy = null) use ($choices, $definitions): void {
    $current = $values[$field] ?? '';
    $old = $legacy !== null ? ($values[$legacy] ?? '') : '';
    ?>
    <label for="<?= esc($field, 'attr') ?>"><?= esc($definitions[$table][0]) ?></label>
    <select id="<?= esc($field, 'attr') ?>" name="<?= esc($field, 'attr') ?>" class="form-select">
        <option value="">Não informado</option>
        <?php if ($current === '' || $current === null): ?>
            <?php if ($old !== ''): ?><option value="legado" selected>Valor anterior: <?= esc($old) ?></option><?php endif; ?>
        <?php endif; ?>
        <?php foreach ($choices[$table] as $option): ?>
            <?php $active = in_array($option['ativo'], [true, 1, '1', 't'], true); ?>
            <?php if ($active || (string) $current === (string) $option['id']): ?>
                <option value="<?= (int) $option['id'] ?>" <?= (string) $current === (string) $option['id'] ? 'selected' : '' ?>><?= esc($option['nome']) ?><?= $active ? '' : ' (inativa)' ?></option>
            <?php endif; ?>
        <?php endforeach; ?>
    </select>
<?php }; ?>
<div class="mb-4">
    <a href="<?= base_url('painel/ocorrencias/' . $ocorrenciaId) ?>" class="text-muted text-decoration-none">← Voltar ao caso</a>
    <h1 class="page-title-admin mt-2"><?= $id === null ? 'Adicionar' : 'Editar' ?> <span>vítima</span></h1>
    <p class="text-muted">Caso #<?= (int) $ocorrenciaId ?>. Preencha o que souber; o rascunho pode ficar incompleto.</p>
</div>
<?php if ($formError !== null): ?><div class="alert-ovpdh-error mb-3"><?= esc($formError) ?></div><?php endif; ?>
<form method="post" class="form-admin" autocomplete="off" action="<?= base_url('painel/ocorrencias/' . $ocorrenciaId . '/participantes/vitimas/' . ($id === null ? 'novo' : $id . '/editar')) ?>">
    <?= csrf_field() ?><input type="hidden" name="versao_ficha" value="2">
    <div class="form-section">
        <h2 class="form-section-title"><span>1</span> Pessoa ou grupo afetado</h2>
        <div class="row g-3">
            <div class="col-md-6"><?php $select('tipo_entidade_id', $publicFields['tipo_entidade_id'], $participante); ?></div>
            <div class="col-md-6"><?php $select('genero_id', $publicFields['genero_id'], $participante, 'genero'); ?></div>
            <div class="col-md-6"><?php $select('raca_cor_id', $publicFields['raca_cor_id'], $participante, 'raca_etnia'); ?></div>
            <div class="col-md-6"><?php $select('escolaridade_id', $publicFields['escolaridade_id'], $participante, 'escolaridade'); ?></div>
            <div class="col-md-6"><label for="condicao_social">Condição social</label><input id="condicao_social" name="condicao_social" maxlength="100" class="form-control" value="<?= esc($participante['condicao_social'] ?? '', 'attr') ?>"></div>
            <div class="col-md-6"><label for="desfecho">Desfecho (campo anterior)</label><input id="desfecho" name="desfecho" maxlength="100" class="form-control" value="<?= esc($participante['desfecho'] ?? '', 'attr') ?>"><small class="text-muted">A definição deste campo ainda está em discussão.</small></div>
        </div>
        <p class="text-muted mt-3 mb-0">A ficha específica para vítimas coletivas será definida com os especialistas.</p>
    </div>

    <?php if ($message !== null): ?><div class="alert-ovpdh-error mb-3" role="alert"><?= esc($message) ?></div><?php endif; ?>
    <?php if (! $protected && $message === null): ?><p class="text-muted">Os dados de identificação e outras informações restritas são acessíveis a administradores autorizados.</p><?php endif; ?>
    <?php if ($protected): ?>
    <div class="form-section">
        <h2 class="form-section-title"><span>2</span> Dados restritos</h2>
        <p>Seção disponível provisoriamente a administradores autorizados neste caso. Dados parciais não confirmam a identidade nem vinculam automaticamente outros casos.</p>
        <input type="hidden" name="perfil_restrito" value="1">
        <div class="row g-3">
            <div class="col-md-6"><label for="nome">Nome conhecido</label><input id="nome" name="nome" maxlength="255" class="form-control" value="<?= esc($profile['nome'] ?? '', 'attr') ?>"></div>
            <div class="col-md-6"><label for="nome_mae">Nome da mãe</label><input id="nome_mae" name="nome_mae" maxlength="255" class="form-control" value="<?= esc($profile['nome_mae'] ?? '', 'attr') ?>"></div>
            <div class="col-md-4"><label for="documento_tipo">Tipo de documento</label><select id="documento_tipo" name="documento_tipo" class="form-select"><option value="">Não informado</option><?php foreach (['CPF', 'RG', 'CNH'] as $option): ?><option value="<?= $option ?>" <?= ($profile['documento_tipo'] ?? '') === $option ? 'selected' : '' ?>><?= $option ?></option><?php endforeach; ?></select></div>
            <div class="col-md-4"><label for="documento">Número do documento</label><input id="documento" name="documento" maxlength="255" class="form-control" value="<?= esc($profile['documento'] ?? '', 'attr') ?>"></div>
            <div class="col-md-4"><label for="documento_uf">UF de emissão do RG</label><input id="documento_uf" name="documento_uf" maxlength="2" class="form-control" value="<?= esc($profile['documento_uf'] ?? '', 'attr') ?>"></div>
            <div class="col-md-3"><label for="idade">Idade no fato</label><input type="number" min="0" max="120" id="idade" name="idade" class="form-control" value="<?= esc((string) ($profile['idade'] ?? ''), 'attr') ?>"></div>
            <div class="col-md-3"><label for="idade_precisao">Precisão da idade</label><select id="idade_precisao" name="idade_precisao" class="form-select"><option value="">Não informado</option><option value="informada" <?= ($profile['idade_precisao'] ?? '') === 'informada' ? 'selected' : '' ?>>Idade informada</option><option value="estimada" <?= ($profile['idade_precisao'] ?? '') === 'estimada' ? 'selected' : '' ?>>Idade estimada</option></select></div>
            <?php foreach (['tutela_estado' => 'Sob tutela do Estado', 'deficiencia' => 'Pessoa com deficiência'] as $field => $label): ?>
            <div class="col-md-3"><label for="<?= $field ?>"><?= esc($label) ?></label><select id="<?= $field ?>" name="<?= $field ?>" class="form-select"><option value="">Não informado</option><option value="sim" <?= ($profile[$field] ?? '') === 'sim' ? 'selected' : '' ?>>Sim</option><option value="nao" <?= ($profile[$field] ?? '') === 'nao' ? 'selected' : '' ?>>Não</option></select></div>
            <?php endforeach; ?>
            <?php foreach ($restrictedFields as $field => $table): ?><div class="col-md-4"><?php $select($field, $table, $profile, $field === 'ocupacao_id' ? 'profissao_legado' : null); ?></div><?php endforeach; ?>
            <div class="col-12"><label for="observacoes">Observações restritas</label><textarea id="observacoes" name="observacoes" maxlength="5000" rows="4" class="form-control"><?= esc($profile['observacoes'] ?? '') ?></textarea></div>
        </div>
    </div>
    <?php endif; ?>
    <div class="form-section">
        <h2 class="form-section-title"><span>3</span> Violações relacionadas</h2>
        <?php if (! $violationLinksReady): ?>
            <p class="mb-0 text-muted">A estrutura de vínculos ainda precisa ser atualizada neste ambiente.</p>
        <?php else: ?>
            <input type="hidden" name="violacoes_presentes" value="1">
            <?php if ($violations === []): ?>
                <p class="mb-0 text-muted">Nenhuma violação detalhada foi cadastrada para este caso. O cadastro detalhado de violações ainda será implementado; é possível salvar a vítima e fazer o vínculo depois.</p>
            <?php else: ?>
                <p>Selecione as violações deste caso relacionadas a esta vítima.</p>
                <?php foreach ($violations as $violation): ?>
                <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="violacoes[]" id="violacao-<?= (int) $violation['id'] ?>" value="<?= (int) $violation['id'] ?>" <?= in_array((int) $violation['id'], $linked, true) ? 'checked' : '' ?>><label class="form-check-label" for="violacao-<?= (int) $violation['id'] ?>">#<?= (int) $violation['id'] ?> — <?= esc($violation['tipo'] ?: ($violation['conduta'] ?: 'Violação sem classificação')) ?></label></div>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <div class="d-flex flex-wrap gap-2"><button type="submit" class="btn-ovpdh-primary">Salvar vítima</button><a class="btn-ovpdh-dark" href="<?= base_url('painel/ocorrencias/' . $ocorrenciaId) ?>">Cancelar</a></div>
</form>
<?= $this->endSection() ?>
