-- Consulta 4: Nome do funcionário e nome do departamento em que trabalha.
-- Técnica: junção com USING (coluna id_departamento, comum às duas tabelas).
SELECT f.nome,
    d.nome_departamento
FROM Funcionario f
    JOIN Departamento d USING (id_departamento);
-- Consulta 5: Nomes e e-mails de todos os funcionários do sexo feminino
-- cadastrados no sistema e que tenham recebido ao menos uma notificação.
SELECT DISTINCT f.nome,
    f.email
FROM Funcionario f
    NATURAL JOIN Notificacao n
WHERE (f.sexo = 'F');
-- Consulta 6: Departamentos em que o número de funcionários é superior a 50.
SELECT d.id_departamento,
    d.nome_departamento,
    COUNT(f.id_funcionario) AS qtd_funcionarios
FROM Funcionario f
    INNER JOIN Departamento d ON (f.id_departamento = d.id_departamento)
GROUP BY d.id_departamento,
    d.nome_departamento
HAVING (COUNT(f.id_funcionario) > 50);