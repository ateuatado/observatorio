<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= esc($title ?? 'Painel — OVPDH') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/ovpdh.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/layouts.css') ?>?v=<?= (int) filemtime(FCPATH . 'assets/css/layouts.css') ?>">
    <?= $this->renderSection('head') ?>
</head>
<body class="ovpdh-internal">
    <a class="skip-link" href="#conteudo-principal">Ir para o conteúdo</a>
    <header class="internal-header">
        <div class="internal-header-inner">
            <a class="internal-brand" href="<?= base_url('painel') ?>">OVPDH <span>Painel</span></a>
            <button class="internal-menu-toggle" type="button" aria-controls="menu-interno" aria-expanded="false">Menu</button>
            <div id="menu-interno"><?= view('components/internal_nav') ?></div>
            <a class="internal-logout" href="<?= base_url('logout') ?>">Sair</a>
        </div>
    </header>
    <main id="conteudo-principal" class="internal-main">
        <?= view('components/breadcrumb', ['breadcrumbs' => $breadcrumbs ?? []]) ?>
        <?= view('components/flash_messages') ?>
        <?= view('components/validation_errors') ?>
        <?= $this->renderSection('content') ?>
    </main>
    <script src="<?= base_url('assets/js/navigation.js') ?>"></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
