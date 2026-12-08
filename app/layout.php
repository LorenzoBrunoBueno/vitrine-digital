<?php
/**
 * Cabeçalho e rodapé das páginas (públicas e administrativas).
 */
declare(strict_types=1);

const MENU_PUBLICO = [
    'inicio'  => ['Início', 'index.php'],
    'vitrine' => ['Vitrine de Trabalhos', 'vitrine.php'],
    'edicoes' => ['Edições', 'edicoes.php'],
    'sobre'   => ['Sobre o Evento', 'sobre.php'],
    'contato' => ['Contato', 'contato.php'],
];

function cabecalho_html(string $titulo, string $descricao = ''): void
{
    $nome_site = config('site.nome');
    $titulo_completo = $titulo ? "$titulo | $nome_site" : $nome_site;
    ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo_completo) ?></title>
    <meta name="description" content="<?= e($descricao ?: 'Vitrine de projetos acadêmicos desenvolvidos por estudantes e professores da ' . config('site.instituicao') . '.') ?>">
    <link rel="preload" href="<?= e(url('assets/fonts/inter-latin-wght-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="<?= e(url('assets/fonts/poppins-latin-600-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
</head>
    <?php
}

function pagina_inicio(string $titulo, string $ativo = '', string $descricao = ''): void
{
    cabecalho_html($titulo, $descricao);
    ?>
<body class="d-flex flex-column min-vh-100">
<a class="visually-hidden-focusable btn btn-light position-absolute m-2" href="#conteudo">Pular para o conteúdo</a>
<header class="site-header">
    <nav class="navbar navbar-expand-lg navbar-dark" aria-label="Menu principal">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e(url('index.php')) ?>">
                <img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="36" height="36">
                <span>Vitrine de Projetos</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"
                    aria-controls="menu" aria-expanded="false" aria-label="Abrir menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menu">
                <ul class="navbar-nav ms-auto">
                    <?php foreach (MENU_PUBLICO as $chave => [$rotulo, $link]): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $chave === $ativo ? ' active' : '' ?>"
                               <?= $chave === $ativo ? 'aria-current="page"' : '' ?>
                               href="<?= e(url($link)) ?>"><?= e($rotulo) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </nav>
</header>
<main id="conteudo" class="flex-grow-1" tabindex="-1">
    <?php
}

function pagina_fim(): void
{
    ?>
</main>
<footer class="site-footer mt-5">
    <div class="container py-4">
        <div class="row g-3">
            <div class="col-md-6">
                <p class="fw-semibold mb-1"><?= e(config('site.nome')) ?></p>
                <p class="mb-0 small"><?= e(config('site.instituicao')) ?> · <?= e(config('site.endereco')) ?></p>
            </div>
            <div class="col-md-6 text-md-end small">
                <a href="<?= e(url('privacidade.php')) ?>">Política de privacidade</a>
                <span aria-hidden="true"> · </span>
                <a href="<?= e(url('admin/login.php')) ?>">Área administrativa</a>
            </div>
        </div>
    </div>
</footer>
<script src="<?= e(asset('vendor/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/site.js')) ?>"></script>
</body>
</html>
    <?php
}

// ---------------------------------------------------------------------------
// Área administrativa
// ---------------------------------------------------------------------------

/**
 * Menu do painel: [rótulo, link, permissão necessária].
 * Itens com 'itens' viram um submenu (dropdown).
 */
function menu_admin(): array
{
    return [
        'painel'       => ['Painel', 'admin/index.php', null],
        'trabalhos'    => ['Trabalhos', 'admin/trabalhos.php', 'trabalhos.editar'],
        'autores'      => ['Autores', 'admin/cadastro.php?entidade=autores', 'pessoas.editar'],
        'orientadores' => ['Orientadores', 'admin/cadastro.php?entidade=orientadores', 'pessoas.editar'],
        'edicoes'      => ['Edições', 'admin/cadastro.php?entidade=edicoes', 'cadastros.gerenciar'],
        'cadastros'    => ['Cadastros', null, 'cadastros.gerenciar', [
            'areas'        => ['Áreas do conhecimento', 'admin/cadastro.php?entidade=areas'],
            'subareas'     => ['Subáreas', 'admin/cadastro.php?entidade=subareas'],
            'instituicoes' => ['Instituições', 'admin/cadastro.php?entidade=instituicoes'],
            'cursos'       => ['Cursos', 'admin/cadastro.php?entidade=cursos'],
            'ucs'          => ['Unidades curriculares', 'admin/cadastro.php?entidade=ucs'],
        ]],
        'usuarios'     => ['Usuários', 'admin/usuarios.php', 'usuarios.gerenciar'],
    ];
}

function admin_inicio(string $titulo, string $ativo = ''): void
{
    $usuario = usuario_atual();
    cabecalho_html($titulo . ' – Administração');
    ?>
<body class="admin">
<a class="visually-hidden-focusable btn btn-light position-absolute m-2" href="#conteudo">Pular para o conteúdo</a>
<nav class="navbar navbar-expand-lg navbar-dark site-header" aria-label="Menu administrativo">
    <div class="container-fluid admin-conteudo">
        <a class="navbar-brand" href="<?= e(url('admin/index.php')) ?>">Vitrine · Admin</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu-admin"
                aria-controls="menu-admin" aria-expanded="false" aria-label="Abrir menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu-admin">
            <ul class="navbar-nav me-auto">
                <?php foreach (menu_admin() as $chave => $item): ?>
                    <?php [$rotulo, $link, $permissao] = $item; $subitens = $item[3] ?? null; ?>
                    <?php if ($permissao !== null && !pode($permissao)) continue; ?>
                    <?php if ($subitens): $dentro = array_key_exists($ativo, $subitens); ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle<?= $dentro ? ' active' : '' ?>" href="#" role="button"
                               data-bs-toggle="dropdown" aria-expanded="false"><?= e($rotulo) ?></a>
                            <ul class="dropdown-menu">
                                <?php foreach ($subitens as $sub => [$sub_rotulo, $sub_link]): ?>
                                    <li><a class="dropdown-item<?= $sub === $ativo ? ' active' : '' ?>"
                                           <?= $sub === $ativo ? 'aria-current="page"' : '' ?>
                                           href="<?= e(url($sub_link)) ?>"><?= e($sub_rotulo) ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $chave === $ativo ? ' active' : '' ?>"
                               <?= $chave === $ativo ? 'aria-current="page"' : '' ?>
                               href="<?= e(url($link)) ?>"><?= e($rotulo) ?></a>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <?= e($usuario['nome']) ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><span class="dropdown-item-text small text-body-secondary">
                            Perfil: <?= $usuario['perfil'] === 'admin' ? 'Administrador' : 'Editor' ?></span></li>
                        <li><a class="dropdown-item" href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">Ver site</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="post" action="<?= e(url('admin/logout.php')) ?>" class="m-0">
                                <?= campo_csrf() ?>
                                <button class="dropdown-item" type="submit">Sair</button>
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>
<main id="conteudo" class="container-fluid admin-conteudo py-4" tabindex="-1">
    <?php foreach (flashes() as $f): ?>
        <div class="alert alert-<?= e($f['tipo']) ?> alert-dismissible fade show" role="alert">
            <?= e($f['mensagem']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    <?php endforeach; ?>
    <?php
}

function admin_fim(): void
{
    ?>
</main>
<script src="<?= e(asset('vendor/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/admin.js')) ?>"></script>
</body>
</html>
    <?php
}

/**
 * Cartão de trabalho usado na página inicial e na vitrine.
 * O título é o link principal; "stretched-link" torna o cartão inteiro clicável.
 */
function cartao_trabalho(array $t, bool $mostrar_destaque = true): void
{
    $link = url('trabalho.php', ['id' => $t['id']]);
    ?>
    <div class="col">
        <article class="card h-100 card-trabalho">
            <?php if ($t['capa']): ?>
                <img src="<?= e(upload_url($t['capa'])) ?>" class="card-img-top" alt="" loading="lazy" width="640" height="360">
            <?php else: ?>
                <div class="card-img-top capa-vazia" aria-hidden="true"><span><?= e($t['area']) ?></span></div>
            <?php endif; ?>
            <div class="card-body d-flex flex-column">
                <p class="mb-2 d-flex flex-wrap gap-1">
                    <span class="badge badge-area"><?= e($t['area']) ?></span>
                    <?php if ($mostrar_destaque && $t['destaque']): ?><span class="badge badge-destaque">★ Destaque</span><?php endif; ?>
                </p>
                <h3 class="card-title mb-1">
                    <a href="<?= e($link) ?>" class="stretched-link"><?= e($t['titulo']) ?></a>
                </h3>
                <p class="autores mb-2"><?= e($t['autores'] ?? '') ?></p>
                <p class="card-text flex-grow-1"><?= e(resumir($t['resumo'], 140)) ?></p>
                <span class="ver-mais" aria-hidden="true">Ver detalhes →</span>
            </div>
        </article>
    </div>
    <?php
}
