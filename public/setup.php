<?php
require __DIR__ . '/../app/bootstrap.php';

if (existe_admin()) {
    redirecionar('login.php');
}

if (!acesso_local()) {
    http_response_code(403);
    cabecalho('Aguardando configuração');
    echo '<div class="cartao estreito"><h1>Quase lá</h1>
          <p>O administrador ainda precisa configurar a agenda no computador servidor.</p></div>';
    rodape();
    exit;
}

if (e_post()) {
    try {
        if (campo_senha('senha') !== campo_senha('confirmacao')) {
            throw new ErroDeRegra('As senhas não conferem.');
        }
        transacao(function () {
            if (existe_admin()) {
                throw new ErroDeRegra('O administrador já foi criado.');
            }
            criar_usuario(campo('nome'), campo_senha('senha'), true);
        });
        entrar(campo('nome'), campo_senha('senha'));
        aviso('Administrador criado. Agora cadastre as estações e os horários de aula.');
        redirecionar('admin/estacoes.php');
    } catch (ErroDeRegra $e) {
        aviso($e->getMessage(), 'erro');
    }
}

cabecalho('Configuração inicial');
?>
<div class="cartao estreito">
    <h1>Criar o administrador</h1>
    <p class="suave">Este passo aparece uma única vez e só funciona neste computador.</p>
    <form method="post">
        <?= csrf_campo() ?>
        <label>Nome de login
            <input type="text" name="nome" value="<?= h(campo('nome', 'admin')) ?>" required maxlength="40" autocomplete="username">
        </label>
        <label>Senha (mínimo 6 caracteres)
            <input type="password" name="senha" required minlength="6" autocomplete="new-password">
        </label>
        <label>Repita a senha
            <input type="password" name="confirmacao" required minlength="6" autocomplete="new-password">
        </label>
        <button class="botao bloco">Criar administrador</button>
    </form>
</div>
<?php
rodape();
