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
