<?php
/**
 * Cria um usuário pelo terminal (usado para criar o primeiro administrador).
 *   php scripts/criar_usuario.php
 */
if (PHP_SAPI !== 'cli') {
    exit('Execute pelo terminal.');
}
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
require __DIR__ . '/../app/bootstrap.php';

function perguntar(string $texto, bool $oculto = false): string
{
    echo $texto;
    $ocultar = $oculto && DIRECTORY_SEPARATOR === '/' && stream_isatty(STDIN);
    if ($ocultar) system('stty -echo');
    $r = trim((string) fgets(STDIN));
    if ($ocultar) { system('stty echo'); echo PHP_EOL; }
    return $r;
}

$nome = perguntar('Nome: ');
$email = mb_strtolower(perguntar('E-mail: '));
$perfil = perguntar('Perfil [admin/editor] (admin): ') ?: 'admin';
$senha = perguntar('Senha: ', true);

if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($perfil, ['admin', 'editor'], true)) {
    fwrite(STDERR, "Dados inválidos.\n");
    exit(1);
}
if ($erro = validar_senha($senha)) {
    fwrite(STDERR, $erro . "\n");
    exit(1);
}
if (perguntar('Confirme a senha: ', true) !== $senha) {
    fwrite(STDERR, "As senhas não conferem.\n");
    exit(1);
}

consulta('INSERT INTO usuarios (nome, email, senha_hash, perfil) VALUES (?, ?, ?, ?)',
    [$nome, $email, password_hash($senha, PASSWORD_DEFAULT), $perfil]);
echo "Usuário criado: $email ($perfil)\n";
