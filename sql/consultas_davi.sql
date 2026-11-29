-- Consulta 1: Nome do funcionário e nome do seu cargo.
SELECT f.nome,
    c.nome_cargo
FROM Funcionario f
    INNER JOIN Cargo c ON (f.id_cargo = c.id_cargo);
-- Consulta 2: Nome do funcionário e data dos seus registros de ponto.
SELECT f.nome,
    p.data_registro
FROM Funcionario f,
    Ponto p
WHERE (f.id_funcionario = p.id_funcionario);
-- Consulta 3: Nome dos funcionários que possuem pelo menos um registro de ponto.
SELECT f.nome
FROM Funcionario f
WHERE EXISTS (
        SELECT 1
        FROM Ponto p
        WHERE p.id_funcionario = f.id_funcionario
    );