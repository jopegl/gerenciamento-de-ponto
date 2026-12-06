<?php
$usuarioLogado = Auth::usuario();
$paginaAtual = $_GET['pagina'] ?? ($usuarioLogado ? 'ponto' : 'login');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> · Ponto Eletrônico</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, sans-serif; background: #f4f5f7; color: #1f2933; }
        header { background: #1f3a5f; color: #fff; padding: 14px 28px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; }
        .topo-esq { display: flex; flex-wrap: wrap; align-items: center; gap: 24px; }
        header h1 { font-size: 18px; margin: 0; }
        nav { display: flex; flex-wrap: wrap; gap: 16px; }
        nav a { color: #cfe0f5; text-decoration: none; font-size: 14px; padding-bottom: 2px; }
        nav a.ativo { color: #fff; font-weight: 600; border-bottom: 2px solid #fff; }
        .usuario-topo { font-size: 13px; color: #dbe7f5; display: flex; align-items: center; gap: 12px; }
        .usuario-topo a { color: #fff; text-decoration: underline; }
        main { max-width: 920px; margin: 28px auto; background: #fff; padding: 26px 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        h2 { margin-top: 0; }
        h3 { margin: 24px 0 10px; font-size: 16px; color: #1f3a5f; }
        label { display: block; font-weight: 600; margin: 14px 0 5px; font-size: 14px; }
        input, select, textarea { width: 100%; padding: 8px 10px; font-size: 14px; border: 1px solid #c3cad3; border-radius: 6px; font-family: inherit; }
        textarea { min-height: 70px; resize: vertical; }
        button, .btn { display: inline-block; margin-top: 16px; padding: 9px 18px; font-size: 14px; background: #1f3a5f; color: #fff; border: 0; border-radius: 6px; cursor: pointer; text-decoration: none; }
        button:hover, .btn:hover { background: #2c4f7c; }
        .btn-sec { background: #52606d; }
        .btn-sec:hover { background: #3e4c59; }
        .btn-ok { background: #1e6b3a; }
        .btn-ok:hover { background: #15522c; }
        .btn-perigo { background: #9b1c1c; }
        .btn-perigo:hover { background: #7f1515; }
        .btn-pq { margin-top: 0; padding: 5px 10px; font-size: 13px; }
        .linha { display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap; }
        .linha > div { flex: 1; min-width: 160px; }
        .linha button { margin-top: 0; }
        .acoes { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .alerta { padding: 11px 14px; border-radius: 6px; margin-bottom: 16px; font-size: 14px; }
        .erro { background: #fde8e8; color: #9b1c1c; }
        .sucesso { background: #e3f6ea; color: #1e6b3a; }
        .aviso { background: #fef3c7; color: #92400e; }
        .ficha { background: #f4f7fb; border-radius: 6px; padding: 12px 14px; margin: 14px 0; line-height: 1.6; font-size: 14px; }
        .grade { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; margin: 14px 0; }
        .card { border: 1px solid #e3e7ec; border-radius: 6px; padding: 12px 14px; background: #fafbfc; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th, td { text-align: left; padding: 8px 8px; border-bottom: 1px solid #e3e7ec; vertical-align: top; }
        th { font-size: 12px; text-transform: uppercase; letter-spacing: .03em; color: #5b6673; }
        .vazio { color: #5b6673; font-style: italic; font-size: 14px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 99px; font-size: 12px; background: #e3e7ec; color: #323f4b; }
        .badge-ok { background: #e3f6ea; color: #1e6b3a; }
        .badge-warn { background: #fef3c7; color: #92400e; }
        .badge-err { background: #fde8e8; color: #9b1c1c; }
    </style>
</head>
<body>
<header>
    <div class="topo-esq">
        <h1>Ponto Eletrônico</h1>
        <?php if ($usuarioLogado): ?>
            <nav>
                <a href="?pagina=ponto" class="<?= $paginaAtual === 'ponto' ? 'ativo' : '' ?>">Ponto</a>
                <a href="?pagina=solicitacoes" class="<?= $paginaAtual === 'solicitacoes' ? 'ativo' : '' ?>">Solicitações</a>
                <a href="?pagina=perfil" class="<?= $paginaAtual === 'perfil' ? 'ativo' : '' ?>">Meus Dados</a>
                <?php if (Auth::ehRh()): ?>
                    <a href="?pagina=consultar" class="<?= in_array($paginaAtual, ['consultar', 'registrar'], true) ? 'ativo' : '' ?>">Faltas</a>
                    <a href="?pagina=analisar" class="<?= $paginaAtual === 'analisar' ? 'ativo' : '' ?>">Analisar</a>
                    <a href="?pagina=funcionarios" class="<?= in_array($paginaAtual, ['funcionarios', 'ausencias'], true) ? 'ativo' : '' ?>">RH / Equipe</a>
                <?php endif; ?>
                <?php if (Auth::ehAdmin()): ?>
                    <a href="?pagina=gerentes" class="<?= $paginaAtual === 'gerentes' ? 'ativo' : '' ?>">Gerentes RH</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
    <?php if ($usuarioLogado): ?>
        <div class="usuario-topo">
            <span><?= e($usuarioLogado['nome']) ?> (<?= e(match ($usuarioLogado['perfil']) {
                'admin' => 'Admin',
                'gerente_rh' => 'Gerente RH',
                default => 'Funcionário',
            }) ?>)</span>
            <a href="?pagina=logout">Sair</a>
        </div>
    <?php endif; ?>
</header>
<main>
    <?= $conteudo ?>
</main>
</body>
</html>
