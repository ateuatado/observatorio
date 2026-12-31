<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="mb-4">
    <a href="<?= base_url('painel/ocorrencias/' . $case['id']) ?>">← Voltar ao caso</a>
    <h1 class="page-title-admin mt-2">Privacidade <span>do caso</span></h1>
    <p class="text-muted">Caso #<?= (int) $case['id'] ?>. O tratamento depende do tipo de informação.</p>
</div>
<div class="form-section">
    <h2 class="form-section-title">Como os dados são tratados</h2>
    <div class="table-responsive"><table class="table"><thead><tr><th>Informação</th><th>Tratamento atual</th></tr></thead><tbody>
        <tr><td>Relato e dados gerais do caso</td><td>Internos, acessíveis a quem tem autorização para consultar o caso.</td></tr>
        <tr><td>Dados de identificação protegidos</td><td>Acesso específico, sujeito às permissões e às condições de segurança do sistema.</td></tr>
        <tr><td>Fontes</td><td><?= (int) $counts['interna'] ?> interna(s) e <?= (int) $counts['restrita'] ?> restrita(s). Cada fonte possui sua própria classificação.</td></tr>
        <tr><td>Resumo público proposto</td><td><?= (int) $case['tem_resumo'] === 0 ? 'Ainda não foi preparado.' : 'Rascunho interno, pendente de revisão.' ?></td></tr>
        <tr><td>Localização pública pretendida</td><td><?= (int) $case['tem_localizacao'] === 0 ? 'Ainda não foi definida.' : 'Opção registrada, pendente de avaliação.' ?></td></tr>
    </tbody></table></div>
    <p class="mb-0">A classificação das fontes pode ser consultada na <a href="<?= base_url('painel/ocorrencias/' . $case['id'] . '#fontes-caso') ?>">seção de fontes do caso</a>.</p>
</div>
<div class="form-section">
    <h2 class="form-section-title">O que ainda precisa ser concluído</h2>
    <p>A classificação completa dos dados do caso, a conferência do risco de identificação e a revisão da versão pública ainda estão em desenvolvimento. Este quadro não é uma aprovação para publicar.</p>
    <p class="mb-0">O endereço e outros dados do caso exibidos na ficha devem ser tratados como informações internas; a proteção específica de cada campo ainda precisa ser concluída.</p>
</div>
<?= $this->endSection() ?>
