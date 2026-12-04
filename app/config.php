<?php
// dados para a conexão com o banco
return [
    'host'     => getenv('PGHOST') ?: 'localhost',
    'port'     => getenv('PGPORT') ?: '5432',
    'dbname'   => getenv('PGDATABASE') ?: 'ponto_eletronico',
    'user'     => getenv('PGUSER') ?: 'ponto',
    'password' => getenv('PGPASSWORD') ?: 'ponto',
];
