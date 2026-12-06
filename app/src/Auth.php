<?php

class Auth
{
    public static function iniciarSessao(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function usuario(): ?array
    {
        self::iniciarSessao();
        return $_SESSION['usuario'] ?? null;
    }

    public static function estaLogado(): bool
    {
        return self::usuario() !== null;
    }

    public static function perfil(): string
    {
        return self::usuario()['perfil'] ?? '';
    }

    public static function ehRh(): bool
    {
        return in_array(self::perfil(), ['gerente_rh', 'admin'], true);
    }

    public static function ehAdmin(): bool
    {
        return self::perfil() === 'admin';
    }

    public static function entrar(array $usuario): void
    {
        self::iniciarSessao();
        session_regenerate_id(true);
        $_SESSION['usuario'] = $usuario;
    }

    public static function sair(): void
    {
        self::iniciarSessao();
        $_SESSION = [];
        session_destroy();
    }

    public static function exigirLogin(): array
    {
        $usuario = self::usuario();
        if ($usuario === null) {
            header('Location: ?pagina=login');
            exit;
        }
        return $usuario;
    }

    public static function exigirPerfil(string ...$perfis): array
    {
        $usuario = self::exigirLogin();
        if (!in_array($usuario['perfil'], $perfis, true)) {
            http_response_code(403);
            $titulo = 'Acesso restrito';
            $conteudo = '<h2>Acesso restrito</h2>'
                . '<div class="alerta erro">Seu perfil não tem permissão para acessar esta área.</div>'
                . '<p><a href="?pagina=ponto">Voltar para o sistema</a></p>';
            require __DIR__ . '/../views/layout.php';
            exit;
        }
        return $usuario;
    }
}
