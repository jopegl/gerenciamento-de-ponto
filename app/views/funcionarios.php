<?php
$diasSemana = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
?>
<div class="acoes" style="justify-content: space-between; margin-bottom: 12px;">
    <h2 style="margin: 0;">Funcionários e Escalas (RF04, RF05, RF15)</h2>
    <a href="?pagina=ausencias" class="btn btn-sec btn-pq">Férias e Licenças (RF16)</a>
</div>

<?php if ($erro): ?>
    <div class="alerta erro"><?= e($erro) ?></div>
<?php endif; ?>
<?php if ($sucesso): ?>
    <div class="alerta sucesso"><?= e($sucesso) ?></div>
<?php endif; ?>

<div class="card">
    <h3 style="margin-top: 0;"><?= $funcEditando ? 'Editar Funcionário: ' . e($funcEditando['nome']) : 'Cadastrar Novo Funcionário' ?></h3>
    <form method="post" action="?pagina=funcionarios<?= $funcEditando ? '&editar=' . e((string) $funcEditando['id_funcionario']) : '' ?>">
        <input type="hidden" name="acao" value="salvar_funcionario">
        <?php if ($funcEditando): ?>
            <input type="hidden" name="id_funcionario" value="<?= e((string) $funcEditando['id_funcionario']) ?>">
        <?php endif; ?>

        <div class="linha">
            <div>
                <label for="nome">Nome completo</label>
                <input id="nome" name="nome" value="<?= e($funcEditando['nome'] ?? '') ?>" required>
            </div>
            <div>
                <label for="cpf">CPF (11 dígitos)</label>
                <input id="cpf" name="cpf" value="<?= e($funcEditando['cpf'] ?? '') ?>" required>
            </div>
            <div>
                <label for="sexo">Sexo</label>
                <select id="sexo" name="sexo" required>
                    <option value="M" <?= ($funcEditando['sexo'] ?? '') === 'M' ? 'selected' : '' ?>>M</option>
                    <option value="F" <?= ($funcEditando['sexo'] ?? '') === 'F' ? 'selected' : '' ?>>F</option>
                </select>
            </div>
        </div>

        <div class="linha">
            <div>
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" value="<?= e($funcEditando['email'] ?? '') ?>" required>
            </div>
            <div>
                <label for="data_admissao">Data de admissão</label>
                <input id="data_admissao" name="data_admissao" type="date" value="<?= e($funcEditando['data_admissao'] ?? date('Y-m-d')) ?>" required>
            </div>
        </div>

        <div class="linha">
            <div>
                <label for="id_departamento">Departamento</label>
                <select id="id_departamento" name="id_departamento" required>
                    <option value="">Selecione</option>
                    <?php foreach ($departamentos as $d): ?>
                        <option value="<?= e((string) $d['id_departamento']) ?>" <?= (string) ($funcEditando['id_departamento'] ?? '') === (string) $d['id_departamento'] ? 'selected' : '' ?>>
                            <?= e($d['nome_departamento']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="id_cargo">Cargo</label>
                <select id="id_cargo" name="id_cargo" required>
                    <option value="">Selecione</option>
                    <?php foreach ($cargos as $c): ?>
                        <option value="<?= e((string) $c['id_cargo']) ?>" <?= (string) ($funcEditando['id_cargo'] ?? '') === (string) $c['id_cargo'] ? 'selected' : '' ?>>
                            <?= e($c['nome_cargo']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="id_gerente">Gerente de RH</label>
                <select id="id_gerente" name="id_gerente">
                    <option value="">Nenhum</option>
                    <?php foreach ($gerentes as $g): ?>
                        <option value="<?= e((string) $g['id_funcionario']) ?>" <?= (string) ($funcEditando['id_gerente'] ?? '') === (string) $g['id_funcionario'] ? 'selected' : '' ?>>
                            <?= e($g['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="acoes">
            <button type="submit"><?= $funcEditando ? 'Salvar alterações' : 'Cadastrar funcionário' ?></button>
            <?php if ($funcEditando): ?>
                <a href="?pagina=funcionarios" class="btn btn-sec">Cancelar edição</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php if ($funcEditando): ?>
    <div class="card" style="margin-top: 16px;">
        <h3 style="margin-top: 0;">Escalas / Carga Horária de <?= e($funcEditando['nome']) ?> (RF05, RF15, RN12)</h3>
        <?php if ($escalasFunc): ?>
            <table>
                <thead><tr><th>Dia</th><th>Horário</th><th>Descrição</th><th>Status</th><th>Ações</th></tr></thead>
                <tbody>
                    <?php foreach ($escalasFunc as $ef): ?>
                        <tr>
                            <td><?= e($diasSemana[(int) $ef['dia_semana']] ?? (string) $ef['dia_semana']) ?></td>
                            <td><?= e(substr($ef['horario_entrada'], 0, 5)) ?>–<?= e(substr($ef['horario_saida'], 0, 5)) ?></td>
                            <td><?= e($ef['descricao'] ?? '-') ?></td>
                            <td><span class="badge <?= $ef['status'] === 'aprovada' ? 'badge-ok' : 'badge-warn' ?>"><?= e($ef['status']) ?></span></td>
                            <td>
                                <div class="acoes">
                                    <?php if ($ef['status'] !== 'aprovada'): ?>
                                        <form method="post" action="?pagina=funcionarios&editar=<?= e((string) $funcEditando['id_funcionario']) ?>" style="margin:0;">
                                            <input type="hidden" name="acao" value="aprovar_escala">
                                            <input type="hidden" name="id_funcionario" value="<?= e((string) $funcEditando['id_funcionario']) ?>">
                                            <input type="hidden" name="id_escala" value="<?= e((string) $ef['id_escala']) ?>">
                                            <button type="submit" class="btn-ok btn-pq">Aprovar</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" action="?pagina=funcionarios&editar=<?= e((string) $funcEditando['id_funcionario']) ?>" style="margin:0;">
                                        <input type="hidden" name="acao" value="remover_escala">
                                        <input type="hidden" name="id_funcionario" value="<?= e((string) $funcEditando['id_funcionario']) ?>">
                                        <input type="hidden" name="id_escala" value="<?= e((string) $ef['id_escala']) ?>">
                                        <button type="submit" class="btn-perigo btn-pq">Remover</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="vazio">Nenhuma escala associada.</p>
        <?php endif; ?>

        <form method="post" action="?pagina=funcionarios&editar=<?= e((string) $funcEditando['id_funcionario']) ?>" style="margin-top: 12px;">
            <input type="hidden" name="acao" value="adicionar_escala">
            <input type="hidden" name="id_funcionario" value="<?= e((string) $funcEditando['id_funcionario']) ?>">
            <div class="linha">
                <div>
                    <label for="id_escala">Associar nova escala</label>
                    <select id="id_escala" name="id_escala" required>
                        <option value="">Selecione</option>
                        <?php foreach ($escalas as $eItem): ?>
                            <option value="<?= e((string) $eItem['id_escala']) ?>">
                                <?= e($diasSemana[(int) $eItem['dia_semana']] ?? '') ?> · <?= e(substr($eItem['horario_entrada'], 0, 5)) ?>–<?= e(substr($eItem['horario_saida'], 0, 5)) ?> (<?= e($eItem['descricao'] ?? '') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn-ok">Associar Escala</button>
            </div>
        </form>
    </div>
<?php endif; ?>

<h3>Lista de Funcionários</h3>
<form method="get" style="margin-bottom: 12px;">
    <input type="hidden" name="pagina" value="funcionarios">
    <div class="linha">
        <div><input name="busca" value="<?= e($busca) ?>" placeholder="Buscar por nome ou CPF"></div>
        <button type="submit" class="btn-sec">Buscar</button>
    </div>
</form>

<table>
    <thead>
        <tr><th>Nome</th><th>CPF</th><th>Cargo / Depto</th><th>Status</th><th>Ações</th></tr>
    </thead>
    <tbody>
        <?php foreach ($funcionarios as $f): ?>
            <tr>
                <td><?= e($f['nome']) ?><br><small><?= e($f['email']) ?></small></td>
                <td><?= e($f['cpf']) ?></td>
                <td><?= e($f['nome_cargo']) ?><br><small><?= e($f['nome_departamento']) ?></small></td>
                <td><span class="badge <?= $f['status_funcionario'] === 'ativo' ? 'badge-ok' : 'badge-err' ?>"><?= e($f['status_funcionario']) ?></span></td>
                <td>
                    <div class="acoes">
                        <a href="?pagina=funcionarios&editar=<?= e((string) $f['id_funcionario']) ?>" class="btn btn-sec btn-pq">Editar / Escalas</a>
                        <form method="post" action="?pagina=funcionarios" style="margin:0;">
                            <input type="hidden" name="acao" value="alternar_status">
                            <input type="hidden" name="id_funcionario" value="<?= e((string) $f['id_funcionario']) ?>">
                            <button type="submit" class="<?= $f['status_funcionario'] === 'ativo' ? 'btn-perigo' : 'btn-ok' ?> btn-pq">
                                <?= $f['status_funcionario'] === 'ativo' ? 'Inativar' : 'Ativar' ?>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
