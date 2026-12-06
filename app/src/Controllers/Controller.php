<?php
abstract class Controller
{
    protected function traduzirErroBanco(PDOException $e, array $mensagens = []): string
    {
        $padrao = [
            '23505' => 'Esse registro já existe no sistema.',                   // UNIQUE
            '23503' => 'O registro informado não existe ou não é válido.',       // FOREIGN KEY
            '23514' => 'Os dados informados não respeitam as regras do sistema.', // CHECK
            'P0001' => null,                                                     // RAISE EXCEPTION de gatilho
        ];
        $mensagens = $mensagens + $padrao;
        $codigo = $e->getCode();

        if (array_key_exists($codigo, $mensagens)) {
            return $mensagens[$codigo] ?? $this->mensagemDoGatilho($e);
        }
        return 'Erro ao gravar no banco: ' . $e->getMessage();
    }

    protected function somenteDigitos(string $texto): string
    {
        return preg_replace('/\D/', '', $texto);
    }

    protected function formatarData(string $data): string
    {
        return date('d/m/Y', strtotime($data));
    }

    protected function formatarDataHora(?string $dataHora): string
    {
        if (!$dataHora) {
            return '-';
        }
        return date('d/m/Y H:i', strtotime($dataHora));
    }

    protected function rotuloPerfil(string $perfil): string
    {
        return match ($perfil) {
            'admin'      => 'Administrador',
            'gerente_rh' => 'Gerente de RH',
            default      => 'Funcionário',
        };
    }

    protected function redirecionar(string $pagina, array $parametros = []): never
    {
        $query = http_build_query(['pagina' => $pagina] + $parametros);
        header('Location: ?' . $query);
        exit;
    }

    protected function render(string $view, array $variaveis): void
    {
        extract($variaveis);
        ob_start();
        require __DIR__ . '/../../views/' . $view . '.php';
        $conteudo = ob_get_clean();
        require __DIR__ . '/../../views/layout.php';
    }

    // Extrai só o texto do RAISE EXCEPTION, sem o prefixo técnico do PDO
    private function mensagemDoGatilho(PDOException $e): string
    {
        $texto = $e->errorInfo[2] ?? $e->getMessage();
        $texto = preg_replace('/^ERROR:\s*/', '', $texto);
        return trim(strtok($texto, "\n"));
    }
}
