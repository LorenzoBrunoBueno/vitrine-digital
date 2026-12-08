<?php
/**
 * Ponto de entrada comum: toda página inclui este arquivo primeiro.
 * Carrega configuração, tratamento de erros, sessão e funções auxiliares.
 */
declare(strict_types=1);

define('APP_DIR', __DIR__);
define('PUBLIC_DIR', dirname(__DIR__) . '/public');
define('UPLOAD_DIR', PUBLIC_DIR . '/uploads');

if (!is_file(APP_DIR . '/config.php')) {
    http_response_code(500);
    exit('Configuração ausente: copie app/config.example.php para app/config.php.');
}
$GLOBALS['config'] = require APP_DIR . '/config.php';

function config(string $chave, mixed $padrao = null): mixed
{
    $valor = $GLOBALS['config'];
    foreach (explode('.', $chave) as $parte) {
        if (!is_array($valor) || !array_key_exists($parte, $valor)) {
            return $padrao;
        }
        $valor = $valor[$parte];
    }
    return $valor;
}

date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

// --- Tratamento de erros (RNF13): nunca mostrar detalhes técnicos em produção ---
error_reporting(E_ALL);
ini_set('display_errors', config('debug') ? '1' : '0');
ini_set('log_errors', '1');

set_error_handler(function (int $nivel, string $msg, string $arquivo, int $linha): bool {
    if (!(error_reporting() & $nivel)) {
        return false;
    }
    throw new ErrorException($msg, 0, $nivel, $arquivo, $linha);
});

set_exception_handler(function (Throwable $e): void {
    error_log('[vitrine] ' . $e::class . ': ' . $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (config('debug')) {
        echo '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
        return;
    }
    $titulo = 'Erro inesperado';
    $mensagem = 'Ocorreu um erro ao processar sua solicitação. Tente novamente em instantes.';
    require APP_DIR . '/views/erro.php';
});

// --- Sessão com cookies seguros ---
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
define('USANDO_HTTPS', $https);

if (PHP_SAPI !== 'cli') { // no terminal (scripts) não há sessão nem cabeçalhos
    session_name('vitrine_sessao');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => (config('base_url') ?: '') . '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();

    // Cabeçalhos básicos de segurança
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

require APP_DIR . '/helpers.php';
require APP_DIR . '/db.php';
require APP_DIR . '/auth.php';
require APP_DIR . '/layout.php';
require APP_DIR . '/repo/vitrine.php';
