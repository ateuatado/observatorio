<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= esc($title ?? 'Acesso à equipe — OVPDH') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/ovpdh.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/layouts.css') ?>?v=<?= (int) filemtime(FCPATH . 'assets/css/layouts.css') ?>">
    <?= $this->renderSection('head') ?>
</head>
<body class="ovpdh-auth">
    <main class="auth-shell">
        <a class="auth-brand" href="<?= base_url('/') ?>">OVPDH<span> · PUC São Paulo</span></a>
        <?= $this->renderSection('content') ?>
    </main>
</body>
</html>
