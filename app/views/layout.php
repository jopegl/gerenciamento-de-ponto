<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> · Ponto Eletrônico</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, sans-serif; background: #f4f5f7; color: #1f2933; }
        header { background: #1f3a5f; color: #fff; padding: 16px 32px; display: flex; align-items: center; gap: 32px; }
        header h1 { font-size: 18px; margin: 0; }
        nav a { color: #cfe0f5; text-decoration: none; margin-right: 20px; font-size: 15px; }
        nav a.ativo { color: #fff; font-weight: 600; border-bottom: 2px solid #fff; padding-bottom: 2px; }
        main { max-width: 760px; margin: 32px auto; background: #fff; padding: 28px 32px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        h2 { margin-top: 0; }
        label { display: block; font-weight: 600; margin: 16px 0 6px; }
        input, select { width: 100%; padding: 9px 10px; font-size: 15px; border: 1px solid #c3cad3; border-radius: 6px; }
        button { margin-top: 20px; padding: 10px 20px; font-size: 15px; background: #1f3a5f; color: #fff; border: 0; border-radius: 6px; cursor: pointer; }
        button:hover { background: #2c4f7c; }
        .linha { display: flex; gap: 12px; align-items: flex-end; }
        .linha > div { flex: 1; }
        .linha button { margin-top: 0; }
        .alerta { padding: 12px 14px; border-radius: 6px; margin-bottom: 16px; }
        .erro { background: #fde8e8; color: #9b1c1c; }
        .sucesso { background: #e3f6ea; color: #1e6b3a; }
        .ficha { background: #f4f7fb; border-radius: 6px; padding: 12px 14px; margin: 20px 0 8px; line-height: 1.6; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { text-align: left; padding: 9px 8px; border-bottom: 1px solid #e3e7ec; }
        th { font-size: 13px; text-transform: uppercase; letter-spacing: .03em; color: #5b6673; }
        .vazio { color: #5b6673; font-style: italic; }
    </style>
</head>
<body>
<header>
    <h1>Ponto Eletrônico</h1>
    <nav>
        <a href="?pagina=consultar" class="<?= $titulo === 'Consultar faltas' ? 'ativo' : '' ?>">Consultar faltas</a>
        <a href="?pagina=registrar" class="<?= $titulo === 'Registrar falta' ? 'ativo' : '' ?>">Registrar falta</a>
    </nav>
</header>
<main>
    <?= $conteudo ?>
</main>
</body>
</html>
