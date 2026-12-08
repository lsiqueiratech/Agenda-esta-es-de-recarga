<?php
// Cabeçalho e rodapé comuns.

function cabecalho(string $titulo, string $atual = ''): void
{
    $u = usuario_atual();
    $avisos = $_SESSION['avisos'] ?? [];
    unset($_SESSION['avisos']);

    $link = function (string $destino, string $rotulo) use ($atual): string {
        $classe = $atual === $destino ? ' class="atual" aria-current="page"' : '';
        return '<a href="' . url($destino) . '"' . $classe . '>' . h($rotulo) . '</a>';
    };
    ?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($titulo) ?> · <?= h(config('nome_app')) ?></title>
    <link rel="stylesheet" href="<?= url('assets/estilo.css') ?>">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='%230f766e' d='M13 2 4 14h6l-1 8 9-12h-6z'/%3E%3C/svg%3E">
</head>
<body>
<header class="topo">
    <div class="largura">
        <a class="marca" href="<?= url('index.php') ?>"><span aria-hidden="true">⚡</span> <?= h(config('nome_app')) ?></a>
        <?php if ($u): ?>
        <form method="post" action="<?= url('sair.php') ?>" class="sessao">
            <?= csrf_campo() ?>
            <span><?= h($u['nome']) ?></span>
            <button class="botao claro">Sair</button>
        </form>
        <?php endif ?>
    </div>
    <?php if ($u): ?>
    <nav class="largura">
        <?= $link('index.php', 'Agenda') ?>
        <?= $link('minhas-reservas.php', 'Minhas reservas') ?>
        <?= $link('conta.php', 'Minha senha') ?>
        <?php if ($u['admin']): ?>
            <span class="separador" aria-hidden="true">Admin:</span>
            <?= $link('admin/estacoes.php', 'Estações') ?>
            <?= $link('admin/horarios.php', 'Horários') ?>
            <?= $link('admin/reservas.php', 'Reservas') ?>
            <?= $link('admin/usuarios.php', 'Usuários') ?>
            <?= $link('admin/ajustes.php', 'Ajustes') ?>
        <?php endif ?>
    </nav>
    <?php endif ?>
</header>
<main class="largura">
    <?php foreach ($avisos as [$tipo, $mensagem]): ?>
        <p class="aviso <?= h($tipo) ?>" role="status"><?= h($mensagem) ?></p>
    <?php endforeach ?>
<?php
}

function rodape(): void
{
    ?>
</main>
<script src="<?= url('assets/app.js') ?>"></script>
</body>
</html>
<?php
}
