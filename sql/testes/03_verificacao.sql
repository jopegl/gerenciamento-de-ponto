-- =====================================================================================================
-- 03_verificacao.sql
-- Verificação das restrições de integridade declarativas (CHECK, UNIQUE, FOREIGN KEY, NOT NULL)
-- SGBD: PostgreSQL 14+
-- =====================================================================================================

-- -----------------------------------------------------------------------------------------------------
-- TESTE 01: VERIFICAÇÃO DA RN10 (HORÁRIO DE SAÍDA POSTERIOR AO DE ENTRADA)
-- REGRA: O sistema não deve permitir que o horário de saída seja cronologicamente anterior ao de entrada.
-- RESTRIÇÃO DDL: ck_ponto_horario (CHECK na tabela Ponto)
-- OPERAÇÃO: INSERT
-- RESULTADO ESPERADO: O SGBD deve barrar a inserção com erro de violação de CHECK.
-- -----------------------------------------------------------------------------------------------------
INSERT INTO Ponto (data_registro, hora_entrada, hora_saida, minutos_atraso, id_funcionario)
VALUES ('2026-10-15', '17:00:00', '08:00:00', 0, 3);

/* MENSAGEM REAL RETORNADA PELO SGBD:
psql:03_verificacao.sql:15: ERROR:  new row for relation "ponto" violates check constraint "ck_ponto_horario"
DETAIL:  Failing row contains (237501, 2026-10-15, 17:00:00, 08:00:00, 0, 3).
*/


-- -----------------------------------------------------------------------------------------------------
-- TESTE 02: VERIFICAÇÃO DE MINUTOS DE ATRASO NÃO-NEGATIVOS
-- REGRA: Os minutos de atraso de um ponto não podem ser negativos.
-- RESTRIÇÃO DDL: ck_ponto_minutos_atraso (CHECK na tabela Ponto)
-- OPERAÇÃO: UPDATE
-- RESULTADO ESPERADO: O SGBD deve barrar a atualização com erro de violação de CHECK.
-- -----------------------------------------------------------------------------------------------------
UPDATE Ponto SET minutos_atraso = -10 WHERE id_registro = 1;

/* MENSAGEM REAL RETORNADA PELO SGBD:
psql:03_verificacao.sql:30: ERROR:  new row for relation "ponto" violates check constraint "ck_ponto_minutos_atraso"
DETAIL:  Failing row contains (1, 2025-01-06, 07:56:00, 17:00:00, -10, 1).
*/


-- -----------------------------------------------------------------------------------------------------
-- TESTE 03: VERIFICAÇÃO DE PAUSA
-- REGRA: A pausa deve terminar depois de começar.
-- RESTRIÇÃO DDL: ck_pausa_horario (CHECK na tabela Pausa)
-- OPERAÇÃO: INSERT
-- RESULTADO ESPERADO: O SGBD deve barrar a inserção com erro de violação de CHECK.
-- Observação: usa o ponto 237491, que está em aberto e tem entrada às 08:10, para que
-- os gatilhos da RN09 e da RN11 deixem a inserção passar e o CHECK seja avaliado.
-- -----------------------------------------------------------------------------------------------------
INSERT INTO Pausa (hora_inicio, hora_fim, id_registro)
VALUES ('13:00:00', '12:00:00', 237491);

/* MENSAGEM REAL RETORNADA PELO SGBD:
psql:03_verificacao.sql:48: ERROR:  new row for relation "pausa" violates check constraint "ck_pausa_horario"
DETAIL:  Failing row contains (100001, 13:00:00, 12:00:00, 237491).
*/


-- ----------------------------------------------------------------------------------------------------- 
-- TESTE 04: VERIFICAÇÃO DA ESCALA DE TRABALHO
-- REGRA: O dia da semana da escala deve ser válido (0 = domingo a 6 = sábado).
-- RESTRIÇÃO DDL: ck_escala_dia_semana (CHECK na tabela Escala_Trabalho)
-- OPERAÇÃO: INSERT
-- RESULTADO ESPERADO: O SGBD deve barrar a inserção com erro de violação de CHECK.
-- -----------------------------------------------------------------------------------------------------
INSERT INTO Escala_Trabalho (descricao, dia_semana, horario_entrada, horario_saida)
VALUES ('Escala dia Inválido', 7, '08:00:00', '17:00:00');

/* MENSAGEM REAL RETORNADA PELO SGBD:
psql:03_verificacao.sql:64: ERROR:  new row for relation "escala_trabalho" violates check constraint "ck_escala_dia_semana"
DETAIL:  Failing row contains (11, Escala dia Inválido, 7, 08:00:00, 17:00:00).
*/


-- -----------------------------------------------------------------------------------------------------
-- TESTE 05: VERIFICAÇÃO DO PERÍODO DE AUSÊNCIA
-- REGRA: No período de ausência, a data de fim deve ser igual ou posterior à de início.
-- RESTRIÇÃO DDL: ck_periodo_datas (CHECK na tabela Periodo_Ausencia)
-- OPERAÇÃO: INSERT
-- RESULTADO ESPERADO: O SGBD deve barrar a inserção com erro de violação de CHECK.
-- -----------------------------------------------------------------------------------------------------
INSERT INTO Periodo_Ausencia (tipo, data_inicio, data_fim, id_funcionario)
VALUES ('ferias', '2026-11-20', '2026-11-10', 3);

/* MENSAGEM REAL RETORNADA PELO SGBD:
psql:03_verificacao.sql:80: ERROR:  new row for relation "periodo_ausencia" violates check constraint "ck_periodo_datas"
DETAIL:  Failing row contains (201, ferias, 2026-11-20, 2026-11-10, 3).
*/


-- -----------------------------------------------------------------------------------------------------
-- TESTE 06: VERIFICAÇÃO DE AUTOGERÊNCIA (FUNCIONÁRIO)
-- REGRA: Um gerente não pode ser gerente de si mesmo.
-- RESTRIÇÃO DDL: ck_funcionario_gerente (CHECK na tabela Funcionario)
-- OPERAÇÃO: UPDATE
-- RESULTADO ESPERADO: O SGBD deve barrar a atualização com erro de violação de CHECK.
-- -----------------------------------------------------------------------------------------------------
UPDATE Funcionario SET id_gerente = 1 WHERE id_funcionario = 1;

/* MENSAGEM REAL RETORNADA PELO SGBD:
psql:03_verificacao.sql:95: ERROR:  new row for relation "funcionario" violates check constraint "ck_funcionario_gerente"
DETAIL:  Failing row contains (1, 10000000001, Ana Paula Souza, F, ana.souza@empresa.com.br, 2019-03-01, 1, 1, 1, ativo).
*/


-- -----------------------------------------------------------------------------------------------------
-- TESTE 07: VERIFICAÇÃO DE ANÁLISE DE SOLICITAÇÃO
-- REGRA: Solicitação deferida ou indeferida precisa ter o gerente que a analisou; só a pendente pode ficar sem.
-- RESTRIÇÃO DDL: ck_solicitacao_analise (CHECK na tabela Solicitacao)
-- OPERAÇÃO: UPDATE
-- RESULTADO ESPERADO: O SGBD deve barrar a atualização com erro de violação de CHECK.
-- -----------------------------------------------------------------------------------------------------
UPDATE Solicitacao SET status = 'deferida', id_gerente = NULL WHERE id_solic = 1;

/* MENSAGEM REAL RETORNADA PELO SGBD:
psql:03_verificacao.sql:110: ERROR:  new row for relation "solicitacao" violates check constraint "ck_solicitacao_analise"
DETAIL:  Failing row contains (1, 2025-12-20, deferida, Justificativa de atraso por problema no transporte público, 3, null).
*/


-- -----------------------------------------------------------------------------------------------------
-- TESTE 08: VERIFICAÇÃO DE DOMÍNIO E FORMATO DE CPF
-- REGRA: O CPF deve ter exatamente 11 dígitos numéricos.
-- RESTRIÇÃO DDL: ck_funcionario_cpf (CHECK na tabela Funcionario)
-- OPERAÇÃO: INSERT
-- RESULTADO ESPERADO: O SGBD deve barrar a inserção com erro de violação de CHECK.
-- -----------------------------------------------------------------------------------------------------
INSERT INTO Funcionario (cpf, nome, sexo, email, data_admissao, id_departamento, id_cargo, id_gerente, status_funcionario)
VALUES ('1234567890A', 'Teste CPF invalido', 'M', 'cpf.invalido@empresa.com', '2026-10-01', 1, 1, 2, 'ativo');

/* MENSAGEM REAL RETORNADA PELO SGBD:
psql:03_verificacao.sql:126: ERROR:  new row for relation "funcionario" violates check constraint "ck_funcionario_cpf"
DETAIL:  Failing row contains (1001, 1234567890A, Teste CPF invalido, M, cpf.invalido@empresa.com, 2026-10-01, 1, 1, 2, ativo).
*/


-- -----------------------------------------------------------------------------------------------------
-- TESTE 09: VERIFICAÇÃO DE AUTOGERÊNCIA (ADMIN / GERENTE_RH)
-- REGRA: Um administrador não pode gerenciar a si mesmo.
-- RESTRIÇÃO DDL: ck_gerencia_rh_auto (CHECK na tabela Gerencia_RH)
-- OPERAÇÃO: INSERT
-- RESULTADO ESPERADO: O SGBD deve barrar a inserção com erro de violação de CHECK.
-- -----------------------------------------------------------------------------------------------------
INSERT INTO Gerencia_RH (id_admin, id_gerente) VALUES (1, 1);

/* MENSAGEM REAL RETORNADA PELO SGBD:
psql:03_verificacao.sql:141: ERROR:  new row for relation "gerencia_rh" violates check constraint "ck_gerencia_rh_auto"
DETAIL:  Failing row contains (1, 1).
*/


-- -----------------------------------------------------------------------------------------------------
-- TESTE 10: VERIFICAÇÃO DE QUANTIDADE POSITIVA EM HORA EXTRA
-- REGRA: A quantidade de horas extras deve ser maior que zero.
-- RESTRIÇÃO DDL: ck_hora_extra_quantidade (CHECK na tabela Hora_Extra)
-- OPERAÇÃO: INSERT
-- RESULTADO ESPERADO: O SGBD deve barrar a inserção com erro de violação de CHECK.
-- -----------------------------------------------------------------------------------------------------
INSERT INTO Hora_Extra (quantidade, id_registro) VALUES (0.00, 1);

/* MENSAGEM REAL RETORNADA PELO SGBD:
psql:03_verificacao.sql:156: ERROR:  new row for relation "hora_extra" violates check constraint "ck_hora_extra_quantidade"
DETAIL:  Failing row contains (23750, 0.00, 1).
*/


-- -----------------------------------------------------------------------------------------------------
-- TESTE 11: VERIFICAÇÃO DE UNICIDADE (UNIQUE)
-- REGRA: CPF e E-mail do funcionário devem ser únicos no sistema.
-- RESTRIÇÃO DDL: uq_funcionario_cpf (UNIQUE na tabela Funcionario)
-- OPERAÇÃO: INSERT
-- RESULTADO ESPERADO: O SGBD deve barrar a inserção com erro de chave duplicada (CPF '10000000001' já existe na carga).
-- -----------------------------------------------------------------------------------------------------
INSERT INTO Funcionario (cpf, nome, sexo, email, data_admissao, id_departamento, id_cargo, id_gerente, status_funcionario)
VALUES ('10000000001', 'Funcionario CPF Duplicado', 'M', 'email.unico@empresa.com', '2026-10-01', 1, 1, 2, 'ativo');

/* MENSAGEM REAL RETORNADA PELO SGBD:
psql:03_verificacao.sql:172: ERROR:  duplicate key value violates unique constraint "uq_funcionario_cpf"
DETAIL:  Key (cpf)=(10000000001) already exists.
*/


-- -----------------------------------------------------------------------------------------------------
-- TESTE 12: VERIFICAÇÃO DE INTEGRIDADE REFERENCIAL NA INSERÇÃO (FOREIGN KEY)
-- REGRA: Uma falta só pode ser registrada para um funcionário existente.
-- RESTRIÇÃO DDL: fk_falta_funcionario (FOREIGN KEY na tabela Falta)
-- OPERAÇÃO: INSERT
-- RESULTADO ESPERADO: O SGBD deve barrar a inserção por violação de chave estrangeira.
-- -----------------------------------------------------------------------------------------------------
INSERT INTO Falta (data_falta, status_justificativa, id_funcionario, id_gerente)
VALUES ('2026-10-16', 'pendente', 999999, 2);

/* MENSAGEM REAL RETORNADA PELO SGBD:
psql:03_verificacao.sql:188: ERROR:  insert or update on table "falta" violates foreign key constraint "fk_falta_funcionario"
DETAIL:  Key (id_funcionario)=(999999) is not present in table "funcionario".
*/


-- -----------------------------------------------------------------------------------------------------
-- TESTE 13: VERIFICAÇÃO DE INTEGRIDADE REFERENCIAL NA EXCLUSÃO (ON DELETE RESTRICT)
-- REGRA: Não é permitido excluir um Departamento que possua funcionários vinculados.
-- RESTRIÇÃO DDL: fk_funcionario_departamento (FOREIGN KEY na tabela Funcionario)
-- OPERAÇÃO: DELETE
-- RESULTADO ESPERADO: O SGBD deve barrar a exclusão por violação de integridade referencial.
-- -----------------------------------------------------------------------------------------------------
DELETE FROM Departamento WHERE id_departamento = 1;

/* MENSAGEM REAL RETORNADA PELO SGBD:
psql:03_verificacao.sql:203: ERROR:  update or delete on table "departamento" violates foreign key constraint "fk_funcionario_departamento" on table "funcionario"
DETAIL:  Key (id_departamento)=(1) is still referenced from table "funcionario".
*/


-- -----------------------------------------------------------------------------------------------------
-- TESTE 14: VERIFICAÇÃO DE OBRIGATORIEDADE (NOT NULL)
-- REGRA: Atributos obrigatórios como o nome do funcionário não podem receber valor nulo (NULL).
-- RESTRIÇÃO DDL: NOT NULL na coluna Funcionario.nome
-- OPERAÇÃO: INSERT
-- RESULTADO ESPERADO: O SGBD deve barrar a inserção com erro de violação de NOT NULL.
-- -----------------------------------------------------------------------------------------------------
INSERT INTO Funcionario (cpf, nome, sexo, email, data_admissao, id_departamento, id_cargo, id_gerente, status_funcionario)
VALUES ('99999999999', NULL, 'M', 'sem.nome@empresa.com', '2026-10-01', 1, 1, 2, 'ativo');

/* MENSAGEM REAL RETORNADA PELO SGBD:
psql:03_verificacao.sql:219: ERROR:  null value in column "nome" of relation "funcionario" violates not-null constraint
DETAIL:  Failing row contains (1003, 99999999999, null, M, sem.nome@empresa.com, 2026-10-01, 1, 1, 2, ativo).
*/


-- -----------------------------------------------------------------------------------------------------
-- TESTE 15: VERIFICAÇÃO DE COMPORTAMENTO VÁLIDO (CASO DE SUCESSO COM ROLLBACK)
-- REGRA: Demonstra que operações em conformidade com as regras de integridade são aceitas normalmente
--        pelo SGBD, utilizando transação com ROLLBACK para não alterar os dados da carga.
-- OPERAÇÃO: BEGIN -> INSERT -> UPDATE -> ROLLBACK
-- RESULTADO ESPERADO: Os comandos são executados com sucesso e desfeitos ao final pelo ROLLBACK.
-- -----------------------------------------------------------------------------------------------------
BEGIN;

INSERT INTO Departamento (nome_departamento)
VALUES ('Departamento Temporário de Validação');

UPDATE Departamento
SET nome_departamento = 'Departamento Temporário Atualizado'
WHERE nome_departamento = 'Departamento Temporário de Validação';

ROLLBACK;

/* SAÍDA REAL RETORNADA PELO SGBD:
BEGIN
INSERT 0 1
UPDATE 1
ROLLBACK
*/