<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="mb-4">
    <a href="<?= base_url('painel/ocorrencias/' . $case['id']) ?>">← Voltar ao caso</a>
    <h1 class="page-title-admin mt-2">Preparação <span>pública</span></h1>
    <p class="text-muted">Caso #<?= (int) $case['id'] ?>. Estes dados são um rascunho para futura revisão; salvá-los não publica o caso.</p>
</div>
<?php if ($error !== null): ?><div class="alert alert-danger" role="alert"><?= esc($error) ?></div><?php endif; ?>
<?php if ($warnings !== []): ?>
<div class="alert alert-warning" role="status">
    <strong>Confira possíveis dados identificáveis no resumo exibido:</strong>
    <ul class="mb-2"><?php foreach ($warnings as $warning): ?><li><?= esc($warning) ?></li><?php endforeach; ?></ul>
    O aviso é apenas indicativo e pode conter enganos. A revisão humana deve examinar todo o texto.
</div>
<?php endif; ?>
<form method="post" action="<?= base_url('painel/ocorrencias/' . $case['id'] . '/preparacao-publica') ?>" class="form-admin" autocomplete="off">
    <?= csrf_field() ?>
    <div class="form-section">
        <h2 class="form-section-title">Conteúdo para avaliação</h2>
        <div class="mb-4">
            <label for="resumo_publico">Resumo público proposto</label>
            <textarea class="form-control" id="resumo_publico" name="resumo_publico" maxlength="10000" rows="7"><?= esc($case['resumo_publico'] ?? '') ?></textarea>
            <p class="text-muted mt-2">Escreva um resumo próprio, sem copiar automaticamente o relato interno. A curadoria precisará revisar os dados pessoais e o risco de identificação.</p>
            <p class="text-muted mt-2">Após salvar, o sistema alerta sobre alguns possíveis documentos, telefones, e-mails e endereços. A ausência de alertas não significa que o texto esteja seguro: nomes e outros detalhes também exigem revisão.</p>
        </div>
        <div class="mb-3">
            <label for="localizacao_publica_tipo">Localização pública pretendida</label>
            <select class="form-select" id="localizacao_publica_tipo" name="localizacao_publica_tipo">
                <option value="">Não definida</option>
                <?php foreach (['municipio' => 'Município', 'bairro' => 'Bairro, sujeito à aprovação', 'area' => 'Área generalizada'] as $value => $label): ?>
                    <option value="<?= esc($value) ?>" <?= ($case['localizacao_publica_tipo'] ?? '') === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                <?php endforeach; ?>
            </select>
            <p class="text-muted mt-2 mb-0">A opção indica uma intenção de publicação; a localização divulgada será definida e revisada na etapa de curadoria.</p>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2"><button type="submit" class="btn-ovpdh-primary">Salvar rascunho</button><a class="btn-ovpdh-dark" href="<?= base_url('painel/ocorrencias/' . $case['id']) ?>">Cancelar</a></div>
</form>
<div class="form-section mt-4"><h2 class="form-section-title">Fontes para revisão do resumo</h2><p>Indique quais fontes do caso ajudam a fundamentar o texto. A curadoria deverá conferir cada afirmação.</p><a href="<?= base_url('painel/ocorrencias/' . $case['id'] . '/preparacao-publica/fontes') ?>">Selecionar fontes</a></div>
<?= $this->endSection() ?>
