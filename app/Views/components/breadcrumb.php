<?php $items = $breadcrumbs ?? []; ?>
<nav aria-label="Navegação estrutural" class="ovpdh-breadcrumb">
    <ol>
        <li><a href="<?= base_url('painel') ?>">Painel</a></li>
        <?php foreach ($items as $item): ?>
            <li>
                <?php if (! empty($item['url'])): ?>
                    <a href="<?= esc($item['url']) ?>"><?= esc($item['label']) ?></a>
                <?php else: ?>
                    <span aria-current="page"><?= esc($item['label']) ?></span>
                <?php endif ?>
            </li>
        <?php endforeach ?>
    </ol>
</nav>
