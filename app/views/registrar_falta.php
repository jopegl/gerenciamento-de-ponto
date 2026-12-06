<div class="acoes" style="justify-content: space-between; margin-bottom: 12px;">
    <h2 style="margin: 0;">Registrar Falta (RF06)</h2>
    <div class="acoes">
        <a href="?pagina=consultar" class="btn btn-sec btn-pq">Consultar faltas</a>
        <a href="?pagina=exportar_faltas" class="btn btn-sec btn-pq">Exportar CSV (RF07)</a>
    </div>
</div>

<?php if ($erro): ?>
    <div class="alerta erro"><?= e($erro) ?></div>
<?php endif; ?>

<?php if ($sucesso): ?>
    <div class="alerta sucesso">
        <?= e($sucesso) ?>
        <a href="?pagina=consultar&cpf=<?= e($dados['cpf']) ?>">Ver faltas desse funcionário</a>
    </div>
<?php endif; ?>

<form method="post" action="?pagina=registrar">
    <label for="cpf">CPF do funcionário</label>
    <input id="cpf" name="cpf" value="<?= e($dados['cpf']) ?>" placeholder="Somente números" required>

    <label for="data_falta">Data da falta</label>
    <input id="data_falta" name="data_falta" type="date" value="<?= e($dados['data_falta']) ?>" required>

    <label for="id_gerente">Gerente de RH responsável pelo registro</label>
    <select id="id_gerente" name="id_gerente" required>
        <option value="">Selecione</option>
        <?php foreach ($gerentes as $gerente): ?>
            <option value="<?= e((string) $gerente['id_funcionario']) ?>"
                <?= (string) $gerente['id_funcionario'] === $dados['id_gerente'] ? 'selected' : '' ?>>
                <?= e($gerente['nome']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit">Registrar falta</button>
</form>
