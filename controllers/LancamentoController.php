<?php

class LancamentoController extends Controller
{
    private Lancamento $lancamentos;
    private Categoria $categorias;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);

        $this->lancamentos = new Lancamento($pdo);
        $this->categorias  = new Categoria($pdo);
    }

    /**
     * Lista os lançamentos com filtros (GET):
     *   mes=AAAA-MM   (sem o parâmetro = mês atual; mes vazio = todos os períodos)
     *   categoria_id  (vazio = todas)
     *   tipo          (receita, despesa ou vazio = os dois)
     */
    public function index(): void
    {
        $usuarioId = $this->usuarioId();
        $filtros   = $this->filtrosDaUrl($_GET);

        // Converte os filtros da tela para o formato que o model entende
        $consulta = [];
        if ($filtros['mes'] !== '') {
            $consulta['data_inicio'] = $filtros['mes'] . '-01';
            $consulta['data_fim']    = date('Y-m-t', strtotime($consulta['data_inicio']));
        }
        if ($filtros['categoria_id'] !== '') {
            $consulta['categoria_id'] = (int) $filtros['categoria_id'];
        }
        if ($filtros['tipo'] !== '') {
            $consulta['tipo'] = $filtros['tipo'];
        }

        $lista = $this->lancamentos->listar($usuarioId, $consulta);

        // Totais só da lista filtrada
        $totais = ['receitas' => 0.0, 'despesas' => 0.0, 'saldo' => 0.0];
        foreach ($lista as $item) {
            $totais[$item['tipo'] === 'receita' ? 'receitas' : 'despesas'] += (float) $item['valor'];
        }
        $totais['saldo'] = $totais['receitas'] - $totais['despesas'];

        $this->render('lancamentos/index', [
            'lancamentos' => $lista,
            'categorias'  => $this->categorias->listarPorUsuario($usuarioId),
            'filtros'     => $filtros,
            'totais'      => $totais,
            'periodo'     => $filtros['mes'] === '' ? 'Todos os períodos' : mesAno($filtros['mes']),
            // Os links Editar/Excluir/Novo usam isto para voltar a esta mesma lista filtrada
            'volta'       => ['voltar' => 'lancamentos'] + $this->comPrefixo($filtros),
        ]);
    }

    /** Exibe o formulário de nova receita ou despesa. */
    public function novo(): void
    {
        $tipo = $this->tipoDaRequisicao($this->get('tipo'));

        $this->formulario([
            'id'           => null,
            'tipo'         => $tipo,
            'descricao'    => '',
            'valor'        => '',
            'data'         => date('Y-m-d'),
            'categoria_id' => 0,
        ], $this->volta($_GET));
    }

    /** Recebe o POST do formulário e grava o lançamento. */
    public function salvar(): void
    {
        $this->exigirPost();
        $usuarioId = $this->usuarioId();
        $dados     = $this->dadosDoFormulario();
        $volta     = $this->volta($_POST);

        try {
            $this->lancamentos->criar(
                $usuarioId,
                $dados['categoria_id'],
                $dados['descricao'],
                $dados['valor'],
                $dados['data'],
                $dados['tipo']
            );
        } catch (Throwable $e) {
            // Mostra o formulário de novo, com o que a pessoa já tinha digitado
            $this->flash('erro', $this->mensagemDeErro($e));
            $this->formulario($dados, $volta);
            return;
        }

        $this->flash('sucesso', $dados['tipo'] === 'receita'
            ? 'Receita cadastrada com sucesso.'
            : 'Despesa cadastrada com sucesso.');
        $this->redirect($volta['rota'], $volta['params']);
    }

    /** GET ?id= : abre o formulário preenchido para edição. */
    public function editar(): void
    {
        $usuarioId = $this->usuarioId();
        $volta     = $this->volta($_GET);
        $item      = $this->lancamentos->buscarPorId((int) $this->get('id'), $usuarioId);

        if (!$item) {
            $this->flash('erro', 'Lançamento não encontrado.');
            $this->redirect($volta['rota'], $volta['params']);
        }

        $this->formulario([
            'id'           => (int) $item['id'],
            'tipo'         => $item['tipo'],
            'descricao'    => $item['descricao'],
            'valor'        => number_format((float) $item['valor'], 2, '.', ''), // formato do <input type="number">
            'data'         => $item['data'],
            'categoria_id' => (int) $item['categoria_id'],
        ], $volta);
    }

    /** POST: grava as alterações de um lançamento. */
    public function atualizar(): void
    {
        $this->exigirPost();
        $usuarioId   = $this->usuarioId();
        $dados       = $this->dadosDoFormulario();
        $dados['id'] = (int) $this->post('id');
        $volta       = $this->volta($_POST);

        try {
            $encontrado = $this->lancamentos->atualizar(
                $dados['id'],
                $usuarioId,
                $dados['categoria_id'],
                $dados['descricao'],
                $dados['valor'],
                $dados['data'],
                $dados['tipo']
            );
        } catch (Throwable $e) {
            $this->flash('erro', $this->mensagemDeErro($e));
            $this->formulario($dados, $volta);
            return;
        }

        if (!$encontrado) {
            $this->flash('erro', 'Lançamento não encontrado.');
        } else {
            $this->flash('sucesso', 'Lançamento atualizado com sucesso.');
        }
        $this->redirect($volta['rota'], $volta['params']);
    }

    /** POST: exclui o lançamento do campo "id". */
    public function excluir(): void
    {
        $this->exigirPost();
        $usuarioId = $this->usuarioId();
        $id        = (int) $this->post('id');
        $volta     = $this->volta($_POST);

        $this->executar(
            fn() => $this->lancamentos->excluir($id, $usuarioId),
            'Lançamento excluído.',
            $volta['rota'],
            $volta['params']
        );
    }

    // ------------------------------------------------------- Auxiliares

    /** Mostra o formulário (novo ou edição) com as categorias do tipo do lançamento. */
    private function formulario(array $lancamento, array $volta): void
    {
        $this->render('lancamentos/novo', [
            'tipo'       => $lancamento['tipo'],
            'lancamento' => $lancamento,
            'editando'   => !empty($lancamento['id']),
            'categorias' => $this->categorias->listarPorUsuario($this->usuarioId(), $lancamento['tipo']),
            'volta'      => $volta,
        ]);
    }

    /** Lê os campos enviados pelo formulário. */
    private function dadosDoFormulario(): array
    {
        return [
            'id'           => null,
            'tipo'         => $this->tipoDaRequisicao($this->post('tipo')),
            'descricao'    => $this->post('descricao'),
            'valor'        => $this->post('valor'),
            'data'         => $this->post('data'),
            'categoria_id' => (int) $this->post('categoria_id'),
        ];
    }

    /** Garante que o tipo seja apenas "receita" ou "despesa". */
    private function tipoDaRequisicao(string $tipo): string
    {
        return $tipo === 'receita' ? 'receita' : 'despesa';
    }

    /**
     * Lê e valida os filtros da lista. $origem é $_GET (na própria lista)
     * ou os campos "filtro_*" repassados por formulários.
     * Cada filtro inválido vira o valor padrão.
     */
    private function filtrosDaUrl(array $origem, string $prefixo = ''): array
    {
        $ler = function (string $campo) use ($origem, $prefixo): ?string {
            $valor = $origem[$prefixo . $campo] ?? null;
            return is_string($valor) ? trim($valor) : null;
        };

        // Sem o parâmetro "mes" = mês atual; "mes" vazio = todos os períodos
        $mes = $ler('mes');
        if ($mes === null || ($mes !== '' && !$this->mesValido($mes))) {
            $mes = date('Y-m');
        }

        $categoria = $ler('categoria_id') ?? '';
        if (!ctype_digit($categoria) || (int) $categoria === 0) {
            $categoria = '';
        }

        $tipo = $ler('tipo') ?? '';
        if (!in_array($tipo, Lancamento::TIPOS, true)) {
            $tipo = '';
        }

        return ['mes' => $mes, 'categoria_id' => $categoria, 'tipo' => $tipo];
    }

    private function mesValido(string $mes): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})$/', $mes, $m)) {
            return false;
        }
        return (int) $m[1] >= 2000 && (int) $m[1] <= 2100 && (int) $m[2] >= 1 && (int) $m[2] <= 12;
    }

    /** ['mes' => ...] → ['filtro_mes' => ...] (nos formulários, "tipo" e "categoria_id" já são campos do lançamento) */
    private function comPrefixo(array $filtros): array
    {
        $resultado = [];
        foreach ($filtros as $campo => $valor) {
            $resultado['filtro_' . $campo] = $valor;
        }
        return $resultado;
    }

    /**
     * Para onde voltar depois de salvar, editar ou excluir.
     * Se veio da lista (voltar=lancamentos), volta para ela com os mesmos filtros;
     * senão, volta para o dashboard.
     * @return array{rota: string, params: array, campos: array}  campos = hidden inputs para repassar
     */
    private function volta(array $origem): array
    {
        if (($origem['voltar'] ?? '') !== 'lancamentos') {
            return ['rota' => 'dashboard', 'params' => [], 'campos' => []];
        }

        $filtros = $this->filtrosDaUrl($origem, 'filtro_');

        return [
            'rota'   => 'lancamentos',
            'params' => $filtros,
            'campos' => ['voltar' => 'lancamentos'] + $this->comPrefixo($filtros),
        ];
    }
}
