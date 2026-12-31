<?php
$ufAnterior = empty($ocorrencia['uf_id']) && ! empty($ocorrencia['estado']);
$municipioAnterior = empty($ocorrencia['municipio_id']) && ! empty($ocorrencia['cidade']);
$ufSelecionada = (string) old('uf_id', $ocorrencia['uf_id'] ?? ($ufAnterior ? 'legado' : ''), false);
$municipioSelecionado = (string) old('municipio_id', $ocorrencia['municipio_id'] ?? ($municipioAnterior ? 'legado' : ''), false);
?>
<input type="hidden" name="catalogos_caso" value="1">
<div class="col-md-3">
    <label for="uf_id">Estado (UF)</label>
    <select name="uf_id" id="uf_id" class="form-select">
        <option value="">Não informado</option>
        <?php if ($ufAnterior): ?><option value="legado" <?= $ufSelecionada === 'legado' ? 'selected' : '' ?>>Valor anterior: <?= esc($ocorrencia['estado']) ?></option><?php endif; ?>
        <?php foreach ($catalogos['ufs'] as $uf): ?><?php $ativo = in_array($uf['ativo'], [true, 1, '1', 't'], true); ?>
        <?php if ($ativo || $ufSelecionada === (string) $uf['id']): ?><option value="<?= (int) $uf['id'] ?>" <?= $ufSelecionada === (string) $uf['id'] ? 'selected' : '' ?>><?= esc(trim($uf['sigla'])) ?> — <?= esc($uf['nome']) ?><?= $ativo ? '' : ' (inativa)' ?></option><?php endif; ?>
        <?php endforeach; ?>
    </select>
</div>
<div class="col-md-3">
    <label for="municipio_id">Município</label>
    <select name="municipio_id" id="municipio_id" class="form-select">
        <option value="">Não informado</option>
        <?php if ($municipioAnterior): ?><option value="legado" <?= $municipioSelecionado === 'legado' ? 'selected' : '' ?>>Valor anterior: <?= esc($ocorrencia['cidade']) ?></option><?php endif; ?>
        <?php foreach ($catalogos['municipios'] as $item): ?><?php $ativo = in_array($item['ativo'], [true, 1, '1', 't'], true); ?>
        <?php if ($ativo || $municipioSelecionado === (string) $item['id']): ?><option data-uf="<?= (int) $item['uf_id'] ?>" value="<?= (int) $item['id'] ?>" <?= $municipioSelecionado === (string) $item['id'] ? 'selected' : '' ?>><?= esc($item['nome']) ?><?= $ativo ? '' : ' (inativo)' ?></option><?php endif; ?>
        <?php endforeach; ?>
    </select>
    <small class="text-muted">Selecione primeiro a UF.</small>
</div>
