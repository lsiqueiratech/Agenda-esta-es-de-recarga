<?php
require __DIR__ . '/../app/bootstrap.php';

if (usuario_atual()) {
    redirecionar('index.php');
}

if (e_post()) {
    try {
        entrar(campo('nome'), campo_senha('senha'));
        redirecionar('index.php');
    } catch (ErroDeRegra $e) {
        aviso($e->getMessage(), 'erro');
    }
}

cabecalho('Entrar');
?>
<div class="cartao estreito">
    <h1>Entrar</h1>
    <form method="post">
        <?= csrf_campo() ?>
        <label>Nome
            <input type="text" name="nome" value="<?= h(campo('nome')) ?>" required maxlength="40" autocomplete="username" autofocus>
        </label>
        <label>Senha
            <input type="password" name="senha" required autocomplete="current-password">
        </label>
        <button class="botao bloco">Entrar</button>
    </form>
    <?php if (opcao('cadastro_aberto') === '1'): ?>
        <p>Primeiro acesso? <a href="cadastro.php">Criar minha conta</a></p>
    <?php else: ?>
        <p class="suave">Para ter uma conta, peça ao administrador.</p>
    <?php endif ?>
</div>
<?php
rodape();
