<?php
// Uso (somente no computador servidor): php redefinir-senha-admin.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../app/bootstrap.php';

$admin = consulta('SELECT * FROM usuarios WHERE admin = 1 ORDER BY id LIMIT 1')->fetch();
if (!$admin) {
    exit("Ainda não existe administrador. Inicie o servidor e abra http://127.0.0.1:8080/\n");
}

echo "Administrador: {$admin['nome']}\n";
echo "Digite a nova senha (ela aparece na tela) e pressione Enter: ";
$senha = rtrim((string) fgets(STDIN), "\r\n");

// O console do Windows pode não enviar acentos em UTF-8, o que impediria o login depois.
if (!preg_match('/^[\x20-\x7E]+$/', $senha)) {
    exit("Use apenas letras sem acento, números e símbolos comuns.\n");
}

try {
    trocar_senha((int) $admin['id'], $senha, 6);
    echo "Senha alterada com sucesso.\n";
} catch (ErroDeRegra $e) {
    echo $e->getMessage() . "\n";
    exit(1);
}
