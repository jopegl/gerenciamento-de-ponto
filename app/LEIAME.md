# Protótipo – Ponto Eletrônico

Protótipo em PHP com duas telas que se comunicam com o banco PostgreSQL do projeto:

- **Registrar falta** (inserção): o Gerente de RH informa o CPF do funcionário, a data e o gerente responsável. Atende ao RF06.
- **Consultar faltas** (consulta com parâmetro): o usuário informa um CPF e o sistema lista as faltas desse funcionário. Atende ao RF03.

Todas as consultas usam *prepared statements* do PDO: os valores digitados são enviados como parâmetros, separados do comando SQL, e nunca concatenados na string da consulta.

## Requisitos

- PHP 8.0 ou superior, com a extensão `pdo_pgsql`
  - Ubuntu/Debian: `sudo apt install php-cli php-pgsql`
  - Windows: no `php.ini`, descomente a linha `extension=pdo_pgsql`
- Banco do projeto no ar (Docker, pelo `docker-compose.yml` da raiz do repositório)

## Como executar

1. Na raiz do repositório, suba o banco:

   ```bash
   docker compose up -d
   ```

2. Entre na pasta `app` e inicie o servidor embutido do PHP:

   ```bash
   cd app
   php -S localhost:8000 -t public
   ```

3. Abra no navegador: <http://localhost:8000>

Para encerrar, aperte `Ctrl+C` no terminal do PHP.

## Dados para testar

- CPF de exemplo: `10000000003` (Mariana Ferreira Costa, com uma falta registrada na carga).
- Para ver a restrição de integridade em ação, registre duas faltas para o mesmo CPF na mesma data: o banco recusa a segunda (`UNIQUE (id_funcionario, data_falta)`) e a tela mostra a mensagem de erro.

## Configuração da conexão

Por padrão, o protótipo se conecta com os dados do `docker-compose.yml`
(`localhost:5432`, banco `ponto_eletronico`, usuário `ponto`, senha `ponto`).
Para usar outro banco, defina as variáveis de ambiente antes de iniciar o servidor:

```bash
PGHOST=... PGPORT=... PGDATABASE=... PGUSER=... PGPASSWORD=... php -S localhost:8000 -t public
```

## Estrutura

```
app/
├── LEIAME.md
├── config.php                      dados de conexão
├── public/index.php                ponto de entrada (escolhe a tela)
├── src/
│   ├── Database.php                abre a conexão PDO
│   ├── QueryBuilder.php            monta e executa consultas parametrizadas
│   └── Controllers/FaltaController.php   lógica das duas telas
└── views/
    ├── layout.php                  cabeçalho e menu
    ├── registrar_falta.php         tela de inserção
    └── consultar_faltas.php        tela de consulta
```
