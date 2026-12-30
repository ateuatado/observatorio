<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="mb-4">
    <a href="<?= base_url('painel/ocorrencias/' . $caseId) ?>" class="text-muted text-decoration-none">← Voltar ao caso</a>
    <h1 class="page-title-admin mt-2">Curadoria de <span>identificação</span></h1>
    <p class="text-muted">Caso #<?= (int) $caseId ?> · Dados restritos à curadoria autorizada.</p>
</div>
<?php if ($error !== null): ?><div class="alert-ovpdh-error mb-3"><?= esc($error) ?></div><?php endif; ?>
<div class="form-section">
    <?php $url = base_url('painel/ocorrencias/' . $caseId . '/participantes/' . $type . '/' . $participantId . '/identificacao'); ?>
    <?php if ($active !== null): ?>
        <p>Esta participação possui identificação confirmada. Se houver erro, registre a justificativa e a fonte para desfazer o vínculo.</p>
        <?php if ($identity !== []): ?>
            <dl>
                <dt>Nome</dt><dd><?= esc($identity['nome']) ?></dd>
                <dt>Nome da mãe</dt><dd><?= esc($identity['nome_mae']) ?></dd>
                <dt>Documento</dt><dd><?= esc($identity['documento_tipo']) ?>: <?= esc($identity['documento']) ?><?= ($identity['documento_uf'] ?? '') !== '' ? ' / ' . esc($identity['documento_uf']) : '' ?></dd>
            </dl>
        <?php endif; ?>
        <?php if ($history !== []): ?>
            <h2 class="h5">Ocorrências vinculadas</h2>
            <ul>
                <?php foreach ($history as $item): ?>
                    <li><a href="<?= base_url('painel/ocorrencias/' . (int) $item['ocorrencia_id']) ?>">Caso #<?= (int) $item['ocorrencia_id'] ?> — <?= esc($item['titulo']) ?></a> (<?= $item['vitima_id'] !== null ? 'vítima' : 'agente ou instituição' ?>)</li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <form method="post" action="<?= $url ?>" class="form-admin">
            <?= csrf_field() ?>
            <div class="mb-3"><label for="justificativa">Justificativa</label><textarea required maxlength="2000" id="justificativa" name="justificativa" class="form-control"></textarea></div>
            <div class="mb-3"><label for="fonte">Fonte da decisão</label><input required maxlength="2000" id="fonte" name="fonte" class="form-control"></div>
            <button class="btn-ovpdh-outline" name="acao" value="desfazer">Desfazer identificação</button>
        </form>
    <?php else: ?>
        <p>Informe os três elementos para procurar possíveis correspondências. A identificação só será confirmada após sua análise e decisão.</p>
        <form method="post" action="<?= $url ?>" class="form-admin" autocomplete="off">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6"><label for="nome">Nome</label><input required maxlength="255" id="nome" name="nome" class="form-control" value="<?= esc($data['nome'] ?? '', 'attr') ?>"></div>
                <div class="col-md-6"><label for="nome_mae">Nome da mãe</label><input required maxlength="255" id="nome_mae" name="nome_mae" class="form-control" value="<?= esc($data['nome_mae'] ?? '', 'attr') ?>"></div>
                <div class="col-md-4"><label for="documento_tipo">Tipo de documento</label><select required id="documento_tipo" name="documento_tipo" class="form-select"><option value="">Selecione</option><?php foreach (['CPF', 'RG', 'CNH'] as $option): ?><option value="<?= $option ?>" <?= ($data['documento_tipo'] ?? '') === $option ? 'selected' : '' ?>><?= $option ?></option><?php endforeach; ?></select></div>
                <div class="col-md-4"><label for="documento">Número do documento</label><input required maxlength="255" id="documento" name="documento" class="form-control" value="<?= esc($data['documento'] ?? '', 'attr') ?>"></div>
                <div class="col-md-4"><label for="documento_uf">UF de emissão do RG</label><input maxlength="2" id="documento_uf" name="documento_uf" class="form-control" value="<?= esc($data['documento_uf'] ?? '', 'attr') ?>"></div>
            </div>
            <button class="btn-ovpdh-outline mt-3" name="acao" value="buscar" formnovalidate>Buscar correspondências</button>
            <?php if ($matches !== null): ?>
                <div class="mt-4">
                    <?php if ($matches === []): ?>
                        <p>Nenhuma correspondência exata foi encontrada. A curadoria pode confirmar um novo registro após verificar as fontes.</p>
                        <input type="hidden" name="pessoa_id" value="">
                    <?php elseif (count($matches) === 1): ?>
                        <p>Possíveis correspondências encontradas. Confira as fontes e selecione o registro correto:</p>
                        <?php foreach ($matches as $person): ?>
                        <div class="form-check"><input required class="form-check-input" type="radio" name="pessoa_id" id="pessoa-<?= (int) $person ?>" value="<?= (int) $person ?>"><label class="form-check-label" for="pessoa-<?= (int) $person ?>">Pessoa #<?= (int) $person ?></label></div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>Há mais de uma correspondência. A confirmação está bloqueada até a duplicidade ser analisada.</p>
                    <?php endif; ?>
                    <?php if (count($matches) <= 1): ?>
                    <div class="mt-3"><label for="justificativa">Justificativa da confirmação</label><textarea required maxlength="2000" id="justificativa" name="justificativa" class="form-control"><?= esc($data['justificativa'] ?? '') ?></textarea></div>
                    <div class="mt-3"><label for="fonte">Fonte da identificação</label><input required maxlength="2000" id="fonte" name="fonte" class="form-control" value="<?= esc($data['fonte'] ?? '', 'attr') ?>"></div>
                    <button class="btn-ovpdh-primary mt-3" name="acao" value="confirmar">Confirmar identificação</button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </form>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
