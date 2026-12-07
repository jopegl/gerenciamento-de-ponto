# 8.2 Experimentos e Leitura do Plano de Execução

Os experimentos abaixo foram executados no PostgreSQL 16 sobre a base carregada pelo script `02_carga.sql`, na qual a tabela **`Ponto`** possui **237.500 linhas** (950 funcionários ativos × 250 dias úteis).

Foram avaliadas duas consultas de `sql/testes/04_consultas.sql` que filtram a tabela `Ponto` por `data_registro` e `minutos_atraso` — colunas que **não** eram atendidas eficientemente pela restrição `uq_ponto_funcionario_data (id_funcionario, data_registro)` por ela iniciar em `id_funcionario`:

- **Consulta 2**
- **Consulta 12**

O índice avaliado foi o `idx_ponto_data_atraso` (`B-tree` composto em `Ponto (data_registro, minutos_atraso)`), definido em `sql/07_indices.sql`.

---

## Tabela Consolidada de Resultados

| Consulta        | Linhas na tabela | Tempo sem índice | Tempo com índice | Operação antes                   | Operação depois                                                                |
| :-------------- | :--------------: | :--------------: | :--------------: | :------------------------------- | :----------------------------------------------------------------------------- |
| **Consulta 2**  |     237.500      |   `18.910 ms`    |    `3.654 ms`    | `Parallel Seq Scan on ponto p`   | `Index Scan using idx_ponto_data_atraso on ponto p`                            |
| **Consulta 12** |     237.500      |  `2173.156 ms`   |  `2465.420 ms`   | `Parallel Seq Scan on ponto dia` | `Bitmap Heap Scan on ponto dia` (`Bitmap Index Scan on idx_ponto_data_atraso`) |

---

## Experimento 1 — Consulta 2

**Pergunta / SQL:** Funcionários que chegaram com mais de 15 minutos de atraso em `10/03/2025`.

```sql
SELECT f.nome,
    p.minutos_atraso
FROM Funcionario f,
    Ponto p
WHERE (f.id_funcionario = p.id_funcionario)
    AND p.data_registro = '2025-03-10'
    AND p.minutos_atraso > 15;
```

### Saída do `EXPLAIN ANALYZE` — Antes do índice

```text
 Gather  (cost=1053.50..4911.42 rows=151 width=20) (actual time=7.486..18.548 rows=152 loops=1)
   Workers Planned: 1
   Workers Launched: 1
   ->  Hash Join  (cost=53.50..3896.32 rows=89 width=20) (actual time=5.481..13.205 rows=76 loops=2)
         Hash Cond: (p.id_funcionario = f.id_funcionario)
         ->  Parallel Seq Scan on ponto p  (cost=0.00..3842.59 rows=89 width=8) (actual time=1.411..8.843 rows=76 loops=2)
               Filter: ((minutos_atraso > 15) AND (data_registro = '2025-03-10'::date))
               Rows Removed by Filter: 118674
         ->  Hash  (cost=41.00..41.00 rows=1000 width=20) (actual time=3.998..4.004 rows=1000 loops=2)
               Buckets: 1024  Batches: 1  Memory Usage: 63kB
               ->  Seq Scan on funcionario f  (cost=0.00..41.00 rows=1000 width=20) (actual time=0.184..2.108 rows=1000 loops=2)
 Planning Time: 2.357 ms
 Execution Time: 18.910 ms
```

### Saída do `EXPLAIN ANALYZE` — Depois do índice (`idx_ponto_data_atraso`)

```text
 Hash Join  (cost=269.33..312.97 rows=153 width=20) (actual time=0.517..3.405 rows=152 loops=1)
   Hash Cond: (f.id_funcionario = p.id_funcionario)
   ->  Seq Scan on funcionario f  (cost=0.00..41.00 rows=1000 width=20) (actual time=0.018..1.375 rows=1000 loops=1)
   ->  Hash  (cost=267.42..267.42 rows=153 width=8) (actual time=0.467..0.472 rows=152 loops=1)
         Buckets: 1024  Batches: 1  Memory Usage: 14kB
         ->  Index Scan using idx_ponto_data_atraso on ponto p  (cost=0.29..267.42 rows=153 width=8) (actual time=0.020..0.250 rows=152 loops=1)
               Index Cond: ((data_registro = '2025-03-10'::date) AND (minutos_atraso > 15))
 Planning Time: 0.684 ms
 Execution Time: 3.654 ms
```

### Análise (Consulta 2)

- **Mudança no plano:** Sem o índice, o otimizador precisou executar `Parallel Seq Scan on ponto p` com `Gather`, lendo toda a tabela e descartando `118.674` linhas por worker (`237.348` linhas no total) para retornar apenas `152` registros. Com `idx_ponto_data_atraso`, a operação mudou para **`Index Scan using idx_ponto_data_atraso on ponto p`**, eliminando o paralelismo (`Gather`) e acessando diretamente as `152` linhas que satisfazem `(data_registro = '2025-03-10' AND minutos_atraso > 15)`.
- **Custo estimado × tempo real:** O custo estimado do acesso à tabela `Ponto` caiu de `3842.59` para `267.42`, e o custo total do plano caiu de **`4911.42`** para **`312.97`** (~15,7× menor). Essa redução se refletiu diretamente no tempo real de execução, que caiu de **`18.910 ms`** para **`3.654 ms`** (~5,2× mais rápido).

---

## Experimento 2 — Consulta 12

**Pergunta / SQL:** Funcionários que bateram ponto sem nenhum atraso em todos os dias de 10 a 14 de março de 2025, em ordem alfabética.

```sql
SELECT f.id_funcionario,
    f.nome
FROM Funcionario f
WHERE NOT EXISTS (
        SELECT 1
        FROM Ponto dia
        WHERE dia.data_registro BETWEEN '2025-03-10' AND '2025-03-14'
            AND NOT EXISTS (
                SELECT 1
                FROM Ponto p
                WHERE p.id_funcionario = f.id_funcionario
                    AND p.data_registro = dia.data_registro
                    AND p.minutos_atraso = 0
            )
    )
ORDER BY f.nome;
```

### Saída do `EXPLAIN ANALYZE` — Antes do índice

```text
 Sort  (cost=16323449.26..16323450.51 rows=500 width=20) (actual time=2074.658..2074.888 rows=76 loops=1)
   Sort Key: f.nome
   Sort Method: quicksort  Memory: 28kB
   ->  Nested Loop Anti Join  (cost=1000.00..16323426.84 rows=500 width=20) (actual time=343.486..2074.479 rows=76 loops=1)
         Join Filter: (NOT (hashed SubPlan 2))
         Rows Removed by Join Filter: 603516
         ->  Seq Scan on funcionario f  (cost=0.00..41.00 rows=1000 width=20) (actual time=0.014..1.603 rows=1000 loops=1)
         ->  Materialize  (cost=1000.00..5247.68 rows=3858 width=4) (actual time=0.119..0.976 rows=604 loops=1000)
               ->  Gather  (cost=1000.00..5228.39 rows=3858 width=4) (actual time=117.636..124.877 rows=4750 loops=1)
                     Workers Planned: 1
                     Workers Launched: 1
                     ->  Parallel Seq Scan on ponto dia  (cost=0.00..3842.59 rows=2269 width=4) (actual time=93.022..100.138 rows=2375 loops=2)
                           Filter: ((data_registro >= '2025-03-10'::date) AND (data_registro <= '2025-03-14'::date))
                           Rows Removed by Filter: 116375
         SubPlan 2
           ->  Seq Scan on ponto p  (cost=0.00..4715.75 rows=57174 width=8) (actual time=11.612..101.208 rows=57000 loops=1)
                 Filter: (minutos_atraso = 0)
                 Rows Removed by Filter: 180500
 Planning Time: 0.187 ms
 JIT:
   Functions: 32
   Options: Inlining true, Optimization true, Expressions true, Deforming true
   Timing: Generation 1.194 ms, Inlining 96.804 ms, Optimization 59.994 ms, Emission 39.447 ms, Total 197.438 ms
 Execution Time: 2173.156 ms
```

### Saída do `EXPLAIN ANALYZE` — Depois do índice (`idx_ponto_data_atraso`)

```text
 Sort  (cost=17939224.90..17939226.15 rows=500 width=20) (actual time=2440.365..2440.481 rows=76 loops=1)
   Sort Key: f.nome
   Sort Method: quicksort  Memory: 28kB
   ->  Nested Loop Anti Join  (cost=59.77..17939202.49 rows=500 width=20) (actual time=345.289..2440.006 rows=76 loops=1)
         Join Filter: (NOT (hashed SubPlan 2))
         Rows Removed by Join Filter: 722000
         ->  Seq Scan on funcionario f  (cost=0.00..41.00 rows=1000 width=20) (actual time=0.013..1.632 rows=1000 loops=1)
         ->  Materialize  (cost=59.77..1891.59 rows=4241 width=4) (actual time=0.116..1.148 rows=723 loops=1000)
               ->  Bitmap Heap Scan on ponto dia  (cost=59.77..1870.38 rows=4241 width=4) (actual time=114.422..121.554 rows=4750 loops=1)
                     Recheck Cond: ((data_registro >= '2025-03-10'::date) AND (data_registro <= '2025-03-14'::date))
                     Heap Blocks: exact=36
                     ->  Bitmap Index Scan on idx_ponto_data_atraso  (cost=0.00..58.71 rows=4241 width=0) (actual time=0.089..0.090 rows=4750 loops=1)
                           Index Cond: ((data_registro >= '2025-03-10'::date) AND (data_registro <= '2025-03-14'::date))
         SubPlan 2
           ->  Seq Scan on ponto p  (cost=0.00..4715.75 rows=56976 width=8) (actual time=11.540..103.964 rows=57000 loops=1)
                 Filter: (minutos_atraso = 0)
                 Rows Removed by Filter: 180500
 Planning Time: 0.130 ms
 JIT:
   Functions: 24
   Options: Inlining true, Optimization true, Expressions true, Deforming true
   Timing: Generation 0.787 ms, Inlining 47.647 ms, Optimization 49.445 ms, Emission 28.793 ms, Total 126.672 ms
 Execution Time: 2465.420 ms
```

### Análise (Consulta 12)

- **Mudança no plano:** Na leitura dos dias do intervalo (`Ponto dia`), o otimizador substituiu o `Parallel Seq Scan on ponto dia` + `Gather` (que descartava `116.375` linhas por worker) por **`Bitmap Index Scan on idx_ponto_data_atraso`** combinado com **`Bitmap Heap Scan on ponto dia`**, lendo apenas `36` blocos de heap. O custo estimado dessa subárvore caiu de `5228.39` para `1870.38`.
- **Custo estimado × tempo real:** Apesar da melhora na varredura de `Ponto dia`, o custo total permaneceu muito alto (`16.323.450,51` antes e `17.939.226,15` depois) e o tempo real ficou no mesmo patamar (`2173.156 ms` antes × `2465.420 ms` depois). Isso ocorre porque o gargalo dominante da Consulta 12 não está no filtro de `data_registro`, e sim no **`Nested Loop Anti Join` com `hashed SubPlan 2`**:
  1. `Ponto dia` retorna todas as `4.750` linhas do intervalo de 5 dias (sem `DISTINCT`), fazendo o `Materialize` repetir comparações no `Nested Loop Anti Join` para os `1.000` funcionários (`722.000` linhas descartadas no `Join Filter`).
  2. O `SubPlan 2` faz `Seq Scan on ponto p` filtrando `minutos_atraso = 0`. O `idx_ponto_data_atraso` não ajuda nessa etapa porque começa por `data_registro`, e esse filtro não restringe a data: num índice B-tree composto, só a coluna inicial permite localizar diretamente as entradas. Além disso, o filtro seleciona cerca de 24% da tabela (`57.000` linhas), proporção em que a varredura sequencial já seria mais vantajosa do que um índice.
- Portanto, o experimento confirma tanto o benefício do índice na etapa de seleção por faixa de datas (`Seq Scan` → `Bitmap Heap Scan`) quanto o fato de que, em consultas de divisão relacional com `NOT EXISTS` aninhado, a estrutura da consulta pesa mais no tempo total do que apenas a indexação da tabela.

---

## Caso em que o índice criado não é usado — `idx_falta_status_data` na Consulta 10

O índice `idx_falta_status_data` foi criado em `Falta (status_justificativa, data_falta DESC)` para beneficiar as Consultas 10 e 11, que filtram por `status_justificativa = 'sem_justificativa'`. Mesmo com o índice criado e as estatísticas atualizadas (`ANALYZE`), o otimizador **não o utiliza**.

```sql
SELECT c.id_cargo,
    c.nome_cargo,
    COUNT(fa.id_falta) AS qtd_faltas_sem_justificativa
FROM Falta fa
    INNER JOIN Funcionario f ON f.id_funcionario = fa.id_funcionario
    INNER JOIN Cargo c ON c.id_cargo = f.id_cargo
WHERE fa.status_justificativa = 'sem_justificativa'
GROUP BY c.id_cargo,
    c.nome_cargo
HAVING COUNT(fa.id_falta) > 20
ORDER BY qtd_faltas_sem_justificativa DESC,
    c.nome_cargo ASC;
```

### Saída do `EXPLAIN ANALYZE` — com o índice criado

```text
 Sort  (cost=44.53..44.54 rows=3 width=30) (actual time=0.263..0.265 rows=3 loops=1)
   Sort Key: (count(fa.id_falta)) DESC, c.nome_cargo
   Sort Method: quicksort  Memory: 25kB
   ->  HashAggregate  (cost=44.38..44.51 rows=3 width=30) (actual time=0.244..0.246 rows=3 loops=1)
         Group Key: c.id_cargo
         Filter: (count(fa.id_falta) > 20)
         Batches: 1  Memory Usage: 24kB
         Rows Removed by Filter: 7
         ->  Hash Join  (cost=14.42..43.55 rows=167 width=26) (actual time=0.081..0.222 rows=167 loops=1)
               Hash Cond: (f.id_cargo = c.id_cargo)
               ->  Merge Join  (cost=13.19..41.70 rows=167 width=8) (actual time=0.057..0.180 rows=167 loops=1)
                     Merge Cond: (f.id_funcionario = fa.id_funcionario)
                     ->  Index Scan using pk_funcionario on funcionario f  (cost=0.28..84.44 rows=1000 width=8) (actual time=0.005..0.084 rows=301 loops=1)
                     ->  Sort  (cost=12.92..13.33 rows=167 width=8) (actual time=0.048..0.054 rows=167 loops=1)
                           Sort Key: fa.id_funcionario
                           Sort Method: quicksort  Memory: 30kB
                           ->  Seq Scan on falta fa  (cost=0.00..6.75 rows=167 width=8) (actual time=0.005..0.025 rows=167 loops=1)
                                 Filter: ((status_justificativa)::text = 'sem_justificativa'::text)
                                 Rows Removed by Filter: 133
               ->  Hash  (cost=1.10..1.10 rows=10 width=22) (actual time=0.013..0.013 rows=10 loops=1)
                     Buckets: 1024  Batches: 1  Memory Usage: 9kB
                     ->  Seq Scan on cargo c  (cost=0.00..1.10 rows=10 width=22) (actual time=0.004..0.005 rows=10 loops=1)
 Planning Time: 0.726 ms
 Execution Time: 0.376 ms
```

### Comparação com o uso forçado do índice

Para comparar os custos, o acesso à tabela `Falta` foi analisado com e sem a varredura sequencial habilitada:

```text
-- Plano escolhido pelo otimizador
 Seq Scan on falta fa  (cost=0.00..6.75 rows=167 width=29)
   Filter: ((status_justificativa)::text = 'sem_justificativa'::text)

-- Com SET enable_seqscan = off (índice forçado)
 Bitmap Heap Scan on falta fa  (cost=9.44..14.53 rows=167 width=29)
   Recheck Cond: ((status_justificativa)::text = 'sem_justificativa'::text)
   ->  Bitmap Index Scan on idx_falta_status_data  (cost=0.00..9.40 rows=167 width=0)
         Index Cond: ((status_justificativa)::text = 'sem_justificativa'::text)
```

### Análise

- **Por que o índice não é usado:** a tabela `Falta` tem apenas **300 linhas, armazenadas em 3 páginas**, e o filtro `status_justificativa = 'sem_justificativa'` seleciona **167 delas (cerca de 56%)**. Nessas condições, ler as 3 páginas em sequência (`Seq Scan`, custo estimado **6.75**) é mais barato do que percorrer o índice e depois buscar as linhas na tabela (`Bitmap Index Scan` + `Bitmap Heap Scan`, custo estimado **14.53**, mais que o dobro).
- **Custo estimado × tempo real:** o otimizador escolhe o plano de menor custo estimado. Como a consulta inteira executa em **0,376 ms**, não há ganho possível com o índice nessa base: o custo de manter e consultar o índice supera o de ler a tabela inteira.
- **Conclusão:** índices trazem ganho quando a tabela é grande e o filtro é seletivo, como em `Ponto` na Consulta 2 (152 de 237.500 linhas). Em tabelas pequenas ou com filtros pouco seletivos, o PostgreSQL ignora o índice, ainda que ele exista.
