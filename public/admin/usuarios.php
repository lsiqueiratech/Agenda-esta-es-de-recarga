<?php
define('NA_PASTA_ADMIN', true);
require __DIR__ . '/../../app/bootstrap.php';
$admin = exigir_admin();

if (e_post()) {
    acao(function () use ($admin) {
        if (campo('acao') === 'criar') {
            criar_usuario(campo('nome'), campo_senha('senha'));
            return 'Usuário criado.';
        }

        // As demais ações nunca atingem a conta do administrador.
        $id = (int) campo('id');
        $alvo = consulta('SELECT * FROM usuarios WHERE id = ? AND admin = 0', [$id])->fetch();
        if (!$alvo) {
            throw new ErroDeRegra('Usuário não encontrado.');
        }
        switch (campo('acao')) {
            case 'senha':
                trocar_senha($id, campo_senha('senha'), 4);
                return "Senha de {$alvo['nome']} redefinida.";
            case 'ativar':
                consulta('UPDATE usuarios SET ativo = 1 WHERE id = ?', [$id]);
                return 'Conta ativada.';
            case 'desativar':
                $n = transacao(function () use ($id, $admin) {
                    consulta('UPDATE usuarios SET ativo = 0 WHERE id = ?', [$id]);
                    return cancelar_futuras('usuario_id', $id, (int) $admin['id']);
                });
                return 'Conta desativada.' . texto_canceladas($n);
            case 'excluir':
                consulta('DELETE FROM usuarios WHERE id = ?', [$id]);
                return 'Usuário excluído.';
        }
        return '';
    }, 'admin/usuarios.php');
}

$usuarios = consulta('SELECT * FROM usuarios WHERE admin = 0 ORDER BY nome_chave')->fetchAll();
cabecalho('Usuários', 'admin/usuarios.php');
?>
<h1>Usuários</h1>

<div class="cartao">
    <h2>Novo usuário</h2>
    <form method="post" class="linha-form" autocomplete="off">
        <?= csrf_campo() ?>
        <input type="hidden" name="acao" value="criar">
        <label>Nome
            <input type="text" name="nome" required minlength="3" maxlength="40" autocomplete="off">
        </label>
        <label>Senha inicial
            <input type="password" name="senha" required minlength="4" autocomplete="new-password">
        </label>
        <button class="botao">Criar</button>
    </form>
</div>

<div class="cartao">
    <h2>Cadastrados (<?= count($usuarios) ?>)</h2>
    <?php if (!$usuarios): ?>
        <p class="suave">Nenhum usuário ainda.</p>
    <?php else: ?>
    <div class="rolagem"><table>
        <tr><th>Nome</th><th>Situação</th><th>Redefinir senha</th><th>Conta</th></tr>
        <?php foreach ($usuarios as $u): ?>
        <tr>
            <td><?= h($u['nome']) ?></td>
            <td><span class="selo <?= $u['ativo'] ? 'ok' : 'erro' ?>"><?= $u['ativo'] ? 'Ativa' : 'Desativada' ?></span></td>
            <td>
                <div class="acoes">
                    <form method="post">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="acao" value="senha">
                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                        <input type="password" name="senha" required minlength="4" placeholder="Nova senha" autocomplete="new-password" aria-label="Nova senha de <?= h($u['nome']) ?>">
                        <button class="botao claro">Salvar</button>
                    </form>
                </div>
            </td>
            <td>
                <div class="acoes">
                    <form method="post">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                        <?php if ($u['ativo']): ?>
                            <button class="botao claro" name="acao" value="desativar"
                                data-confirmar="Desativar <?= h($u['nome']) ?>? As reservas futuras dessa pessoa serão canceladas.">Desativar</button>
                        <?php else: ?>
                            <button class="botao claro" name="acao" value="ativar">Ativar</button>
                        <?php endif ?>
                        <button class="botao perigo" name="acao" value="excluir"
                            data-confirmar="Excluir <?= h($u['nome']) ?> e todo o histórico de reservas dessa pessoa?">Excluir</button>
                    </form>
                </div>
            </td>
        </tr>
        <?php endforeach ?>
    </table></div>
    <?php endif ?>
</div>
<?php
rodape();
