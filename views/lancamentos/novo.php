<?php
/**
 * views/lancamentos/novo.php
 * Formulário de lançamento, usado tanto para criar quanto para editar.
 */
/** @var string $tipo */
/** @var array $categorias */
/** @var array $lancamento  (id, tipo, descricao, valor, data, categoria_id) */
/** @var bool $editando */
/** @var array $volta  ['rota', 'params', 'campos'] para onde voltar depois (lista filtrada ou dashboard) */
/** @var array|null $flash */
/** @var string $csrf */

$ehReceita = $tipo === 'receita';

if ($editando) {
    $titulo = $ehReceita ? 'Editar receita' : 'Editar despesa';
} else {
    $titulo = $ehReceita ? 'Nova receita' : 'Nova despesa';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo) ?> | Equilibra</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php require __DIR__ . '/../partials/topo.php'; ?>

<main class="container-form">

    <?php if (!empty($flash)): ?>
        <div class="flash <?= e($flash['tipo']) ?>"><?= e($flash['texto']) ?></div>
    <?php endif; ?>

    <section class="secao">
        <h2><?= e($titulo) ?></h2>

        <?php if (empty($categorias)): ?>

            <p class="vazio">
                Você ainda não tem categorias de <?= $ehReceita ? 'receita' : 'despesa' ?>.
                <a href="<?= e(url('categorias')) ?>">Criar uma categoria</a>
            </p>
            <a href="<?= e(url($volta['rota'], $volta['params'])) ?>" class="btn btn-cancelar">Voltar</a>

        <?php else: ?>

            <form method="POST" action="<?= e(url($editando ? 'lancamento_atualizar' : 'lancamento_salvar')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="tipo" value="<?= e($tipo) ?>">
                <?php if ($editando): ?>
                    <input type="hidden" name="id" value="<?= (int) $lancamento['id'] ?>">
                <?php endif; ?>

                <!-- Para voltar à mesma tela (e aos mesmos filtros) depois de salvar -->
                <?php foreach ($volta['campos'] as $campo => $valor): ?>
                    <input type="hidden" name="<?= e($campo) ?>" value="<?= e($valor) ?>">
                <?php endforeach; ?>

                <label for="descricao">Descrição</label>
                <input type="text" id="descricao" name="descricao" maxlength="150" required
                       value="<?= e($lancamento['descricao']) ?>">

                <label for="valor">Valor (R$)</label>
                <input type="number" id="valor" name="valor" step="0.01" min="0.01" required
                       value="<?= e($lancamento['valor']) ?>">

                <label for="data">Data</label>
                <input type="date" id="data" name="data" required
                       value="<?= e($lancamento['data']) ?>">

                <label for="categoria_id">Categoria</label>
                <select id="categoria_id" name="categoria_id" required>
                    <?php foreach ($categorias as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"
                            <?= (int) $c['id'] === (int) $lancamento['categoria_id'] ? 'selected' : '' ?>>
                            <?= e($c['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <div class="botoes">
                    <a href="<?= e(url($volta['rota'], $volta['params'])) ?>" class="btn btn-cancelar">Cancelar</a>
                    <button type="submit" class="btn <?= $ehReceita ? 'btn-receita' : 'btn-despesa' ?>">
                        <?= $editando ? 'Salvar alterações' : 'Salvar' ?>
                    </button>
                </div>
            </form>

        <?php endif; ?>
    </section>
</main>

</body>
</html>
