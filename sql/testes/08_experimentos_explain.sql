-- ----------------------------------------------------------------------------
-- Experimento 1 — Consulta 2: Funcionários que chegaram com mais de 15 minutos
-- de atraso em 10/03/2025.
-- ----------------------------------------------------------------------------
EXPLAIN ANALYZE
SELECT f.nome,
    p.minutos_atraso
FROM Funcionario f,
    Ponto p
WHERE (f.id_funcionario = p.id_funcionario)
    AND p.data_registro = '2025-03-10'
    AND p.minutos_atraso > 15;

-- ----------------------------------------------------------------------------
-- Experimento 2 — Consulta 12: Funcionários que bateram ponto sem nenhum
-- atraso em todos os dias de 10 a 14 de março de 2025, em ordem alfabética.
-- ----------------------------------------------------------------------------
EXPLAIN ANALYZE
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

-- ----------------------------------------------------------------------------
-- Experimento 3 — Consulta 10: caso em que o índice criado (idx_falta_status_data)
-- não é usado. A tabela Falta tem 300 linhas e o filtro seleciona 167 delas.
-- ----------------------------------------------------------------------------
EXPLAIN ANALYZE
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

-- Comparação: custo do acesso a Falta com o índice forçado
SET enable_seqscan = off;
EXPLAIN SELECT * FROM Falta fa WHERE fa.status_justificativa = 'sem_justificativa';
RESET enable_seqscan;
EXPLAIN SELECT * FROM Falta fa WHERE fa.status_justificativa = 'sem_justificativa';