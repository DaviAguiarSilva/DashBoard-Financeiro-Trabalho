<?php

class MetaController extends Controller
{
    private Meta $metas;
    private Categoria $categorias;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);

        $this->metas      = new Meta($pdo);
        $this->categorias = new Categoria($pdo);
    }

    /**
     * Metas de um mês (?mes=AAAA-MM; sem parâmetro = mês atual).
     * Com ?editar=ID, o formulário vem preenchido para alterar o limite.
     */
    public function index(): void
    {
        $usuarioId = $this->usuarioId();
        [, , $mesRef] = $this->mesSelecionado();

        $form = ['id' => null, 'categoria_id' => 0, 'categoria_nome' => '', 'valor_limite' => ''];

        $idEdicao = (int) $this->get('editar');
        if ($idEdicao > 0) {
            $meta = $this->metas->buscarPorId($idEdicao, $usuarioId);

            if (!$meta) {
                $this->flash('erro', 'Meta não encontrada.');
                $this->redirect('metas', ['mes' => $mesRef]);
            }

            $mesRef = substr($meta['mes_referencia'], 0, 7); // abre no mês da própria meta
            $form   = [
                'id'             => (int) $meta['id'],
                'categoria_id'   => (int) $meta['categoria_id'],
                'categoria_nome' => $meta['categoria_nome'],
                'valor_limite'   => number_format((float) $meta['valor_limite'], 2, '.', ''),
            ];
        }

        $this->pagina($mesRef, $form);
    }

    /** POST: categoria_id, valor_limite, mes (AAAA-MM) */
    public function salvar(): void
    {
        $this->exigirPost();
        $usuarioId = $this->usuarioId();
        [, , $mesRef] = $this->mesSelecionado(true);

        $form = [
            'id'             => null,
            'categoria_id'   => (int) $this->post('categoria_id'),
            'categoria_nome' => '',
            'valor_limite'   => $this->post('valor_limite'),
        ];

        try {
            $this->metas->criar($usuarioId, $form['categoria_id'], $form['valor_limite'], $mesRef);
        } catch (Throwable $e) {
            $this->flash('erro', $this->mensagemDeErro($e));
            $this->pagina($mesRef, $form);
            return;
        }

        $this->flash('sucesso', 'Meta criada com sucesso.');
        $this->redirect('metas', ['mes' => $mesRef]);
    }

    /** POST: id, valor_limite, mes */
    public function atualizar(): void
    {
        $this->exigirPost();
        $usuarioId = $this->usuarioId();
        [, , $mesRef] = $this->mesSelecionado(true);
        $id = (int) $this->post('id');

        $meta = $this->metas->buscarPorId($id, $usuarioId);
        if (!$meta) {
            $this->flash('erro', 'Meta não encontrada.');
            $this->redirect('metas', ['mes' => $mesRef]);
        }

        $form = [
            'id'             => $id,
            'categoria_id'   => (int) $meta['categoria_id'],
            'categoria_nome' => $meta['categoria_nome'],
            'valor_limite'   => $this->post('valor_limite'),
        ];

        try {
            $this->metas->atualizar($id, $usuarioId, $form['valor_limite']);
        } catch (Throwable $e) {
            $this->flash('erro', $this->mensagemDeErro($e));
            $this->pagina($mesRef, $form);
            return;
        }

        $this->flash('sucesso', 'Meta atualizada com sucesso.');
        $this->redirect('metas', ['mes' => $mesRef]);
    }

    /** POST: id, mes */
    public function excluir(): void
    {
        $this->exigirPost();
        $usuarioId = $this->usuarioId();
        [, , $mesRef] = $this->mesSelecionado(true);
        $id = (int) $this->post('id');

        $this->executar(
            fn() => $this->metas->excluir($id, $usuarioId),
            'Meta excluída.',
            'metas',
            ['mes' => $mesRef]
        );
    }

    // ------------------------------------------------------- Auxiliares

    /** Monta a tela de metas de um mês. */
    private function pagina(string $mesRef, array $form): void
    {
        $usuarioId = $this->usuarioId();
        [$ano, $mes] = array_map('intval', explode('-', $mesRef));

        $progresso = $this->metas->progresso($usuarioId, $mes, $ano);

        // No formulário só aparecem as categorias de despesa que ainda não têm meta neste mês
        $usadas      = array_column($progresso, 'categoria_id');
        $disponiveis = array_values(array_filter(
            $this->categorias->listarPorUsuario($usuarioId, 'despesa'),
            fn($c) => !in_array((int) $c['id'], $usadas, true)
        ));

        $base = new DateTime($mesRef . '-01');

        $this->render('metas/index', [
            'progresso'   => $progresso,
            'categorias'  => $disponiveis,
            'form'        => $form,
            'editando'    => !empty($form['id']),
            'mesRef'      => $mesRef,
            'mesNome'     => mesAno($mesRef),
            'mesAnterior' => (clone $base)->modify('-1 month')->format('Y-m'),
            'proximoMes'  => (clone $base)->modify('+1 month')->format('Y-m'),
        ]);
    }
}
