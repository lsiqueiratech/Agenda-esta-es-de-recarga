<?php
require __DIR__ . '/../app/bootstrap.php';
$usuario = exigir_login();

$hoje = date('Y-m-d');
$data = campo('data', $hoje);
if (!data_valida($data) || $data < $hoje) {
    $data = $hoje;
}
$limite = ultima_data_permitida();
if (!$usuario['admin'] && $data > $limite) {
    $data = $limite;
}
$voltar = 'index.php?data=' . $data;

if (e_post()) {
    $horarioAncora = (int) campo('horario_id');
    if ($horarioAncora) {
        $voltar .= '#h' . $horarioAncora;
    }
    acao(function () use ($usuario) {
        if (campo('acao') === 'reservar') {
            // Usa a data do próprio botão clicado (a página pode estar aberta desde ontem).
            reservar($usuario, (int) campo('estacao_id'), (int) campo('horario_id'), campo('dia'));
            return 'Reserva confirmada.';
        }
        if (campo('acao') === 'cancelar') {
            cancelar_reserva($usuario, (int) campo('reserva_id'));
            return 'Reserva cancelada. A estação está livre novamente.';
        }
        return '';
    }, $voltar);
}

$estacoes = listar_estacoes();
$horarios = horarios_do_dia($data);
$reservas = reservas_do_dia($data);
$mostrarNomes = $usuario['admin'] || opcao('mostrar_nomes') === '1';

$anterior = date('Y-m-d', strtotime("$data -1 day"));
$seguinte = date('Y-m-d', strtotime("$data +1 day"));

cabecalho('Agenda', 'index.php');
?>
<div class="navegacao-data">
    <?php if ($data > $hoje): ?>
        <a class="botao claro" href="index.php?data=<?= $anterior ?>" aria-label="Dia anterior">‹ Anterior</a>
    <?php endif ?>
    <form method="get">
        <input type="date" name="data" value="<?= $data ?>" min="<?= $hoje ?>"
               <?= $usuario['admin'] ? '' : 'max="' . $limite . '"' ?> data-enviar-ao-mudar aria-label="Escolher data">
        <noscript><button class="botao claro">Ver</button></noscript>
    </form>
    <?php if ($usuario['admin'] || $data < $limite): ?>
        <a class="botao claro" href="index.php?data=<?= $seguinte ?>" aria-label="Próximo dia">Próximo ›</a>
    <?php endif ?>
    <?php if ($data !== $hoje): ?>
        <a class="botao claro" href="index.php">Hoje</a>
    <?php endif ?>
</div>
<h1><?= h(data_extenso($data)) ?></h1>

<?php if (!$estacoes): ?>
    <div class="cartao">Nenhuma estação cadastrada ainda.
        <?php if ($usuario['admin']): ?><a href="admin/estacoes.php">Cadastrar estações</a><?php endif ?>
    </div>
<?php elseif (!$horarios): ?>
    <div class="cartao">Não há horários de aula neste dia.
        <?php if ($usuario['admin']): ?><a href="admin/horarios.php">Cadastrar horários</a><?php endif ?>
    </div>
<?php endif ?>

<?php if ($estacoes): foreach ($horarios as $h):
    $doHorario = $reservas[$h['id']] ?? [];
    $encerrado = ja_terminou($data, $h['fim']);
    $jaReservou = !$usuario['admin'] && array_filter($doHorario, fn ($r) => (int) $r['usuario_id'] === (int) $usuario['id']);
    $livres = count(array_filter($estacoes, fn ($e) => $e['ativa'] && !isset($doHorario[$e['id']])));
    ?>
    <section class="cartao<?= $encerrado ? ' passado' : '' ?>" id="h<?= $h['id'] ?>">
        <div class="legenda-horario">
            <h2><?= h($h['nome']) ?> · <?= $h['inicio'] ?>–<?= $h['fim'] ?></h2>
            <span class="suave"><?= $encerrado ? 'Encerrado' : ($livres === 1 ? '1 estação livre' : "$livres estações livres") ?></span>
        </div>
        <?php if ($jaReservou && !$encerrado): ?>
            <p class="suave">Você já tem uma estação neste horário. Cancele para escolher outra.</p>
        <?php endif ?>
        <div class="estacoes">
        <?php foreach ($estacoes as $e):
            $r = $doHorario[$e['id']] ?? null;
            $minha = $r && (int) $r['usuario_id'] === (int) $usuario['id'];
            if ($r) {
                $classe = $minha ? 'minha' : 'ocupada';
                $situacao = $minha ? 'Reservada por você' : ($mostrarNomes ? 'Ocupada · ' . $r['usuario_nome'] : 'Ocupada');
            } elseif (!$e['ativa']) {
                $classe = 'indisponivel';
                $situacao = 'Indisponível';
            } else {
                $classe = $encerrado ? 'indisponivel' : 'livre';
                $situacao = $encerrado ? 'Não reservada' : 'Livre';
            }
            ?>
            <div class="estacao <?= $classe ?>">
                <strong><?= h($e['nome']) ?></strong>
                <?php if ($e['local'] !== ''): ?><span class="suave"><?= h($e['local']) ?></span><?php endif ?>
                <span class="situacao"><?= h($situacao) ?></span>

                <?php if (!$encerrado && $r && ($minha || $usuario['admin'])): ?>
                    <form method="post" action="<?= h($voltar) ?>" data-confirmar="Cancelar a reserva de <?= h($e['nome']) ?> (<?= h($h['nome']) ?>)?">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="acao" value="cancelar">
                        <input type="hidden" name="reserva_id" value="<?= $r['id'] ?>">
                        <input type="hidden" name="horario_id" value="<?= $h['id'] ?>">
                        <button class="botao perigo bloco">Cancelar reserva</button>
                    </form>
                <?php elseif (!$encerrado && !$r && $e['ativa'] && !$jaReservou): ?>
                    <form method="post" action="<?= h($voltar) ?>">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="acao" value="reservar">
                        <input type="hidden" name="dia" value="<?= $data ?>">
                        <input type="hidden" name="estacao_id" value="<?= $e['id'] ?>">
                        <input type="hidden" name="horario_id" value="<?= $h['id'] ?>">
                        <button class="botao bloco">Reservar</button>
                    </form>
                <?php endif ?>
            </div>
        <?php endforeach ?>
        </div>
    </section>
<?php endforeach; endif ?>
<?php
rodape();
