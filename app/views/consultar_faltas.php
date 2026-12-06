<?php
$rotulosStatus = [
    'pendente'          => 'Pendente',
    'abonada'           => 'Abonada',
    'sem_justificativa' => 'Sem justificativa',
];
?>
<div class="acoes" style="justify-content: space-between; margin-bottom: 12px;">
    <h2 style="margin: 0;">Consultar Faltas</h2>
    <div class="acoes">
        <a href="?pagina=registrar" class="btn btn-pq">Registrar falta (RF06)</a>
        <a href="?pagina=exportar_faltas" class="btn btn-sec btn-pq">Exportar CSV (RF07)</a>
    </div>
</div>

<form method="get">
    <input type="hidden" name="pagina" value="consultar">
    <div class="linha">
        <div>
            <label for="cpf">CPF do funcionário</label>
            <input id="cpf" name="cpf" value="<?= e($cpf) ?>" placeholder="Somente números (ex: 10000000003)" required>
        </div>
        <button type="submit">Consultar</button>
    </div>
</form>

<?php if ($erro): ?>
    <div class="alerta erro" style="margin-top: 20px;"><?= e($erro) ?></div>
<?php endif; ?>

<?php if ($funcionario): ?>
    <div class="ficha">
        <strong><?= e($funcionario['nome']) ?></strong>
        (<?= e($funcionario['status_funcionario']) ?>)<br>
        <?= e($funcionario['nome_cargo']) ?> · <?= e($funcionario['nome_departamento']) ?>
    </div>

    <?php if ($faltas): ?>
        <table>
            <thead>
                <tr><th>Data</th><th>Situação</th><th>Registrada por</th></tr>
            </thead>
            <tbody>
                <?php foreach ($faltas as $falta): ?>
                    <tr>
                        <td><?= e($this->formatarData($falta['data_falta'])) ?></td>
                        <td><?= e($rotulosStatus[$falta['status_justificativa']] ?? $falta['status_justificativa']) ?></td>
                        <td><?= e($falta['gerente']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p><?= count($faltas) ?> falta(s) encontrada(s).</p>
    <?php else: ?>
        <p class="vazio">Nenhuma falta registrada para esse funcionário.</p>
    <?php endif; ?>
<?php endif; ?>
