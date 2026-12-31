<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $url = base_url('painel/admin/catalogos/' . $table); ?>
<div class="mb-4">
    <a href="<?= base_url('painel/admin/catalogos') ?>" class="text-muted text-decoration-none">← Voltar aos catálogos</a>
    <h1 class="page-title-admin mt-2"><?= esc($definition[0]) ?></h1>
    <p><?= esc($definition[1]) ?> Usado na ficha de <?= isset(\Config\SourceCatalogs::DEFINITIONS[$table]) ? 'fontes' : (isset(\Config\CaseCatalogs::DEFINITIONS[$table]) ? 'casos' : (isset(\Config\ViolationCatalogs::DEFINITIONS[$table]) ? 'violações' : (str_starts_with($table, 'instituicao_') ? 'agentes ou instituições' : 'vítimas'))) ?><?= $definition[3] ? ', na seção restrita' : '' ?>.</p>
</div>
<div class="form-section">
    <h2 class="h5">Nova opção</h2>
    <form method="post" action="<?= $url ?>" class="form-admin">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6"><label for="novo-nome">Nome</label><input class="form-control" id="novo-nome" name="nome" required maxlength="255"></div>
            <div class="col-md-6"><label for="novo-motivo">Justificativa</label><input class="form-control" id="novo-motivo" name="motivo" required maxlength="1000"></div>
            <?php if ($table === 'instituicao_tipos'): ?><div class="col-md-6"><label for="instituicao_classe_id">Instituição</label><select id="instituicao_classe_id" name="instituicao_classe_id" class="form-select" required><option value="">Selecione</option><?php foreach ($classes as $class): ?><?php if (in_array($class['ativo'], [true, 1, '1', 't'], true)): ?><option value="<?= (int) $class['id'] ?>"><?= esc($class['nome']) ?></option><?php endif; ?><?php endforeach; ?></select></div><?php endif; ?>
            <?php if ($table === 'tipos_juridicos'): ?><div class="col-md-6"><label for="classe_juridica_id">Classificação jurídica</label><select id="classe_juridica_id" name="classe_juridica_id" class="form-select"><option value="">Não informada</option><?php foreach ($classes as $class): ?><?php if (in_array($class['ativo'], [true, 1, '1', 't'], true)): ?><option value="<?= (int) $class['id'] ?>"><?= esc($class['nome']) ?></option><?php endif; ?><?php endforeach; ?></select></div><div class="col-md-6"><label for="novo-artigo">Artigo</label><input id="novo-artigo" name="artigo" maxlength="255" class="form-control"></div><?php endif; ?>
            <?php if ($table === 'ufs'): ?><div class="col-md-6"><label for="nova-sigla">Sigla</label><input id="nova-sigla" name="sigla" maxlength="2" pattern="[A-Z]{2}" class="form-control" required></div><?php endif; ?>
            <?php if ($table === 'municipios'): ?><div class="col-md-6"><label for="nova-uf">UF</label><select id="nova-uf" name="uf_id" class="form-select" required><option value="">Selecione</option><?php foreach ($classes as $class): ?><?php if (in_array($class['ativo'], [true, 1, '1', 't'], true)): ?><option value="<?= (int) $class['id'] ?>"><?= esc(trim($class['sigla']) . ' — ' . $class['nome']) ?></option><?php endif; ?><?php endforeach; ?></select></div><?php endif; ?>
        </div>
        <button class="btn-ovpdh-primary mt-3" name="acao" value="criar">Adicionar opção</button>
    </form>
</div>
<div class="form-section">
    <h2 class="h5">Opções disponíveis</h2>
    <p class="text-muted">Opções em uso não podem ser renomeadas ou excluídas: inative-as e crie outras para preservar o histórico. Opções legadas também não podem ser excluídas.</p>
    <?php foreach ($items as $item): ?>
    <?php $active = in_array($item['ativo'], [true, 1, '1', 't'], true); ?>
    <form method="post" action="<?= $url ?>" class="form-admin border-top py-3">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
        <?php if ($table === 'ufs'): ?><label for="sigla-<?= (int) $item['id'] ?>">Sigla</label><input id="sigla-<?= (int) $item['id'] ?>" name="sigla" maxlength="2" pattern="[A-Z]{2}" class="form-control mb-2" value="<?= esc(trim($item['sigla']), 'attr') ?>"><?php endif; ?>
        <?php if ($table === 'municipios'): ?><label for="uf-<?= (int) $item['id'] ?>">UF</label><select id="uf-<?= (int) $item['id'] ?>" name="uf_id" class="form-select mb-2"><?php foreach ($classes as $class): ?><?php if (in_array($class['ativo'], [true, 1, '1', 't'], true) || (int) $class['id'] === (int) $item['uf_id']): ?><option value="<?= (int) $class['id'] ?>" <?= (int) $class['id'] === (int) $item['uf_id'] ? 'selected' : '' ?>><?= esc(trim($class['sigla']) . ' — ' . $class['nome']) ?></option><?php endif; ?><?php endforeach; ?></select><?php endif; ?>
        <?php if ($table === 'instituicao_tipos'): ?><?php foreach ($classes as $class): ?><?php if ((int) $class['id'] === (int) $item['instituicao_classe_id']): ?><p class="text-muted mb-1">Instituição: <?= esc($class['nome']) ?></p><?php endif; ?><?php endforeach; ?><?php endif; ?>
        <?php if ($table === 'tipos_juridicos'): ?><label for="classe-<?= (int) $item['id'] ?>">Classificação jurídica</label><select id="classe-<?= (int) $item['id'] ?>" name="classe_juridica_id" class="form-select mb-2"><option value="">Não informada</option><?php foreach ($classes as $class): ?><?php if (in_array($class['ativo'], [true, 1, '1', 't'], true) || (int) $class['id'] === (int) $item['classe_juridica_id']): ?><option value="<?= (int) $class['id'] ?>" <?= (int) $class['id'] === (int) $item['classe_juridica_id'] ? 'selected' : '' ?>><?= esc($class['nome']) ?></option><?php endif; ?><?php endforeach; ?></select><label for="artigo-<?= (int) $item['id'] ?>">Artigo</label><input id="artigo-<?= (int) $item['id'] ?>" name="artigo" maxlength="255" class="form-control mb-2" value="<?= esc($item['artigo'] ?? '', 'attr') ?>"><?php endif; ?>
        <div class="row g-2 align-items-end">
            <div class="col-md-4"><label for="nome-<?= (int) $item['id'] ?>">Nome</label><input class="form-control" id="nome-<?= (int) $item['id'] ?>" name="nome" maxlength="255" value="<?= esc($item['nome'], 'attr') ?>"></div>
            <div class="col-md-4"><label for="motivo-<?= (int) $item['id'] ?>">Justificativa</label><input class="form-control" id="motivo-<?= (int) $item['id'] ?>" name="motivo" maxlength="1000" required></div>
            <div class="col-md-4"><span class="text-muted d-block mb-1"><?= $active ? 'Ativa' : 'Inativa' ?><?= str_starts_with((string) $item['codigo'], 'legado_') ? ' · Legado' : '' ?></span>
                <button class="btn btn-sm btn-outline-dark" name="acao" value="editar">Salvar nome</button>
                <button class="btn btn-sm btn-outline-dark" name="acao" value="<?= $active ? 'inativar' : 'ativar' ?>"><?= $active ? 'Inativar' : 'Ativar' ?></button>
                <?php if (! str_starts_with((string) $item['codigo'], 'legado_')): ?><button class="btn btn-sm btn-outline-danger" name="acao" value="excluir">Excluir se não usada</button><?php endif; ?>
            </div>
        </div>
    </form>
    <?php endforeach; ?>
    <?php if ($total > 100): ?><nav class="d-flex flex-wrap align-items-center gap-3 mt-3" aria-label="Páginas do catálogo"><?php if ($page > 1): ?><a href="<?= $url ?>?pagina=<?= $page - 1 ?>">← Anterior</a><?php endif; ?><span>Página <?= (int) $page ?> de <?= (int) ceil($total / 100) ?></span><?php if ($page * 100 < $total): ?><a href="<?= $url ?>?pagina=<?= $page + 1 ?>">Próxima →</a><?php endif; ?></nav><?php endif; ?>
</div>
<?= $this->endSection() ?>
