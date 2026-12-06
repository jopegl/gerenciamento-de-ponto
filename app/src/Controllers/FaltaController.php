<?php

class FaltaController extends Controller
{
    private const CPF_INVALIDO            = 'O CPF deve ter 11 dígitos.';
    private const FUNCIONARIO_NAO_ACHADO  = 'Nenhum funcionário encontrado com esse CPF.';
    private const DATA_INVALIDA           = 'Informe uma data válida.';
    private const GERENTE_NAO_SELECIONADO = 'Selecione o gerente de RH responsável pelo registro.';

    // Tela de inserção (RF06)
    public function registrar(): void
    {
        $usuario = Auth::exigirPerfil('gerente_rh', 'admin');
        $dados = $this->formularioVazio((string) $usuario['id_funcionario']);
        $erro = null;
        $sucesso = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $dados = $this->lerFormulario();
            [$erro, $sucesso] = $this->salvarFalta($dados);
        }

        $this->render('registrar_falta', [
            'titulo'   => 'Registrar falta',
            'gerentes' => $this->listarGerentes(),
            'dados'    => $dados,
            'erro'     => $erro,
            'sucesso'  => $sucesso,
        ]);
    }

    // Tela de consulta (RF03 / RH)
    public function consultar(): void
    {
        Auth::exigirPerfil('gerente_rh', 'admin');
        $cpf = $this->somenteDigitos($_GET['cpf'] ?? '');
        $erro = null;
        $funcionario = null;
        $faltas = [];

        if ($cpf !== '') {
            [$erro, $funcionario, $faltas] = $this->consultarPorCpf($cpf);
        }

        $this->render('consultar_faltas', [
            'titulo'      => 'Consultar faltas',
            'cpf'         => $cpf,
            'funcionario' => $funcionario,
            'faltas'      => $faltas,
            'erro'        => $erro,
        ]);
    }

    // Exportar planilha CSV com todas as faltas (RF07)
    public function exportarCsv(): void
    {
        Auth::exigirPerfil('gerente_rh', 'admin');

        $sql = "SELECT fa.id_falta, f.cpf, f.nome AS funcionario, d.nome_departamento,
                       fa.data_falta, fa.status_justificativa, g.nome AS gerente
                FROM Falta fa
                INNER JOIN Funcionario f ON f.id_funcionario = fa.id_funcionario
                INNER JOIN Departamento d ON d.id_departamento = f.id_departamento
                INNER JOIN Funcionario g ON g.id_funcionario = fa.id_gerente
                ORDER BY fa.data_falta DESC, f.nome ASC";
        $linhas = Database::conexao()->query($sql)->fetchAll();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="faltas.csv"');

        $saida = fopen('php://output', 'w');
        fwrite($saida, "\xEF\xBB\xBF"); // BOM UTF-8 para abrir acentos no Excel
        fputcsv($saida, ['ID', 'CPF', 'Funcionário', 'Departamento', 'Data da Falta', 'Situação', 'Registrada por'], ';');

        foreach ($linhas as $linha) {
            fputcsv($saida, [
                $linha['id_falta'],
                $linha['cpf'],
                $linha['funcionario'],
                $linha['nome_departamento'],
                $linha['data_falta'],
                $linha['status_justificativa'],
                $linha['gerente'],
            ], ';');
        }
        fclose($saida);
        exit;
    }

    private function salvarFalta(array $dados): array
    {
        $erro = $this->validar($dados);
        if ($erro !== null) {
            return [$erro, null];
        }

        $funcionario = $this->buscarFuncionarioPorCpf($dados['cpf']);
        if ($funcionario === null) {
            return [self::FUNCIONARIO_NAO_ACHADO, null];
        }

        $idFunc = (int) $funcionario['id_funcionario'];
        $idGerente = (int) $dados['id_gerente'];

        try {
            QueryBuilder::tabela('Falta')->insert([
                'data_falta'     => $dados['data_falta'],
                'id_funcionario' => $idFunc,
                'id_gerente'     => $idGerente,
            ]);

            // Notifica funcionário sobre a falta registrada (RF10)
            QueryBuilder::tabela('Notificacao')->insert([
                'tipo'           => 'falta',
                'mensagem'       => sprintf(
                    'Foi registrada uma falta em %s. Você tem até 2 dias úteis para justificar.',
                    $this->formatarData($dados['data_falta'])
                ),
                'id_funcionario' => $idFunc,
            ]);

            // RN05 / RF11: alerta crítico se acumular > 3 faltas no mesmo mês
            $this->verificarLimiteMensal($idFunc, $funcionario['nome'], $dados['data_falta'], $idGerente);
        } catch (PDOException $e) {
            return [$this->traduzirErroBanco($e), null];
        }

        $sucesso = sprintf(
            'Falta de %s em %s registrada com sucesso.',
            $funcionario['nome'],
            $this->formatarData($dados['data_falta'])
        );
        return [null, $sucesso];
    }

    private function verificarLimiteMensal(int $idFunc, string $nomeFunc, string $dataFalta, int $idGerente): void
    {
        $inicioMes = date('Y-m-01', strtotime($dataFalta));
        $fimMes = date('Y-m-t', strtotime($dataFalta));

        $sql = "SELECT COUNT(*) FROM Falta
                WHERE id_funcionario = :id
                  AND data_falta BETWEEN :ini AND :fim";
        $stmt = Database::conexao()->prepare($sql);
        $stmt->execute([':id' => $idFunc, ':ini' => $inicioMes, ':fim' => $fimMes]);
        $qtd = (int) $stmt->fetchColumn();

        if ($qtd > 3) {
            QueryBuilder::tabela('Notificacao')->insert([
                'tipo'           => 'limite_faltas',
                'mensagem'       => sprintf(
                    'ALERTA CRÍTICO (RN05): %s acumulou %d faltas em %s.',
                    $nomeFunc,
                    $qtd,
                    date('m/Y', strtotime($dataFalta))
                ),
                'id_funcionario' => $idGerente,
            ]);
        }
    }

    private function formularioVazio(string $idGerentePadrao): array
    {
        return [
            'cpf'        => '',
            'data_falta' => date('Y-m-d'),
            'id_gerente' => $idGerentePadrao,
        ];
    }

    private function lerFormulario(): array
    {
        return [
            'cpf'        => $this->somenteDigitos($_POST['cpf'] ?? ''),
            'data_falta' => trim($_POST['data_falta'] ?? ''),
            'id_gerente' => trim($_POST['id_gerente'] ?? ''),
        ];
    }

    private function validar(array $dados): ?string
    {
        if (!$this->cpfValido($dados['cpf'])) {
            return self::CPF_INVALIDO;
        }
        if (!$this->dataValida($dados['data_falta'])) {
            return self::DATA_INVALIDA;
        }
        if (!ctype_digit($dados['id_gerente'])) {
            return self::GERENTE_NAO_SELECIONADO;
        }
        return null;
    }

    private function consultarPorCpf(string $cpf): array
    {
        if (!$this->cpfValido($cpf)) {
            return [self::CPF_INVALIDO, null, []];
        }

        $funcionario = $this->buscarFuncionarioPorCpf($cpf);
        if ($funcionario === null) {
            return [self::FUNCIONARIO_NAO_ACHADO, null, []];
        }

        return [null, $funcionario, $this->listarFaltas((int) $funcionario['id_funcionario'])];
    }

    private function buscarFuncionarioPorCpf(string $cpf): ?array
    {
        return QueryBuilder::tabela('Funcionario f')
            ->join('Departamento d', 'd.id_departamento', 'f.id_departamento')
            ->join('Cargo c', 'c.id_cargo', 'f.id_cargo')
            ->select('f.id_funcionario', 'f.nome', 'f.cpf', 'f.status_funcionario', 'd.nome_departamento', 'c.nome_cargo')
            ->where('f.cpf', '=', $cpf)
            ->first();
    }

    private function listarFaltas(int $idFuncionario): array
    {
        return QueryBuilder::tabela('Falta fa')
            ->join('Funcionario g', 'g.id_funcionario', 'fa.id_gerente')
            ->select('fa.data_falta', 'fa.status_justificativa', 'g.nome AS gerente')
            ->where('fa.id_funcionario', '=', $idFuncionario)
            ->orderBy('fa.data_falta', 'DESC')
            ->get();
    }

    private function listarGerentes(): array
    {
        return QueryBuilder::tabela('Gerente_RH g')
            ->join('Funcionario f', 'f.id_funcionario', 'g.id_funcionario')
            ->select('g.id_funcionario', 'f.nome')
            ->where('f.status_funcionario', '=', 'ativo')
            ->orderBy('f.nome')
            ->get();
    }

    private function cpfValido(string $cpf): bool
    {
        return strlen($cpf) === 11;
    }

    private function dataValida(string $data): bool
    {
        $convertida = DateTime::createFromFormat('Y-m-d', $data);
        return $convertida !== false && $convertida->format('Y-m-d') === $data;
    }
}
