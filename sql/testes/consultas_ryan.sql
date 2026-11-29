-- Consulta 7: Nome dos funcionários ativos e a data de suas faltas, 
-- mantendo no resultado os funcionários ativos que nunca tiveram falta registrada
SELECT f.nome, fa.data_falta
    FROM Funcionario f
LEFT JOIN Falta fa
    ON f.id_funcionario = fa.id_funcionario
WHERE f.status = 'ativo';

-- Consulta 8: Descrição das escalas de trabalho de segunda-feira e o nome dos funcionários 
-- associados a elas, incluindo as escalas de segunda-feira que não têm nenhum funcionário vinculado."
SELECT et.descricao, f.nome
    FROM Cumpre c
INNER JOIN Cumpre c 
    ON f.id_funcionario = c.id_funcionario
RIGHT JOIN Escala_Trabalho et
    ON c.id_escala = et.id_escala
WHERE
    et.dia_semana = 1;

-- Consulta 9: Nome e ID dos funcionários do sexo feminino que não são gerentes de RH
SELECT f.id_funcionario, f.nome 
    FROM Funcionario f
WHERE f.sexo = 'F'
EXCEPT
SELECT f.id_funcionario, f.nome
    FROM Gerente_RH g INNER JOIN Funcionario f ON (f.id_funcionario = g.id_funcionario)