<?php
$rotulosStatus = [
    'pendente'          => 'Pendente',
    'abonada'           => 'Abonada',
    'sem_justificativa' => 'Sem justificativa',
];
?>
<h2>Consultar faltas</h2>

<form method="get">
    <input type="hidden" name="pagina" value="consultar">
    <div class="linha">
        <div>
            <label for="cpf">CPF do funcionário</label>
            <input id="cpf" name="cpf" value="<?= e($cpf) ?>" placeholder="Somente números" required>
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
                        <td><?= e(date('d/m/Y', strtotime($falta['data_falta']))) ?></td>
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
