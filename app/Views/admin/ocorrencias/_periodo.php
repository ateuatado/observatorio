<?php $periodoSelecionado = (string) old('periodo_dia_id', $ocorrencia['periodo_dia_id'] ?? '', false); ?>
<div class="col-md-6">
    <label for="periodo_dia_id">Período do dia</label>
    <select name="periodo_dia_id" id="periodo_dia_id" class="form-select">
        <option value="">Não informado</option>
        <?php foreach ($catalogos['periodos_dia'] as $item): ?>
        <?php $ativo = in_array($item['ativo'], [true, 1, '1', 't'], true); ?>
        <?php if ($ativo || $periodoSelecionado === (string) $item['id']): ?><option value="<?= (int) $item['id'] ?>" <?= $periodoSelecionado === (string) $item['id'] ? 'selected' : '' ?>><?= esc($item['nome']) ?><?= $ativo ? '' : ' (inativo)' ?></option><?php endif; ?>
        <?php endforeach; ?>
    </select>
</div>
