<?php
/**
 * Autenticação e controle de acesso (RNF04, RNF05, RN09, CA07).
 *
 * Perfis:
 *   editor → cadastra, edita, publica e arquiva trabalhos; cadastra autores e orientadores
 *   admin  → tudo do editor + exclusões, usuários, áreas, instituições, cursos e edições
 */
declare(strict_types=1);

const LOGIN_MAX_TENTATIVAS = 5;
const LOGIN_JANELA_MINUTOS = 15;

/** Matriz de permissões: ação → perfis autorizados. */
const PERMISSOES = [
    'trabalhos.editar'    => ['admin', 'editor'],
    'trabalhos.excluir'   => ['admin'],
    'pessoas.editar'      => ['admin', 'editor'], // autores e orientadores
    'pessoas.excluir'     => ['admin'],
    'cadastros.gerenciar' => ['admin'],           // áreas, subáreas, instituições, cursos, UCs, edições
    'usuarios.gerenciar'  => ['admin'],
];

function usuario_atual(): ?array
{
    static $usuario = false;
    if ($usuario === false) {
        $id = $_SESSION['usuario_id'] ?? null;
        $usuario = $id
            ? buscar_um('SELECT id, nome, email, perfil FROM usuarios WHERE id = ? AND ativo = 1', [$id])
            : null;
        if ($id && !$usuario) {
            // Usuário desativado ou excluído enquanto estava logado
            unset($_SESSION['usuario_id']);
        }
    }
    return $usuario;
}

function pode(string $acao): bool
{
    $usuario = usuario_atual();
    return $usuario !== null && in_array($usuario['perfil'], PERMISSOES[$acao] ?? [], true);
}

/** Bloqueia a página para visitantes não autenticados (CA07). */
function exigir_login(): array
{
    $usuario = usuario_atual();
    if (!$usuario) {
        $_SESSION['voltar_para'] = $_SERVER['REQUEST_URI'] ?? null;
        redirecionar('admin/login.php');
    }
    return $usuario;
}

/** Bloqueia a ação para quem não tem permissão (checagem no servidor, não só no menu). */
function exigir_permissao(string $acao): void
{
    exigir_login();
    if (!pode($acao)) {
        http_response_code(403);
        $titulo = 'Acesso negado';
        $mensagem = 'Seu perfil não tem permissão para esta ação.';
        require APP_DIR . '/views/erro.php';
        exit;
    }
}

function ip_cliente(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function login_bloqueado(): bool
{
    $tentativas = (int) buscar_valor(
        'SELECT COUNT(*) FROM tentativas_login WHERE ip = ? AND criado_em > (NOW() - INTERVAL ? MINUTE)',
        [ip_cliente(), LOGIN_JANELA_MINUTOS]
    );
    return $tentativas >= LOGIN_MAX_TENTATIVAS;
}

/** Tenta autenticar. Devolve null em caso de sucesso ou a mensagem de erro. */
function tentar_login(string $email, string $senha): ?string
{
    if (login_bloqueado()) {
        return 'Muitas tentativas sem sucesso. Aguarde ' . LOGIN_JANELA_MINUTOS . ' minutos e tente novamente.';
    }

    $usuario = buscar_um('SELECT id, senha_hash FROM usuarios WHERE email = ? AND ativo = 1', [$email]);

    // password_verify é executado mesmo sem usuário para não revelar, pelo tempo de resposta,
    // se o e-mail existe.
    $hash = $usuario['senha_hash'] ?? '$2y$10$FmVLHaFaPI7xspRkTfT9SuUOnRpApdQTYwoXEr8ZJl2Yvo6KcKV5G'; // hash fictício
    $ok = password_verify($senha, $hash) && $usuario !== null;

    if (!$ok) {
        consulta('INSERT INTO tentativas_login (ip) VALUES (?)', [ip_cliente()]);
        return 'E-mail ou senha inválidos.';
    }

    if (password_needs_rehash($usuario['senha_hash'], PASSWORD_DEFAULT)) {
        consulta('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [password_hash($senha, PASSWORD_DEFAULT), $usuario['id']]);
    }

    consulta('DELETE FROM tentativas_login WHERE ip = ?', [ip_cliente()]);
    session_regenerate_id(true); // evita fixação de sessão
    $_SESSION['usuario_id'] = (int) $usuario['id'];
    return null;
}

function fazer_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Regras mínimas de senha usadas no cadastro de usuários. */
function validar_senha(string $senha): ?string
{
    if (mb_strlen($senha) < 8) {
        return 'A senha deve ter pelo menos 8 caracteres.';
    }
    if (!preg_match('/[A-Za-z]/', $senha) || !preg_match('/\d/', $senha)) {
        return 'A senha deve conter letras e números.';
    }
    return null;
}
