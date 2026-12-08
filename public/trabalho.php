<?php
/** Detalhes de um trabalho publicado (RF19–RF30, CA06). */
require __DIR__ . '/../app/bootstrap.php';

$id = param_int('id');
$t = $id ? trabalho_publicado($id) : null;
if (!$t) {
    nao_encontrado(); // rascunhos e arquivados também caem aqui (RN07, RN08)
}

$local = trim(implode(' – ', array_filter([$t['cidade'], $t['uf']])));
pagina_inicio($t['titulo'], 'vitrine', resumir($t['resumo'], 160));
?>
<div class="container mt-4">
    <nav aria-label="Trilha de navegação">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>">Início</a></li>
            <li class="breadcrumb-item"><a href="<?= e(url('vitrine.php', ['edicao' => $t['edicao_id']])) ?>">Vitrine – <?= e($t['edicao']) ?></a></li>
            <li class="breadcrumb-item"><a href="<?= e(url('vitrine.php', ['edicao' => $t['edicao_id'], 'area' => $t['area_id']])) ?>"><?= e($t['area']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page">Trabalho</li>
        </ol>
    </nav>

    <article>
        <header class="mb-4">
            <p class="mb-2">
                <span class="badge badge-area"><?= e($t['area']) ?></span>
                <?php if ($t['subarea']): ?><span class="badge text-bg-secondary"><?= e($t['subarea']) ?></span><?php endif; ?>
                <span class="badge text-bg-warning"><?= e($t['edicao']) ?></span>
            </p>
            <h1 class="h2"><?= e($t['titulo']) ?></h1>
        </header>

        <div class="row g-4">
            <div class="col-lg-8">
                <section aria-labelledby="titulo-resumo" class="mb-4">
                    <h2 id="titulo-resumo" class="h4">Resumo</h2>
                    <p style="white-space: pre-line"><?= e($t['resumo']) ?></p>
                    <?php if ($t['palavras']): ?>
                        <h3 class="h6 mt-3">Palavras-chave</h3>
                        <ul class="list-inline">
                            <?php foreach ($t['palavras'] as $p): ?>
                                <li class="list-inline-item mb-1">
                                    <a class="badge palavra text-decoration-none fs-6 fw-normal"
                                       href="<?= e(url('vitrine.php', ['edicao' => $t['edicao_id'], 'q' => $p['termo']])) ?>"><?= e($p['termo']) ?></a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>

                <?php if ($t['imagens']): ?>
                <section aria-labelledby="titulo-imagens" class="mb-4">
                    <h2 id="titulo-imagens" class="h4">Imagens</h2>
                    <div class="row row-cols-2 row-cols-md-3 g-2 galeria">
                        <?php foreach ($t['imagens'] as $img): ?>
                            <div class="col">
                                <button type="button" class="btn p-0 border-0 w-100" data-bs-toggle="modal" data-bs-target="#modal-imagem"
                                        data-imagem="<?= e(upload_url($img['caminho'])) ?>" data-alt="<?= e($img['alt']) ?>"
                                        aria-label="Ampliar imagem: <?= e($img['alt']) ?>">
                                    <img src="<?= e(upload_url($img['miniatura'] ?: $img['caminho'])) ?>" alt="<?= e($img['alt']) ?>" loading="lazy">
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
                <?php endif; ?>

                <?php foreach ($t['videos'] as $v): $embed = video_embed_url($v['url']); ?>
                <section class="mb-4" aria-label="Vídeo de apresentação">
                    <h2 class="h4"><?= e($v['titulo'] ?: 'Vídeo de apresentação') ?></h2>
                    <?php if ($embed): ?>
                        <div class="ratio ratio-16x9">
                            <iframe src="<?= e($embed) ?>" title="<?= e($v['titulo'] ?: 'Vídeo de apresentação') ?>" loading="lazy"
                                    allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                        </div>
                    <?php endif; ?>
                    <p class="mt-2 mb-0"><a href="<?= e($v['url']) ?>" target="_blank" rel="noopener noreferrer">Abrir vídeo em nova aba</a></p>
                </section>
                <?php endforeach; ?>

                <?php if ($t['documentos']): ?>
                <section aria-labelledby="titulo-docs" class="mb-4">
                    <h2 id="titulo-docs" class="h4">Pôster e documentos</h2>
                    <ul class="list-group">
                        <?php foreach ($t['documentos'] as $d): $href = upload_url($d['caminho']); ?>
                            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span><?= e($d['titulo'] ?: 'Documento') ?> <small class="text-body-secondary">(PDF, <?= e(formatar_bytes((int) $d['tamanho'])) ?>)</small></span>
                                <span class="d-flex gap-2">
                                    <a class="btn btn-sm btn-outline-primary" href="<?= e($href) ?>" target="_blank" rel="noopener">Visualizar</a>
                                    <a class="btn btn-sm btn-primary" href="<?= e($href) ?>" download>Baixar</a>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
                <?php endif; ?>
            </div>

            <aside class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <h2 class="h5">Ficha do trabalho</h2>
                        <dl class="mb-0">
                            <dt>Autor<?= count($t['autores']) > 1 ? 'es' : '' ?></dt>
                            <dd><?= e(lista_nomes($t['autores'])) ?></dd>

                            <?php if ($t['orientador_responsavel']): $o = $t['orientador_responsavel']; ?>
                                <dt>Professor orientador</dt>
                                <dd><?= e($o['nome']) ?><?= $o['titulacao'] ? ' <small class="text-body-secondary">(' . e($o['titulacao']) . ')</small>' : '' ?></dd>
                            <?php endif; ?>
                            <?php if ($t['orientadores_colaboradores']): ?>
                                <dt>Professores colaboradores</dt>
                                <dd><?= e(lista_nomes($t['orientadores_colaboradores'])) ?></dd>
                            <?php endif; ?>

                            <dt>Curso</dt>
                            <dd><?= e($t['curso']) ?><br><small class="text-body-secondary">Unidade curricular: <?= e($t['uc']) ?></small></dd>

                            <?php if ($t['instituicao']): ?>
                                <dt>Instituição</dt>
                                <dd><?= e($t['instituicao']) ?><?= $local ? '<br><small class="text-body-secondary">' . e($local) . '</small>' : '' ?></dd>
                            <?php endif; ?>

                            <dt>Área do conhecimento</dt>
                            <dd><?= e($t['area']) ?><?= $t['subarea'] ? ' › ' . e($t['subarea']) : '' ?></dd>
                        </dl>
                    </div>
                </div>

                <?php if ($t['links']): ?>
                <div class="card mt-3">
                    <div class="card-body">
                        <h2 class="h5">Links externos</h2>
                        <ul class="mb-0">
                            <?php foreach ($t['links'] as $l): ?>
                                <li><a href="<?= e($l['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($l['titulo'] ?: $l['url']) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
            </aside>
        </div>
    </article>
</div>

<div class="modal fade" id="modal-imagem" tabindex="-1" aria-labelledby="modal-imagem-titulo" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h6" id="modal-imagem-titulo">Imagem</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body text-center"><img src="" alt="" class="img-fluid"></div>
        </div>
    </div>
</div>
<?php pagina_fim();
