<?php
// Abre (uma única vez) a conexão com o PostgreSQL usando PDO.
class Database
{
    private static ?PDO $conexao = null;

    public static function conexao(): PDO
    {
        if (self::$conexao === null) {
            $config = require __DIR__ . '/../config.php';

            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s',
                $config['host'],
                $config['port'],
                $config['dbname']
            );

            self::$conexao = new PDO($dsn, $config['user'], $config['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // erros viram exceções
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,      // linhas como arrays associativos
                PDO::ATTR_EMULATE_PREPARES   => false,                 // prepared statements reais no servidor
            ]);
        }

        return self::$conexao;
    }
}
