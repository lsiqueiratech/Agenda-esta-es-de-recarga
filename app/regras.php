<?php
// Regras da agenda: estações, horários de aula e reservas.

/* Condição SQL para "reserva que ainda não terminou". Usa :hoje e :agora.
   Pressupõe os apelidos r (reservas) e h (horarios). */
const SQL_AINDA_VALE = '(r.data > :hoje OR (r.data = :hoje AND h.fim > :agora))';

function params_agora(): array
{
    return [':hoje' => date('Y-m-d'), ':agora' => date('H:i')];
}

function ja_terminou(string $data, string $fim): bool
{
    return $data < date('Y-m-d') || ($data === date('Y-m-d') && $fim <= date('H:i'));
}

/* ---------- consultas ---------- */

function listar_estacoes(): array
{
    $estacoes = consulta('SELECT * FROM estacoes WHERE excluida_em IS NULL')->fetchAll();
    // Ordem natural: "Estação 2" vem antes de "Estação 10".
    usort($estacoes, fn ($a, $b) => strnatcasecmp($a['nome'], $b['nome']));
    return $estacoes;
}

function listar_horarios(): array
{
    return consulta('SELECT * FROM horarios WHERE excluido_em IS NULL ORDER BY inicio, fim')->fetchAll();
}

function horarios_do_dia(string $data): array
{
    $diaSemana = DateTime::createFromFormat('!Y-m-d', $data)->format('N');
    return array_values(array_filter(
        listar_horarios(),
        fn ($h) => str_contains($h['dias'], $diaSemana)
    ));
}

/** Reservas ativas de um dia, indexadas por [horario_id][estacao_id]. */
function reservas_do_dia(string $data): array
{
    $linhas = consulta(
        'SELECT r.*, u.nome AS usuario_nome FROM reservas r
         JOIN usuarios u ON u.id = r.usuario_id
         WHERE r.data = ? AND r.cancelada_em IS NULL',
        [$data]
    )->fetchAll();

    $mapa = [];
    foreach ($linhas as $r) {
        $mapa[$r['horario_id']][$r['estacao_id']] = $r;
    }
    return $mapa;
}

function ultima_data_permitida(): string
{
    return date('Y-m-d', strtotime('+' . (int) opcao('dias_antecedencia') . ' days'));
}

/* ---------- reservar e cancelar ---------- */

function reservar(array $usuario, int $estacaoId, int $horarioId, string $data): void
{
    if (!data_valida($data)) {
        throw new ErroDeRegra('Data inválida.');
    }

    transacao(function () use ($usuario, $estacaoId, $horarioId, $data) {
        $estacao = consulta(
            'SELECT * FROM estacoes WHERE id = ? AND ativa = 1 AND excluida_em IS NULL',
            [$estacaoId]
        )->fetch();
        $horario = consulta('SELECT * FROM horarios WHERE id = ? AND excluido_em IS NULL', [$horarioId])->fetch();

        if (!$estacao) {
            throw new ErroDeRegra('Essa estação não está disponível.');
        }
        if (!$horario || !str_contains($horario['dias'], DateTime::createFromFormat('!Y-m-d', $data)->format('N'))) {
            throw new ErroDeRegra('Esse horário não existe nesse dia.');
        }
        if (ja_terminou($data, $horario['fim'])) {
            throw new ErroDeRegra('Esse horário já passou.');
        }

        // O administrador não tem limite de antecedência nem de estações por horário.
        if (!$usuario['admin']) {
            if ($data > ultima_data_permitida()) {
                throw new ErroDeRegra('Só é possível reservar até ' . data_br(ultima_data_permitida()) . '.');
            }
            $jaTem = consulta(
                'SELECT 1 FROM reservas WHERE usuario_id = ? AND horario_id = ? AND data = ? AND cancelada_em IS NULL',
                [$usuario['id'], $horarioId, $data]
            )->fetchColumn();
            if ($jaTem) {
                throw new ErroDeRegra('Você já tem uma estação reservada nesse horário.');
            }
        }

        try {
            consulta(
                'INSERT INTO reservas (usuario_id, estacao_id, horario_id, data, criada_em) VALUES (?, ?, ?, ?, ?)',
                [$usuario['id'], $estacaoId, $horarioId, $data, date('Y-m-d H:i:s')]
            );
        } catch (PDOException $e) {
            if (str_contains($e->getMessage(), 'UNIQUE')) {
                throw new ErroDeRegra('Essa estação acabou de ser reservada por outra pessoa.');
            }
            throw $e;
        }
    });
}

function cancelar_reserva(array $usuario, int $reservaId): void
{
    transacao(function () use ($usuario, $reservaId) {
        $r = consulta(
            'SELECT r.*, h.fim FROM reservas r JOIN horarios h ON h.id = r.horario_id
             WHERE r.id = ? AND r.cancelada_em IS NULL',
            [$reservaId]
        )->fetch();

        // Mesma mensagem para "não existe" e "não é sua", para não revelar nada.
        if (!$r || (!$usuario['admin'] && (int) $r['usuario_id'] !== (int) $usuario['id'])) {
            throw new ErroDeRegra('Reserva não encontrada.');
        }
        if (ja_terminou($r['data'], $r['fim'])) {
            throw new ErroDeRegra('Não é possível cancelar uma reserva que já terminou.');
        }
        consulta(
            'UPDATE reservas SET cancelada_em = ?, cancelada_por = ? WHERE id = ?',
            [date('Y-m-d H:i:s'), $usuario['id'], $reservaId]
        );
    });
}

/** Cancela reservas futuras ligadas a uma estação, horário ou usuário. */
function cancelar_futuras(string $coluna, int $id, int $adminId): int
{
    if (!in_array($coluna, ['estacao_id', 'horario_id', 'usuario_id'], true)) {
        throw new InvalidArgumentException('Coluna inválida.');
    }
    return consulta(
        "UPDATE reservas SET cancelada_em = :quando, cancelada_por = :admin
         WHERE id IN (
             SELECT r.id FROM reservas r JOIN horarios h ON h.id = r.horario_id
             WHERE r.$coluna = :id AND r.cancelada_em IS NULL AND " . SQL_AINDA_VALE . '
         )',
        params_agora() + [':quando' => date('Y-m-d H:i:s'), ':admin' => $adminId, ':id' => $id]
    )->rowCount();
}

function contar_futuras(string $coluna, int $id): int
{
    if (!in_array($coluna, ['estacao_id', 'horario_id', 'usuario_id'], true)) {
        throw new InvalidArgumentException('Coluna inválida.');
    }
    return (int) consulta(
        "SELECT COUNT(*) FROM reservas r JOIN horarios h ON h.id = r.horario_id
         WHERE r.$coluna = :id AND r.cancelada_em IS NULL AND " . SQL_AINDA_VALE,
        params_agora() + [':id' => $id]
    )->fetchColumn();
}

function texto_canceladas(int $n): string
{
    if ($n === 0) {
        return '';
    }
    return $n === 1 ? ' 1 reserva futura foi cancelada.' : " $n reservas futuras foram canceladas.";
}

/* ---------- estações (admin) ---------- */

function validar_estacao(string $nome, string $local, int $ignorarId = 0): array
{
    $nome = normalizar_nome($nome);
    $local = normalizar_nome($local);
    if ($nome === '' || mb_strlen($nome) > 40) {
        throw new ErroDeRegra('Informe o nome da estação (até 40 caracteres).');
    }
    if (mb_strlen($local) > 60) {
        throw new ErroDeRegra('O local deve ter até 60 caracteres.');
    }
    foreach (listar_estacoes() as $e) {
        if ((int) $e['id'] !== $ignorarId && mb_strtolower($e['nome']) === mb_strtolower($nome)) {
            throw new ErroDeRegra('Já existe uma estação com esse nome.');
        }
    }
    return [$nome, $local];
}

function criar_estacao(string $nome, string $local): void
{
    transacao(function () use ($nome, $local) {
        consulta('INSERT INTO estacoes (nome, local) VALUES (?, ?)', validar_estacao($nome, $local));
    });
}

function editar_estacao(int $id, string $nome, string $local): void
{
    transacao(function () use ($id, $nome, $local) {
        [$nome, $local] = validar_estacao($nome, $local, $id);
        consulta('UPDATE estacoes SET nome = ?, local = ? WHERE id = ? AND excluida_em IS NULL', [$nome, $local, $id]);
    });
}

function ativar_estacao(int $id, bool $ativa, int $adminId): int
{
    return transacao(function () use ($id, $ativa, $adminId) {
        consulta('UPDATE estacoes SET ativa = ? WHERE id = ? AND excluida_em IS NULL', [(int) $ativa, $id]);
        return $ativa ? 0 : cancelar_futuras('estacao_id', $id, $adminId);
    });
}

/** A estação some das telas, mas o histórico de reservas é preservado. */
function remover_estacao(int $id, int $adminId): int
{
    return transacao(function () use ($id, $adminId) {
        $n = cancelar_futuras('estacao_id', $id, $adminId);
        consulta('UPDATE estacoes SET excluida_em = ? WHERE id = ?', [date('Y-m-d H:i:s'), $id]);
        return $n;
    });
}

/* ---------- horários de aula (admin) ---------- */

function criar_horario(string $nome, string $inicio, string $fim, array $dias): void
{
    $nome = normalizar_nome($nome);
    if ($nome === '' || mb_strlen($nome) > 40) {
        throw new ErroDeRegra('Informe o nome do horário (até 40 caracteres).');
    }
    $formato = '/^([01]\d|2[0-3]):[0-5]\d$/';
    if (!preg_match($formato, $inicio) || !preg_match($formato, $fim)) {
        throw new ErroDeRegra('Informe início e fim no formato HH:MM.');
    }
    if ($fim <= $inicio) {
        throw new ErroDeRegra('O fim precisa ser depois do início.');
    }
    $dias = array_unique(array_filter($dias, fn ($d) => is_string($d) && preg_match('/^[1-7]$/', $d)));
    sort($dias);
    if (!$dias) {
        throw new ErroDeRegra('Marque pelo menos um dia da semana.');
    }

    transacao(function () use ($nome, $inicio, $fim, $dias) {
        // Horários sobrepostos no mesmo dia permitiriam reservar a mesma estação duas vezes.
        foreach (listar_horarios() as $h) {
            $mesmoDia = array_intersect(str_split($h['dias']), $dias);
            if ($mesmoDia && $inicio < $h['fim'] && $fim > $h['inicio']) {
                throw new ErroDeRegra("Esse horário se sobrepõe a \"{$h['nome']}\" ({$h['inicio']}–{$h['fim']}).");
            }
        }
        consulta(
            'INSERT INTO horarios (nome, inicio, fim, dias) VALUES (?, ?, ?, ?)',
            [$nome, $inicio, $fim, implode('', $dias)]
        );
    });
}

function remover_horario(int $id, int $adminId): int
{
    return transacao(function () use ($id, $adminId) {
        $n = cancelar_futuras('horario_id', $id, $adminId);
        consulta('UPDATE horarios SET excluido_em = ? WHERE id = ?', [date('Y-m-d H:i:s'), $id]);
        return $n;
    });
}
