<?php
define('NA_PASTA_ADMIN', true);
require __DIR__ . '/../../app/bootstrap.php';
exigir_admin();

if (e_post()) {
    acao(function () {
        $dias = filter_var(campo('dias_antecedencia'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 365]]);
        if ($dias === false) {
            throw new ErroDeRegra('A antecedência deve ser um número entre 0 e 365.');
        }
        salvar_opcao('dias_antecedencia', (string) $dias);
        salvar_opcao('cadastro_aberto', isset($_POST['cadastro_aberto']) ? '1' : '0');
        salvar_opcao('mostrar_nomes', isset($_POST['mostrar_nomes']) ? '1' : '0');
        return 'Ajustes salvos.';
    }, 'admin/ajustes.php');
}

// Endereços de rede deste computador, para passar aos usuários.
$porta = (int) ($_SERVER['SERVER_PORT'] ?? 8080);
$caminho = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'], 2)), '/');
$ips = array_filter(gethostbynamel((string) gethostname()) ?: [], fn ($ip) => !str_starts_with($ip, '127.'));

cabecalho('Ajustes', 'admin/ajustes.php');
?>
<h1>Ajustes</h1>

<div class="cartao">
    <h2>Endereço para os usuários</h2>
    <?php if ($ips): ?>
        <p>Quem estiver na mesma rede abre no navegador:</p>
        <?php foreach ($ips as $ip): ?>
            <p><code class="endereco">http://<?= h($ip . ($porta === 80 ? '' : ":$porta") . $caminho) ?>/</code></p>
        <?php endforeach ?>
        <?php if (count($ips) > 1): ?>
            <p class="suave">Há mais de um endereço. Normalmente o correto começa com 192.168 ou 10.</p>
        <?php endif ?>
    <?php else: ?>
        <p>Não foi possível descobrir o endereço. No Windows, rode <code>ipconfig</code> e use o "Endereço IPv4".</p>
    <?php endif ?>
</div>

<div class="cartao">
    <h2>Regras</h2>
    <form method="post">
        <?= csrf_campo() ?>
        <label class="opcao">
            <input type="checkbox" name="cadastro_aberto" <?= opcao('cadastro_aberto') === '1' ? 'checked' : '' ?>>
            Permitir que os usuários criem a própria conta
        </label>
        <label class="opcao">
            <input type="checkbox" name="mostrar_nomes" <?= opcao('mostrar_nomes') === '1' ? 'checked' : '' ?>>
            Mostrar aos usuários o nome de quem reservou cada estação
        </label>
        <label>Com quantos dias de antecedência é possível reservar
            <input type="number" name="dias_antecedencia" min="0" max="365" value="<?= h(opcao('dias_antecedencia')) ?>" required>
        </label>
        <button class="botao">Salvar</button>
    </form>
</div>
<?php
rodape();
