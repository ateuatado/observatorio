<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div class="mb-4">
    <a href="<?= base_url('painel/usuarios') ?>" class="text-muted text-decoration-none" style="font-size: .85rem;">
        <i class="bi bi-arrow-left"></i> Voltar à Listagem
    </a>
    <h1 class="page-title-admin mt-2">Editar Usuário: <span><?= esc($usuario->username) ?></span></h1>
    <p class="text-muted mb-0">Atualize o grupo ou status de acesso do usuário.</p>
</div>

<?= view('components/validation_errors') ?>

<form method="POST" action="<?= base_url('painel/usuarios/' . $usuario->id . '/editar') ?>" class="form-admin">
    <?= csrf_field() ?>

    <div class="form-section">
        <h2 class="form-section-title"><span>1</span> Perfis de acesso</h2>
        <div class="row g-3">
            <div class="col-md-6">
                <label for="username">Nome de Usuário</label>
                <input type="text" class="form-control" disabled value="<?= esc($usuario->username) ?>">
            </div>
            <div class="col-md-6">
                <label for="email">E-mail</label>
                <input type="text" class="form-control" disabled value="<?= esc($usuario->email) ?>">
            </div>
            <fieldset class="col-12">
                <legend class="h6">Perfis de acesso <span class="required-star">*</span></legend>
                <p class="text-muted">Selecione todos os perfis que a pessoa deve manter. É necessário selecionar ao menos um.</p>
                <input type="hidden" name="versao_grupos" value="2">
                <?php foreach ($usuario->grupos as $grupo): ?><input type="hidden" name="grupos_atuais[]" value="<?= esc($grupo, 'attr') ?>"><?php endforeach; ?>
                <?php foreach ($perfis as $codigo => $perfil): ?>
                <div class="form-check mb-2"><input type="checkbox" class="form-check-input" name="groups[]" id="perfil-<?= esc($codigo, 'attr') ?>" value="<?= esc($codigo, 'attr') ?>" <?= in_array($codigo, $usuario->grupos, true) ? 'checked' : '' ?>><label class="form-check-label" for="perfil-<?= esc($codigo, 'attr') ?>"><?= esc($perfil['title']) ?> — <?= esc($perfil['description']) ?></label></div>
                <?php endforeach; ?>
                <?php if (array_diff($usuario->grupos, array_keys($perfis)) !== []): ?><p class="text-muted">Esta conta também possui perfis antigos não exibidos. Eles serão preservados.</p><?php endif; ?>
            </fieldset>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn-ovpdh-primary">Salvar Alterações</button>
        <a href="<?= base_url('painel/usuarios') ?>" class="btn-ovpdh-dark">Cancelar</a>
    </div>
</form>

<?= $this->endSection() ?>
