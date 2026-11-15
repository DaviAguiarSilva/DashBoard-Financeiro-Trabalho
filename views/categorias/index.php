<?php
/**
 * views/categorias/index.php
 * Cadastro, edição e exclusão de categorias.
 */
/** @var array $form       (id, nome, tipo) */
/** @var bool  $editando */
/** @var array $despesas   categorias de despesa */
/** @var array $receitas   categorias de receita */
/** @var array|null $flash */
/** @var string $csrf */

$grupos = [
    'despesa' => ['titulo' => 'Categorias de despesa', 'lista' => $despesas],
    'receita' => ['titulo' => 'Categorias de receita', 'lista' => $receitas],
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categorias | Equilibra</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php require __DIR__ . '/../partials/topo.php'; ?>

<main>

    <?php if (!empty($flash)): ?>
        <div class="flash <?= e($flash['tipo']) ?>"><?= e($flash['texto']) ?></div>
    <?php endif; ?>

    <h1 class="titulo-pagina">Categorias</h1>
    <p class="subtitulo-pagina">Organize seus lançamentos em categorias de receita e de despesa.</p>

    <div class="grade-2">

        <!-- Formulário: nova categoria ou edição -->
        <section class="secao">
            <h2><?= $editando ? 'Editar categoria' : 'Nova categoria' ?></h2>

            <form method="POST" action="<?= e(url($editando ? 'categoria_atualizar' : 'categoria_salvar')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <?php if ($editando): ?>
                    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
                <?php endif; ?>

                <label for="nome">Nome</label>
                <input type="text" id="nome" name="nome" maxlength="60" required
                       value="<?= e($form['nome']) ?>" <?= $editando ? 'autofocus' : '' ?>>

                <label>Tipo</label>
                <div class="opcoes-radio">
                    <label>
                        <input type="radio" name="tipo" value="despesa" <?= $form['tipo'] === 'despesa' ? 'checked' : '' ?>>
                        Despesa
                    </label>
                    <label>
                        <input type="radio" name="tipo" value="receita" <?= $form['tipo'] === 'receita' ? 'checked' : '' ?>>
                        Receita
                    </label>
                </div>

                <div class="botoes">
                    <?php if ($editando): ?>
                        <a href="<?= e(url('categorias')) ?>" class="btn btn-cancelar">Cancelar</a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primario">
                        <?= $editando ? 'Salvar alterações' : 'Adicionar' ?>
                    </button>
                </div>
            </form>

            <p class="texto-ajuda">
                Categorias com lançamentos não podem ser excluídas nem mudar de tipo.
            </p>
        </section>

        <!-- Listas separadas por tipo -->
        <div>
            <?php foreach ($grupos as $tipo => $grupo): ?>
                <section class="secao">
                    <h2><?= e($grupo['titulo']) ?></h2>

                    <?php if (empty($grupo['lista'])): ?>
                        <p class="vazio">Nenhuma categoria cadastrada.</p>
                    <?php else: ?>
                        <table>
                            <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Tipo</th>
                                <th>Ações</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($grupo['lista'] as $c): ?>
                                <tr>
                                    <td><?= e($c['nome']) ?></td>
                                    <td><span class="tag tag-<?= e($tipo) ?>"><?= e(ucfirst($tipo)) ?></span></td>
                                    <td class="acoes-tabela">
                                        <a href="<?= e(url('categorias', ['editar' => $c['id']])) ?>" class="btn-link">Editar</a>

                                        <!-- A pergunta é mostrada pela caixa do js/confirmar.js -->
                                        <form method="POST" action="<?= e(url('categoria_excluir')) ?>"
                                              data-titulo="Excluir categoria"
                                              data-confirmar="<?= e('A categoria "' . $c['nome'] . '" e as metas dela serão excluídas. Essa ação não pode ser desfeita.') ?>">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                            <button type="submit" class="btn-link perigo">Excluir</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        </div>

    </div>

</main>

<script src="js/confirmar.js"></script>

</body>
</html>
