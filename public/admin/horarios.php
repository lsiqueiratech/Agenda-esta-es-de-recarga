<?php
define('NA_PASTA_ADMIN', true);
require __DIR__ . '/../../app/bootstrap.php';
$admin = exigir_admin();

if (e_post()) {
    acao(function () use ($admin) {
        if (campo('acao') === 'criar') {
            $dias = $_POST['dias'] ?? [];
            criar_horario(campo('nome'), campo('inicio'), campo('fim'), is_array($dias) ? $dias : []);
            return 'Horário adicionado.';
        }
        if (campo('acao') === 'remover') {
            $n = remover_horario((int) campo('id'), (int) $admin['id']);
            return 'Horário removido.' . texto_canceladas($n);
        }
        return '';
    }, 'admin/horarios.php');
}

$horarios = listar_horarios();
cabecalho('Horários', 'admin/horarios.php');
?>
<h1>Horários de aula</h1>

<div class="cartao">
    <h2>Novo horário</h2>
    <form method="post">
        <?= csrf_campo() ?>
        <input type="hidden" name="acao" value="criar">
        <div class="linha-form">
            <label>Nome
                <input type="text" name="nome" required maxlength="40" placeholder="1ª aula">
            </label>
            <label>Início
                <input type="time" name="inicio" required>
            </label>
            <label>Fim
                <input type="time" name="fim" required>
            </label>
        </div>
        <fieldset class="marcas">
            <legend>Dias da semana</legend>
            <?php foreach (DIAS_SEMANA as $n => $rotulo): ?>
                <label><input type="checkbox" name="dias[]" value="<?= $n ?>" <?= $n <= 5 ? 'checked' : '' ?>> <?= $rotulo ?></label>
            <?php endforeach ?>
        </fieldset>
        <button class="botao">Adicionar horário</button>
    </form>
</div>

<div class="cartao">
    <h2>Cadastrados (<?= count($horarios) ?>)</h2>
    <?php if (!$horarios): ?>
        <p class="suave">Nenhum horário ainda.</p>
    <?php else: ?>
    <div class="rolagem"><table>
        <tr><th>Nome</th><th>Das</th><th>Às</th><th>Dias</th><th></th></tr>
        <?php foreach ($horarios as $h):
            $futuras = contar_futuras('horario_id', (int) $h['id']);
            $extra = $futuras ? " Reservas futuras que serão canceladas: $futuras." : '';
            ?>
        <tr>
            <td><?= h($h['nome']) ?></td>
            <td><?= $h['inicio'] ?></td>
            <td><?= $h['fim'] ?></td>
            <td><?= h(implode(', ', array_map(fn ($d) => DIAS_SEMANA[(int) $d], str_split($h['dias'])))) ?></td>
            <td>
                <form method="post" data-confirmar="Remover o horário <?= h($h['nome']) ?>?<?= $extra ?>">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="acao" value="remover">
                    <input type="hidden" name="id" value="<?= $h['id'] ?>">
                    <button class="botao perigo">Remover</button>
                </form>
            </td>
        </tr>
        <?php endforeach ?>
    </table></div>
    <p class="suave">Para alterar um horário, remova-o e adicione novamente.</p>
    <?php endif ?>
</div>
<?php
rodape();
