-- ============================================================================
-- 05_visoes.sql
-- Descrição: Definição das visões (Views) do sistema e análise de atualizabilidade.
-- ============================================================================

-- ----------------------------------------------------------------------------
-- VISÃO 1: vw_resumo_frequencia_horas_rh
-- Ator: Gerente de RH e Administrador
-- Objetivo: Consolida dias trabalhados, atrasos e horas extras por funcionário
--           e departamento, agilizando o fechamento mensal sem repetir junções
--           e agregações sobre a tabela Ponto.
-- Atualizável? NÃO — utiliza junções entre múltiplas tabelas, subconsulta no
--              FROM, funções de agregação (COUNT, SUM) e GROUP BY, impedindo o
--              mapeamento direto de modificações para uma única tupla base.
-- ----------------------------------------------------------------------------
CREATE OR REPLACE VIEW vw_resumo_frequencia_horas_rh AS
SELECT f.id_funcionario,
       f.cpf,
       f.nome AS nome_funcionario,
       d.nome_departamento,
       COUNT(DISTINCT p.id_registro) AS total_dias_registrados,
       COALESCE(SUM(p.minutos_atraso), 0) AS total_minutos_atraso,
       COALESCE(SUM(he.total_he), 0.00) AS total_horas_extras
FROM Funcionario f
INNER JOIN Departamento d
    ON f.id_departamento = d.id_departamento
LEFT JOIN Ponto p
    ON f.id_funcionario = p.id_funcionario
LEFT JOIN (
    SELECT id_registro,
           SUM(quantidade) AS total_he
    FROM Hora_Extra
    GROUP BY id_registro
) he
    ON p.id_registro = he.id_registro
GROUP BY f.id_funcionario,
         f.cpf,
         f.nome,
         d.nome_departamento;


-- ----------------------------------------------------------------------------
-- VISÃO 2: vw_colaboradores_ativos_portaria
-- Ator: Sistema de Portaria (leitura) e Gerente de RH (atualização cadastral)
-- Objetivo: Expõe apenas dados essenciais de funcionários ativos, ocultando
--           colunas sensíveis ou hierárquicas (sexo, data_admissao, id_gerente)
--           e permitindo ao RH atualizar cadastros ou inativar colaboradores.
-- Atualizável? SIM — referencia uma única tabela base (Funcionario), sem
--              DISTINCT, GROUP BY, agregações ou subconsultas no FROM, mantendo
--              a PK (id_funcionario). Omitiu-se WITH CHECK OPTION para permitir
--              inativar colaboradores (status_funcionario = 'inativo') via visão.
-- ----------------------------------------------------------------------------
CREATE OR REPLACE VIEW vw_colaboradores_ativos_portaria AS
SELECT id_funcionario,
       cpf,
       nome,
       email,
       id_departamento,
       id_cargo,
       status_funcionario
FROM Funcionario
WHERE status_funcionario = 'ativo';


-- ----------------------------------------------------------------------------
-- VISÃO 3: vw_solicitacoes_pendentes_rh
-- Ator: Gerente de RH e Administrador
-- Objetivo: Lista apenas solicitações pendentes com o nome do solicitante,
--           departamento e quantidade de anexos, agilizando a fila de triagem.
-- Atualizável? NÃO — mesmo sem GROUP BY, combina múltiplas tabelas via INNER
--              JOIN no FROM e projeta uma subconsulta escalar (qtd_comprovantes),
--              o que bloqueia INSERT, UPDATE e DELETE diretos no PostgreSQL.
-- ----------------------------------------------------------------------------
CREATE OR REPLACE VIEW vw_solicitacoes_pendentes_rh AS
SELECT s.id_solic,
       s.data_solic,
       s.descricao,
       f.id_funcionario,
       f.nome AS nome_solicitante,
       d.nome_departamento,
       (
           SELECT COUNT(*)
           FROM Anexo_Comprovante a
           WHERE a.id_solic = s.id_solic
       ) AS qtd_comprovantes
FROM Solicitacao s
INNER JOIN Funcionario f
    ON s.id_funcionario = f.id_funcionario
INNER JOIN Departamento d
    ON f.id_departamento = d.id_departamento
WHERE s.status = 'pendente';