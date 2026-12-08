<?php
require __DIR__ . '/../app/bootstrap.php';
$usuario = exigir_login();

if (e_post()) {
    acao(function () use ($usuario) {
        cancelar_reserva($usuario, (int) campo('reserva_id'));
        return 'Reserva cancelada. A estação está livre novamente.';
    }, 'minhas-reservas.php');
}

$base = 'SELECT r.*, e.nome AS estacao, e.local, h.nome AS horario, h.inicio, h.fim
         FROM reservas r
         JOIN estacoes e ON e.id = r.estacao_id
         JOIN horarios h ON h.id = r.horario_id
         WHERE r.usuario_id = :usuario ';

$proximas = consulta(
    $base . 'AND r.cancelada_em IS NULL AND ' . SQL_AINDA_VALE . ' ORDER BY r.data, h.inicio',
    params_agora() + [':usuario' => $usuario['id']]
)->fetchAll();

$historico = consulta(
    $base . 'AND (r.cancelada_em IS NOT NULL OR NOT ' . SQL_AINDA_VALE . ') ORDER BY r.data DESC, h.inicio DESC LIMIT 30',
    params_agora() + [':usuario' => $usuario['id']]
)->fetchAll();

cabecalho('Minhas reservas', 'minhas-reservas.php');
?>
<h1>Minhas reservas</h1>

<div class="cartao">
    <h2>Próximas</h2>
    <?php if (!$proximas): ?>
        <p>Você não tem reservas marcadas. <a href="index.php">Ver a agenda</a></p>
    <?php else: ?>
    <div class="rolagem"><table>
        <tr><th>Data</th><th>Horário</th><th>Estação</th><th></th></tr>
        <?php foreach ($proximas as $r): ?>
        <tr>
            <td><?= data_br($r['data']) ?></td>
            <td><?= h($r['horario']) ?><br><span class="suave"><?= $r['inicio'] ?>–<?= $r['fim'] ?></span></td>
            <td><?= h($r['estacao']) ?><br><span class="suave"><?= h($r['local']) ?></span></td>
            <td>
                <form method="post" data-confirmar="Cancelar esta reserva?">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="reserva_id" value="<?= $r['id'] ?>">
                    <button class="botao perigo">Cancelar</button>
                </form>
            </td>
        </tr>
        <?php endforeach ?>
    </table></div>
    <?php endif ?>
</div>

<?php if ($historico): ?>
<div class="cartao">
    <h2>Histórico recente</h2>
    <div class="rolagem"><table>
        <tr><th>Data</th><th>Horário</th><th>Estação</th><th>Situação</th></tr>
        <?php foreach ($historico as $r): ?>
        <tr>
            <td><?= data_br($r['data']) ?></td>
            <td><?= h($r['horario']) ?></td>
            <td><?= h($r['estacao']) ?></td>
            <td>
                <?php if ($r['cancelada_em'] === null): ?>
                    <span class="selo ok">Concluída</span>
                <?php elseif ((int) $r['cancelada_por'] === (int) $usuario['id']): ?>
                    <span class="selo">Cancelada por você</span>
                <?php else: ?>
                    <span class="selo erro">Cancelada pelo administrador</span>
                <?php endif ?>
            </td>
        </tr>
        <?php endforeach ?>
    </table></div>
</div>
<?php endif ?>
<?php
rodape();
