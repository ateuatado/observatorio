<?php if (session('errors')): ?>
    <div class="alert alert-danger" role="alert" tabindex="-1">
        <p class="mb-1"><strong>Revise os campos informados.</strong></p>
        <ul class="mb-0">
            <?php foreach ((array) session('errors') as $error): ?>
                <li><?= esc((string) $error) ?></li>
            <?php endforeach ?>
        </ul>
    </div>
<?php endif ?>
