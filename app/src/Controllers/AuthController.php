<?php

class AuthController extends Controller
{
    public function login(): void
    {
        if (Auth::estaLogado()) {
            $this->redirecionar('ponto');
        }

        $cpf = '';
        $email = '';
        $erro = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $cpf = $this->somenteDigitos($_POST['cpf'] ?? '');
            $email = strtolower(trim($_POST['email'] ?? ''));

            if (strlen($cpf) !== 11 || $email === '') {
                $erro = 'Informe um CPF com 11 dígitos e o e-mail cadastrado.';
            } else {
                $func = QueryBuilder::tabela('Funcionario')
                    ->select('id_funcionario', 'cpf', 'nome', 'email', 'status_funcionario')
                    ->where('cpf', '=', $cpf)
                    ->first();

                if ($func === null || strtolower($func['email']) !== $email) {
                    $erro = 'CPF ou e-mail não encontrados.';
                } elseif ($func['status_funcionario'] !== 'ativo') {
                    $erro = 'Funcionário inativo não pode acessar o sistema.';
                } else {
                    $perfil = $this->detectarPerfil((int) $func['id_funcionario']);
                    Auth::entrar([
                        'id_funcionario' => (int) $func['id_funcionario'],
                        'cpf'            => $func['cpf'],
                        'nome'           => $func['nome'],
                        'email'          => $func['email'],
                        'perfil'         => $perfil,
                    ]);
                    $this->redirecionar('ponto');
                }
            }
        }

        $this->render('login', [
            'titulo' => 'Login',
            'cpf'    => $cpf,
            'email'  => $email,
            'erro'   => $erro,
        ]);
    }

    public function logout(): void
    {
        Auth::sair();
        $this->redirecionar('login');
    }

    private function detectarPerfil(int $idFuncionario): string
    {
        $admin = QueryBuilder::tabela('Admin')
            ->select('id_gerente')
            ->where('id_gerente', '=', $idFuncionario)
            ->first();
        if ($admin !== null) {
            return 'admin';
        }

        $gerente = QueryBuilder::tabela('Gerente_RH')
            ->select('id_funcionario')
            ->where('id_funcionario', '=', $idFuncionario)
            ->first();
        if ($gerente !== null) {
            return 'gerente_rh';
        }

        return 'funcionario';
    }
}
