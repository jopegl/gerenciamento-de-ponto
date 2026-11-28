-- =====================================================================================================
-- DCC060 - Banco de Dados (2026.3)
-- Arquivo: 05_visoes.sql
-- Descrição: Definição das visões (Views) do sistema de Gestão de Ponto Eletrônico,
--            incluindo ator, objetivo e análise de atualizabilidade (Item 7.1 do relatório).
-- =====================================================================================================

-- -----------------------------------------------------------------------------------------------------
-- VISÃO 1: vw_resumo_frequencia_horas_rh
-- Ator que acessa: Gerente de RH (e Administrador)
-- Objetivo / Justificativa:
--   Consolida, por colaborador e departamento, o total de dias trabalhados, o somatório de minutos de
--   atraso acumulados e o total de horas extras realizadas. Auxilia o Gerente de RH no fechamento
--   mensal da folha de ponto e na identificação rápida de padrões de atraso ou sobrecarga de jornada
--   sem precisar escrever junções e agregações repetitivas sobre a tabela Ponto (que possui >200 mil linhas).
-- É atualizável? NÃO.
-- Análise de atualizabilidade:
--   Conforme o padrão SQL e as regras do PostgreSQL para visões automaticamente atualizáveis, uma visão
--   não pode conter junções entre múltiplas tabelas na cláusula FROM (INNER JOIN / LEFT JOIN), funções
--   de agregação (COUNT, SUM, COALESCE) nem cláusula GROUP BY. Como cada linha retornada representa um
--   resumo agrupado de vários registros de ponto e horas extras, o SGBD não consegue mapear um INSERT,
--   UPDATE ou DELETE de volta a uma única tupla da tabela base, bloqueando modificações diretas.
-- -----------------------------------------------------------------------------------------------------
CREATE OR REPLACE VIEW vw_resumo_frequencia_horas_rh AS
SELECT f.id_funcionario,
       f.cpf,
       f.nome AS nome_funcionario,
       d.nome_departamento,
       COUNT(p.id_registro) AS total_dias_registrados,
       COALESCE(SUM(p.minutos_atraso), 0) AS total_minutos_atraso,
       COALESCE(SUM(he.quantidade), 0.00) AS total_horas_extras
FROM Funcionario f
INNER JOIN Departamento d
    ON f.id_departamento = d.id_departamento
LEFT JOIN Ponto p
    ON f.id_funcionario = p.id_funcionario
LEFT JOIN Hora_Extra he
    ON p.id_registro = he.id_registro
GROUP BY f.id_funcionario,
         f.cpf,
         f.nome,
         d.nome_departamento;


-- -----------------------------------------------------------------------------------------------------
-- VISÃO 2: vw_colaboradores_ativos_portaria
-- Ator que acessa: Sistema de Portaria / Módulo de Consulta Rápida (e Gerente de RH)
-- Objetivo / Justificativa:
--   Expõe apenas os dados cadastrais essenciais dos funcionários com status 'ativo', ocultando
--   colunas sensíveis ou desnecessárias para a recepção/portaria (como sexo e id_gerente) e filtrando
--   automaticamente colaboradores desligados ('inativo'). Também permite que o módulo administrativo
--   atualize rapidamente dados cadastrais básicos (como e-mail ou departamento) ou inative um colaborador.
-- É atualizável? SIM.
-- Análise de atualizabilidade:
--   De acordo com as regras do PostgreSQL, esta visão é automaticamente atualizável porque:
--     1. Referencia exatamente uma única tabela base (Funcionario) na cláusula FROM;
--     2. Não utiliza DISTINCT, GROUP BY, HAVING, funções de agregação, operações de conjunto
--        (UNION/INTERSECT/EXCEPT) ou subconsultas na cláusula FROM;
--     3. Projeta diretamente as colunas da tabela base sem expressões calculadas, mantendo a chave
--        primária (id_funcionario) e todas as colunas NOT NULL obrigatórias (cpf, nome, sexo, email,
--        data_admissao, id_departamento, id_cargo, status_funcionario).
--   Assim, comandos INSERT, UPDATE e DELETE executados sobre a visão são propagados diretamente
--   para a tabela Funcionario (respeitando as restrições de integridade da tabela base).
-- -----------------------------------------------------------------------------------------------------
CREATE OR REPLACE VIEW vw_colaboradores_ativos_portaria AS
SELECT id_funcionario,
       cpf,
       nome,
       sexo,
       email,
       data_admissao,
       id_departamento,
       id_cargo,
       status_funcionario
FROM Funcionario
WHERE status_funcionario = 'ativo';


-- -----------------------------------------------------------------------------------------------------
-- VISÃO 3 (SUGESTÃO PARA O GRUPO): vw_solicitacoes_pendentes_rh
-- Ator que acessa: Gerente de RH e Administrador
-- Objetivo / Justificativa:
--   Filtra exclusivamente as solicitações de justificativa de atraso ou abono de falta que aguardam
--   análise (status = 'pendente'), trazendo o nome do funcionário solicitante, seu departamento e a
--   contagem de comprovantes anexados. Agiliza a fila de triagem diária dos avaliadores do RH.
-- É atualizável? NÃO.
-- Análise de atualizabilidade:
--   Não é automaticamente atualizável porque combina quatro tabelas por meio de junções (INNER JOIN
--   e LEFT JOIN), utiliza função de agregação (COUNT) e possui cláusula GROUP BY. Qualquer tentativa
--   de UPDATE ou INSERT nessa visão resultará em erro do PostgreSQL, exigindo que a aprovação seja
--   feita diretamente na tabela Solicitacao (ou via gatilho INSTEAD OF).
-- -----------------------------------------------------------------------------------------------------
CREATE OR REPLACE VIEW vw_solicitacoes_pendentes_rh AS
SELECT s.id_solic,
       s.data_solic,
       s.descricao,
       f.id_funcionario,
       f.nome AS nome_solicitante,
       d.nome_departamento,
       COUNT(a.id_anexo) AS qtd_comprovantes
FROM Solicitacao s
INNER JOIN Funcionario f
    ON s.id_funcionario = f.id_funcionario
INNER JOIN Departamento d
    ON f.id_departamento = d.id_departamento
LEFT JOIN Anexo_Comprovante a
    ON s.id_solic = a.id_solic
WHERE s.status = 'pendente'
GROUP BY s.id_solic,
         s.data_solic,
         s.descricao,
         f.id_funcionario,
         f.nome,
         d.nome_departamento;