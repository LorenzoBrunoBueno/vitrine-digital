<?php
/**
 * Funções auxiliares usadas em todo o site.
 */
declare(strict_types=1);

/** Escapa texto para HTML. Use em TODA saída de dados (proteção contra XSS). */
function e(mixed $valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Monta um endereço interno respeitando a subpasta configurada em base_url. */
function url(string $caminho = '', array $params = []): string
{
    $base = rtrim((string) config('base_url', ''), '/');
    $endereco = $base . '/' . ltrim($caminho, '/');
    $params = array_filter($params, fn($v) => $v !== null && $v !== '' && $v !== 0);
    if ($params) {
        $endereco .= '?' . http_build_query($params);
    }
    return $endereco;
}

function asset(string $caminho): string
{
    $versao = @filemtime(PUBLIC_DIR . '/assets/' . $caminho) ?: 1;
    return url('assets/' . $caminho) . '?v=' . $versao;
}

function upload_url(?string $caminho): string
{
    return $caminho ? url('uploads/' . $caminho) : '';
}

function redirecionar(string $caminho, array $params = []): never
{
    header('Location: ' . url($caminho, $params));
    exit;
}

function metodo_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Lê um inteiro positivo da query string ou do formulário. */
function param_int(string $nome, ?array $origem = null): ?int
{
    $origem ??= $_GET;
    $v = filter_var($origem[$nome] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $v === false ? null : $v;
}

function param_texto(string $nome, ?array $origem = null, int $max = 255): string
{
    $origem ??= $_GET;
    $v = $origem[$nome] ?? '';
    if (!is_string($v)) {
        return '';
    }
    return mb_substr(trim($v), 0, $max);
}

// ---------------------------------------------------------------------------
// Mensagens de feedback entre requisições (padrão "flash")
// ---------------------------------------------------------------------------
function flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

function flashes(): array
{
    $itens = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $itens;
}

// ---------------------------------------------------------------------------
// Proteção CSRF: todo formulário POST leva um token da sessão
// ---------------------------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campo_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verificar_csrf(): void
{
    $enviado = $_POST['csrf'] ?? '';
    if (!is_string($enviado) || !hash_equals(csrf_token(), $enviado)) {
        http_response_code(400);
        $titulo = 'Sessão expirada';
        $mensagem = 'O formulário expirou. Volte, recarregue a página e tente novamente.';
        require APP_DIR . '/views/erro.php';
        exit;
    }
}

/**
 * Quando o envio passa de post_max_size, o PHP descarta $_POST e $_FILES
 * sem avisar. Esta função detecta esse caso para mostrar uma mensagem clara.
 */
function post_excedeu_limite(): bool
{
    return metodo_post() && empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}

function nao_encontrado(): never
{
    http_response_code(404);
    $titulo = 'Página não encontrada';
    $mensagem = 'O conteúdo que você procura não existe ou não está mais disponível.';
    require APP_DIR . '/views/erro.php';
    exit;
}

// ---------------------------------------------------------------------------
// Formatação
// ---------------------------------------------------------------------------
function resumir(string $texto, int $limite = 180): string
{
    $texto = trim(preg_replace('/\s+/', ' ', $texto));
    if (mb_strlen($texto) <= $limite) {
        return $texto;
    }
    return rtrim(mb_substr($texto, 0, $limite - 1)) . '…';
}

function formatar_bytes(?int $bytes): string
{
    if (!$bytes) {
        return '';
    }
    $unidades = ['B', 'KB', 'MB', 'GB'];
    $i = (int) floor(log($bytes, 1024));
    return number_format($bytes / (1024 ** $i), $i ? 1 : 0, ',', '.') . ' ' . $unidades[$i];
}

function rotulo_status(string $status): string
{
    return ['rascunho' => 'Rascunho', 'publicado' => 'Publicado', 'arquivado' => 'Arquivado'][$status] ?? $status;
}

function lista_nomes(array $pessoas): string
{
    return implode(', ', array_map(fn($p) => $p['nome'], $pessoas));
}

/** Converte um link do YouTube ou Vimeo em endereço de incorporação; null se não reconhecido. */
function video_embed_url(string $url): ?string
{
    $p = parse_url($url);
    $host = strtolower($p['host'] ?? '');
    $host = preg_replace('/^(www\.|m\.)/', '', $host);
    $caminho = $p['path'] ?? '';
    parse_str($p['query'] ?? '', $query);

    $id = null;
    if ($host === 'youtube.com' || $host === 'youtube-nocookie.com') {
        if (isset($query['v'])) {
            $id = $query['v'];
        } elseif (preg_match('#^/(embed|shorts|live)/([^/?]+)#', $caminho, $m)) {
            $id = $m[2];
        }
    } elseif ($host === 'youtu.be') {
        $id = ltrim($caminho, '/');
    } elseif ($host === 'vimeo.com' && preg_match('#^/(\d+)#', $caminho, $m)) {
        return 'https://player.vimeo.com/video/' . $m[1];
    }

    if ($id && preg_match('/^[A-Za-z0-9_-]{6,20}$/', $id)) {
        return 'https://www.youtube-nocookie.com/embed/' . $id;
    }
    return null;
}

/** Aceita apenas http(s) — impede links "javascript:" e similares. */
function url_externa_valida(string $url): bool
{
    return (bool) filter_var($url, FILTER_VALIDATE_URL)
        && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
}

/**
 * Componente de paginação do Bootstrap.
 * $params: parâmetros atuais da URL (filtros) para manter na navegação.
 */
function paginacao(int $pagina, int $total_paginas, string $caminho, array $params): string
{
    if ($total_paginas <= 1) {
        return '';
    }
    $html = '<nav aria-label="Paginação"><ul class="pagination justify-content-center flex-wrap">';
    $item = function (int $p, string $rotulo, bool $ativo = false, bool $desabilitado = false) use ($caminho, $params): string {
        $classe = 'page-item' . ($ativo ? ' active' : '') . ($desabilitado ? ' disabled' : '');
        if ($desabilitado || $ativo) {
            $attr = $ativo ? ' aria-current="page"' : '';
            return "<li class=\"$classe\"><span class=\"page-link\"$attr>$rotulo</span></li>";
        }
        $href = e(url($caminho, array_merge($params, ['pagina' => $p > 1 ? $p : null])));
        return "<li class=\"$classe\"><a class=\"page-link\" href=\"$href\">$rotulo</a></li>";
    };
    $html .= $item($pagina - 1, '&laquo; Anterior', false, $pagina <= 1);
    for ($p = max(1, $pagina - 2); $p <= min($total_paginas, $pagina + 2); $p++) {
        $html .= $item($p, (string) $p, $p === $pagina);
    }
    $html .= $item($pagina + 1, 'Próxima &raquo;', false, $pagina >= $total_paginas);
    return $html . '</ul></nav>';
}
