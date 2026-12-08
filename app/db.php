<?php
// Conexão com o SQLite e criação das tabelas.

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $arquivo = config('banco');
    if (!is_dir(dirname($arquivo))) {
        mkdir(dirname($arquivo), 0775, true);
    }

    $pdo = new PDO('sqlite:' . $arquivo, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');

    criar_tabelas($pdo);
    return $pdo;
}

function criar_tabelas(PDO $pdo): void
{
    $pdo->exec(<<<'SQL'
    CREATE TABLE IF NOT EXISTS usuarios (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        nome        TEXT    NOT NULL,
        nome_chave  TEXT    NOT NULL UNIQUE,   -- nome em minúsculas, para o login
        senha_hash  TEXT    NOT NULL,
        admin       INTEGER NOT NULL DEFAULT 0,
        ativo       INTEGER NOT NULL DEFAULT 1,
        criado_em   TEXT    NOT NULL
    );

    CREATE TABLE IF NOT EXISTS estacoes (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        nome        TEXT    NOT NULL,
        local       TEXT    NOT NULL DEFAULT '',
        ativa       INTEGER NOT NULL DEFAULT 1,
        excluida_em TEXT
    );

    CREATE TABLE IF NOT EXISTS horarios (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        nome        TEXT    NOT NULL,
        inicio      TEXT    NOT NULL,          -- HH:MM
        fim         TEXT    NOT NULL,          -- HH:MM
        dias        TEXT    NOT NULL,          -- 1=segunda ... 7=domingo
        excluido_em TEXT
    );

    CREATE TABLE IF NOT EXISTS reservas (
        id            INTEGER PRIMARY KEY AUTOINCREMENT,
        usuario_id    INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
        estacao_id    INTEGER NOT NULL REFERENCES estacoes(id),
        horario_id    INTEGER NOT NULL REFERENCES horarios(id),
        data          TEXT    NOT NULL,        -- AAAA-MM-DD
        criada_em     TEXT    NOT NULL,
        cancelada_em  TEXT,
        cancelada_por INTEGER REFERENCES usuarios(id) ON DELETE SET NULL
    );

    -- O próprio banco impede duas reservas ativas para a mesma estação/horário/dia.
    CREATE UNIQUE INDEX IF NOT EXISTS reserva_unica
        ON reservas (estacao_id, horario_id, data) WHERE cancelada_em IS NULL;

    CREATE INDEX IF NOT EXISTS reserva_por_usuario ON reservas (usuario_id, data);
    CREATE INDEX IF NOT EXISTS reserva_por_data ON reservas (data);

    CREATE TABLE IF NOT EXISTS config (
        chave TEXT PRIMARY KEY,
        valor TEXT NOT NULL
    );

    CREATE TABLE IF NOT EXISTS tentativas_login (
        chave         TEXT PRIMARY KEY,
        falhas        INTEGER NOT NULL,
        bloqueado_ate INTEGER NOT NULL
    );
    SQL);
}

/** Atalho para consultas preparadas. */
function consulta(string $sql, array $parametros = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($parametros);
    return $st;
}

/**
 * Executa a função dentro de uma transação que já trava o banco para escrita,
 * evitando que duas pessoas passem pela mesma verificação ao mesmo tempo.
 */
function transacao(callable $funcao): mixed
{
    $pdo = db();
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $resultado = $funcao();
        $pdo->exec('COMMIT');
        return $resultado;
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK');
        throw $e;
    }
}

function opcao(string $chave): string
{
    $padroes = [
        'cadastro_aberto'  => '1',   // usuários podem criar a própria conta
        'mostrar_nomes'    => '1',   // exibe quem reservou cada estação
        'dias_antecedencia'=> '14',
    ];
    $valor = consulta('SELECT valor FROM config WHERE chave = ?', [$chave])->fetchColumn();
    return $valor === false ? ($padroes[$chave] ?? '') : $valor;
}

function salvar_opcao(string $chave, string $valor): void
{
    consulta(
        'INSERT INTO config (chave, valor) VALUES (?, ?)
         ON CONFLICT(chave) DO UPDATE SET valor = excluded.valor',
        [$chave, $valor]
    );
}
