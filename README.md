# Gerenciamento de Ponto Eletrônico

Banco de dados do trabalho de Banco de Dados (DCC060-A), em PostgreSQL 16.

## Pré-requisitos

- [Docker](https://docs.docker.com/get-docker/) com o Docker Compose

## Subir o banco

Na raiz do projeto:

```bash
docker compose up -d
```

Na primeira vez, o PostgreSQL executa sozinho os scripts da pasta `sql/` e cria as tabelas.

Para conferir se deu certo:

```bash
docker compose exec db psql -U ponto -d ponto_eletronico -c "\dt"
```

Devem aparecer 21 tabelas.

## Acessar o banco

Pelo terminal:

```bash
docker compose exec db psql -U ponto -d ponto_eletronico
```

Ou por um cliente gráfico (DBeaver, pgAdmin etc.):

| Campo   | Valor              |
| ------- | ------------------ |
| Host    | `localhost`        |
| Porta   | `5432`             |
| Banco   | `ponto_eletronico` |
| Usuário | `ponto`            |
| Senha   | `ponto`            |

## Desligar

```bash
docker compose down
```

Os dados continuam salvos para a próxima vez.

## Alterou algum arquivo `.sql`?

Os scripts só rodam quando o banco é criado do zero. Depois de alterar o SQL, recrie o banco:

```bash
docker compose down -v
docker compose up -d
```

> ⚠️ O `-v` apaga todos os dados do banco.

## Problemas comuns

- **Porta 5432 ocupada:** já existe um PostgreSQL rodando na máquina. No `docker-compose.yml`, troque `"5432:5432"` por `"5433:5432"` e conecte na porta `5433`.
- **Tabelas não foram criadas:** veja o erro com `docker compose logs db`.

## Otimização e Índices (Seção 8)

Os 7 índices secundários **B-tree** estão definidos em [`sql/07_indices.sql`](sql/07_indices.sql), o script de medição está em [`sql/testes/08_experimentos_explain.sql`](sql/testes/08_experimentos_explain.sql) e a análise completa dos planos de execução, incluindo um caso em que o índice criado não é usado, está em [`sql/experimentos.md`](sql/experimentos.md).

### Resultados dos Experimentos (`EXPLAIN ANALYZE` em `Ponto` — 237.500 linhas)

| Consulta        | Linhas na tabela | Tempo sem índice | Tempo com índice | Operação antes                   | Operação depois                                                                |
| :-------------- | :--------------: | :--------------: | :--------------: | :------------------------------- | :----------------------------------------------------------------------------- |
| **Consulta 2**  |     237.500      |   `18.910 ms`    |    `3.654 ms`    | `Parallel Seq Scan on ponto p`   | `Index Scan using idx_ponto_data_atraso on ponto p`                            |
| **Consulta 12** |     237.500      |  `2173.156 ms`   |  `2465.420 ms`   | `Parallel Seq Scan on ponto dia` | `Bitmap Heap Scan on ponto dia` (`Bitmap Index Scan on idx_ponto_data_atraso`) |

- **Consulta 2:** A criação de `idx_ponto_data_atraso (data_registro, minutos_atraso)` eliminou a varredura sequencial paralela sobre as 237.500 linhas, reduzindo o custo estimado de `4911.42` para `312.97` e o tempo de execução de `18.910 ms` para `3.654 ms`.
- **Consulta 12:** Na leitura do intervalo de datas (`Ponto dia`), o plano mudou de `Parallel Seq Scan` para `Bitmap Index Scan` + `Bitmap Heap Scan` (lendo 36 blocos de heap), mas o tempo total permaneceu no patamar de ~2,4 s porque o gargalo dominante está no `Nested Loop Anti Join` da divisão relacional e no `SubPlan 2` (`Seq Scan` para `minutos_atraso = 0`, que retorna ~24% da tabela).
