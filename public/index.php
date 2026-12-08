<?php
/** Página inicial (RF01–RF07, CA01). */
require __DIR__ . '/../app/bootstrap.php';

$edicao = edicao_padrao();
$edicao_id = $edicao['id'] ?? null;
$areas = areas_com_contagem($edicao_id);
$destaques = trabalhos_destaque($edicao_id);
$total_edicao = total_publicados($edicao_id);
$total_geral = total_publicados();
$areas_com_trabalhos = count(array_filter($areas, fn($a) => $a['total'] > 0));

function plural(int $n, string $singular, string $plural): string
{
    return $n === 1 ? $singular : $plural;
}

pagina_inicio('', 'inicio');
?>
<section class="hero">
    <div class="container">
        <p class="sobretitulo mb-2">
            <?= e(config('site.instituicao')) ?><?= $edicao ? ' · ' . e($edicao['nome']) : '' ?>
        </p>
        <h1 class="display-5 mb-3"><?= e(config('site.nome')) ?></h1>
        <p class="lead mb-4">
            <?= e($edicao['descricao'] ?? '') ?>
            Conheça os projetos desenvolvidos por estudantes e professores: pesquise por área, autor ou
            palavra-chave e acesse resumos, imagens, vídeos e documentos de cada trabalho.
        </p>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-destaque btn-lg" href="<?= e(url('vitrine.php')) ?>">Acessar a vitrine de trabalhos</a>
            <a class="btn btn-outline-light btn-lg" href="<?= e(url('sobre.php')) ?>">Sobre o evento</a>
        </div>
    </div>
</section>

<section class="container faixa-indicadores" aria-label="Números da mostra">
    <div class="row g-3">
        <div class="col-md-4">
            <div class="indicador-hero">
                <span class="valor"><?= $total_edicao ?></span>
                <span class="rotulo"><?= plural($total_edicao, 'trabalho publicado', 'trabalhos publicados') ?><br>
                    <?= $edicao ? 'na ' . e($edicao['nome']) : 'nesta edição' ?></span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="indicador-hero">
                <span class="valor"><?= $areas_com_trabalhos ?></span>
                <span class="rotulo"><?= plural($areas_com_trabalhos, 'área do conhecimento', 'áreas do conhecimento') ?><br>com trabalhos nesta edição</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="indicador-hero">
                <span class="valor"><?= $total_geral ?></span>
                <span class="rotulo"><?= plural($total_geral, 'trabalho publicado', 'trabalhos publicados') ?><br>em todas as edições</span>
            </div>
        </div>
    </div>
</section>

<section class="container mt-5" aria-labelledby="titulo-areas">
    <div class="secao-titulo">
        <h2 id="titulo-areas" class="h3">Áreas do conhecimento</h2>
    </div>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
        <?php foreach ($areas as $a): ?>
            <div class="col">
                <a class="area-card" href="<?= e(url('vitrine.php', ['edicao' => $edicao_id, 'area' => $a['id']])) ?>">
                    <span class="nome"><?= e($a['nome']) ?></span>
                    <span class="descricao"><?= e($a['descricao']) ?></span>
                    <span class="rodape">
                        <span><?= (int) $a['total'] ?> <?= plural((int) $a['total'], 'trabalho', 'trabalhos') ?></span>
                        <span class="seta" aria-hidden="true">→</span>
                    </span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php if ($destaques): ?>
<section class="container mt-5" aria-labelledby="titulo-destaques">
    <div class="secao-titulo">
        <h2 id="titulo-destaques" class="h3">Trabalhos em destaque</h2>
        <a href="<?= e(url('vitrine.php')) ?>" class="fw-semibold text-nowrap">Ver todos →</a>
    </div>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
        <?php foreach ($destaques as $t) cartao_trabalho($t, false); ?>
    </div>
</section>
<?php endif; ?>
<?php pagina_fim();
