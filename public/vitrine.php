<?php
/** Vitrine de trabalhos: listagem, filtros e pesquisa (RF08–RF18, RF45, RF47, CA02–CA05). */
require __DIR__ . '/../app/bootstrap.php';

$edicoes = edicoes_todas();
$edicao = ($id = param_int('edicao')) ? edicao_por_id($id) : null;
$edicao ??= edicao_padrao();
$edicao_id = $edicao['id'] ?? null;

$area_id = param_int('area');
$q = param_texto('q', null, 100);

$areas = areas_com_contagem($edicao_id);
$area_atual = null;
foreach ($areas as $a) {
    if ((int) $a['id'] === $area_id) {
        $area_atual = $a;
    }
}
if (!$area_atual) {
    $area_id = null;
}

$resultado = buscar_trabalhos(['edicao_id' => $edicao_id, 'area_id' => $area_id, 'q' => $q], param_int('pagina') ?? 1);
$filtros_url = ['edicao' => $edicao_id, 'area' => $area_id, 'q' => $q];
$tem_filtro = $area_id || $q !== '';
$total_edicao = array_sum(array_column($areas, 'total'));

pagina_inicio('Vitrine de Trabalhos', 'vitrine');
?>
<section class="bg-body-tertiary border-bottom py-4">
    <div class="container">
        <h1 class="h2 mb-1">Vitrine de Trabalhos</h1>
        <?php if ($edicao): ?>
            <p class="mb-3">Edição: <span class="badge fs-6 text-bg-warning"><?= e($edicao['nome']) ?></span></p>
        <?php endif; ?>

        <form method="get" action="<?= e(url('vitrine.php')) ?>" class="row g-2 align-items-end" role="search">
            <?php if ($area_id): ?><input type="hidden" name="area" value="<?= $area_id ?>"><?php endif; ?>
            <div class="col-md-3">
                <label for="edicao" class="form-label small mb-1">Edição</label>
                <select id="edicao" name="edicao" class="form-select" data-autoenvio>
                    <?php foreach ($edicoes as $ed): ?>
                        <option value="<?= $ed['id'] ?>" <?= (int) $ed['id'] === $edicao_id ? 'selected' : '' ?>><?= e($ed['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-7">
                <label for="q" class="form-label small mb-1">Pesquisar</label>
                <input type="search" id="q" name="q" class="form-control" value="<?= e($q) ?>"
                       placeholder="Título, autor, orientador, instituição, curso ou palavra-chave" maxlength="100">
            </div>
            <div class="col-md-2 d-grid">
                <button class="btn btn-primary" type="submit">Pesquisar</button>
            </div>
        </form>
    </div>
</section>

<div class="container mt-4">
    <nav aria-label="Filtrar por área do conhecimento">
        <ul class="nav nav-pills abas-areas flex-wrap gap-1 mb-3">
            <li class="nav-item">
                <a class="nav-link<?= !$area_id ? ' active' : '' ?>" <?= !$area_id ? 'aria-current="true"' : '' ?>
                   href="<?= e(url('vitrine.php', ['edicao' => $edicao_id, 'q' => $q])) ?>">
                    Todas <span class="badge text-bg-light"><?= $total_edicao ?></span>
                </a>
            </li>
            <?php foreach ($areas as $a): ?>
                <li class="nav-item">
                    <a class="nav-link<?= (int) $a['id'] === $area_id ? ' active' : '' ?>"
                       <?= (int) $a['id'] === $area_id ? 'aria-current="true"' : '' ?>
                       href="<?= e(url('vitrine.php', ['edicao' => $edicao_id, 'area' => $a['id'], 'q' => $q])) ?>">
                        <?= e($a['nome']) ?> <span class="badge text-bg-light"><?= (int) $a['total'] ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2" aria-live="polite">
        <p class="mb-0">
            <strong><?= $resultado['total'] ?></strong> trabalho<?= $resultado['total'] == 1 ? '' : 's' ?> encontrado<?= $resultado['total'] == 1 ? '' : 's' ?>
            <?php if ($area_atual): ?> em <strong><?= e($area_atual['nome']) ?></strong><?php endif; ?>
            <?php if ($q !== ''): ?> para “<strong><?= e($q) ?></strong>”<?php endif; ?>
        </p>
        <?php if ($tem_filtro): ?>
            <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('vitrine.php', ['edicao' => $edicao_id])) ?>">Limpar filtros</a>
        <?php endif; ?>
    </div>

    <?php if (!$resultado['itens']): ?>
        <div class="alert alert-info" role="status">
            Nenhum trabalho encontrado com os filtros selecionados.
            <?php if ($tem_filtro): ?>
                <a href="<?= e(url('vitrine.php', ['edicao' => $edicao_id])) ?>" class="alert-link">Ver todos os trabalhos da edição</a>.
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 mb-4">
            <?php foreach ($resultado['itens'] as $t) cartao_trabalho($t); ?>
        </div>
        <?= paginacao($resultado['pagina'], $resultado['paginas'], 'vitrine.php', $filtros_url) ?>
    <?php endif; ?>
</div>
<?php pagina_fim();
