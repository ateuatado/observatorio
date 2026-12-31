<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div class="mb-4">
    <a href="<?= base_url('painel/ocorrencias') ?>" class="text-muted text-decoration-none" style="font-size: .85rem;">
        <i class="bi bi-arrow-left"></i> Voltar à Listagem
    </a>
    <div class="d-flex justify-content-between align-items-center mt-2">
        <h1 class="page-title-admin">Detalhes do Caso <span>#<?= $ocorrencia['id'] ?></span></h1>
        <div class="d-flex gap-2">
            <?php if ($podeEditar): ?>
            <a href="<?= base_url('painel/ocorrencias/' . $ocorrencia['id'] . '/editar') ?>" class="btn-ovpdh-outline">
                <i class="bi bi-pencil"></i> Editar Caso
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Informações Centrais -->
    <div class="col-lg-8">
        <div class="form-section" id="dados-caso">
            <h2 class="form-section-title"><span>1</span> Dados do Caso</h2>
            <div class="row g-3">
                <div class="col-12">
                    <div style="font-size: .75rem; font-weight: 700; text-transform: uppercase; color: var(--ovpdh-cinza);">Título</div>
                    <h5 class="fw-bold mt-1 text-dark"><?= esc($ocorrencia['titulo']) ?></h5>
                </div>
                <div class="col-md-6">
                    <div style="font-size: .75rem; font-weight: 700; text-transform: uppercase; color: var(--ovpdh-cinza);">Tipo de Violência</div>
                    <span class="card-tipo-badge mt-1"><?= esc($ocorrencia['classificacao_resumo']) ?></span>
                </div>
                <div class="col-md-6">
                    <div style="font-size: .75rem; font-weight: 700; text-transform: uppercase; color: var(--ovpdh-cinza);">Data / Hora</div>
                    <div class="fw-semibold mt-1">
                        <?= $ocorrencia['data_ocorrencia'] ? date('d/m/Y', strtotime($ocorrencia['data_ocorrencia'])) : 'N/A' ?>
                        <?= $ocorrencia['hora_ocorrencia'] ? ' às ' . date('H:i', strtotime($ocorrencia['hora_ocorrencia'])) : '' ?>
                    </div>
                </div>
                <div class="col-12">
                    <div style="font-size: .75rem; font-weight: 700; text-transform: uppercase; color: var(--ovpdh-cinza);">Período do dia</div>
                    <div class="fw-semibold mt-1"><?= esc($periodo ?: 'Não informado') ?></div>
                </div>
                <div class="col-12">
                    <div style="font-size: .75rem; font-weight: 700; text-transform: uppercase; color: var(--ovpdh-cinza);">Localização</div>
                    <div class="fw-semibold mt-1">
                        <?= esc(implode(' · ', array_filter([$ocorrencia['local_descricao'], $ocorrencia['bairro'], implode('/', array_filter([$ocorrencia['cidade'], $ocorrencia['estado']]))])) ?: 'Não informada') ?>
                    </div>
                </div>
                <div class="col-12">
                    <div style="font-size: .75rem; font-weight: 700; text-transform: uppercase; color: var(--ovpdh-cinza); margin-bottom: .25rem;">Descrição dos Fatos</div>
                    <p style="font-size:.9rem; line-height:1.75; color:var(--ovpdh-cinza-escuro);"><?= nl2br(esc($ocorrencia['descricao'])) ?></p>
                </div>
            </div>
        </div>

        <div class="form-section" id="violacoes-caso">
            <h2 class="form-section-title"><span>2</span> Violações do caso</h2>
            <?php if ($podeEditar): ?><a class="btn-ovpdh-outline mb-3" href="<?= base_url('painel/ocorrencias/' . $ocorrencia['id'] . '/violacoes/nova') ?>">Adicionar violação</a><?php endif; ?>
            <?php if (empty($violacoes)): ?><p class="text-muted mb-0">Nenhuma violação detalhada cadastrada.</p><?php else: ?>
            <p class="text-muted" style="font-size:.85rem;">Confira os vínculos informados para cada violação. A ausência de um vínculo não impede o rascunho.</p>
            <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Registro</th><th>Violação</th><th>Conduta</th><th>Vínculos</th><th>Ações</th></tr></thead><tbody>
            <?php foreach ($violacoes as $v): ?><?php $links = $resumoVinculos[(int) $v['id']] ?? ['vitimas' => 0, 'agentes' => 0, 'fontes' => 0]; ?><tr><td>#<?= (int) $v['id'] ?></td><td><?= esc($v['tipo'] ?: 'Não informada') ?></td><td><?= esc($v['conduta'] ?: 'Não informada') ?></td><td><?= (int) $links['vitimas'] ?> vítima(s), <?= (int) $links['agentes'] ?> agente(s), <?= (int) $links['fontes'] ?> fonte(s)</td><td><a href="<?= base_url('painel/ocorrencias/' . $ocorrencia['id'] . '/violacoes/' . $v['id']) ?>">Consultar</a><?php if ($podeEditar): ?> · <a href="<?= base_url('painel/ocorrencias/' . $ocorrencia['id'] . '/violacoes/' . $v['id'] . '/editar') ?>">Editar</a><?php endif; ?></td></tr><?php endforeach; ?>
            </tbody></table></div><?php endif; ?>
        </div>

        <!-- Vítimas vinculadas -->
        <div class="form-section" id="vitimas-caso">
            <h2 class="form-section-title"><span>3</span> Vítimas do Caso</h2>
            <?php if ($podeEditar): ?>
                <a class="btn-ovpdh-outline mb-3" href="<?= base_url('painel/ocorrencias/' . $ocorrencia['id'] . '/participantes/vitimas/novo') ?>">Adicionar vítima</a>
            <?php endif; ?>
            <?php if (empty($vitimas)): ?>
                <div class="text-muted py-2" style="font-size: .9rem;">Nenhuma vítima vinculada a este caso.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm" style="font-size: .85rem;">
                        <thead>
                            <tr>
                                <th>Participação</th>
                                <th>Gênero</th>
                                <th>Raça/Etnia</th>
                                <th>Desfecho</th>
                                <th>Identificação</th>
                                <?php if ($podeEditar): ?><th>Ações</th><?php endif; ?>
                                <?php if ($podeIdentificar): ?><th>Curadoria</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vitimas as $v): ?>
                            <tr>
                                <td class="fw-bold">Vítima #<?= (int) $v['id'] ?></td>
                                <td><?= esc($v['genero'] ?? 'N/A') ?></td>
                                <td><?= esc($v['raca_etnia'] ?? 'N/A') ?></td>
                                <td><span class="badge bg-danger"><?= esc($v['desfecho'] ?? 'N/A') ?></span></td>
                                <td><?= isset($identificacoes['vitimas'][(int) $v['id']]) ? 'Confirmada' : 'Não confirmada' ?></td>
                                <?php if ($podeEditar): ?><td><a href="<?= base_url('painel/ocorrencias/' . $ocorrencia['id'] . '/participantes/vitimas/' . $v['id'] . '/editar') ?>">Editar</a></td><?php endif; ?>
                                <?php if ($podeIdentificar): ?><td><a href="<?= base_url('painel/ocorrencias/' . $ocorrencia['id'] . '/participantes/vitimas/' . $v['id'] . '/identificacao') ?>">Identificação</a></td><?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Agressores vinculados -->
        <div class="form-section" id="agentes-caso">
            <h2 class="form-section-title"><span>4</span> Agressores (Agentes do Estado)</h2>
            <?php if ($podeEditar): ?>
                <a class="btn-ovpdh-outline mb-3" href="<?= base_url('painel/ocorrencias/' . $ocorrencia['id'] . '/participantes/agentes/novo') ?>">Adicionar agente ou instituição</a>
            <?php endif; ?>
            <?php if (empty($agressores)): ?>
                <div class="text-muted py-2" style="font-size: .9rem;">Nenhum agressor cadastrado.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm" style="font-size: .85rem;">
                        <thead>
                            <tr>
                                <th>Agente</th>
                                <th>Órgão/Corporação</th>
                                <th>Batalhão</th>
                                <th>Identificado?</th>
                                <?php if ($podeEditar): ?><th>Ações</th><?php endif; ?>
                                <?php if ($podeIdentificar): ?><th>Curadoria</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($agressores as $a): ?>
                            <tr>
                                <td class="fw-bold"><?= esc($a['tipo_agente'] ?? 'N/A') ?></td>
                                <td><?= esc($a['orgao'] ?? 'N/A') ?></td>
                                <td><?= esc($a['batalhao'] ?? 'N/A') ?></td>
                                <td><?= isset($identificacoes['agentes'][(int) $a['id']]) ? 'Confirmada' : ($a['identificado'] ? 'Dado legado' : 'Não confirmada') ?></td>
                                <?php if ($podeEditar): ?><td><a href="<?= base_url('painel/ocorrencias/' . $ocorrencia['id'] . '/participantes/agentes/' . $a['id'] . '/editar') ?>">Editar</a></td><?php endif; ?>
                                <?php if ($podeIdentificar): ?><td><a href="<?= base_url('painel/ocorrencias/' . $ocorrencia['id'] . '/participantes/agentes/' . $a['id'] . '/identificacao') ?>">Identificação</a></td><?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="form-section" id="fontes-caso">
            <h2 class="form-section-title"><span>5</span> Fontes e evidências</h2>
            <?php if ($podeEditar): ?><a class="btn-ovpdh-outline mb-3" href="<?= base_url('painel/ocorrencias/' . $ocorrencia['id'] . '/fontes/nova') ?>">Adicionar fonte</a><?php endif; ?>
            <?php if ($fontesEstruturadas === []): ?><p class="text-muted">Nenhuma fonte detalhada cadastrada.</p><?php else: ?>
            <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Registro</th><th>Fonte</th><th>Acesso</th><th>Ações</th></tr></thead><tbody>
            <?php foreach ($fontesEstruturadas as $fonte): ?><?php $restricted = (int) $fonte['restrita'] === 1; $allowed = ! $restricted || $podeLerFontesRestritas; ?><tr><td>#<?= (int) $fonte['id'] ?></td><td><?= esc($restricted ? 'Fonte restrita' : ($fonte['titulo'] ?: 'Sem título')) ?></td><td><?= $restricted ? 'Restrita' : 'Interna' ?></td><td><?php if ($allowed): ?><a href="<?= base_url('painel/ocorrencias/' . $ocorrencia['id'] . '/fontes/' . $fonte['id']) ?>">Consultar</a><?php if ($podeEditar): ?> · <a href="<?= base_url('painel/ocorrencias/' . $ocorrencia['id'] . '/fontes/' . $fonte['id'] . '/editar') ?>">Editar</a><?php endif; ?><?php else: ?>Acesso restrito<?php endif; ?></td></tr><?php endforeach; ?>
            </tbody></table></div><?php endif; ?>
            <?php if (! empty($ocorrencia['fontes'])): ?><div class="border-top mt-3 pt-3"><strong>Referências anteriores preservadas</strong><p class="text-muted mb-0">O texto anterior permanece no formulário de edição do caso; ele não foi convertido automaticamente em fontes detalhadas.</p></div><?php endif; ?>
        </div>
    </div>

    <!-- Barra Lateral: Status & Auditoria -->
    <div class="col-lg-4">
        <div class="form-section" id="privacidade-caso">
            <h2 class="form-section-title">Preparação pública</h2>
            <p class="text-muted">Resumo proposto: <?= empty($ocorrencia['resumo_publico']) ? 'não informado' : 'rascunho salvo' ?>.<br>Localização pretendida: <?= empty($ocorrencia['localizacao_publica_tipo']) ? 'não definida' : 'opção registrada' ?>.</p>
            <?php if ($podeEditar): ?><a href="<?= base_url('painel/ocorrencias/' . $ocorrencia['id'] . '/preparacao-publica') ?>">Preparar conteúdo público</a><?php endif; ?>
            <p class="text-muted mb-0 mt-2" style="font-size:.85rem;">O conteúdo ainda depende de curadoria e não é publicado ao ser salvo.</p>
            <a class="d-inline-block mt-2" href="<?= base_url('painel/ocorrencias/' . $ocorrencia['id'] . '/privacidade') ?>">Consultar privacidade do caso</a>
        </div>
        <div class="form-section" aria-labelledby="conferencia-caso">
            <h2 class="form-section-title" id="conferencia-caso">Conferência do caso</h2>
            <p class="text-muted">Confira os registros disponíveis. Um rascunho pode continuar incompleto.</p>
            <ul class="list-unstyled mb-3">
                <?php foreach ($conferencia as $item): ?>
                    <li class="mb-2"><span aria-hidden="true"><?= $item['ok'] ? '✓' : '○' ?></span>
                        <a href="#<?= esc($item['anchor']) ?>"><?= esc($item['label']) ?></a>:
                        <?= $item['ok'] ? 'registrado' : 'a conferir' ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="text-muted mb-0" style="font-size: .85rem;">Esta conferência indica apenas a existência de registros. A qualidade das informações e a privacidade ainda precisam de avaliação pela curadoria.</p>
        </div>
        <?php if (in_array($ocorrencia['status'], ['rascunho', 'rejeitado'], true)): ?>
        <div class="form-section" aria-labelledby="preparacao-curadoria">
            <h2 class="form-section-title" id="preparacao-curadoria">Preparação para curadoria</h2>
            <p class="text-muted">Pendências identificadas antes do envio. A conferência não substitui a análise do conteúdo.</p>
            <ul class="ps-3 mb-0">
                <?php foreach ($pendenciasCuradoria as $pendencia): ?>
                    <li class="mb-2"><strong><?= $pendencia['severity'] === 'error' ? 'Pendente:' : 'Conferir:' ?></strong>
                        <?php if ($pendencia['anchor'] !== null): ?><a href="#<?= esc($pendencia['anchor']) ?>"><?= esc($pendencia['message']) ?></a><?php else: ?><?= esc($pendencia['message']) ?><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        <div class="form-section">
            <h2 class="form-section-title">Status Atual</h2>
            <div class="text-center py-3">
                <span class="badge-status badge-<?= $ocorrencia['status'] ?> fs-6 py-2 px-4"><?= $ocorrencia['status'] ?></span>
            </div>

            <?php if (auth()->user()->can('ocorrencias.review')): ?>
            <div class="border-top pt-3 mt-3">
                <p class="text-muted mb-2">O fluxo de envio, aprovação e publicação está em desenvolvimento.</p>
                <?php if ($ocorrencia['status'] === 'em_revisao'): ?><a href="<?= base_url('painel/curadoria/' . $ocorrencia['id']) ?>">Abrir curadoria</a><?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="form-section">
            <h2 class="form-section-title">Histórico de Auditoria</h2>
            <div class="timeline mt-2">
                <?php foreach ($revisoes as $rev): ?>
                <div class="timeline-item">
                    <div class="timeline-dot"></div>
                    <div class="timeline-content">
                        <div class="fw-bold text-dark text-capitalize" style="font-size:.78rem;"><?= esc($rev['acao']) ?></div>
                        <div class="text-muted mt-1" style="font-size:.75rem;">Por <?= esc($rev['autor'] ?: ($rev['user_id'] ? 'usuário #' . $rev['user_id'] : 'não informado')) ?></div>
                        <?php if ($rev['comentario']): ?>
                        <div class="text-muted mt-1" style="font-size:.75rem; font-style:italic;">"<?= esc($rev['comentario']) ?>"</div>
                        <?php endif; ?>
                        <div class="timeline-date"><?= date('d/m/Y H:i', strtotime($rev['created_at'])) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
