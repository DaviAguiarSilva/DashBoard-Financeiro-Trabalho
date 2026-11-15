<?php
/**
 * views/metas/index.php
 * Metas de gasto mensais por categoria de despesa.
 */
/** @var array  $progresso    metas do mês (id, categoria_nome, valor_limite, gasto, restante, percentual, status) */
/** @var array  $categorias   categorias de despesa ainda sem meta no mês */
/** @var array  $form         (id, categoria_id, categoria_nome, valor_limite) */
/** @var bool   $editando */
/** @var string $mesRef       AAAA-MM */
/** @var string $mesNome      ex.: Novembro/2026 */
/** @var string $mesAnterior */
/** @var string $proximoMes */
/** @var array|null $flash */
/** @var string $csrf */

$statusMeta = [
    'ok'        => 'Dentro da meta',
    'atencao'   => 'Atenção',
    'estourada' => 'Meta estourada',
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Metas | Equilibra</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php require __DIR__ . '/../partials/topo.php'; ?>

<main>

    <?php if (!empty($flash)): ?>
        <div class="flash <?= e($flash['tipo']) ?>"><?= e($flash['texto']) ?></div>
    <?php endif; ?>

    <h1 class="titulo-pagina">Metas de gasto</h1>
    <p class="subtitulo-pagina">Defina um limite mensal para cada categoria de despesa.</p>

    <div class="mes-nav">
        <a href="<?= e(url('metas', ['mes' => $mesAnterior])) ?>" aria-label="Mês anterior">&larr;</a>
        <strong><?= e($mesNome) ?></strong>
        <a href="<?= e(url('metas', ['mes' => $proximoMes])) ?>" aria-label="Próximo mês">&rarr;</a>
    </div>

    <div class="grade-2">

        <!-- Formulário: nova meta ou edição do limite -->
        <section class="secao">
            <h2><?= $editando ? 'Editar meta' : 'Nova meta' ?></h2>

            <?php if (!$editando && empty($categorias)): ?>

                <p class="vazio">Todas as categorias de despesa já têm meta em <?= e($mesNome) ?>.</p>

            <?php else: ?>

                <form method="POST" action="<?= e(url($editando ? 'meta_atualizar' : 'meta_salvar')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="mes" value="<?= e($mesRef) ?>">

                    <label for="categoria_id">Categoria</label>
                    <?php if ($editando): ?>
                        <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
                        <!-- A categoria não muda na edição, só o limite -->
                        <input type="text" id="categoria_id" value="<?= e($form['categoria_nome']) ?>" disabled>
                    <?php else: ?>
                        <select id="categoria_id" name="categoria_id" required>
                            <?php foreach ($categorias as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"
                                    <?= (int) $c['id'] === (int) $form['categoria_id'] ? 'selected' : '' ?>>
                                    <?= e($c['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>

                    <label for="valor_limite">Limite do mês (R$)</label>
                    <input type="number" id="valor_limite" name="valor_limite" step="0.01" min="0.01" required
                           value="<?= e($form['valor_limite']) ?>" <?= $editando ? 'autofocus' : '' ?>>

                    <div class="botoes">
                        <?php if ($editando): ?>
                            <a href="<?= e(url('metas', ['mes' => $mesRef])) ?>" class="btn btn-cancelar">Cancelar</a>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primario">
                            <?= $editando ? 'Salvar alterações' : 'Adicionar meta' ?>
                        </button>
                    </div>
                </form>

            <?php endif; ?>

            <p class="texto-ajuda">
                A meta fica em <strong>atenção</strong> a partir de 80% do limite e
                <strong>estourada</strong> acima de 100%.
            </p>
        </section>

        <!-- Lista com o progresso de cada meta -->
        <section class="secao">
            <h2>Metas de <?= e($mesNome) ?></h2>

            <?php if (empty($progresso)): ?>

                <p class="vazio">Nenhuma meta definida para este mês.</p>

            <?php else: ?>

                <?php foreach ($progresso as $meta): ?>
                    <div class="meta">
                        <div class="meta-topo">
                            <strong><?= e($meta['categoria_nome']) ?></strong>
                            <span class="meta-valores">
                                <?= e(dinheiro($meta['gasto'])) ?> de <?= e(dinheiro($meta['valor_limite'])) ?>
                                (<?= e(number_format($meta['percentual'], 1, ',', '.')) ?>%)
                            </span>
                        </div>

                        <div class="barra">
                            <div class="barra-preenchida fundo-<?= e($meta['status']) ?>"
                                 style="width: <?= e(min(100, $meta['percentual'])) ?>%"></div>
                        </div>

                        <div class="meta-status status-<?= e($meta['status']) ?>">
                            <?= e($statusMeta[$meta['status']] ?? $meta['status']) ?>
                            <?php if ($meta['restante'] >= 0): ?>
                                · restam <?= e(dinheiro($meta['restante'])) ?>
                            <?php else: ?>
                                · <?= e(dinheiro(-$meta['restante'])) ?> acima do limite
                            <?php endif; ?>
                        </div>

                        <div class="meta-acoes">
                            <a href="<?= e(url('metas', ['mes' => $mesRef, 'editar' => $meta['id']])) ?>" class="btn-link">Editar</a>

                            <form method="POST" action="<?= e(url('meta_excluir')) ?>"
                                  data-titulo="Excluir meta"
                                  data-confirmar="<?= e('A meta de ' . $meta['categoria_nome'] . ' em ' . $mesNome . ' será excluída. Os lançamentos não são afetados.') ?>">
                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="id" value="<?= (int) $meta['id'] ?>">
                                <input type="hidden" name="mes" value="<?= e($mesRef) ?>">
                                <button type="submit" class="btn-link perigo">Excluir</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>

            <?php endif; ?>
        </section>

    </div>

</main>

<script src="js/confirmar.js"></script>

</body>
</html>
