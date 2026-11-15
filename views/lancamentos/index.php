<?php
/**
 * views/lancamentos/index.php
 * Lista de lançamentos com filtros por período, tipo e categoria.
 */
/** @var array  $lancamentos  (id, descricao, valor, data, tipo, categoria_nome) */
/** @var array  $categorias   todas as categorias do usuário (id, nome, tipo) */
/** @var array  $filtros      ['mes' => 'AAAA-MM' ou '', 'categoria_id' => '', 'tipo' => ''] */
/** @var array  $totais       ['receitas', 'despesas', 'saldo'] da lista filtrada */
/** @var string $periodo      texto do período, ex.: "Novembro/2026" */
/** @var array  $volta        parâmetros para os links voltarem a esta lista filtrada */
/** @var array|null $flash */
/** @var string $csrf */

$quantidade = count($lancamentos);

// Categorias separadas por tipo, para o <select> com grupos
$porTipo = ['despesa' => [], 'receita' => []];
foreach ($categorias as $c) {
    $porTipo[$c['tipo']][] = $c;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lançamentos | Equilibra</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php require __DIR__ . '/../partials/topo.php'; ?>

<main>

    <?php if (!empty($flash)): ?>
        <div class="flash <?= e($flash['tipo']) ?>"><?= e($flash['texto']) ?></div>
    <?php endif; ?>

    <h1 class="titulo-pagina">Lançamentos</h1>
    <p class="subtitulo-pagina">Consulte, filtre e edite suas receitas e despesas.</p>

    <div class="acoes">
        <a href="<?= e(url('lancamento_novo', ['tipo' => 'receita'] + $volta)) ?>" class="btn btn-receita">+ Nova receita</a>
        <a href="<?= e(url('lancamento_novo', ['tipo' => 'despesa'] + $volta)) ?>" class="btn btn-despesa">+ Nova despesa</a>
    </div>

    <!-- Filtros: formulário GET, então os filtros ficam na URL (dá para recarregar ou salvar o link) -->
    <section class="secao">
        <form method="GET" action="index.php" class="filtros">
            <input type="hidden" name="rota" value="lancamentos">

            <div class="filtro">
                <label for="mes">Mês</label>
                <input type="month" id="mes" name="mes" value="<?= e($filtros['mes']) ?>">
            </div>

            <div class="filtro">
                <label for="tipo">Tipo</label>
                <select id="tipo" name="tipo">
                    <option value="">Todos</option>
                    <option value="receita" <?= $filtros['tipo'] === 'receita' ? 'selected' : '' ?>>Receitas</option>
                    <option value="despesa" <?= $filtros['tipo'] === 'despesa' ? 'selected' : '' ?>>Despesas</option>
                </select>
            </div>

            <div class="filtro">
                <label for="categoria_id">Categoria</label>
                <select id="categoria_id" name="categoria_id">
                    <option value="">Todas</option>
                    <?php foreach (['despesa' => 'Despesas', 'receita' => 'Receitas'] as $tipo => $rotulo): ?>
                        <?php if (!empty($porTipo[$tipo])): ?>
                            <optgroup label="<?= e($rotulo) ?>">
                                <?php foreach ($porTipo[$tipo] as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>"
                                        <?= (string) $c['id'] === $filtros['categoria_id'] ? 'selected' : '' ?>>
                                        <?= e($c['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filtro-botoes">
                <button type="submit" class="btn btn-primario">Filtrar</button>
                <a href="<?= e(url('lancamentos')) ?>" class="btn btn-cancelar">Limpar</a>
            </div>
        </form>

        <p class="texto-ajuda">
            Deixe o mês em branco para ver todos os períodos ·
            <a href="<?= e(url('lancamentos', ['mes' => ''] + array_diff_key($filtros, ['mes' => 1]))) ?>">Ver todos os períodos</a>
        </p>
    </section>

    <!-- Totais do que está sendo mostrado -->
    <div class="cards">
        <div class="card">
            <p>Receitas</p>
            <h2 class="receita"><?= e(dinheiro($totais['receitas'])) ?></h2>
        </div>
        <div class="card">
            <p>Despesas</p>
            <h2 class="despesa"><?= e(dinheiro($totais['despesas'])) ?></h2>
        </div>
        <div class="card">
            <p>Saldo</p>
            <h2 class="<?= $totais['saldo'] < 0 ? 'despesa' : 'saldo' ?>"><?= e(dinheiro($totais['saldo'])) ?></h2>
        </div>
    </div>

    <section class="secao">
        <h2><?= e($periodo) ?></h2>
        <p class="subtitulo-pagina">
            <?= $quantidade === 1 ? '1 lançamento encontrado' : e($quantidade) . ' lançamentos encontrados' ?>
        </p>

        <?php if ($quantidade === 0): ?>

            <p class="vazio">Nenhum lançamento encontrado com esses filtros.</p>

        <?php else: ?>

            <table>
                <thead>
                <tr>
                    <th>Data</th>
                    <th>Descrição</th>
                    <th>Categoria</th>
                    <th>Tipo</th>
                    <th>Valor</th>
                    <th>Ações</th>
                </tr>
                </thead>

                <tbody>
                <?php foreach ($lancamentos as $item): ?>
                    <tr>
                        <td><?= e(dataBr($item['data'])) ?></td>
                        <td><?= e($item['descricao']) ?></td>
                        <td><?= e($item['categoria_nome']) ?></td>
                        <td><span class="tag tag-<?= e($item['tipo']) ?>"><?= e(ucfirst($item['tipo'])) ?></span></td>
                        <td class="<?= $item['tipo'] === 'receita' ? 'receita' : 'despesa' ?>">
                            <?= e(dinheiro($item['valor'])) ?>
                        </td>
                        <td class="acoes-tabela">
                            <a href="<?= e(url('lancamento_editar', ['id' => $item['id']] + $volta)) ?>" class="btn-link">Editar</a>

                            <form method="POST" action="<?= e(url('lancamento_excluir')) ?>"
                                  data-titulo="Excluir lançamento"
                                  data-confirmar="<?= e('"' . $item['descricao'] . '" (' . dinheiro($item['valor']) . ') será excluído. Essa ação não pode ser desfeita.') ?>">
                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <?php foreach ($volta as $campo => $valor): ?>
                                    <input type="hidden" name="<?= e($campo) ?>" value="<?= e($valor) ?>">
                                <?php endforeach; ?>
                                <button type="submit" class="btn-link perigo">Excluir</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

        <?php endif; ?>
    </section>

</main>

<script src="js/confirmar.js"></script>

</body>
</html>
