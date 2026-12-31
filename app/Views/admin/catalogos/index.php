<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="mb-4"><h1 class="page-title-admin">Catálogos <span>do sistema</span></h1><p class="text-muted">Administre as opções usadas nos formulários.</p></div>
<div class="row g-3">
<?php foreach ($catalogos as $table => [$name, $description, $origin, $restricted]): ?>
<div class="col-md-6"><div class="form-section h-100">
    <h2 class="h5"><?= esc($name) ?></h2>
    <p><?= esc($description) ?></p>
    <p class="text-muted">Usado em: ficha de <?= isset(\Config\SourceCatalogs::DEFINITIONS[$table]) ? 'fontes' : (isset(\Config\CaseCatalogs::DEFINITIONS[$table]) ? 'casos' : (isset(\Config\ViolationCatalogs::DEFINITIONS[$table]) ? 'violações' : (str_starts_with($table, 'instituicao_') ? 'agentes ou instituições' : 'vítimas'))) ?><?= $restricted ? ' — seção restrita' : '' ?>.</p>
    <a class="btn-ovpdh-outline" href="<?= base_url('painel/admin/catalogos/' . $table) ?>">Gerenciar opções</a>
</div></div>
<?php endforeach; ?>
</div>
<?= $this->endSection() ?>
