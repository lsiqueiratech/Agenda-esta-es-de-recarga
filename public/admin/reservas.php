<?php
define('NA_PASTA_ADMIN', true);
require __DIR__ . '/../../app/bootstrap.php';
$admin = exigir_admin();

$dia = campo('data');
if ($dia !== '' && !data_valida($dia)) {
    $dia = '';
}
$voltar = 'admin/reservas.php' . ($dia ? "?data=$dia" : '');

if (e_post()) {
    acao(function () use ($admin) {
        cancelar_reserva($admin, (int) campo('reserva_id'));
        return 'Reserva cancelada.';
    }, $voltar);
}

$sql = 'SELECT r.*, u.nome AS usuario, c.nome AS cancelou, e.nome AS estacao,
               h.nome AS horario, h.inicio, h.fim
        FROM reservas r
        JOIN usuarios u ON u.id = r.usuario_id
        JOIN estacoes e ON e.id = r.estacao_id
        JOIN horarios h ON h.id = r.horario_id
        LEFT JOIN usuarios c ON c.id = r.cancelada_por ';

if ($dia !== '') {
    // Um dia específico: mostra tudo, inclusive as canceladas.
    $linhas = consulta($sql . 'WHERE r.data = ? ORDER BY h.inicio, e.nome', [$dia])->fetchAll();
} else {
    $linhas = consulta(
        $sql . 'WHERE r.cancelada_em IS NULL AND ' . SQL_AINDA_VALE . ' ORDER BY r.data, h.inicio, e.nome',
        params_agora()
    )->fetchAll();
}

cabecalho('Reservas', 'admin/reservas.php');
?>
<h1><?= $dia ? 'Reservas de ' . data_br($dia) : 'Próximas reservas' ?></h1>

<div class="cartao">
    <form method="get" class="linha-form">
        <label>Consultar um dia (inclui dias passados)
            <input type="date" name="data" value="<?= h($dia) ?>" data-enviar-ao-mudar>
        </label>
        <noscript><button class="botao claro">Ver</button></noscript>
        <?php if ($dia): ?><a class="botao claro" href="reservas.php">Ver próximas</a><?php endif ?>
    </form>
</div>

<div class="cartao">
    <?php if (!$linhas): ?>
        <p class="suave">Nenhuma reserva.</p>
    <?php else: ?>
    <div class="rolagem"><table>
        <tr><th>Data</th><th>Horário</th><th>Estação</th><th>Usuário</th><th>Situação</th></tr>
        <?php foreach ($linhas as $r): ?>
        <tr>
            <td><?= data_br($r['data']) ?></td>
            <td><?= h($r['horario']) ?><br><span class="suave"><?= $r['inicio'] ?>–<?= $r['fim'] ?></span></td>
            <td><?= h($r['estacao']) ?></td>
            <td><?= h($r['usuario']) ?></td>
            <td>
                <?php if ($r['cancelada_em'] !== null): ?>
                    <span class="selo erro">Cancelada<?= $r['cancelou'] ? ' por ' . h($r['cancelou']) : '' ?></span>
                <?php elseif (ja_terminou($r['data'], $r['fim'])): ?>
                    <span class="selo ok">Concluída</span>
                <?php else: ?>
                    <form method="post" action="<?= h(url($voltar)) ?>" data-confirmar="Cancelar a reserva de <?= h($r['usuario']) ?>?">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="reserva_id" value="<?= $r['id'] ?>">
                        <button class="botao perigo">Cancelar</button>
                    </form>
                <?php endif ?>
            </td>
        </tr>
        <?php endforeach ?>
    </table></div>
    <?php endif ?>
</div>
<?php
rodape();
