<h2>Análise de Solicitações (RF18, RF12)</h2>

<?php if ($erro): ?>
    <div class="alerta erro"><?= e($erro) ?></div>
<?php endif; ?>
<?php if ($sucesso): ?>
    <div class="alerta sucesso"><?= e($sucesso) ?></div>
<?php endif; ?>

<h3>Pendentes</h3>
<?php if ($pendentes): ?>
    <table>
        <thead>
            <tr><th>#</th><th>Data</th><th>Solicitante</th><th>Depto</th><th>Tipo</th><th>Descrição</th><th>Anexos</th><th>Decisão</th></tr>
        </thead>
        <tbody>
            <?php foreach ($pendentes as $p): ?>
                <tr>
                    <td><?= e((string) $p['id_solic']) ?></td>
                    <td><?= e($this->formatarData($p['data_solic'])) ?></td>
                    <td><?= e($p['nome_solicitante']) ?><br><small><?= e($p['cpf']) ?></small></td>
                    <td><?= e($p['nome_departamento']) ?></td>
                    <td><?= e($p['tipo_solic']) ?></td>
                    <td><?= e($p['descricao'] ?? '-') ?></td>
                    <td><?= (int) $p['qtd_comprovantes'] ?></td>
                    <td>
                        <div class="acoes">
                            <form method="post" action="?pagina=analisar" style="margin:0;">
                                <input type="hidden" name="id_solic" value="<?= e((string) $p['id_solic']) ?>">
                                <input type="hidden" name="decisao" value="deferida">
                                <button type="submit" class="btn-ok btn-pq">Deferir</button>
                            </form>
                            <form method="post" action="?pagina=analisar" style="margin:0;">
                                <input type="hidden" name="id_solic" value="<?= e((string) $p['id_solic']) ?>">
                                <input type="hidden" name="decisao" value="indeferida">
                                <button type="submit" class="btn-perigo btn-pq">Indeferir</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p class="vazio">Nenhuma solicitação pendente.</p>
<?php endif; ?>

<h3>Últimas Analisadas</h3>
<?php if ($recentes): ?>
    <table>
        <thead>
            <tr><th>#</th><th>Data</th><th>Solicitante</th><th>Status</th><th>Analisada por</th></tr>
        </thead>
        <tbody>
            <?php foreach ($recentes as $r): ?>
                <tr>
                    <td><?= e((string) $r['id_solic']) ?></td>
                    <td><?= e($this->formatarData($r['data_solic'])) ?></td>
                    <td><?= e($r['nome_solicitante']) ?></td>
                    <td><span class="badge <?= $r['status'] === 'deferida' ? 'badge-ok' : 'badge-err' ?>"><?= e($r['status']) ?></span></td>
                    <td><?= e($r['gerente_analise'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p class="vazio">Nenhuma solicitação analisada recentemente.</p>
<?php endif; ?>
