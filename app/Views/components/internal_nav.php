<?php $user = auth()->user(); ?>
<nav class="internal-nav" aria-label="Menu principal">
    <a href="<?= base_url('painel') ?>">Visão geral</a>
    <?php if ($user?->can('ocorrencias.create')): ?><a href="<?= base_url('painel/ocorrencias/nova') ?>">Nova ocorrência</a><?php endif ?>
    <a href="<?= base_url('painel/ocorrencias') ?>">Ocorrências</a>
    <?php if ($user?->can('ocorrencias.review')): ?><a href="<?= base_url('painel/curadoria') ?>">Curadoria</a><?php endif ?>
    <?php if ($user?->can('relatorios.view')): ?><a href="<?= base_url('painel/relatorios') ?>">Indicadores</a><?php endif ?>
    <?php if ($user?->can('users.manage')): ?><a href="<?= base_url('painel/admin/usuarios') ?>">Usuários</a><?php endif ?>
    <?php if ($user?->can('historico.manage')): ?><a href="<?= base_url('painel/editorial/acervo') ?>">Acervo</a><?php endif ?>
    <?php if ($user?->can('produtos.manage')): ?><a href="<?= base_url('painel/editorial/producoes') ?>">Produções</a><?php endif ?>
</nav>
