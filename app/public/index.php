<?php
// Ponto de entrada do protótipo: inicia sessão, carrega dependências e roteia ?pagina=

require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/QueryBuilder.php';
require __DIR__ . '/../src/Controllers/Controller.php';
require __DIR__ . '/../src/Controllers/AuthController.php';
require __DIR__ . '/../src/Controllers/PerfilController.php';
require __DIR__ . '/../src/Controllers/PontoController.php';
require __DIR__ . '/../src/Controllers/SolicitacaoController.php';
require __DIR__ . '/../src/Controllers/FaltaController.php';
require __DIR__ . '/../src/Controllers/RhController.php';

Auth::iniciarSessao();

// Escapa texto antes de mostrar no HTML
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

$pagina = $_GET['pagina'] ?? (Auth::estaLogado() ? 'ponto' : 'login');

try {
    match ($pagina) {
        'login'           => (new AuthController())->login(),
        'logout'          => (new AuthController())->logout(),
        'perfil'          => (new PerfilController())->index(),
        'ponto'           => (new PontoController())->index(),
        'solicitacoes'    => (new SolicitacaoController())->minhas(),
        'analisar'        => (new SolicitacaoController())->analisar(),
        'consultar'       => (new FaltaController())->consultar(),
        'registrar'       => (new FaltaController())->registrar(),
        'exportar_faltas' => (new FaltaController())->exportarCsv(),
        'funcionarios'    => (new RhController())->funcionarios(),
        'ausencias'       => (new RhController())->ausencias(),
        'gerentes'        => (new RhController())->gerentes(),
        default           => (new PontoController())->index(),
    };
} catch (PDOException $e) {
    http_response_code(500);
    echo '<h1>Não foi possível acessar o banco de dados</h1>';
    echo '<p>Confira se o PostgreSQL está no ar (docker compose up -d).</p>';
    echo '<pre>' . e($e->getMessage()) . '</pre>';
}
