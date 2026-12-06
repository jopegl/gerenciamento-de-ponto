# Protótipo – Ponto Eletrônico

Protótipo web em PHP 8 + PostgreSQL cobrindo os **18 requisitos funcionais (`RF01`–`RF18`)** e regras de negócio do sistema de Gestão de Ponto Eletrônico, mantendo uma arquitetura simples sem frameworks externos.

Todas as consultas usam *prepared statements* do PDO: os valores digitados são enviados como parâmetros separados do comando SQL, evitando SQL Injection.

## Cobertura dos Requisitos Funcionais

| Tela / Rota | Perfil | Requisitos |
| :--- | :--- | :--- |
| `?pagina=login` | Todos (ativos) | `RF02` (Login simples por CPF + e-mail com detecção automática de perfil) |
| `?pagina=ponto` | Todos | `RF17` (Entrada/saída), `RF14` (Pausas), `RF13` (Horas extras), `RF10` (Notificação de atraso > 15 min) |
| `?pagina=solicitacoes` | Todos | `RF09` (Abono de falta / justificativa de atraso), `RF08` (Upload de anexo PDF/JPG/PNG até 5 MB) |
| `?pagina=perfil` | Todos | `RF03` (Meus dados, escalas, faltas, ausências), `RF12` (Notificações) |
| `?pagina=consultar` / `registrar` / `exportar_faltas` | Gerente RH / Admin | `RF06` (Registrar falta), `RF07` (Exportar planilha CSV), `RF10`, `RF11` (Alerta > 3 faltas/mês) |
| `?pagina=analisar` | Gerente RH / Admin | `RF18` (Deferir/indeferir solicitações), `RF12` (Notifica resultado) |
| `?pagina=funcionarios` / `ausencias` | Gerente RH / Admin | `RF04` (CRUD + inativação de funcionários), `RF05` e `RF15` (Escalas/carga horária), `RF16` (Férias/folgas/licenças) |
| `?pagina=gerentes` | Admin | `RF01` (Gerenciar Gerentes de RH), `RN06` |

## Requisitos

- PHP 8.0 ou superior, com a extensão `pdo_pgsql` (`sudo apt install php-cli php-pgsql`)
- Banco do projeto no ar (Docker pelo `docker-compose.yml` da raiz)

## Como executar

1. Na raiz do repositório, suba o banco:

   ```bash
   docker compose up -d
   ```

2. Entre na pasta `app` e inicie o servidor embutido do PHP (use `PGPORT=5433` se a porta 5432 estiver ocupada):

   ```bash
   cd app
   php -S localhost:8000 -t public
   ```

3. Abra no navegador: <http://localhost:8000>

## Perfis de exemplo para testar (carga `02_carga.sql`)

- **Administrador:** CPF `10000000001` · E-mail `ana.souza@empresa.com.br`
- **Gerente de RH:** CPF `10000000002` · E-mail `carlos.lima@empresa.com.br`
- **Funcionário:** CPF `10000000003` · E-mail `mariana.costa@empresa.com.br`
