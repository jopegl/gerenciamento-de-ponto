<?php

class PerfilController extends Controller
{
    public function index(): void
    {
        $usuario = Auth::exigirLogin();
        $idFunc = $usuario['id_funcionario'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'marcar_lida') {
            $idNotif = (int) ($_POST['id_notificacao'] ?? 0);
            if ($idNotif > 0) {
                QueryBuilder::tabela('Notificacao')
                    ->where('id_notificacao', '=', $idNotif)
                    ->where('id_funcionario', '=', $idFunc)
                    ->update(['lida' => true]);
            }
            $this->redirecionar('perfil');
        }

        $dados = QueryBuilder::tabela('Funcionario f')
            ->join('Departamento d', 'd.id_departamento', 'f.id_departamento')
            ->join('Cargo c', 'c.id_cargo', 'f.id_cargo')
            ->leftJoin('Funcionario g', 'g.id_funcionario', 'f.id_gerente')
            ->select(
                'f.id_funcionario',
                'f.cpf',
                'f.nome',
                'f.sexo',
                'f.email',
                'f.data_admissao',
                'f.status_funcionario',
                'd.nome_departamento',
                'c.nome_cargo',
                'g.nome AS nome_gerente'
            )
            ->where('f.id_funcionario', '=', $idFunc)
            ->first();

        $telefones = QueryBuilder::tabela('Funcionario_Telefone')
            ->select('telefone')
            ->where('id_funcionario', '=', $idFunc)
            ->get();

        $contatos = QueryBuilder::tabela('Contato_Emergencia')
            ->select('nome_contato', 'telefone_contato', 'parentesco')
            ->where('id_funcionario', '=', $idFunc)
            ->get();

        $escalas = QueryBuilder::tabela('Cumpre c')
            ->join('Escala_Trabalho e', 'e.id_escala', 'c.id_escala')
            ->select('e.dia_semana', 'e.horario_entrada', 'e.horario_saida', 'e.descricao', 'c.status')
            ->where('c.id_funcionario', '=', $idFunc)
            ->orderBy('e.dia_semana')
            ->get();

        $ausencias = QueryBuilder::tabela('Periodo_Ausencia')
            ->select('tipo', 'data_inicio', 'data_fim')
            ->where('id_funcionario', '=', $idFunc)
            ->orderBy('data_inicio', 'DESC')
            ->get();

        $faltas = QueryBuilder::tabela('Falta fa')
            ->join('Funcionario g', 'g.id_funcionario', 'fa.id_gerente')
            ->select('fa.data_falta', 'fa.status_justificativa', 'g.nome AS gerente')
            ->where('fa.id_funcionario', '=', $idFunc)
            ->orderBy('fa.data_falta', 'DESC')
            ->get();

        $notificacoes = QueryBuilder::tabela('Notificacao')
            ->select('id_notificacao', 'tipo', 'mensagem', 'data', 'lida')
            ->where('id_funcionario', '=', $idFunc)
            ->orderBy('data', 'DESC')
            ->limit(20)
            ->get();

        $this->render('perfil', [
            'titulo'       => 'Meus Dados',
            'dados'        => $dados,
            'perfil'       => $this->rotuloPerfil($usuario['perfil']),
            'telefones'    => $telefones,
            'contatos'     => $contatos,
            'escalas'      => $escalas,
            'ausencias'    => $ausencias,
            'faltas'       => $faltas,
            'notificacoes' => $notificacoes,
        ]);
    }
}
