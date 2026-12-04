<?php

class FaltaController extends Controller
{
    private const CPF_INVALIDO            = 'O CPF deve ter 11 dígitos.';
    private const FUNCIONARIO_NAO_ACHADO  = 'Nenhum funcionário encontrado com esse CPF.';
    private const DATA_INVALIDA           = 'Informe uma data válida.';
    private const GERENTE_NAO_SELECIONADO = 'Selecione o gerente de RH responsável pelo registro.';


    // Tela de inserção

    public function registrar(): void
    {
        $dados = $this->formularioVazio();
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

    // Devolve [erro, sucesso]: só um dos dois vem preenchido.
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

        try {
            QueryBuilder::tabela('Falta')->insert([
                'data_falta'     => $dados['data_falta'],
                'id_funcionario' => $funcionario['id_funcionario'],
                'id_gerente'     => (int) $dados['id_gerente'],
            ]);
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

    private function formularioVazio(): array
    {
        return [
            'cpf'        => '',
            'data_falta' => date('Y-m-d'),
            'id_gerente' => '',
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

    // Tela de consulta

    public function consultar(): void
    {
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

    // Devolve [erro, funcionario, faltas].
    private function consultarPorCpf(string $cpf): array
    {
        if (!$this->cpfValido($cpf)) {
            return [self::CPF_INVALIDO, null, []];
        }

        $funcionario = $this->buscarFuncionarioPorCpf($cpf);
        if ($funcionario === null) {
            return [self::FUNCIONARIO_NAO_ACHADO, null, []];
        }

        return [null, $funcionario, $this->listarFaltas($funcionario['id_funcionario'])];
    }

    // Acesso ao banco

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
            ->orderBy('f.nome')
            ->get();
    }


    // Validações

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