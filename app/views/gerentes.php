<h2>Gerentes de RH (RF01, RN06)</h2>
<p style="font-size: 14px; color: #52606d; margin-top: 0;">
    Área restrita ao perfil <strong>Administrador</strong>.
</p>

<?php if ($erro): ?>
    <div class="alerta erro"><?= e($erro) ?></div>
<?php endif; ?>
<?php if ($sucesso): ?>
    <div class="alerta sucesso"><?= e($sucesso) ?></div>
<?php endif; ?>

<div class="card">
    <h3 style="margin-top: 0;">Promover Funcionário a Gerente de RH</h3>
    <form method="post" action="?pagina=gerentes">
        <input type="hidden" name="acao" value="promover">
        <div class="linha">
            <div>
                <label for="id_funcionario">Funcionário ativo</label>
                <select id="id_funcionario" name="id_funcionario" required>
                    <option value="">Selecione</option>
                    <?php foreach ($candidatos as $c): ?>
                        <option value="<?= e((string) $c['id_funcionario']) ?>">
                            <?= e($c['nome']) ?> (<?= e($c['cpf']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn-ok">Promover a Gerente RH</button>
        </div>
    </form>
</div>

<h3>Gerentes de RH Cadastrados</h3>
<table>
    <thead>
        <tr><th>Nome</th><th>CPF</th><th>E-mail</th><th>Perfil</th><th>Status</th><th>Ações</th></tr>
    </thead>
    <tbody>
        <?php foreach ($gerentes as $g): ?>
            <tr>
                <td><?= e($g['nome']) ?></td>
                <td><?= e($g['cpf']) ?></td>
                <td><?= e($g['email']) ?></td>
                <td><span class="badge"><?= $g['eh_admin'] ? 'Admin + Gerente RH' : 'Gerente RH' ?></span></td>
                <td><span class="badge <?= $g['status_funcionario'] === 'ativo' ? 'badge-ok' : 'badge-err' ?>"><?= e($g['status_funcionario']) ?></span></td>
                <td>
                    <?php if (!$g['eh_admin']): ?>
                        <div class="acoes">
                            <form method="post" action="?pagina=gerentes" style="margin:0;">
                                <input type="hidden" name="acao" value="revogar">
                                <input type="hidden" name="id_funcionario" value="<?= e((string) $g['id_funcionario']) ?>">
                                <button type="submit" class="btn-sec btn-pq">Revogar RH</button>
                            </form>
                            <?php if ($g['status_funcionario'] === 'ativo'): ?>
                                <form method="post" action="?pagina=gerentes" style="margin:0;">
                                    <input type="hidden" name="acao" value="inativar">
                                    <input type="hidden" name="id_funcionario" value="<?= e((string) $g['id_funcionario']) ?>">
                                    <button type="submit" class="btn-perigo btn-pq">Inativar</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <span class="vazio">Administrador</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
