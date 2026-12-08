<?php
/** Página inicial (RF01–RF07, CA01). */
require __DIR__ . '/../app/bootstrap.php';

$edicao = edicao_padrao();
$edicao_id = $edicao['id'] ?? null;
$areas = areas_com_contagem($edicao_id);
$destaques = trabalhos_destaque($edicao_id);
$total_edicao = total_publicados($edicao_id);
$total_geral = total_publicados();

pagina_inicio('', 'inicio');
?>
<section class="hero py-5">
    <div class="container py-lg-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <p class="text-uppercase small fw-semibold mb-2" style="color: var(--senac-laranja)">
                    <?= e(config('site.instituicao')) ?>
                </p>
                <h1 class="display-5 fw-bold"><?= e(config('site.nome')) ?></h1>
                <p class="lead mt-3">
                    Conheça os projetos desenvolvidos por estudantes e professores da
                    <?= e(config('site.instituicao')) ?>: pesquise por área, autor ou palavra-chave e
                    acesse resumos, imagens, vídeos e documentos de cada trabalho.
                </p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a class="btn btn-destaque btn-lg" href="<?= e(url('vitrine.php')) ?>">Acessar a vitrine de trabalhos</a>
                    <a class="btn btn-outline-light btn-lg" href="<?= e(url('sobre.php')) ?>">Sobre o evento</a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="row text-center g-3">
                    <div class="col-6">
                        <div class="hero-numero"><?= $total_edicao ?></div>
                        <div class="small">trabalhos publicados<br>em <?= e($edicao['nome'] ?? 'nenhuma edição') ?></div>
                    </div>
                    <div class="col-6">
                        <div class="hero-numero"><?= $total_geral ?></div>
                        <div class="small">trabalhos publicados<br>em todas as edições</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if ($edicao): ?>
<section class="container mt-5" aria-labelledby="titulo-objetivos">
    <div class="faixa-edicao p-4 rounded">
        <h2 id="titulo-objetivos" class="h4"><?= e($edicao['nome']) ?></h2>
        <p class="mb-0"><?= e($edicao['descricao'] ?: 'A mostra tem como objetivo divulgar a produção acadêmica, valorizar o trabalho dos estudantes e aproximar a comunidade dos projetos desenvolvidos na instituição.') ?></p>
    </div>
</section>
<?php endif; ?>

<section class="container mt-5" aria-labelledby="titulo-areas">
    <h2 id="titulo-areas" class="h3 mb-3">Áreas do conhecimento</h2>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
        <?php foreach ($areas as $a): ?>
            <div class="col">
                <a class="card h-100 area-card text-decoration-none" href="<?= e(url('vitrine.php', ['edicao' => $edicao_id, 'area' => $a['id']])) ?>">
                    <div class="card-body">
                        <h3 class="h6 card-title mb-1"><?= e($a['nome']) ?></h3>
                        <p class="small text-body-secondary mb-2"><?= e($a['descricao']) ?></p>
                        <span class="fw-semibold"><?= (int) $a['total'] ?> trabalho<?= $a['total'] == 1 ? '' : 's' ?></span>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php if ($destaques): ?>
<section class="container mt-5" aria-labelledby="titulo-destaques">
    <div class="d-flex justify-content-between align-items-end mb-3">
        <h2 id="titulo-destaques" class="h3 mb-0">Trabalhos em destaque</h2>
        <a href="<?= e(url('vitrine.php')) ?>">Ver todos</a>
    </div>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
        <?php foreach ($destaques as $t) cartao_trabalho($t); ?>
    </div>
</section>
<?php endif; ?>
<?php pagina_fim();
