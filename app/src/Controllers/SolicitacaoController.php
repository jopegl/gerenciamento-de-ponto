<?php

class SolicitacaoController extends Controller
{
    private const EXTENSOES_PERMITIDAS = ['pdf', 'jpg', 'jpeg', 'png'];
    private const TAMANHO_MAX_BYTES = 5 * 1024 * 1024; // 5 MB (RN13)

    // Tela do funcionário: abrir e listar suas solicitações (RF08, RF09)
    public function minhas(): void
    {
        $usuario = Auth::exigirLogin();
        $idFunc = $usuario['id_funcionario'];

        $erro = null;
        $sucesso = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            [$erro, $sucesso] = $this->criarSolicitacao($idFunc);
        }

        $faltasElegiveis = QueryBuilder::tabela('Falta')
            ->select('id_falta', 'data_falta', 'status_justificativa')
            ->where('id_funcionario', '=', $idFunc)
            ->where('status_justificativa', '<>', 'abonada')
            ->orderBy('data_falta', 'DESC')
            ->get();

        $atrasosElegiveis = QueryBuilder::tabela('Ponto')
            ->select('id_registro', 'data_registro', 'hora_entrada', 'minutos_atraso')
            ->where('id_funcionario', '=', $idFunc)
            ->where('minutos_atraso', '>', 15)
            ->orderBy('data_registro', 'DESC')
            ->limit(20)
            ->get();

        $solicitacoes = $this->listarSolicitacoesDoFuncionario($idFunc);

        $this->render('solicitacoes', [
            'titulo'           => 'Solicitações',
            'faltasElegiveis'  => $faltasElegiveis,
            'atrasosElegiveis' => $atrasosElegiveis,
            'solicitacoes'     => $solicitacoes,
            'erro'             => $erro,
            'sucesso'          => $sucesso,
        ]);
    }

    // Tela do RH / Admin: analisar solicitações pendentes (RF18, RF12)
    public function analisar(): void
    {
        $usuario = Auth::exigirPerfil('gerente_rh', 'admin');
        $erro = null;
        $sucesso = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $idSolic = (int) ($_POST['id_solic'] ?? 0);
            $decisao = $_POST['decisao'] ?? '';
            [$erro, $sucesso] = $this->processarAnalise($idSolic, $decisao, $usuario['id_funcionario']);
        }

        $pendentes = $this->listarPendentes();
        $recentes = $this->listarAnalisadasRecentes();

        $this->render('analisar_solicitacoes', [
            'titulo'    => 'Analisar Solicitações',
            'pendentes' => $pendentes,
            'recentes'  => $recentes,
            'erro'      => $erro,
            'sucesso'   => $sucesso,
        ]);
    }

    private function criarSolicitacao(int $idFunc): array
    {
        $tipo = $_POST['tipo'] ?? '';
        $descricao = trim($_POST['descricao'] ?? '');
        $idFalta = (int) ($_POST['id_falta'] ?? 0);
        $idRegistro = (int) ($_POST['id_registro'] ?? 0);

        if (!in_array($tipo, ['abono', 'atraso'], true)) {
            return ['Selecione o tipo de solicitação.', null];
        }
        if ($tipo === 'abono' && $idFalta <= 0) {
            return ['Selecione a falta para solicitar abono.', null];
        }
        if ($tipo === 'atraso' && $idRegistro <= 0) {
            return ['Selecione o registro de ponto com atraso.', null];
        }
        if ($descricao === '') {
            return ['Informe uma justificativa na descrição.', null];
        }

        // Valida anexo se enviado (RN13)
        $arquivo = $_FILES['anexo'] ?? null;
        $temAnexo = $arquivo && ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $anexoInfo = null;
        if ($temAnexo) {
            [$erroAnexo, $anexoInfo] = $this->validarSalvarAnexo($arquivo);
            if ($erroAnexo !== null) {
                return [$erroAnexo, null];
            }
        }

        $pdo = Database::conexao();
        $pdo->beginTransaction();
        try {
            $solic = QueryBuilder::tabela('Solicitacao')->insert([
                'descricao'      => $descricao,
                'id_funcionario' => $idFunc,
            ]);
            $idSolic = (int) $solic['id_solic'];

            if ($tipo === 'abono') {
                QueryBuilder::tabela('Abono_Falta')->insert(['id_solic' => $idSolic]);
                QueryBuilder::tabela('Abona')->insert([
                    'id_solic' => $idSolic,
                    'id_falta' => $idFalta,
                ]);
            } else {
                QueryBuilder::tabela('Justificativa_Atraso')->insert([
                    'id_solic'    => $idSolic,
                    'id_registro' => $idRegistro,
                ]);
            }

            if ($anexoInfo !== null) {
                QueryBuilder::tabela('Anexo_Comprovante')->insert([
                    'caminho_comprovante' => $anexoInfo['caminho'],
                    'formato'             => $anexoInfo['formato'],
                    'tamanho_mb'          => $anexoInfo['tamanho_mb'],
                    'id_solic'            => $idSolic,
                ]);
            }

            $pdo->commit();
            return [null, "Solicitação #{$idSolic} enviada para análise do RH."];
        } catch (PDOException $e) {
            $pdo->rollBack();
            return [$this->traduzirErroBanco($e), null];
        }
    }

    private function validarSalvarAnexo(array $arquivo): array
    {
        if ($arquivo['error'] !== UPLOAD_ERR_OK) {
            return ['Falha no envio do arquivo comprobatório.', null];
        }
        if ($arquivo['size'] > self::TAMANHO_MAX_BYTES) {
            return ['RN13: O anexo deve ter no máximo 5 MB.', null];
        }

        $ext = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, self::EXTENSOES_PERMITIDAS, true)) {
            return ['RN13: O anexo deve ser PDF, JPG ou PNG.', null];
        }

        $dir = __DIR__ . '/../../uploads';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $nomeUnico = uniqid('comp_', true) . '.' . $ext;
        $destino = $dir . '/' . $nomeUnico;
        if (!move_uploaded_file($arquivo['tmp_name'], $destino)) {
            return ['Não foi possível salvar o arquivo no servidor.', null];
        }

        $formato = $ext === 'jpeg' ? 'jpg' : $ext;
        $tamanhoMb = max(0.01, round($arquivo['size'] / (1024 * 1024), 2));

        return [null, [
            'caminho'    => 'uploads/' . $nomeUnico,
            'formato'    => $formato,
            'tamanho_mb' => $tamanhoMb,
        ]];
    }

    private function processarAnalise(int $idSolic, string $decisao, int $idGerente): array
    {
        if ($idSolic <= 0 || !in_array($decisao, ['deferida', 'indeferida'], true)) {
            return ['Decisão inválida.', null];
        }

        $solic = QueryBuilder::tabela('Solicitacao')
            ->select('id_solic', 'status', 'id_funcionario')
            ->where('id_solic', '=', $idSolic)
            ->first();

        if ($solic === null || $solic['status'] !== 'pendente') {
            return ['Solicitação não encontrada ou já analisada.', null];
        }

        $pdo = Database::conexao();
        $pdo->beginTransaction();
        try {
            QueryBuilder::tabela('Solicitacao')
                ->where('id_solic', '=', $idSolic)
                ->update([
                    'status'     => $decisao,
                    'id_gerente' => $idGerente,
                ]);

            if ($decisao === 'deferida') {
                $abonos = QueryBuilder::tabela('Abona')
                    ->select('id_falta')
                    ->where('id_solic', '=', $idSolic)
                    ->get();

                foreach ($abonos as $ab) {
                    QueryBuilder::tabela('Falta')
                        ->where('id_falta', '=', (int) $ab['id_falta'])
                        ->update(['status_justificativa' => 'abonada']);
                }
            }

            // Notifica funcionário sobre resultado da análise (RF12)
            QueryBuilder::tabela('Notificacao')->insert([
                'tipo'           => 'resultado_analise',
                'mensagem'       => sprintf('Sua solicitação #%d foi %s pelo RH.', $idSolic, $decisao),
                'id_funcionario' => (int) $solic['id_funcionario'],
            ]);

            $pdo->commit();
            return [null, "Solicitação #{$idSolic} marcada como {$decisao}."];
        } catch (PDOException $e) {
            $pdo->rollBack();
            return [$this->traduzirErroBanco($e), null];
        }
    }

    private function listarSolicitacoesDoFuncionario(int $idFunc): array
    {
        $sql = "SELECT s.id_solic, s.data_solic, s.status, s.descricao,
                       CASE WHEN ja.id_solic IS NOT NULL THEN 'Justificativa de atraso'
                            ELSE 'Abono de falta' END AS tipo_solic,
                       g.nome AS gerente_analise,
                       (SELECT COUNT(*) FROM Anexo_Comprovante a WHERE a.id_solic = s.id_solic) AS qtd_anexos
                FROM Solicitacao s
                LEFT JOIN Justificativa_Atraso ja ON ja.id_solic = s.id_solic
                LEFT JOIN Funcionario g ON g.id_funcionario = s.id_gerente
                WHERE s.id_funcionario = :id
                ORDER BY s.id_solic DESC
                LIMIT 25";
        $stmt = Database::conexao()->prepare($sql);
        $stmt->execute([':id' => $idFunc]);
        return $stmt->fetchAll();
    }

    private function listarPendentes(): array
    {
        $sql = "SELECT s.id_solic, s.data_solic, s.descricao, f.nome AS nome_solicitante,
                       f.cpf, d.nome_departamento,
                       CASE WHEN ja.id_solic IS NOT NULL THEN 'Justificativa de atraso'
                            ELSE 'Abono de falta' END AS tipo_solic,
                       (SELECT COUNT(*) FROM Anexo_Comprovante a WHERE a.id_solic = s.id_solic) AS qtd_comprovantes
                FROM Solicitacao s
                INNER JOIN Funcionario f ON f.id_funcionario = s.id_funcionario
                INNER JOIN Departamento d ON d.id_departamento = f.id_departamento
                LEFT JOIN Justificativa_Atraso ja ON ja.id_solic = s.id_solic
                WHERE s.status = 'pendente'
                ORDER BY s.data_solic ASC, s.id_solic ASC";
        return Database::conexao()->query($sql)->fetchAll();
    }

    private function listarAnalisadasRecentes(): array
    {
        $sql = "SELECT s.id_solic, s.data_solic, s.status, f.nome AS nome_solicitante,
                       g.nome AS gerente_analise
                FROM Solicitacao s
                INNER JOIN Funcionario f ON f.id_funcionario = s.id_funcionario
                LEFT JOIN Funcionario g ON g.id_funcionario = s.id_gerente
                WHERE s.status <> 'pendente'
                ORDER BY s.id_solic DESC
                LIMIT 15";
        return Database::conexao()->query($sql)->fetchAll();
    }
}
