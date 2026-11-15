<?php

class CategoriaController extends Controller
{
    private Categoria $categorias;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);

        $this->categorias = new Categoria($pdo);
    }

    /** Lista as categorias. Com ?editar=ID, o formulário vem preenchido para edição. */
    public function index(): void
    {
        $usuarioId = $this->usuarioId();
        $form      = ['id' => null, 'nome' => '', 'tipo' => 'despesa'];

        $idEdicao = (int) $this->get('editar');
        if ($idEdicao > 0) {
            $categoria = $this->categorias->buscarPorId($idEdicao, $usuarioId);

            if ($categoria) {
                $form = [
                    'id'   => (int) $categoria['id'],
                    'nome' => $categoria['nome'],
                    'tipo' => $categoria['tipo'],
                ];
            } else {
                $this->flash('erro', 'Categoria não encontrada.');
                $this->redirect('categorias');
            }
        }

        $this->pagina($form);
    }

    /** POST: nome, tipo */
    public function salvar(): void
    {
        $this->exigirPost();
        $usuarioId = $this->usuarioId();
        $form      = $this->dadosDoFormulario();

        try {
            $this->categorias->criar($usuarioId, $form['nome'], $form['tipo']);
        } catch (Throwable $e) {
            $this->flash('erro', $this->mensagemDeErro($e));
            $this->pagina($form);
            return;
        }

        $this->flash('sucesso', 'Categoria criada com sucesso.');
        $this->redirect('categorias');
    }

    /** POST: id, nome, tipo */
    public function atualizar(): void
    {
        $this->exigirPost();
        $usuarioId  = $this->usuarioId();
        $form       = $this->dadosDoFormulario();
        $form['id'] = (int) $this->post('id');

        try {
            $encontrada = $this->categorias->atualizar($form['id'], $usuarioId, $form['nome'], $form['tipo']);
        } catch (Throwable $e) {
            $this->flash('erro', $this->mensagemDeErro($e));
            $this->pagina($form);
            return;
        }

        $this->flash(
            $encontrada ? 'sucesso' : 'erro',
            $encontrada ? 'Categoria atualizada com sucesso.' : 'Categoria não encontrada.'
        );
        $this->redirect('categorias');
    }

    /** POST: id. Bloqueado pelo model se a categoria tiver lançamentos. */
    public function excluir(): void
    {
        $this->exigirPost();
        $usuarioId = $this->usuarioId();
        $id        = (int) $this->post('id');

        $this->executar(
            fn() => $this->categorias->excluir($id, $usuarioId),
            'Categoria excluída.',
            'categorias'
        );
    }

    // ------------------------------------------------------- Auxiliares

    /** Monta a tela: formulário à esquerda e as categorias separadas por tipo à direita. */
    private function pagina(array $form): void
    {
        $todas = $this->categorias->listarPorUsuario($this->usuarioId());

        $this->render('categorias/index', [
            'form'     => $form,
            'editando' => !empty($form['id']),
            'despesas' => array_values(array_filter($todas, fn($c) => $c['tipo'] === 'despesa')),
            'receitas' => array_values(array_filter($todas, fn($c) => $c['tipo'] === 'receita')),
        ]);
    }

    private function dadosDoFormulario(): array
    {
        return [
            'id'   => null,
            'nome' => $this->post('nome'),
            'tipo' => $this->post('tipo') === 'receita' ? 'receita' : 'despesa',
        ];
    }
}
