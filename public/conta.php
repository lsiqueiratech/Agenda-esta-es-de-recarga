<?php
require __DIR__ . '/../app/bootstrap.php';
$usuario = exigir_login();

if (e_post()) {
    acao(function () use ($usuario) {
        if (!password_verify(campo_senha('atual'), $usuario['senha_hash'])) {
            throw new ErroDeRegra('A senha atual está incorreta.');
        }
        if (campo_senha('nova') !== campo_senha('confirmacao')) {
            throw new ErroDeRegra('As senhas não conferem.');
        }
        $hash = trocar_senha((int) $usuario['id'], campo_senha('nova'), $usuario['admin'] ? 6 : 4);
        $_SESSION['marca'] = marca_senha($hash); // mantém este login aberto
        return 'Senha alterada.';
    }, 'conta.php');
}

$minimo = $usuario['admin'] ? 6 : 4;
cabecalho('Minha senha', 'conta.php');
?>
<div class="cartao estreito">
    <h1>Trocar senha</h1>
    <form method="post">
        <?= csrf_campo() ?>
        <label>Senha atual
            <input type="password" name="atual" required autocomplete="current-password">
        </label>
        <label>Nova senha (mínimo <?= $minimo ?> caracteres)
            <input type="password" name="nova" required minlength="<?= $minimo ?>" autocomplete="new-password">
        </label>
        <label>Repita a nova senha
            <input type="password" name="confirmacao" required minlength="<?= $minimo ?>" autocomplete="new-password">
        </label>
        <button class="botao bloco">Salvar</button>
    </form>
</div>
<?php
rodape();
