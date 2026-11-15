<?php
/**
 * views/partials/topo.php
 * Cabeçalho das telas internas: nome do sistema, menu, usuário e botão Sair.
 * Usa as variáveis que todo render() recebe: $usuarioNome, $rotaAtual, $csrf.
 */

$menu = [
    'dashboard'   => 'Dashboard',
    'lancamentos' => 'Lançamentos',
    'categorias'  => 'Categorias',
    'metas'       => 'Metas',
];
?>
<header>
    <div>
        <h2>Equilibra</h2>
        <p>Olá, <?= e($usuarioNome) ?>!</p>
    </div>

    <nav class="menu">
        <?php foreach ($menu as $rota => $texto): ?>
            <a href="<?= e(url($rota)) ?>" class="<?= $rotaAtual === $rota ? 'ativo' : '' ?>"><?= e($texto) ?></a>
        <?php endforeach; ?>

        <!-- Logout por POST com token CSRF -->
        <form method="POST" action="<?= e(url('logout')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <button type="submit" class="sair">Sair</button>
        </form>
    </nav>
</header>
