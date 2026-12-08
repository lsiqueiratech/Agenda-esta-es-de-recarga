<?php
require __DIR__ . '/../app/bootstrap.php';

if (usuario_atual()) {
    redirecionar('index.php');
}
if (opcao('cadastro_aberto') !== '1') {
    aviso('O cadastro está fechado. Peça sua conta ao administrador.', 'erro');
    redirecionar('login.php');
}

if (e_post()) {
    try {
        if (campo_senha('senha') !== campo_senha('confirmacao')) {
            throw new ErroDeRegra('As senhas não conferem.');
        }
        criar_usuario(campo('nome'), campo_senha('senha'));
        entrar(campo('nome'), campo_senha('senha'));
        aviso('Conta criada. Bem-vindo(a)!');
        redirecionar('index.php');
    } catch (ErroDeRegra $e) {
        aviso($e->getMessage(), 'erro');
    }
}

cabecalho('Criar conta');
?>
<div class="cartao estreito">
    <h1>Criar conta</h1>
    <form method="post">
        <?= csrf_campo() ?>
        <label>Nome (será usado no login)
            <input type="text" name="nome" value="<?= h(campo('nome')) ?>" required minlength="3" maxlength="40" autocomplete="username">
        </label>
        <label>Senha (mínimo 4 caracteres)
            <input type="password" name="senha" required minlength="4" autocomplete="new-password">
        </label>
        <label>Repita a senha
            <input type="password" name="confirmacao" required minlength="4" autocomplete="new-password">
        </label>
        <button class="botao bloco">Criar conta</button>
    </form>
    <p><a href="login.php">Já tenho conta</a></p>
</div>
<?php
rodape();
