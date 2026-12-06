-- RN 07: uma falta ou um ponto não pode estar em duas solicitações pendentes.
-- Gatilho porque a falta/ponto e o status do pedido ficam em tabelas diferentes (CHECK só vê a própria linha).

-- Abono de falta: a mesma falta não pode estar em outro pedido pendente
CREATE OR REPLACE FUNCTION verificar_falta_pendente() RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
    IF EXISTS (
        SELECT 1
        FROM Abona ab
            INNER JOIN Solicitacao s ON s.id_solic = ab.id_solic
        WHERE ab.id_falta = NEW.id_falta
            AND ab.id_solic <> NEW.id_solic
            AND s.status = 'pendente'
    ) THEN
        RAISE EXCEPTION 'RN07: a falta % já está em uma solicitação pendente. Aguarde a análise antes de enviar um novo pedido.', NEW.id_falta;
    END IF;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE TRIGGER trg_abona_falta_pendente
BEFORE INSERT ON Abona
FOR EACH ROW EXECUTE FUNCTION verificar_falta_pendente();


-- Justificativa de atraso: o mesmo ponto não pode estar em outro pedido pendente
CREATE OR REPLACE FUNCTION verificar_ponto_pendente() RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
    IF EXISTS (
        SELECT 1
        FROM Justificativa_Atraso ja
            INNER JOIN Solicitacao s ON s.id_solic = ja.id_solic
        WHERE ja.id_registro = NEW.id_registro
            AND ja.id_solic <> NEW.id_solic
            AND s.status = 'pendente'
    ) THEN
        RAISE EXCEPTION 'RN07: o ponto % já está em uma solicitação pendente. Aguarde a análise antes de enviar um novo pedido.', NEW.id_registro;
    END IF;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE TRIGGER trg_justificativa_ponto_pendente
BEFORE INSERT ON Justificativa_Atraso
FOR EACH ROW EXECUTE FUNCTION verificar_ponto_pendente();

-- RN 09: a pausa só pode ser criada se o ponto estiver em aberto (hora_saida nula).
-- Gatilho porque depende do estado de outra tabela (Ponto); a FK só garante que o ponto existe.

CREATE OR REPLACE FUNCTION registrar_pausa_func() RETURNS TRIGGER LANGUAGE plpgsql AS $$ 
BEGIN

IF NOT EXISTS (

    SELECT 1 from Ponto WHERE NEW.id_registro = id_registro and hora_saida is NULL

) THEN RAISE EXCEPTION 'RN09: Não existe um ponto aberto para o funcionario solicitado.';
END IF;

RETURN NEW;
END;
$$;

CREATE OR REPLACE TRIGGER restricao_pausa_funcionario BEFORE 
INSERT ON Pausa for each row execute function registrar_pausa_func();

-- RN 11: a pausa não pode começar antes da hora de entrada do ponto.
-- Gatilho porque compara Pausa.hora_inicio com Ponto.hora_entrada (CHECK não acessa outra tabela).

CREATE OR REPLACE FUNCTION registrar_pausa_horario() RETURNS TRIGGER LANGUAGE plpgsql AS $$ 
BEGIN 

IF NOT EXISTS (
    SELECT 1 from Ponto WHERE hora_entrada <= NEW.hora_inicio and id_registro = NEW.id_registro
) THEN RAISE EXCEPTION 'RN11: a pausa não pode começar antes do horário de entrada do ponto.';
END IF;

RETURN NEW;
END;
$$;

CREATE OR REPLACE TRIGGER restricao_pausa_horario BEFORE 
INSERT ON Pausa for each row execute function registrar_pausa_horario();


-- RN 12: a soma das escalas do funcionário deve ser maior que 0 e no máximo 50h semanais.
-- Gatilho porque soma várias linhas de Cumpre com Escala_Trabalho; o DELETE impede ficar sem escala.

CREATE OR REPLACE FUNCTION verificaCargaHoraria()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    horas_atuais    numeric;
    horas_nova_esc  numeric;
    total_carga     numeric;
BEGIN
    IF TG_OP = 'DELETE' THEN
        IF NOT EXISTS (
            SELECT 1
            FROM Cumpre c
            WHERE c.id_funcionario = OLD.id_funcionario
            AND c.id_escala <> OLD.id_escala
        ) THEN
            RAISE EXCEPTION 'RN12: o funcionário % ficaria sem nenhuma escala (carga horária semanal igual a 0).', OLD.id_funcionario;
        END IF;
        RETURN OLD;
    END IF;

    -- Soma as horas das escalas já vinculadas ao funcionário em Cumpre
    SELECT COALESCE(
        SUM(EXTRACT(EPOCH FROM (e.horario_saida - e.horario_entrada)) / 3600.0),
        0
    )
    INTO horas_atuais
    FROM Cumpre AS c
    INNER JOIN Escala_Trabalho AS e
        ON e.id_escala = c.id_escala
    WHERE c.id_funcionario = NEW.id_funcionario
      AND (TG_OP = 'INSERT' OR NOT (c.id_funcionario = OLD.id_funcionario AND c.id_escala = OLD.id_escala));

    -- Busca a duração da escala que está sendo inserida ou atualizada
    SELECT EXTRACT(EPOCH FROM (e.horario_saida - e.horario_entrada)) / 3600.0
    INTO horas_nova_esc
    FROM Escala_Trabalho AS e
    WHERE e.id_escala = NEW.id_escala;

    IF horas_nova_esc IS NULL OR horas_nova_esc <= 0 THEN
        RAISE EXCEPTION 'Escala invalida ou com duracao menor ou igual a zero (id_escala: %)', NEW.id_escala;
    END IF;

    total_carga := horas_atuais + horas_nova_esc;

    IF total_carga > 50 THEN
        RAISE EXCEPTION 'RN12: a carga horária semanal do funcionário % passaria a ser de %h, acima do limite de 50h.',
            NEW.id_funcionario, ROUND(total_carga, 2);
    END IF;

    RETURN NEW;
END;
$$;

CREATE OR REPLACE TRIGGER alertaExcessoCargaHoraria
    BEFORE INSERT OR UPDATE OR DELETE ON Cumpre
    FOR EACH ROW
    EXECUTE FUNCTION verificaCargaHoraria();



-- RN 14: períodos de ausência do mesmo funcionário não podem se sobrepor.
-- Gatilho porque compara a linha com outras da tabela (alternativa declarativa: EXCLUDE com btree_gist).

CREATE OR REPLACE FUNCTION verificaSobreposicaoPeriodoAusencia()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE
    conflito_existe boolean;
BEGIN

    SELECT EXISTS (
        SELECT 1
        FROM Periodo_Ausencia AS p
        WHERE p.id_funcionario = NEW.id_funcionario
          AND (TG_OP = 'INSERT' OR p.id_periodo <> NEW.id_periodo)
          AND p.data_inicio <= NEW.data_fim
          AND p.data_fim >= NEW.data_inicio
    )
    INTO conflito_existe;

    IF conflito_existe THEN RAISE EXCEPTION 'RN14: o período de % a % se sobrepõe a outro período de ausência já registrado para o funcionário %.',
            NEW.data_inicio, NEW.data_fim, NEW.id_funcionario;
    END IF;

    RETURN NEW;
END;
$$;

CREATE OR REPLACE TRIGGER bloqueiaSobreposicaoPeriodoAusencia
    BEFORE INSERT OR UPDATE ON Periodo_Ausencia
    FOR EACH ROW
    EXECUTE FUNCTION verificaSobreposicaoPeriodoAusencia();


--------------------------------------------------------------------



-- VERIFICAÇÃO DOS GATILHOS (item 7.3)
-- Os casos que devem ser barrados ficam em blocos DO com EXCEPTION, para que o script mostre a mensagem do gatilho e continue executando. 
-- Os casos devem passar ficam entre BEGIN e ROLLBACK, para não alterar a base.

-- RN07 (abono) — deve ser BARRADO: a falta 103 já está na solicitação 103, pendente
-- Resultado esperado: ERROR: RN07: a falta 103 já está em uma solicitação pendente. ...
DO $$
BEGIN
    INSERT INTO Solicitacao (id_solic, descricao, id_funcionario) VALUES (9001, 'Novo pedido de abono', 103);
    INSERT INTO Abono_Falta (id_solic) VALUES (9001);
    INSERT INTO Abona (id_solic, id_falta) VALUES (9001, 103);
    RAISE NOTICE 'RN07 (abono) - FALHOU: a inserção deveria ter sido barrada.';
EXCEPTION WHEN raise_exception THEN
    RAISE NOTICE 'RN07 (abono) - barrado como esperado: %', SQLERRM;
END $$;

-- RN07 (abono) — deve PASSAR: a falta 1 não está em nenhuma solicitação
BEGIN;
INSERT INTO Solicitacao (id_solic, descricao, id_funcionario) VALUES (9002, 'Novo pedido de abono', 1);
INSERT INTO Abono_Falta (id_solic) VALUES (9002);
INSERT INTO Abona (id_solic, id_falta) VALUES (9002, 1);
ROLLBACK;

-- RN07 (atraso) — deve ser BARRADO: o ponto 2853 já está na solicitação 1, pendente
-- Resultado esperado: ERROR: RN07: o ponto 2853 já está em uma solicitação pendente. ...
DO $$
BEGIN
    INSERT INTO Solicitacao (id_solic, descricao, id_funcionario) VALUES (9003, 'Nova justificativa de atraso', 3);
    INSERT INTO Justificativa_Atraso (id_solic, id_registro) VALUES (9003, 2853);
    RAISE NOTICE 'RN07 (atraso) - FALHOU: a inserção deveria ter sido barrada.';
EXCEPTION WHEN raise_exception THEN
    RAISE NOTICE 'RN07 (atraso) - barrado como esperado: %', SQLERRM;
END $$;

-- RN07 (atraso) — deve PASSAR: o ponto 146 não está em nenhuma solicitação
BEGIN;
INSERT INTO Solicitacao (id_solic, descricao, id_funcionario) VALUES (9004, 'Nova justificativa de atraso', 146);
INSERT INTO Justificativa_Atraso (id_solic, id_registro) VALUES (9004, 146);
ROLLBACK;

-- RN09 — deve ser BARRADO: o ponto 1 já tem saída registrada (17:00)
-- Resultado esperado: ERROR: RN09: Não existe um ponto aberto para o funcionario solicitado.
DO $$
BEGIN
    INSERT INTO Pausa (hora_inicio, id_registro) VALUES ('12:00', 1);
    RAISE NOTICE 'RN09 - FALHOU: a inserção deveria ter sido barrada.';
EXCEPTION WHEN raise_exception THEN
    RAISE NOTICE 'RN09 - barrado como esperado: %', SQLERRM;
END $$;

-- RN09 e RN11 — deve PASSAR: o ponto 237491 está aberto e a pausa (12:00) é depois da entrada (08:10)
BEGIN;
INSERT INTO Pausa (hora_inicio, id_registro) VALUES ('12:00', 237491);
ROLLBACK;

-- RN11 — deve ser BARRADO: pausa às 07:30, antes da entrada do ponto 237491 (08:10)
-- Resultado esperado: ERROR: RN11: a pausa não pode começar antes do horário de entrada do ponto.
DO $$
BEGIN
    INSERT INTO Pausa (hora_inicio, id_registro) VALUES ('07:30', 237491);
    RAISE NOTICE 'RN11 - FALHOU: a inserção deveria ter sido barrada.';
EXCEPTION WHEN raise_exception THEN
    RAISE NOTICE 'RN11 - barrado como esperado: %', SQLERRM;
END $$;

-- RN12 — deve ser BARRADO: mais uma escala de 9h (id 6) para o funcionário 1 levaria a 54h
-- Resultado esperado: ERROR: RN12: a carga horária semanal do funcionário 1 passaria a ser de 54.00h, ...
DO $$
BEGIN
    INSERT INTO Cumpre (id_funcionario, id_escala) VALUES (1, 6);
    RAISE NOTICE 'RN12 (limite de 50h) - FALHOU: a inserção deveria ter sido barrada.';
EXCEPTION WHEN raise_exception THEN
    RAISE NOTICE 'RN12 (limite de 50h) - barrado como esperado: %', SQLERRM;
END $$;
 
-- RN12 — deve PASSAR: uma escala de 4h no sábado leva o funcionário 1 a 49h
BEGIN;
INSERT INTO Escala_Trabalho (id_escala, descricao, dia_semana, horario_entrada, horario_saida)
VALUES (9101, 'Plantão 08h-12h - Sábado', 6, '08:00', '12:00');
INSERT INTO Cumpre (id_funcionario, id_escala) VALUES (1, 9101);
ROLLBACK;
 
-- RN12 — deve ser BARRADO: remover todas as escalas deixaria o funcionário 1 com 0h
-- Resultado esperado: ERROR: RN12: o funcionário 1 ficaria sem nenhuma escala (carga horária semanal igual a 0).
DO $$
BEGIN
    DELETE FROM Cumpre WHERE id_funcionario = 1;
    RAISE NOTICE 'RN12 (carga maior que 0) - FALHOU: a remoção deveria ter sido barrada.';
EXCEPTION WHEN raise_exception THEN
    RAISE NOTICE 'RN12 (carga maior que 0) - barrado como esperado: %', SQLERRM;
END $$;
 
-- RN14 — deve ser BARRADO: o funcionário 3 tem férias de 08/01/2026 a 22/01/2026
-- Resultado esperado: ERROR: RN14: o período de 2026-01-15 a 2026-01-20 se sobrepõe a outro período ...
DO $$
BEGIN
    INSERT INTO Periodo_Ausencia (tipo, data_inicio, data_fim, id_funcionario)
    VALUES ('folga', '2026-01-15', '2026-01-20', 3);
    RAISE NOTICE 'RN14 - FALHOU: a inserção deveria ter sido barrada.';
EXCEPTION WHEN raise_exception THEN
    RAISE NOTICE 'RN14 - barrado como esperado: %', SQLERRM;
END $$;
 
-- RN14 — deve PASSAR: folga do funcionário 3 em fevereiro, depois das férias
BEGIN;
INSERT INTO Periodo_Ausencia (tipo, data_inicio, data_fim, id_funcionario)
VALUES ('folga', '2026-02-02', '2026-02-03', 3);
ROLLBACK;