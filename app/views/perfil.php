<?php
$diasSemana = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
$rotulosFalta = [
    'pendente'          => 'Pendente',
    'abonada'           => 'Abonada',
    'sem_justificativa' => 'Sem justificativa',
];
?>
<h2>Meus Dados (RF03)</h2>

<div class="ficha">
    <strong><?= e($dados['nome']) ?></strong>
    <span class="badge badge-ok"><?= e($perfil) ?></span>
    <span class="badge"><?= e($dados['status_funcionario']) ?></span><br>
    CPF: <?= e($dados['cpf']) ?> · E-mail: <?= e($dados['email']) ?> · Sexo: <?= e($dados['sexo']) ?><br>
    Cargo: <?= e($dados['nome_cargo']) ?> · Departamento: <?= e($dados['nome_departamento']) ?><br>
    Admissão: <?= e($this->formatarData($dados['data_admissao'])) ?>
    <?php if ($dados['nome_gerente']): ?>
        · Gerente de RH: <?= e($dados['nome_gerente']) ?>
    <?php endif; ?><br>
    Telefones: <?= $telefones ? e(implode(', ', array_column($telefones, 'telefone'))) : 'Nenhum cadastrado' ?>
</div>

<h3>Escalas de Trabalho (Carga Horária)</h3>
<?php if ($escalas): ?>
    <table>
        <thead>
            <tr><th>Dia</th><th>Entrada</th><th>Saída</th><th>Descrição</th><th>Status</th></tr>
        </thead>
        <tbody>
            <?php foreach ($escalas as $esc): ?>
                <tr>
                    <td><?= e($diasSemana[(int) $esc['dia_semana']] ?? (string) $esc['dia_semana']) ?></td>
                    <td><?= e(substr($esc['horario_entrada'], 0, 5)) ?></td>
                    <td><?= e(substr($esc['horario_saida'], 0, 5)) ?></td>
                    <td><?= e($esc['descricao'] ?? '-') ?></td>
                    <td><span class="badge <?= $esc['status'] === 'aprovada' ? 'badge-ok' : 'badge-warn' ?>"><?= e($esc['status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p class="vazio">Nenhuma escala associada.</p>
<?php endif; ?>

<h3>Notificações (RF12)</h3>
<?php if ($notificacoes): ?>
    <table>
        <thead>
            <tr><th>Data</th><th>Tipo</th><th>Mensagem</th><th>Ação</th></tr>
        </thead>
        <tbody>
            <?php foreach ($notificacoes as $n): ?>
                <tr>
                    <td><?= e($this->formatarDataHora($n['data'])) ?></td>
                    <td><span class="badge"><?= e($n['tipo']) ?></span></td>
                    <td><?= e($n['mensagem']) ?></td>
                    <td>
                        <?php if (!$n['lida']): ?>
                            <form method="post" action="?pagina=perfil" style="margin:0;">
                                <input type="hidden" name="acao" value="marcar_lida">
                                <input type="hidden" name="id_notificacao" value="<?= e((string) $n['id_notificacao']) ?>">
                                <button type="submit" class="btn-pq">Marcar lida</button>
                            </form>
                        <?php else: ?>
                            <span class="vazio">Lida</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p class="vazio">Nenhuma notificação encontrada.</p>
<?php endif; ?>

<h3>Minhas Faltas</h3>
<?php if ($faltas): ?>
    <table>
        <thead>
            <tr><th>Data</th><th>Situação</th><th>Registrada por</th></tr>
        </thead>
        <tbody>
            <?php foreach ($faltas as $f): ?>
                <tr>
                    <td><?= e($this->formatarData($f['data_falta'])) ?></td>
                    <td><?= e($rotulosFalta[$f['status_justificativa']] ?? $f['status_justificativa']) ?></td>
                    <td><?= e($f['gerente']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p class="vazio">Nenhuma falta registrada.</p>
<?php endif; ?>

<h3>Férias, Folgas e Licenças</h3>
<?php if ($ausencias): ?>
    <table>
        <thead>
            <tr><th>Tipo</th><th>Início</th><th>Fim</th></tr>
        </thead>
        <tbody>
            <?php foreach ($ausencias as $a): ?>
                <tr>
                    <td><?= e($a['tipo']) ?></td>
                    <td><?= e($this->formatarData($a['data_inicio'])) ?></td>
                    <td><?= e($this->formatarData($a['data_fim'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p class="vazio">Nenhum período de ausência registrado.</p>
<?php endif; ?>

<h3>Contatos de Emergência</h3>
<?php if ($contatos): ?>
    <table>
        <thead>
            <tr><th>Nome</th><th>Parentesco</th><th>Telefone</th></tr>
        </thead>
        <tbody>
            <?php foreach ($contatos as $c): ?>
                <tr>
                    <td><?= e($c['nome_contato']) ?></td>
                    <td><?= e($c['parentesco']) ?></td>
                    <td><?= e($c['telefone_contato']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p class="vazio">Nenhum contato de emergência cadastrado.</p>
<?php endif; ?>
