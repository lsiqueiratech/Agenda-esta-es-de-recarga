<?php
// Carregado por todas as páginas.

function config(string $chave): mixed
{
    static $c = null;
    $c ??= require __DIR__ . '/../config.php';
    return $c[$chave];
}

foreach (['pdo_sqlite', 'mbstring'] as $extensao) {
    if (!extension_loaded($extensao)) {
        http_response_code(500);
        exit("Ative a extensão '$extensao' no PHP (veja o arquivo LEIA-ME.txt).");
    }
}

date_default_timezone_set(config('fuso_horario'));
mb_internal_encoding('UTF-8');

// Erros vão para um arquivo; os usuários nunca veem detalhes internos.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../data/erros.log');
set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    http_response_code(500);
    echo 'Ocorreu um erro. Tente novamente ou avise o administrador.';
});

require __DIR__ . '/db.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/regras.php';
require __DIR__ . '/layout.php';

if (PHP_SAPI !== 'cli') {
    iniciar_sessao();
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');

    // Primeiro acesso: enquanto não existir um admin, tudo leva à configuração.
    if (basename($_SERVER['SCRIPT_NAME']) !== 'setup.php' && !existe_admin()) {
        redirecionar('setup.php');
    }

    if (e_post()) {
        validar_csrf();
    }
}

/* ---------- utilidades ---------- */

function h(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

/** Caminho relativo a partir da pasta atual até a pasta "public". */
function url(string $destino): string
{
    return (defined('NA_PASTA_ADMIN') ? '../' : '') . $destino;
}

function redirecionar(string $destino): never
{
    header('Location: ' . url($destino));
    exit;
}

function e_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

/** Lê um campo de formulário como texto (ignora listas enviadas de propósito). */
function campo(string $nome, string $padrao = ''): string
{
    $v = $_POST[$nome] ?? $_GET[$nome] ?? $padrao;
    return is_string($v) ? trim($v) : $padrao;
}

/** Senhas não passam por trim(). */
function campo_senha(string $nome): string
{
    $v = $_POST[$nome] ?? '';
    return is_string($v) ? $v : '';
}

function aviso(string $mensagem, string $tipo = 'ok'): void
{
    $_SESSION['avisos'][] = [$tipo, $mensagem];
}

function csrf_campo(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function validar_csrf(): void
{
    $enviado = $_POST['csrf'] ?? '';
    if (!is_string($enviado) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $enviado)) {
        http_response_code(400);
        exit('<meta charset="utf-8"><p>A página expirou. Tente novamente.</p>'
            . '<p><a href="' . url('index.php') . '">Voltar à agenda</a></p>');
    }
}

/**
 * Executa uma ação de formulário, mostra o resultado e redireciona.
 * Mensagens de ErroDeRegra são exibidas ao usuário.
 */
function acao(callable $funcao, string $voltarPara): never
{
    try {
        $mensagem = $funcao();
        if (is_string($mensagem) && $mensagem !== '') {
            aviso($mensagem);
        }
    } catch (ErroDeRegra $e) {
        aviso($e->getMessage(), 'erro');
    }
    redirecionar($voltarPara);
}

/* ---------- datas em português ---------- */

const DIAS_SEMANA = [1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 7 => 'Dom'];
const DIAS_SEMANA_LONGO = [
    1 => 'Segunda-feira', 2 => 'Terça-feira', 3 => 'Quarta-feira', 4 => 'Quinta-feira',
    5 => 'Sexta-feira', 6 => 'Sábado', 7 => 'Domingo',
];

function data_valida(string $data): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $data);
    return $d !== false && $d->format('Y-m-d') === $data;
}

function data_br(string $data): string
{
    return DateTime::createFromFormat('!Y-m-d', $data)->format('d/m/Y');
}

function data_extenso(string $data): string
{
    $d = DateTime::createFromFormat('!Y-m-d', $data);
    return DIAS_SEMANA_LONGO[(int) $d->format('N')] . ', ' . $d->format('d/m/Y');
}
