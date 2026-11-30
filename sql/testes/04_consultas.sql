-- Consulta 1: Nome do funcionário e nome do seu cargo.
-- Pergunta: "Qual é o nome de cada funcionário e o nome do seu cargo?"
SELECT f.nome,
    c.nome_cargo
FROM Funcionario f
    INNER JOIN Cargo c ON (f.id_cargo = c.id_cargo);
-------------------------------------------------------------------------------------
-- Consulta 2: Nome do funcionário e data dos seus registros de ponto.
-- Pergunta: "Qual é o nome de cada funcionário e as datas dos seus registros de ponto?"
SELECT f.nome,
    p.data_registro
FROM Funcionario f,
    Ponto p
WHERE (f.id_funcionario = p.id_funcionario);
-------------------------------------------------------------------------------------
-- Consulta 3: Nome dos funcionários que possuem pelo menos um registro de ponto.
-- Pergunta: "Quais funcionários possuem pelo menos um registro de ponto?"
SELECT f.nome
FROM Funcionario f
WHERE EXISTS (
        SELECT 1
        FROM Ponto p
        WHERE p.id_funcionario = f.id_funcionario
    );
-------------------------------------------------------------------------------------
-- Consulta 4: Nome do funcionário e nome do departamento em que trabalha.
-- Pergunta: "Qual é o nome de cada funcionário e o nome do departamento em que trabalha?"
-- Técnica: junção com USING (coluna id_departamento, comum às duas tabelas).
SELECT f.nome,
    d.nome_departamento
FROM Funcionario f
    JOIN Departamento d USING (id_departamento);
-------------------------------------------------------------------------------------
-- Consulta 5: Nomes e e-mails de todos os funcionários do sexo feminino
-- cadastrados no sistema e que tenham recebido ao menos uma notificação.
-- Pergunta: "Quais são os nomes e e-mails das funcionárias que receberam ao menos uma notificação?"
SELECT DISTINCT f.nome,
    f.email
FROM Funcionario f
    NATURAL JOIN Notificacao n
WHERE (f.sexo = 'F');
-------------------------------------------------------------------------------------
-- Consulta 6: Departamentos em que o número de funcionários é superior a 125.
-- Pergunta: "Quais departamentos têm mais de 125 funcionários?"
SELECT d.id_departamento,
    d.nome_departamento,
    COUNT(f.id_funcionario) AS qtd_funcionarios
FROM Funcionario f
    INNER JOIN Departamento d ON (f.id_departamento = d.id_departamento)
GROUP BY d.id_departamento,
    d.nome_departamento
HAVING (COUNT(f.id_funcionario) > 125);
-------------------------------------------------------------------------------------
-- Consulta 7: Nome dos funcionários ativos e a data de suas faltas,
-- mantendo no resultado os funcionários ativos que nunca tiveram falta registrada.
-- Pergunta: "Quais são as faltas de cada funcionário ativo, incluindo os que nunca faltaram?"
SELECT f.nome,
    fa.data_falta
FROM Funcionario f
    LEFT JOIN Falta fa ON f.id_funcionario = fa.id_funcionario
WHERE f.status_funcionario = 'ativo';
-------------------------------------------------------------------------------------
-- Consulta 8: Descrição das escalas de trabalho de segunda-feira e o nome dos funcionários
-- associados a elas, incluindo as escalas de segunda-feira que não têm nenhum funcionário vinculado.
-- Pergunta: "Quais funcionários estão vinculados a cada escala de segunda-feira, incluindo as escalas sem nenhum funcionário?"
SELECT et.descricao,
    f.nome
FROM Funcionario f
    INNER JOIN Cumpre c ON f.id_funcionario = c.id_funcionario
    RIGHT JOIN Escala_Trabalho et ON c.id_escala = et.id_escala
WHERE et.dia_semana = 1;
-------------------------------------------------------------------------------------
-- Consulta 9: Nome e ID dos funcionários do sexo feminino que não são gerentes de RH.
-- Pergunta: "Quais funcionárias não são gerentes de RH?"
SELECT f.id_funcionario,
    f.nome
FROM Funcionario f
WHERE f.sexo = 'F'
EXCEPT
SELECT f.id_funcionario,
    f.nome
FROM Gerente_RH g
    INNER JOIN Funcionario f ON (f.id_funcionario = g.id_funcionario);
-------------------------------------------------------------------------------------
-- Consulta 10: Cargos com mais de 20 faltas sem justificativa, mostrando
-- a quantidade dessas faltas, do maior número para o menor.
-- Pergunta: "Quais cargos acumulam mais de 20 faltas sem justificativa?"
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
-------------------------------------------------------------------------------------
-- Consulta 11: Lista o nome do funcionário e a data de cada falta sem justificativa
-- que ainda não foi incluída em nenhum pedido de abono, da mais recente para a mais antiga.
-- Pergunta: "Quais faltas sem justificativa ainda não foram incluídas em nenhum pedido de abono?"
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
-------------------------------------------------------------------------------------
-- Consulta 12: Lista os funcionários que bateram ponto sem nenhum atraso em todos os
-- dias de 10 a 14 de março de 2025, em ordem alfabética.
-- Pergunta: "Quais funcionários bateram ponto sem atraso em todos os dias de 10 a 14 de março de 2025?"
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