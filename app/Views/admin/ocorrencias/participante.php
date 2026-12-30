<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div class="mb-4">
    <a href="<?= base_url('painel/ocorrencias/' . $ocorrenciaId) ?>" class="text-muted text-decoration-none">← Voltar ao caso</a>
    <h1 class="page-title-admin mt-2"><?= $id === null ? 'Adicionar' : 'Editar' ?> <span><?= esc($config['rotulo']) ?></span></h1>
    <p class="text-muted">Caso #<?= (int) $ocorrenciaId ?>. Preencha o que souber; os campos podem ficar em branco.</p>
</div>

<div class="form-section">
    <p>O registro descreve a participação neste caso. A identificação da pessoa e o vínculo com outros casos serão tratados em uma etapa de curadoria.</p>
    <form method="post" class="form-admin" action="<?= base_url('painel/ocorrencias/' . $ocorrenciaId . '/participantes/' . $tipo . '/' . ($id === null ? 'novo' : $id . '/editar')) ?>">
        <?= csrf_field() ?>
        <div class="row g-3">
            <?php foreach ($config['campos'] as $campo => [$rotulo, $limite]): ?>
            <div class="col-md-6">
                <label for="<?= esc($campo) ?>"><?= esc($rotulo) ?></label>
                <input class="form-control" id="<?= esc($campo) ?>" name="<?= esc($campo) ?>" maxlength="<?= (int) $limite ?>" value="<?= esc(old($campo, $participante[$campo] ?? ''), 'attr') ?>">
            </div>
            <?php endforeach; ?>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-4">
            <button type="submit" class="btn-ovpdh-primary">Salvar</button>
            <a href="<?= base_url('painel/ocorrencias/' . $ocorrenciaId) ?>" class="btn-ovpdh-dark">Cancelar</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
