<?php

class RhController extends Controller
{
    // Gestão de funcionários e escalas (RF04, RF05, RF15, RN06, RN12)
    public function funcionarios(): void
    {
        $usuario = Auth::exigirPerfil('gerente_rh', 'admin');
        $erro = null;
        $sucesso = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $acao = $_POST['acao'] ?? '';
            [$erro, $sucesso] = match ($acao) {
                'salvar_funcionario' => $this->salvarFuncionario($_POST),
                'alternar_status'    => $this->alternarStatus((int) ($_POST['id_funcionario'] ?? 0), $usuario),
                'adicionar_escala'   => $this->adicionarEscala((int) ($_POST['id_funcionario'] ?? 0), (int) ($_POST['id_escala'] ?? 0)),
                'aprovar_escala'     => $this->aprovarEscala((int) ($_POST['id_funcionario'] ?? 0), (int) ($_POST['id_escala'] ?? 0)),
                'remover_escala'     => $this->removerEscala((int) ($_POST['id_funcionario'] ?? 0), (int) ($_POST['id_escala'] ?? 0)),
                default              => ['Ação inválida.', null],
            };
        }

        $busca = trim($_GET['busca'] ?? '');
        $idEditar = (int) ($_GET['editar'] ?? 0);
        $funcEditando = null;
        $escalasFunc = [];

        if ($idEditar > 0) {
            $funcEditando = QueryBuilder::tabela('Funcionario')
                ->select('id_funcionario', 'cpf', 'nome', 'sexo', 'email', 'data_admissao', 'id_departamento', 'id_cargo', 'id_gerente', 'status_funcionario')
                ->where('id_funcionario', '=', $idEditar)
                ->first();

            if ($funcEditando !== null) {
                $escalasFunc = QueryBuilder::tabela('Cumpre c')
                    ->join('Escala_Trabalho e', 'e.id_escala', 'c.id_escala')
                    ->select('c.id_escala', 'c.status', 'e.dia_semana', 'e.horario_entrada', 'e.horario_saida', 'e.descricao')
                    ->where('c.id_funcionario', '=', $idEditar)
                    ->orderBy('e.dia_semana')
                    ->get();
            }
        }

        $this->render('funcionarios', [
            'titulo'        => 'RH / Equipe',
            'busca'         => $busca,
            'funcionarios'  => $this->listarFuncionarios($busca),
            'departamentos' => QueryBuilder::tabela('Departamento')->orderBy('nome_departamento')->get(),
            'cargos'        => QueryBuilder::tabela('Cargo')->orderBy('nome_cargo')->get(),
            'gerentes'      => $this->listarGerentesAtivos(),
            'escalas'       => QueryBuilder::tabela('Escala_Trabalho')->orderBy('dia_semana')->orderBy('horario_entrada')->get(),
            'funcEditando'  => $funcEditando,
            'escalasFunc'   => $escalasFunc,
            'erro'          => $erro,
            'sucesso'       => $sucesso,
        ]);
    }

    // Registro de férias, folgas e licenças (RF16, RN14)
    public function ausencias(): void
    {
        Auth::exigirPerfil('gerente_rh', 'admin');
        $erro = null;
        $sucesso = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            [$erro, $sucesso] = $this->salvarAusencia($_POST);
        }

        $sql = "SELECT p.id_periodo, p.tipo, p.data_inicio, p.data_fim, f.nome, f.cpf
                FROM Periodo_Ausencia p
                INNER JOIN Funcionario f ON f.id_funcionario = p.id_funcionario
                ORDER BY p.data_inicio DESC
                LIMIT 30";
        $ausencias = Database::conexao()->query($sql)->fetchAll();

        $this->render('ausencias', [
            'titulo'    => 'Férias e Licenças',
            'ausencias' => $ausencias,
            'erro'      => $erro,
            'sucesso'   => $sucesso,
        ]);
    }

    // Gestão de Gerentes de RH (RF01, RN06 — exclusivo Admin)
    public function gerentes(): void
    {
        $admin = Auth::exigirPerfil('admin');
        $erro = null;
        $sucesso = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $acao = $_POST['acao'] ?? '';
            $idAlvo = (int) ($_POST['id_funcionario'] ?? 0);

            if ($acao === 'promover') {
                [$erro, $sucesso] = $this->promoverGerente($idAlvo);
            } elseif ($acao === 'revogar') {
                [$erro, $sucesso] = $this->revogarGerente($idAlvo, $admin['id_funcionario']);
            } elseif ($acao === 'inativar') {
                [$erro, $sucesso] = $this->inativarGerente($idAlvo, $admin['id_funcionario']);
            }
        }

        $sqlGerentes = "SELECT f.id_funcionario, f.cpf, f.nome, f.email, f.status_funcionario,
                               (a.id_gerente IS NOT NULL) AS eh_admin
                        FROM Gerente_RH g
                        INNER JOIN Funcionario f ON f.id_funcionario = g.id_funcionario
                        LEFT JOIN Admin a ON a.id_gerente = g.id_funcionario
                        ORDER BY f.nome";
        $gerentes = Database::conexao()->query($sqlGerentes)->fetchAll();

        $sqlCandidatos = "SELECT f.id_funcionario, f.nome, f.cpf
                          FROM Funcionario f
                          LEFT JOIN Gerente_RH g ON g.id_funcionario = f.id_funcionario
                          WHERE f.status_funcionario = 'ativo'
                            AND g.id_funcionario IS NULL
                          ORDER BY f.nome
                          LIMIT 50";
        $candidatos = Database::conexao()->query($sqlCandidatos)->fetchAll();

        $this->render('gerentes', [
            'titulo'     => 'Gerentes RH',
            'gerentes'   => $gerentes,
            'candidatos' => $candidatos,
            'erro'       => $erro,
            'sucesso'    => $sucesso,
        ]);
    }

    private function salvarFuncionario(array $post): array
    {
        $id = (int) ($post['id_funcionario'] ?? 0);
        $cpf = $this->somenteDigitos($post['cpf'] ?? '');
        $nome = trim($post['nome'] ?? '');
        $sexo = strtoupper(trim($post['sexo'] ?? ''));
        $email = strtolower(trim($post['email'] ?? ''));
        $dataAdmissao = trim($post['data_admissao'] ?? date('Y-m-d'));
        $idDepto = (int) ($post['id_departamento'] ?? 0);
        $idCargo = (int) ($post['id_cargo'] ?? 0);
        $idGerente = (int) ($post['id_gerente'] ?? 0);

        if (strlen($cpf) !== 11 || $nome === '' || !in_array($sexo, ['M', 'F'], true) || $email === '' || $idDepto <= 0 || $idCargo <= 0) {
            return ['Preencha todos os campos obrigatórios corretamente (CPF 11 dígitos, nome, sexo, e-mail, departamento e cargo).', null];
        }

        $dados = [
            'cpf'             => $cpf,
            'nome'            => $nome,
            'sexo'            => $sexo,
            'email'           => $email,
            'data_admissao'   => $dataAdmissao,
            'id_departamento' => $idDepto,
            'id_cargo'        => $idCargo,
            'id_gerente'      => $idGerente > 0 ? $idGerente : null,
        ];

        try {
            if ($id > 0) {
                QueryBuilder::tabela('Funcionario')
                    ->where('id_funcionario', '=', $id)
                    ->update($dados);
                return [null, "Dados de {$nome} atualizados com sucesso."];
            }
            QueryBuilder::tabela('Funcionario')->insert($dados);
            return [null, "Funcionário {$nome} cadastrado com sucesso."];
        } catch (PDOException $e) {
            return [$this->traduzirErroBanco($e), null];
        }
    }

    private function alternarStatus(int $idAlvo, array $usuarioLogado): array
    {
        if ($idAlvo <= 0) {
            return ['Funcionário inválido.', null];
        }

        // RN06: apenas Admin pode inativar Gerentes de RH
        $ehAlvoGerente = QueryBuilder::tabela('Gerente_RH')
            ->select('id_funcionario')
            ->where('id_funcionario', '=', $idAlvo)
            ->first() !== null;

        if ($ehAlvoGerente && $usuarioLogado['perfil'] !== 'admin') {
            return ['RN06: Apenas Administradores podem alterar o status de Gerentes de RH.', null];
        }
        if ($idAlvo === $usuarioLogado['id_funcionario']) {
            return ['RN06: Você não pode inativar a si próprio.', null];
        }

        $func = QueryBuilder::tabela('Funcionario')
            ->select('nome', 'status_funcionario')
            ->where('id_funcionario', '=', $idAlvo)
            ->first();
        if ($func === null) {
            return ['Funcionário não encontrado.', null];
        }

        $novoStatus = $func['status_funcionario'] === 'ativo' ? 'inativo' : 'ativo';
        QueryBuilder::tabela('Funcionario')
            ->where('id_funcionario', '=', $idAlvo)
            ->update(['status_funcionario' => $novoStatus]);

        return [null, "Status de {$func['nome']} alterado para {$novoStatus}."];
    }

    private function adicionarEscala(int $idFunc, int $idEscala): array
    {
        if ($idFunc <= 0 || $idEscala <= 0) {
            return ['Selecione uma escala válida.', null];
        }
        try {
            QueryBuilder::tabela('Cumpre')->insert([
                'id_funcionario' => $idFunc,
                'id_escala'      => $idEscala,
                'status'         => 'aprovada',
            ]);
            return [null, 'Escala associada e aprovada para o funcionário.'];
        } catch (PDOException $e) {
            return [$this->traduzirErroBanco($e), null];
        }
    }

    private function aprovarEscala(int $idFunc, int $idEscala): array
    {
        QueryBuilder::tabela('Cumpre')
            ->where('id_funcionario', '=', $idFunc)
            ->where('id_escala', '=', $idEscala)
            ->update(['status' => 'aprovada']);
        return [null, 'Mudança de escala aprovada (RN08).'];
    }

    private function removerEscala(int $idFunc, int $idEscala): array
    {
        try {
            QueryBuilder::tabela('Cumpre')
                ->where('id_funcionario', '=', $idFunc)
                ->where('id_escala', '=', $idEscala)
                ->delete();
            return [null, 'Escala removida do funcionário.'];
        } catch (PDOException $e) {
            return [$this->traduzirErroBanco($e), null];
        }
    }

    private function salvarAusencia(array $post): array
    {
        $cpf = $this->somenteDigitos($post['cpf'] ?? '');
        $tipo = $post['tipo'] ?? '';
        $inicio = trim($post['data_inicio'] ?? '');
        $fim = trim($post['data_fim'] ?? '');

        if (strlen($cpf) !== 11 || !in_array($tipo, ['ferias', 'folga', 'licenca'], true) || $inicio === '' || $fim === '') {
            return ['Preencha CPF (11 dígitos), tipo e datas corretamente.', null];
        }

        $func = QueryBuilder::tabela('Funcionario')
            ->select('id_funcionario', 'nome')
            ->where('cpf', '=', $cpf)
            ->first();
        if ($func === null) {
            return ['Funcionário não encontrado para esse CPF.', null];
        }

        try {
            QueryBuilder::tabela('Periodo_Ausencia')->insert([
                'tipo'           => $tipo,
                'data_inicio'    => $inicio,
                'data_fim'       => $fim,
                'id_funcionario' => (int) $func['id_funcionario'],
            ]);
            return [null, "Período de {$tipo} registrado para {$func['nome']}."];
        } catch (PDOException $e) {
            return [$this->traduzirErroBanco($e), null];
        }
    }

    private function promoverGerente(int $idFunc): array
    {
        if ($idFunc <= 0) {
            return ['Selecione um funcionário para promover.', null];
        }
        try {
            QueryBuilder::tabela('Gerente_RH')->insert(['id_funcionario' => $idFunc]);
            return [null, 'Funcionário promovido a Gerente de RH.'];
        } catch (PDOException $e) {
            return [$this->traduzirErroBanco($e), null];
        }
    }

    private function revogarGerente(int $idAlvo, int $idAdmin): array
    {
        if ($idAlvo === $idAdmin) {
            return ['RN06: O administrador não pode revogar o próprio acesso.', null];
        }
        try {
            QueryBuilder::tabela('Gerente_RH')
                ->where('id_funcionario', '=', $idAlvo)
                ->delete();
            return [null, 'Perfil de Gerente de RH revogado.'];
        } catch (PDOException $e) {
            return [$this->traduzirErroBanco($e, [
                '23503' => 'Este gerente possui faltas/solicitações vinculadas; use "Inativar" para preservar o histórico.',
            ]), null];
        }
    }

    private function inativarGerente(int $idAlvo, int $idAdmin): array
    {
        if ($idAlvo === $idAdmin) {
            return ['RN06: Você não pode inativar a si próprio.', null];
        }
        QueryBuilder::tabela('Funcionario')
            ->where('id_funcionario', '=', $idAlvo)
            ->update(['status_funcionario' => 'inativo']);
        return [null, 'Gerente de RH inativado (histórico preservado).'];
    }

    private function listarFuncionarios(string $busca): array
    {
        $sql = "SELECT f.id_funcionario, f.cpf, f.nome, f.email, f.status_funcionario,
                       d.nome_departamento, c.nome_cargo
                FROM Funcionario f
                INNER JOIN Departamento d ON d.id_departamento = f.id_departamento
                INNER JOIN Cargo c ON c.id_cargo = f.id_cargo";
        $params = [];
        if ($busca !== '') {
            $sql .= " WHERE f.nome ILIKE :b OR f.cpf LIKE :b";
            $params[':b'] = '%' . $busca . '%';
        }
        $sql .= " ORDER BY f.id_funcionario ASC LIMIT 30";

        $stmt = Database::conexao()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function listarGerentesAtivos(): array
    {
        return QueryBuilder::tabela('Gerente_RH g')
            ->join('Funcionario f', 'f.id_funcionario', 'g.id_funcionario')
            ->select('g.id_funcionario', 'f.nome')
            ->where('f.status_funcionario', '=', 'ativo')
            ->orderBy('f.nome')
            ->get();
    }
}
