<?php foreach (['success' => 'success', 'error' => 'danger', 'message' => 'info'] as $key => $style): ?>
    <?php if (session()->has($key)): ?>
        <div class="alert alert-<?= $style ?>" role="status"><?= esc((string) session($key)) ?></div>
    <?php endif ?>
<?php endforeach ?>
