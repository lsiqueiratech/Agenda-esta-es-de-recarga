<?php
// Sessão, login e contas.

const TEMPO_OCIOSO_MAXIMO = 7200; // 2 horas
const MAX_FALHAS_LOGIN = 5;
const BLOQUEIO_SEGUNDOS = 300;

class ErroDeRegra extends RuntimeException {}

function iniciar_sessao(): void
{
    $pasta = __DIR__ . '/../data/sessoes';
    if (!is_dir($pasta)) {
        mkdir($pasta, 0700, true);
    }
    session_save_path($pasta);
    ini_set('session.gc_maxlifetime', (string) TEMPO_OCIOSO_MAXIMO);
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');
    ini_set('session.use_strict_mode', '1');
    session_name('agenda_recarga');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
    session_start();

    if (isset($_SESSION['visto_em']) && time() - $_SESSION['visto_em'] > TEMPO_OCIOSO_MAXIMO) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['visto_em'] = time();
}

function existe_admin(): bool
{
    return (bool) consulta('SELECT 1 FROM usuarios WHERE admin = 1 LIMIT 1')->fetchColumn();
}

/** Verdadeiro se o acesso vem do próprio computador que roda o servidor. */
function acesso_local(): bool
{
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

/** Marca da senha guardada na sessão: trocar a senha derruba os outros logins. */
function marca_senha(string $hash): string
{
    return hash('sha256', $hash);
}

function usuario_atual(): ?array
{
    if (empty($_SESSION['usuario_id'])) {
        return null;
    }
    $u = consulta('SELECT * FROM usuarios WHERE id = ? AND ativo = 1', [$_SESSION['usuario_id']])->fetch();
    if (!$u || ($_SESSION['marca'] ?? '') !== marca_senha($u['senha_hash'])) {
        unset($_SESSION['usuario_id'], $_SESSION['marca']);
        return null;
    }
    return $u;
}

function exigir_login(): array
{
    $u = usuario_atual();
    if (!$u) {
        redirecionar('login.php');
    }
    return $u;
}

function exigir_admin(): array
{
    $u = exigir_login();
    if (!$u['admin']) {
        http_response_code(403);
        exit('Acesso restrito ao administrador.');
    }
    return $u;
}

function abrir_login(array $usuario): void
{
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['marca'] = marca_senha($usuario['senha_hash']);
    unset($_SESSION['csrf']);
}

function entrar(string $nome, string $senha): void
{
    $chave = ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . mb_strtolower(normalizar_nome($nome));
    $t = consulta('SELECT * FROM tentativas_login WHERE chave = ?', [$chave])->fetch();
    if ($t && $t['bloqueado_ate'] > time()) {
        throw new ErroDeRegra('Muitas tentativas. Aguarde alguns minutos e tente de novo.');
    }

    $u = consulta('SELECT * FROM usuarios WHERE nome_chave = ?', [mb_strtolower(normalizar_nome($nome))])->fetch();
    if (!$u || !password_verify($senha, $u['senha_hash'])) {
        $falhas = ($t && $t['falhas'] < MAX_FALHAS_LOGIN ? $t['falhas'] : 0) + 1;
        $ate = $falhas >= MAX_FALHAS_LOGIN ? time() + BLOQUEIO_SEGUNDOS : 0;
        consulta(
            'INSERT INTO tentativas_login (chave, falhas, bloqueado_ate) VALUES (?, ?, ?)
             ON CONFLICT(chave) DO UPDATE SET falhas = excluded.falhas, bloqueado_ate = excluded.bloqueado_ate',
            [$chave, $falhas, $ate]
        );
        throw new ErroDeRegra('Nome ou senha incorretos.');
    }
    if (!$u['ativo']) {
        throw new ErroDeRegra('Esta conta está desativada. Fale com o administrador.');
    }

    consulta('DELETE FROM tentativas_login WHERE chave = ?', [$chave]);
    abrir_login($u);
}

function normalizar_nome(string $nome): string
{
    return trim((string) preg_replace('/\s+/u', ' ', $nome));
}

function validar_senha(string $senha, int $minimo): void
{
    if (mb_strlen($senha) < $minimo) {
        throw new ErroDeRegra("A senha precisa ter pelo menos $minimo caracteres.");
    }
    if (strlen($senha) > 72) {
        throw new ErroDeRegra('A senha é longa demais (máximo de 72 caracteres).');
    }
}

function criar_usuario(string $nome, string $senha, bool $admin = false): int
{
    $nome = normalizar_nome($nome);
    if (!preg_match('/^[\p{L}\p{M}\p{N} ._\'-]{3,40}$/u', $nome)) {
        throw new ErroDeRegra('O nome deve ter de 3 a 40 caracteres (letras, números, espaço, ponto, hífen).');
    }
    validar_senha($senha, $admin ? 6 : 4);

    try {
        consulta(
            'INSERT INTO usuarios (nome, nome_chave, senha_hash, admin, criado_em) VALUES (?, ?, ?, ?, ?)',
            [$nome, mb_strtolower($nome), password_hash($senha, PASSWORD_DEFAULT), (int) $admin, date('Y-m-d H:i:s')]
        );
    } catch (PDOException $e) {
        if (str_contains($e->getMessage(), 'UNIQUE')) {
            throw new ErroDeRegra('Já existe uma conta com esse nome.');
        }
        throw $e;
    }
    return (int) db()->lastInsertId();
}

function trocar_senha(int $usuarioId, string $novaSenha, int $minimo): string
{
    validar_senha($novaSenha, $minimo);
    $hash = password_hash($novaSenha, PASSWORD_DEFAULT);
    consulta('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [$hash, $usuarioId]);
    // Libera bloqueios de tentativas feitos antes da troca.
    $nomeChave = consulta('SELECT nome_chave FROM usuarios WHERE id = ?', [$usuarioId])->fetchColumn();
    consulta("DELETE FROM tentativas_login WHERE substr(chave, instr(chave, '|') + 1) = ?", [$nomeChave]);
    return $hash;
}
