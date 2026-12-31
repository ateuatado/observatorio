<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="mb-4"><a href="<?= base_url('painel/ocorrencias/' . $caseId) ?>">← Voltar ao caso</a><h1 class="page-title-admin mt-2">Violação <span>#<?= (int) $item['id'] ?></span></h1><p>Caso #<?= (int) $caseId ?></p></div>
<div class="form-section"><div class="row g-3">
<?php foreach (['tipo' => 'Violação', 'conduta' => 'Conduta', 'classe' => 'Classificação jurídica indicativa', 'juridico' => 'Tipificação jurídica', 'artigo' => 'Artigo', 'justificativa' => 'Justificativa da conduta', 'observacoes' => 'Observações'] as $field => $label): ?><div class="col-md-6"><strong><?= esc($label) ?></strong><p><?= nl2br(esc($item[$field] ?: 'Não informado')) ?></p></div><?php endforeach; ?>
<?php foreach (['Partes do corpo' => $corpo, 'Meios e instrumentos' => $meios] as $label => $items): ?><div class="col-md-6"><strong><?= esc($label) ?></strong><p><?= esc($items === [] ? 'Não informado' : implode(', ', array_column($items, 'nome'))) ?></p></div><?php endforeach; ?>
</div></div>
<div class="form-section"><h2 class="h5">Vínculos com esta violação</h2>
    <p><?= (int) $links['vitimas'] ?> vítima(s), <?= (int) $links['agentes'] ?> agente(s) e <?= (int) $links['fontes'] ?> fonte(s) vinculados.</p>
    <p class="text-muted mb-0">Para alterar esses vínculos, volte ao caso e edite a vítima, o agente ou a fonte. A relação documentada entre uma vítima e um agente é registrada separadamente abaixo.</p>
</div>
<div class="form-section"><h2 class="h5">Relações documentadas entre vítimas e agentes</h2><p class="text-muted">Estas relações registram atribuições sustentadas pelas informações disponíveis; não representam conclusão jurídica.</p>
    <?php if ($canEdit): ?><a class="btn-ovpdh-outline mb-3" href="<?= base_url('painel/ocorrencias/' . $caseId . '/violacoes/' . $item['id'] . '/relacoes/nova') ?>">Registrar relação</a><?php endif; ?>
    <?php if ($relations === []): ?><p class="text-muted mb-0">Nenhuma relação documentada nesta violação.</p><?php else: ?>
    <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Vítima</th><th>Agente ou instituição</th><th>Fontes</th><?php if ($canEdit): ?><th>Ações</th><?php endif; ?></tr></thead><tbody>
    <?php foreach ($relations as $r): ?><tr><td>Vítima #<?= (int) $r['vitima_id'] ?></td><td>Agente #<?= (int) $r['agressor_id'] ?><?= ! empty($r['tipo_agente']) ? ' — ' . esc($r['tipo_agente']) : '' ?><?= ! empty($r['orgao']) ? ' · ' . esc($r['orgao']) : '' ?></td><td><?php $refs = $sourceLinks[(int) $r['id']] ?? []; if ($refs === []): ?>Não informadas<?php else: ?><?php foreach ($refs as $ref): ?><?php if ($ref['allowed']): ?><a href="<?= base_url('painel/ocorrencias/' . $caseId . '/fontes/' . $ref['id']) ?>">Fonte #<?= (int) $ref['id'] ?></a><?php else: ?>Fonte restrita<?php endif; ?> · <?php endforeach; ?><?php endif; ?></td>
        <?php if ($canEdit): ?><td><a href="<?= base_url('painel/ocorrencias/' . $caseId . '/violacoes/' . $item['id'] . '/relacoes/' . $r['id'] . '/editar') ?>">Editar fontes</a><form method="post" action="<?= base_url('painel/ocorrencias/' . $caseId . '/violacoes/' . $item['id'] . '/relacoes/' . $r['id'] . '/desfazer') ?>" class="mt-2"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-outline-danger">Desfazer relação</button></form></td><?php endif; ?></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</div>
<?= $this->endSection() ?>
