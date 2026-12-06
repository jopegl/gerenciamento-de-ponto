<h2>Minhas Solicitações e Anexos (RF08, RF09)</h2>

<?php if ($erro): ?>
    <div class="alerta erro"><?= e($erro) ?></div>
<?php endif; ?>
<?php if ($sucesso): ?>
    <div class="alerta sucesso"><?= e($sucesso) ?></div>
<?php endif; ?>

<div class="card">
    <h3 style="margin-top: 0;">Nova Solicitação</h3>
    <form method="post" action="?pagina=solicitacoes" enctype="multipart/form-data">
        <label for="tipo">Tipo de solicitação</label>
        <select id="tipo" name="tipo" onchange="alternarTipo()" required>
            <option value="abono">Abono de falta</option>
            <option value="atraso">Justificativa de atraso</option>
        </select>

        <div id="grupo-falta">
            <label for="id_falta">Falta a abonar</label>
            <select id="id_falta" name="id_falta">
                <option value="">Selecione</option>
                <?php foreach ($faltasElegiveis as $f): ?>
                    <option value="<?= e((string) $f['id_falta']) ?>">
                        <?= e($this->formatarData($f['data_falta'])) ?> (<?= e($f['status_justificativa']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="grupo-atraso" style="display: none;">
            <label for="id_registro">Registro de ponto com atraso (&gt; 15 min)</label>
            <select id="id_registro" name="id_registro">
                <option value="">Selecione</option>
                <?php foreach ($atrasosElegiveis as $a): ?>
                    <option value="<?= e((string) $a['id_registro']) ?>">
                        <?= e($this->formatarData($a['data_registro'])) ?> — entrada <?= e(substr($a['hora_entrada'], 0, 5)) ?> (<?= (int) $a['minutos_atraso'] ?> min atraso)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <label for="descricao">Justificativa / Descrição</label>
        <textarea id="descricao" name="descricao" placeholder="Explique o motivo da falta ou atraso (prazo de 2 dias úteis - RN02)" required></textarea>

        <label for="anexo">Anexo comprobatório (opcional · PDF, JPG ou PNG até 5 MB · RN13)</label>
        <input id="anexo" name="anexo" type="file" accept=".pdf,.jpg,.jpeg,.png">

        <button type="submit">Enviar Solicitação</button>
    </form>
</div>

<h3>Solicitações Enviadas</h3>
<?php if ($solicitacoes): ?>
    <table>
        <thead>
            <tr><th>#</th><th>Data</th><th>Tipo</th><th>Descrição</th><th>Anexos</th><th>Status</th><th>Analisada por</th></tr>
        </thead>
        <tbody>
            <?php foreach ($solicitacoes as $s): ?>
                <tr>
                    <td><?= e((string) $s['id_solic']) ?></td>
                    <td><?= e($this->formatarData($s['data_solic'])) ?></td>
                    <td><?= e($s['tipo_solic']) ?></td>
                    <td><?= e($s['descricao'] ?? '-') ?></td>
                    <td><?= (int) $s['qtd_anexos'] ?></td>
                    <td>
                        <span class="badge <?= match ($s['status']) {
                            'deferida' => 'badge-ok',
                            'indeferida' => 'badge-err',
                            default => 'badge-warn',
                        } ?>"><?= e($s['status']) ?></span>
                    </td>
                    <td><?= e($s['gerente_analise'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p class="vazio">Você ainda não enviou nenhuma solicitação.</p>
<?php endif; ?>

<script>
function alternarTipo() {
    var tipo = document.getElementById('tipo').value;
    document.getElementById('grupo-falta').style.display = tipo === 'abono' ? 'block' : 'none';
    document.getElementById('grupo-atraso').style.display = tipo === 'atraso' ? 'block' : 'none';
}
</script>
