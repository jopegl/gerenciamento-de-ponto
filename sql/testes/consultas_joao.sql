SELECT f.id_funcionario,
    f.nome,
    d.nome_departamento,
    c.nome_cargo,
    COUNT(fa.status_justificativa) AS qtd_faltas
FROM Funcionario f
    INNER JOIN Cargo c ON c.id_cargo = f.id_cargo
    INNER JOIN Departamento d ON d.id_departamento = f.id_departamento
    INNER JOIN Falta fa ON fa.id_funcionario = f.id_funcionario
WHERE fa.status_justificativa = 'sem_justificativa'
GROUP BY f.id_funcionario,
    f.nome,
    d.nome_departamento,
    c.nome_cargo
HAVING COUNT(fa.status_justificativa) >= 2
ORDER BY qtd_faltas DESC,
    f.nome ASC;
-- ------------------------------------------------------------    
SELECT f.nome,
    fa.data_falta
FROM Falta fa
    INNER JOIN Funcionario f ON fa.id_funcionario = f.id_funcionario
WHERE fa.status_justificativa = 'sem_justificativa'
    AND NOT EXISTS (
        SELECT 1
        FROM Abona ab
        WHERE ab.id_falta = fa.id_falta
    )
ORDER BY fa.data_falta DESC;
-- ------------------------------------------------------------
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