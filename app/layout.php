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
                <span><span class="fw-bold">Vitrine</span> de Projetos</span>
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

/** Itens do menu do painel: [rótulo, link, permissão necessária]. */
function menu_admin(): array
{
    return [
        'painel'       => ['Painel', 'admin/index.php', null],
        'trabalhos'    => ['Trabalhos', 'admin/trabalhos.php', 'trabalhos.editar'],
        'autores'      => ['Autores', 'admin/cadastro.php?entidade=autores', 'pessoas.editar'],
        'orientadores' => ['Orientadores', 'admin/cadastro.php?entidade=orientadores', 'pessoas.editar'],
        'edicoes'      => ['Edições', 'admin/cadastro.php?entidade=edicoes', 'cadastros.gerenciar'],
        'areas'        => ['Áreas', 'admin/cadastro.php?entidade=areas', 'cadastros.gerenciar'],
        'subareas'     => ['Subáreas', 'admin/cadastro.php?entidade=subareas', 'cadastros.gerenciar'],
        'instituicoes' => ['Instituições', 'admin/cadastro.php?entidade=instituicoes', 'cadastros.gerenciar'],
        'cursos'       => ['Cursos', 'admin/cadastro.php?entidade=cursos', 'cadastros.gerenciar'],
        'ucs'          => ['Unidades curriculares', 'admin/cadastro.php?entidade=ucs', 'cadastros.gerenciar'],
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
    <div class="container-fluid">
        <a class="navbar-brand" href="<?= e(url('admin/index.php')) ?>">Vitrine · Administração</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu-admin"
                aria-controls="menu-admin" aria-expanded="false" aria-label="Abrir menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu-admin">
            <ul class="navbar-nav me-auto flex-wrap">
                <?php foreach (menu_admin() as $chave => [$rotulo, $link, $permissao]): ?>
                    <?php if ($permissao === null || pode($permissao)): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $chave === $ativo ? ' active' : '' ?>"
                               <?= $chave === $ativo ? 'aria-current="page"' : '' ?>
                               href="<?= e(url($link)) ?>"><?= e($rotulo) ?></a>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
            <div class="d-flex align-items-center gap-2 text-white small">
                <span><?= e($usuario['nome']) ?> (<?= e($usuario['perfil']) ?>)</span>
                <a class="btn btn-sm btn-outline-light" href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">Ver site</a>
                <form method="post" action="<?= e(url('admin/logout.php')) ?>" class="m-0">
                    <?= campo_csrf() ?>
                    <button class="btn btn-sm btn-light" type="submit">Sair</button>
                </form>
            </div>
        </div>
    </div>
</nav>
<main id="conteudo" class="container-fluid py-4" tabindex="-1">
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

/** Cartão de trabalho usado na página inicial e na vitrine. */
function cartao_trabalho(array $t): void
{
    $link = url('trabalho.php', ['id' => $t['id']]);
    ?>
    <div class="col">
        <article class="card h-100 card-trabalho">
            <?php if ($t['capa']): ?>
                <img src="<?= e(upload_url($t['capa'])) ?>" class="card-img-top" alt="<?= e($t['capa_alt'] ?: '') ?>"
                     loading="lazy" width="600" height="338">
            <?php else: ?>
                <div class="card-img-top capa-vazia" aria-hidden="true"><span><?= e($t['area']) ?></span></div>
            <?php endif; ?>
            <div class="card-body d-flex flex-column">
                <p class="mb-2">
                    <span class="badge badge-area"><?= e($t['area']) ?></span>
                    <?php if ($t['destaque']): ?><span class="badge text-bg-warning">Destaque</span><?php endif; ?>
                </p>
                <h3 class="h5 card-title"><?= e($t['titulo']) ?></h3>
                <p class="small text-body-secondary mb-2"><?= e($t['autores'] ?? '') ?></p>
                <p class="card-text small flex-grow-1"><?= e(resumir($t['resumo'], 150)) ?></p>
                <a href="<?= e($link) ?>" class="btn btn-primary mt-2 stretched-link">
                    Ver detalhes<span class="visually-hidden"> de <?= e($t['titulo']) ?></span>
                </a>
            </div>
        </article>
    </div>
    <?php
}
