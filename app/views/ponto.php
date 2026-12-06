<?php
$agora = date('H:i');
$pausaAberta = null;
foreach ($pausasDia as $pausa) {
    if ($pausa['hora_fim'] === null) {
        $pausaAberta = $pausa;
        break;
    }
}
?>
<h2>Registro de Ponto (RF13, RF14, RF17)</h2>

<?php if ($erro): ?>
    <div class="alerta erro"><?= e($erro) ?></div>
<?php endif; ?>
<?php if ($sucesso): ?>
    <div class="alerta sucesso"><?= e($sucesso) ?></div>
<?php endif; ?>

<form method="get" style="margin-bottom: 16px;">
    <input type="hidden" name="pagina" value="ponto">
    <div class="linha">
        <div>
            <label for="data">Data do expediente</label>
            <input id="data" name="data" type="date" value="<?= e($dataSelecionada) ?>">
        </div>
        <button type="submit" class="btn-sec">Ver data</button>
    </div>
</form>

<div class="ficha">
    <strong>Data selecionada:</strong> <?= e($this->formatarData($dataSelecionada)) ?>
    <?php if ($escalaDia): ?>
        · <strong>Escala prevista:</strong> <?= e(substr($escalaDia['horario_entrada'], 0, 5)) ?> às <?= e(substr($escalaDia['horario_saida'], 0, 5)) ?>
        (<?= e($escalaDia['descricao'] ?? '') ?>)
    <?php else: ?>
        · <span class="vazio">Sem escala aprovada para este dia da semana</span>
    <?php endif; ?>
</div>

<?php if ($pontoDia === null): ?>
    <div class="card">
        <h3 style="margin-top: 0;">Registrar Entrada</h3>
        <form method="post" action="?pagina=ponto&data=<?= e($dataSelecionada) ?>">
            <input type="hidden" name="acao" value="entrada">
            <input type="hidden" name="data_registro" value="<?= e($dataSelecionada) ?>">
            <div class="linha">
                <div>
                    <label for="hora_entrada">Horário de entrada</label>
                    <input id="hora_entrada" name="hora_entrada" type="time" value="<?= e($agora) ?>" required>
                </div>
                <button type="submit" class="btn-ok">Registrar Entrada</button>
            </div>
        </form>
    </div>
<?php else: ?>
    <div class="grade">
        <div class="card">
            <strong>Ponto do dia</strong><br>
            Entrada: <strong><?= e(substr($pontoDia['hora_entrada'], 0, 5)) ?></strong><br>
            Saída: <strong><?= $pontoDia['hora_saida'] ? e(substr($pontoDia['hora_saida'], 0, 5)) : 'Em aberto' ?></strong><br>
            Atraso: <strong><?= (int) $pontoDia['minutos_atraso'] ?> min</strong>
            <?php if ((int) $pontoDia['minutos_atraso'] > 15): ?>
                <span class="badge badge-err">Acima de 15 min (RN01)</span>
            <?php endif; ?>
        </div>

        <?php if ($pontoDia['hora_saida'] === null): ?>
            <div class="card">
                <form method="post" action="?pagina=ponto&data=<?= e($dataSelecionada) ?>">
                    <input type="hidden" name="acao" value="saida">
                    <input type="hidden" name="data_registro" value="<?= e($dataSelecionada) ?>">
                    <input type="hidden" name="id_registro" value="<?= e((string) $pontoDia['id_registro']) ?>">
                    <label for="hora_saida" style="margin-top:0;">Registrar Saída</label>
                    <div class="linha">
                        <div><input id="hora_saida" name="hora_saida" type="time" value="<?= e($agora) ?>" required></div>
                        <button type="submit">Registrar Saída</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <h3>Pausas no Expediente (RF14)</h3>
    <?php if ($pontoDia['hora_saida'] === null): ?>
        <?php if ($pausaAberta === null): ?>
            <form method="post" action="?pagina=ponto&data=<?= e($dataSelecionada) ?>" style="margin-bottom: 12px;">
                <input type="hidden" name="acao" value="iniciar_pausa">
                <input type="hidden" name="data_registro" value="<?= e($dataSelecionada) ?>">
                <input type="hidden" name="id_registro" value="<?= e((string) $pontoDia['id_registro']) ?>">
                <div class="linha">
                    <div>
                        <label for="hora_inicio">Início da pausa</label>
                        <input id="hora_inicio" name="hora_inicio" type="time" value="<?= e($agora) ?>" required>
                    </div>
                    <button type="submit" class="btn-sec">Iniciar Pausa</button>
                </div>
            </form>
        <?php else: ?>
            <form method="post" action="?pagina=ponto&data=<?= e($dataSelecionada) ?>" style="margin-bottom: 12px;">
                <input type="hidden" name="acao" value="encerrar_pausa">
                <input type="hidden" name="data_registro" value="<?= e($dataSelecionada) ?>">
                <input type="hidden" name="id_pausa" value="<?= e((string) $pausaAberta['id_pausa']) ?>">
                <div class="linha">
                    <div>
                        <label for="hora_fim">Encerrar pausa iniciada às <?= e(substr($pausaAberta['hora_inicio'], 0, 5)) ?></label>
                        <input id="hora_fim" name="hora_fim" type="time" value="<?= e($agora) ?>" required>
                    </div>
                    <button type="submit" class="btn-ok">Encerrar Pausa</button>
                </div>
            </form>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($pausasDia): ?>
        <table>
            <thead><tr><th>Início</th><th>Fim</th></tr></thead>
            <tbody>
                <?php foreach ($pausasDia as $p): ?>
                    <tr>
                        <td><?= e(substr($p['hora_inicio'], 0, 5)) ?></td>
                        <td><?= $p['hora_fim'] ? e(substr($p['hora_fim'], 0, 5)) : 'Em andamento' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="vazio">Nenhuma pausa registrada nesta data.</p>
    <?php endif; ?>
<?php endif; ?>

<h3>Histórico Recente &amp; Horas Extras (RF13)</h3>
<p style="font-size: 14px;">Total acumulado de horas extras: <strong><?= number_format($totalHe, 2, ',', '.') ?> h</strong></p>

<?php if ($historico): ?>
    <table>
        <thead>
            <tr><th>Data</th><th>Entrada</th><th>Saída</th><th>Atraso</th><th>Hora Extra</th></tr>
        </thead>
        <tbody>
            <?php foreach ($historico as $h): ?>
                <tr>
                    <td><?= e($this->formatarData($h['data_registro'])) ?></td>
                    <td><?= e(substr($h['hora_entrada'], 0, 5)) ?></td>
                    <td><?= $h['hora_saida'] ? e(substr($h['hora_saida'], 0, 5)) : 'Em aberto' ?></td>
                    <td><?= (int) $h['minutos_atraso'] ?> min</td>
                    <td><?= $h['hora_extra'] !== null ? e($h['hora_extra']) . ' h' : '-' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p class="vazio">Nenhum ponto registrado ainda.</p>
<?php endif; ?>
