<?php
define('NA_PASTA_ADMIN', true);
require __DIR__ . '/../../app/bootstrap.php';
$admin = exigir_admin();

if (e_post()) {
    acao(function () use ($admin) {
        $id = (int) campo('id');
        switch (campo('acao')) {
            case 'criar':
                criar_estacao(campo('nome'), campo('local'));
                return 'Estação criada.';
            case 'editar':
                editar_estacao($id, campo('nome'), campo('local'));
                return 'Estação atualizada.';
            case 'ativar':
                ativar_estacao($id, true, (int) $admin['id']);
                return 'Estação ativada.';
            case 'desativar':
                $n = ativar_estacao($id, false, (int) $admin['id']);
                return 'Estação desativada.' . texto_canceladas($n);
            case 'remover':
                $n = remover_estacao($id, (int) $admin['id']);
                return 'Estação removida.' . texto_canceladas($n);
        }
        return '';
    }, 'admin/estacoes.php');
}

$estacoes = listar_estacoes();
cabecalho('Estações', 'admin/estacoes.php');
?>
<h1>Estações de recarga</h1>

<div class="cartao">
    <h2>Nova estação</h2>
    <form method="post" class="linha-form">
        <?= csrf_campo() ?>
        <input type="hidden" name="acao" value="criar">
        <label>Nome
            <input type="text" name="nome" required maxlength="40" placeholder="Estação 01">
        </label>
        <label>Local (opcional)
            <input type="text" name="local" maxlength="60" placeholder="Biblioteca">
        </label>
        <button class="botao">Adicionar</button>
    </form>
</div>

<div class="cartao">
    <h2>Cadastradas (<?= count($estacoes) ?>)</h2>
    <?php if (!$estacoes): ?>
        <p class="suave">Nenhuma estação ainda.</p>
    <?php else: ?>
    <div class="rolagem"><table>
        <tr><th>Nome e local</th><th>Situação</th><th>Ações</th></tr>
        <?php foreach ($estacoes as $e):
            $futuras = contar_futuras('estacao_id', (int) $e['id']);
            $extra = $futuras ? " Reservas futuras que serão canceladas: $futuras." : '';
            ?>
        <tr>
            <td>
                <div class="acoes">
                    <form method="post">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="acao" value="editar">
                        <input type="hidden" name="id" value="<?= $e['id'] ?>">
                        <input type="text" name="nome" value="<?= h($e['nome']) ?>" required maxlength="40" aria-label="Nome">
                        <input type="text" name="local" value="<?= h($e['local']) ?>" maxlength="60" aria-label="Local" placeholder="Local">
                        <button class="botao claro">Salvar</button>
                    </form>
                </div>
            </td>
            <td><span class="selo <?= $e['ativa'] ? 'ok' : 'erro' ?>"><?= $e['ativa'] ? 'Ativa' : 'Desativada' ?></span></td>
            <td>
                <div class="acoes">
                    <form method="post">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="id" value="<?= $e['id'] ?>">
                        <?php if ($e['ativa']): ?>
                            <button class="botao claro" name="acao" value="desativar"
                                data-confirmar="Desativar <?= h($e['nome']) ?>?<?= $extra ?>">Desativar</button>
                        <?php else: ?>
                            <button class="botao claro" name="acao" value="ativar">Ativar</button>
                        <?php endif ?>
                        <button class="botao perigo" name="acao" value="remover"
                            data-confirmar="Remover <?= h($e['nome']) ?>?<?= $extra ?>">Remover</button>
                    </form>
                </div>
            </td>
        </tr>
        <?php endforeach ?>
    </table></div>
    <p class="suave">Use "Desativar" para tirar uma estação de uso por um tempo (defeito, manutenção).</p>
    <?php endif ?>
</div>
<?php
rodape();
