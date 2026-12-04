-- ============================================================================
-- 8.1 ÍNDICES SECUNDÁRIOS
-- ============================================================================
-- Observação: chaves primárias (PK) e restrições UNIQUE já criam índices
-- B-tree automaticamente no PostgreSQL (ex.: Ponto(id_registro) e
-- Ponto(id_funcionario, data_registro)). Os índices abaixo complementam
-- essas estruturas para atender às consultas da seção 6 (04_consultas.sql).
-- ============================================================================

BEGIN;

-- 1. Tabela: Ponto
--    Colunas: (data_registro, minutos_atraso)
--    Tipo: B-tree
--    Beneficia: Consultas 2 e 12 (filtros por data_registro e minutos_atraso).
--    Justificativa: uq_ponto_funcionario_data começa por id_funcionario e não
--    atende buscas que filtram diretamente por data_registro.
CREATE INDEX idx_ponto_data_atraso
    ON Ponto USING btree (data_registro, minutos_atraso);

-- 2. Tabela: Notificacao
--    Coluna: (id_funcionario)
--    Tipo: B-tree
--    Beneficia: Consulta 5 (NATURAL JOIN entre Funcionario e Notificacao).
CREATE INDEX idx_notificacao_funcionario
    ON Notificacao USING btree (id_funcionario);

-- 3. Tabela: Falta
--    Colunas: (status_justificativa, data_falta DESC)
--    Tipo: B-tree
--    Beneficia: Consultas 10 e 11 (filtro por status_justificativa e
--    ordenação decrescente por data_falta).
CREATE INDEX idx_falta_status_data
    ON Falta USING btree (status_justificativa, data_falta DESC);

-- 4. Tabela: Cumpre
--    Coluna: (id_escala)
--    Tipo: B-tree
--    Beneficia: Consulta 8 (RIGHT JOIN com Escala_Trabalho por id_escala).
CREATE INDEX idx_cumpre_escala
    ON Cumpre USING btree (id_escala);

-- 5. Tabela: Funcionario
--    Coluna: (id_departamento)
--    Tipo: B-tree
--    Beneficia: Consultas 4 e 6 (junção e agrupamento por departamento).
CREATE INDEX idx_funcionario_departamento
    ON Funcionario USING btree (id_departamento);

-- 6. Tabela: Funcionario
--    Coluna: (id_cargo)
--    Tipo: B-tree
--    Beneficia: Consultas 1 e 10 (junção por cargo).
CREATE INDEX idx_funcionario_cargo
    ON Funcionario USING btree (id_cargo);

-- 7. Tabela: Funcionario
--    Coluna: (status_funcionario)
--    Tipo: B-tree
--    Beneficia: Consulta 4 (filtro seletivo para funcionários 'inativo').
CREATE INDEX idx_funcionario_status
    ON Funcionario USING btree (status_funcionario);

COMMIT;

-- Atualiza as estatísticas do otimizador após a criação dos índices
ANALYZE;
