<?php
// Ponto de entrada do protótipo: escolhe a tela pelo parâmetro ?pagina=

require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/QueryBuilder.php';
require __DIR__ . '/../src/Controllers/Controller.php';
require __DIR__ . '/../src/Controllers/FaltaController.php';

// Escapa texto antes de mostrar no HTML
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

$pagina = $_GET['pagina'] ?? 'consultar';
$controller = new FaltaController();

try {
    match ($pagina) {
        'registrar' => $controller->registrar(),
        default     => $controller->consultar(),
    };
} catch (PDOException $e) {
    http_response_code(500);
    echo '<h1>Não foi possível acessar o banco de dados</h1>';
    echo '<p>Confira se o PostgreSQL está no ar (docker compose up -d).</p>';
    echo '<pre>' . e($e->getMessage()) . '</pre>';
}
