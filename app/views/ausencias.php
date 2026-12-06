<div class="acoes" style="justify-content: space-between; margin-bottom: 12px;">
    <h2 style="margin: 0;">Férias, Folgas e Licenças (RF16, RN14)</h2>
    <a href="?pagina=funcionarios" class="btn btn-sec btn-pq">Voltar para Equipe</a>
</div>

<?php if ($erro): ?>
    <div class="alerta erro"><?= e($erro) ?></div>
<?php endif; ?>
<?php if ($sucesso): ?>
    <div class="alerta sucesso"><?= e($sucesso) ?></div>
<?php endif; ?>

<div class="card">
    <h3 style="margin-top: 0;">Registrar Período de Ausência</h3>
    <form method="post" action="?pagina=ausencias">
        <div class="linha">
            <div>
                <label for="cpf">CPF do funcionário</label>
                <input id="cpf" name="cpf" placeholder="Somente 11 dígitos" required>
            </div>
            <div>
                <label for="tipo">Tipo</label>
                <select id="tipo" name="tipo" required>
                    <option value="ferias">Férias</option>
                    <option value="folga">Folga</option>
                    <option value="licenca">Licença</option>
                </select>
            </div>
        </div>
        <div class="linha">
            <div>
                <label for="data_inicio">Data de início</label>
                <input id="data_inicio" name="data_inicio" type="date" required>
            </div>
            <div>
                <label for="data_fim">Data de fim</label>
                <input id="data_fim" name="data_fim" type="date" required>
            </div>
        </div>
        <button type="submit">Registrar Ausência</button>
    </form>
</div>

<h3>Ausências Registradas</h3>
<?php if ($ausencias): ?>
    <table>
        <thead><tr><th>Funcionário</th><th>CPF</th><th>Tipo</th><th>Início</th><th>Fim</th></tr></thead>
        <tbody>
            <?php foreach ($ausencias as $a): ?>
                <tr>
                    <td><?= e($a['nome']) ?></td>
                    <td><?= e($a['cpf']) ?></td>
                    <td><span class="badge"><?= e($a['tipo']) ?></span></td>
                    <td><?= e($this->formatarData($a['data_inicio'])) ?></td>
                    <td><?= e($this->formatarData($a['data_fim'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p class="vazio">Nenhum período de ausência registrado.</p>
<?php endif; ?>
