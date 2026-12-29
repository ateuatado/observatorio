<?= $this->extend('layouts/internal') ?>
<?= $this->section('content') ?>
<header class="mb-4">
    <h1>Visão geral</h1>
    <p class="text-muted">Acompanhe o trabalho de documentação e curadoria.</p>
</header>
<?php if ($canSeeAll): ?><div class="row g-3 mb-4">
    <?php foreach (['rascunho' => 'Rascunhos', 'em_revisao' => 'Em revisão', 'aprovado' => 'Aprovados', 'publicado' => 'Publicados'] as $status => $label): ?>
        <div class="col-sm-6 col-lg-3"><section class="border rounded p-3 h-100"><strong class="d-block fs-3"><?= (int) ($counts[$status] ?? 0) ?></strong><span><?= esc($label) ?></span></section></div>
    <?php endforeach ?>
</div><?php endif ?>
<div class="row g-4">
    <section class="col-lg-7"><h2 class="h4">Ocorrências recentes</h2>
        <?php if (! $recentes): ?><p class="text-muted">Nenhuma ocorrência registrada.</p><?php else: ?><ul class="list-group">
            <?php foreach ($recentes as $occurrence): ?><li class="list-group-item d-flex justify-content-between"><a href="<?= base_url('painel/ocorrencias/' . $occurrence['id']) ?>"><?= esc($occurrence['titulo']) ?></a><span><?= esc($occurrence['status']) ?></span></li><?php endforeach ?>
        </ul><?php endif ?>
    </section>
    <?php if ($canReview): ?><section class="col-lg-5"><h2 class="h4">Aguardando curadoria</h2>
        <?php if (! $pendentes): ?><p class="text-muted">Não há ocorrências na fila.</p><?php else: ?><ul class="list-group">
            <?php foreach ($pendentes as $occurrence): ?><li class="list-group-item"><a href="<?= base_url('painel/curadoria/' . $occurrence['id']) ?>"><?= esc($occurrence['titulo']) ?></a></li><?php endforeach ?>
        </ul><?php endif ?>
    </section><?php endif ?>
</div>
<?= $this->endSection() ?>
