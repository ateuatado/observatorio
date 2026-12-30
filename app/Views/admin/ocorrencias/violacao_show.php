<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="mb-4"><a href="<?= base_url('painel/ocorrencias/' . $caseId) ?>">← Voltar ao caso</a><h1 class="page-title-admin mt-2">Violação <span>#<?= (int) $item['id'] ?></span></h1><p>Caso #<?= (int) $caseId ?></p></div>
<div class="form-section"><div class="row g-3">
<?php foreach (['tipo' => 'Violação', 'conduta' => 'Conduta', 'classe' => 'Classificação jurídica indicativa', 'juridico' => 'Tipificação jurídica', 'artigo' => 'Artigo', 'justificativa' => 'Justificativa da conduta', 'observacoes' => 'Observações'] as $field => $label): ?><div class="col-md-6"><strong><?= esc($label) ?></strong><p><?= nl2br(esc($item[$field] ?: 'Não informado')) ?></p></div><?php endforeach; ?>
<?php foreach (['Partes do corpo' => $corpo, 'Meios e instrumentos' => $meios] as $label => $items): ?><div class="col-md-6"><strong><?= esc($label) ?></strong><p><?= esc($items === [] ? 'Não informado' : implode(', ', array_column($items, 'nome'))) ?></p></div><?php endforeach; ?>
</div></div>
<?= $this->endSection() ?>
