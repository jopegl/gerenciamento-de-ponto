<?php
// Query builder simples. Os nomes de tabelas e colunas vêm sempre do código
// (nunca do usuário), e todos os valores entram como parâmetros (:p0, :p1, ...),
// enviados separados do SQL. Assim nenhum dado digitado é concatenado na consulta.
class QueryBuilder
{
    private string $tabela;
    private array $colunas = ['*'];
    private array $joins = [];
    private array $condicoes = [];
    private array $ordem = [];
    private array $parametros = [];

    private function __construct(string $tabela)
    {
        $this->tabela = $tabela;
    }

    public static function tabela(string $tabela): self
    {
        return new self($tabela);
    }

    public function select(string ...$colunas): self
    {
        $this->colunas = $colunas;
        return $this;
    }

    public function join(string $tabela, string $colunaEsquerda, string $colunaDireita): self
    {
        $this->joins[] = "INNER JOIN $tabela ON $colunaEsquerda = $colunaDireita";
        return $this;
    }

    public function where(string $coluna, string $operador, mixed $valor): self
    {
        $parametro = ':p' . count($this->parametros);
        $this->condicoes[] = "$coluna $operador $parametro";
        $this->parametros[$parametro] = $valor;
        return $this;
    }

    public function orderBy(string $coluna, string $direcao = 'ASC'): self
    {
        $direcao = strtoupper($direcao) === 'DESC' ? 'DESC' : 'ASC';
        $this->ordem[] = "$coluna $direcao";
        return $this;
    }

    public function toSql(): string
    {
        $sql = 'SELECT ' . implode(', ', $this->colunas) . ' FROM ' . $this->tabela;
        if ($this->joins) {
            $sql .= ' ' . implode(' ', $this->joins);
        }
        if ($this->condicoes) {
            $sql .= ' WHERE ' . implode(' AND ', $this->condicoes);
        }
        if ($this->ordem) {
            $sql .= ' ORDER BY ' . implode(', ', $this->ordem);
        }
        return $sql;
    }

    // Executa o SELECT: prepara o SQL e envia os valores como parâmetros.
    public function get(): array
    {
        $comando = Database::conexao()->prepare($this->toSql());
        $comando->execute($this->parametros);
        return $comando->fetchAll();
    }

    public function first(): ?array
    {
        $linhas = $this->get();
        return $linhas[0] ?? null;
    }

    // Executa um INSERT com os valores informados e devolve a linha inserida.
    public function insert(array $dados): array
    {
        $colunas = array_keys($dados);
        $parametros = array_map(fn ($coluna) => ':' . $coluna, $colunas);

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s) RETURNING *',
            $this->tabela,
            implode(', ', $colunas),
            implode(', ', $parametros)
        );

        $comando = Database::conexao()->prepare($sql);
        $comando->execute(array_combine($parametros, array_values($dados)));
        return $comando->fetch();
    }
}
