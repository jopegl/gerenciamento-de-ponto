<?php

class PontoController extends Controller
{
    public function index(): void
    {
        $usuario = Auth::exigirLogin();
        $idFunc = $usuario['id_funcionario'];

        $dataSelecionada = $_GET['data'] ?? date('Y-m-d');
        if (!$this->dataValida($dataSelecionada)) {
            $dataSelecionada = date('Y-m-d');
        }

        $erro = null;
        $sucesso = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $acao = $_POST['acao'] ?? '';
            $dataPost = $_POST['data_registro'] ?? $dataSelecionada;
            if ($this->dataValida($dataPost)) {
                $dataSelecionada = $dataPost;
            }

            [$erro, $sucesso] = match ($acao) {
                'entrada'        => $this->registrarEntrada($idFunc, $dataSelecionada, trim($_POST['hora_entrada'] ?? '')),
                'saida'          => $this->registrarSaida($idFunc, (int) ($_POST['id_registro'] ?? 0), trim($_POST['hora_saida'] ?? '')),
                'iniciar_pausa'  => $this->iniciarPausa((int) ($_POST['id_registro'] ?? 0), trim($_POST['hora_inicio'] ?? '')),
                'encerrar_pausa' => $this->encerrarPausa((int) ($_POST['id_pausa'] ?? 0), trim($_POST['hora_fim'] ?? '')),
                default          => ['Ação inválida.', null],
            };
        }

        $pontoDia = QueryBuilder::tabela('Ponto')
            ->select('id_registro', 'data_registro', 'hora_entrada', 'hora_saida', 'minutos_atraso')
            ->where('id_funcionario', '=', $idFunc)
            ->where('data_registro', '=', $dataSelecionada)
            ->first();

        $pausasDia = [];
        $horasExtrasDia = [];
        if ($pontoDia !== null) {
            $pausasDia = QueryBuilder::tabela('Pausa')
                ->select('id_pausa', 'hora_inicio', 'hora_fim')
                ->where('id_registro', '=', (int) $pontoDia['id_registro'])
                ->orderBy('hora_inicio')
                ->get();

            $horasExtrasDia = QueryBuilder::tabela('Hora_Extra')
                ->select('id_hora_extra', 'quantidade')
                ->where('id_registro', '=', (int) $pontoDia['id_registro'])
                ->get();
        }

        $escalaDia = $this->buscarEscalaDoDia($idFunc, $dataSelecionada);

        $historico = QueryBuilder::tabela('Ponto p')
            ->leftJoin('Hora_Extra he', 'he.id_registro', 'p.id_registro')
            ->select('p.id_registro', 'p.data_registro', 'p.hora_entrada', 'p.hora_saida', 'p.minutos_atraso', 'he.quantidade AS hora_extra')
            ->where('p.id_funcionario', '=', $idFunc)
            ->orderBy('p.data_registro', 'DESC')
            ->limit(15)
            ->get();

        $totalHe = $this->totalHorasExtras($idFunc);

        $this->render('ponto', [
            'titulo'          => 'Ponto',
            'dataSelecionada' => $dataSelecionada,
            'pontoDia'        => $pontoDia,
            'pausasDia'       => $pausasDia,
            'horasExtrasDia'  => $horasExtrasDia,
            'escalaDia'       => $escalaDia,
            'historico'       => $historico,
            'totalHe'         => $totalHe,
            'erro'            => $erro,
            'sucesso'         => $sucesso,
        ]);
    }

    private function registrarEntrada(int $idFunc, string $data, string $hora): array
    {
        if (!$this->horaValida($hora)) {
            return ['Informe um horário de entrada válido (HH:MM).', null];
        }

        $escala = $this->buscarEscalaDoDia($idFunc, $data);
        $minutosAtraso = 0;
        if ($escala !== null) {
            $diff = strtotime($hora) - strtotime(substr($escala['horario_entrada'], 0, 5));
            if ($diff > 0) {
                $minutosAtraso = (int) floor($diff / 60);
            }
        }

        try {
            QueryBuilder::tabela('Ponto')->insert([
                'data_registro'  => $data,
                'hora_entrada'   => $hora,
                'minutos_atraso' => $minutosAtraso,
                'id_funcionario' => $idFunc,
            ]);

            if ($minutosAtraso > 15) {
                $this->notificarGerenteAtraso($idFunc, $data, $minutosAtraso);
            }
        } catch (PDOException $e) {
            return [$this->traduzirErroBanco($e, [
                '23505' => 'Já existe um registro de ponto para esta data.',
            ]), null];
        }

        $msg = sprintf('Entrada registrada em %s às %s.', $this->formatarData($data), $hora);
        if ($minutosAtraso > 15) {
            $msg .= " Atenção: atraso de {$minutosAtraso} min (gerente notificado).";
        }
        return [null, $msg];
    }

    private function registrarSaida(int $idFunc, int $idRegistro, string $horaSaida): array
    {
        if ($idRegistro <= 0 || !$this->horaValida($horaSaida)) {
            return ['Informe um horário de saída válido (HH:MM).', null];
        }

        $ponto = QueryBuilder::tabela('Ponto')
            ->select('id_registro', 'data_registro', 'hora_entrada')
            ->where('id_registro', '=', $idRegistro)
            ->where('id_funcionario', '=', $idFunc)
            ->first();

        if ($ponto === null) {
            return ['Registro de ponto não encontrado.', null];
        }

        $pdo = Database::conexao();
        $pdo->beginTransaction();
        try {
            QueryBuilder::tabela('Ponto')
                ->where('id_registro', '=', $idRegistro)
                ->where('id_funcionario', '=', $idFunc)
                ->update(['hora_saida' => $horaSaida]);

            $escala = $this->buscarEscalaDoDia($idFunc, $ponto['data_registro']);
            $extraMsg = '';
            if ($escala !== null) {
                $diff = strtotime($horaSaida) - strtotime(substr($escala['horario_saida'], 0, 5));
                if ($diff > 0) {
                    $qtdHoras = round($diff / 3600, 2);
                    if ($qtdHoras > 0) {
                        QueryBuilder::tabela('Hora_Extra')->insert([
                            'quantidade'  => $qtdHoras,
                            'id_registro' => $idRegistro,
                        ]);
                        $extraMsg = " ({$qtdHoras}h extras contabilizadas)";
                    }
                }
            }

            $pdo->commit();
            return [null, "Saída registrada às {$horaSaida}{$extraMsg}."];
        } catch (PDOException $e) {
            $pdo->rollBack();
            return [$this->traduzirErroBanco($e, [
                '23514' => 'O horário de saída deve ser posterior ao horário de entrada (RN10).',
            ]), null];
        }
    }

    private function iniciarPausa(int $idRegistro, string $horaInicio): array
    {
        if ($idRegistro <= 0 || !$this->horaValida($horaInicio)) {
            return ['Informe um horário válido para iniciar a pausa.', null];
        }

        try {
            QueryBuilder::tabela('Pausa')->insert([
                'hora_inicio' => $horaInicio,
                'id_registro' => $idRegistro,
            ]);
            return [null, "Pausa iniciada às {$horaInicio}."];
        } catch (PDOException $e) {
            return [$this->traduzirErroBanco($e), null];
        }
    }

    private function encerrarPausa(int $idPausa, string $horaFim): array
    {
        if ($idPausa <= 0 || !$this->horaValida($horaFim)) {
            return ['Informe um horário válido para encerrar a pausa.', null];
        }

        try {
            QueryBuilder::tabela('Pausa')
                ->where('id_pausa', '=', $idPausa)
                ->update(['hora_fim' => $horaFim]);
            return [null, "Pausa encerrada às {$horaFim}."];
        } catch (PDOException $e) {
            return [$this->traduzirErroBanco($e, [
                '23514' => 'O horário de fim da pausa deve ser posterior ao início.',
            ]), null];
        }
    }

    private function buscarEscalaDoDia(int $idFunc, string $data): ?array
    {
        $diaSemana = (int) date('w', strtotime($data));
        return QueryBuilder::tabela('Cumpre c')
            ->join('Escala_Trabalho e', 'e.id_escala', 'c.id_escala')
            ->select('e.horario_entrada', 'e.horario_saida', 'e.descricao')
            ->where('c.id_funcionario', '=', $idFunc)
            ->where('c.status', '=', 'aprovada')
            ->where('e.dia_semana', '=', $diaSemana)
            ->first();
    }

    private function notificarGerenteAtraso(int $idFunc, string $data, int $minutos): void
    {
        $func = QueryBuilder::tabela('Funcionario')
            ->select('nome', 'id_gerente')
            ->where('id_funcionario', '=', $idFunc)
            ->first();

        if ($func !== null && !empty($func['id_gerente'])) {
            QueryBuilder::tabela('Notificacao')->insert([
                'tipo'           => 'atraso',
                'mensagem'       => sprintf(
                    'O funcionário %s registrou atraso de %d minutos em %s.',
                    $func['nome'],
                    $minutos,
                    $this->formatarData($data)
                ),
                'id_funcionario' => (int) $func['id_gerente'],
            ]);
        }
    }

    private function totalHorasExtras(int $idFunc): float
    {
        $sql = 'SELECT COALESCE(SUM(he.quantidade), 0) AS total
                FROM Hora_Extra he
                INNER JOIN Ponto p ON p.id_registro = he.id_registro
                WHERE p.id_funcionario = :id';
        $stmt = Database::conexao()->prepare($sql);
        $stmt->execute([':id' => $idFunc]);
        return (float) $stmt->fetchColumn();
    }

    private function dataValida(string $data): bool
    {
        $dt = DateTime::createFromFormat('Y-m-d', $data);
        return $dt !== false && $dt->format('Y-m-d') === $data;
    }

    private function horaValida(string $hora): bool
    {
        return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $hora);
    }
}
