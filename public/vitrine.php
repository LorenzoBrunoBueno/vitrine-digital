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
<section class="cabecalho-pagina py-4">
    <div class="container">
        <h1 class="h2 mb-1">Vitrine de Trabalhos</h1>
        <?php if ($edicao): ?>
            <p class="mb-3 text-body-secondary">
                Você está vendo a <span class="edicao-selecionada"><?= e($edicao['nome']) ?></span>
                · <?= $total_edicao ?> trabalho<?= $total_edicao == 1 ? '' : 's' ?> publicado<?= $total_edicao == 1 ? '' : 's' ?>
            </p>
        <?php endif; ?>

        <form method="get" action="<?= e(url('vitrine.php')) ?>" class="row g-2 align-items-end" role="search">
            <?php if ($area_id): ?><input type="hidden" name="area" value="<?= $area_id ?>"><?php endif; ?>
            <div class="col-md-4 col-lg-3">
                <label for="edicao" class="form-label small fw-semibold mb-1">Edição</label>
                <select id="edicao" name="edicao" class="form-select" data-autoenvio>
                    <?php foreach ($edicoes as $ed): ?>
                        <option value="<?= $ed['id'] ?>" <?= (int) $ed['id'] === $edicao_id ? 'selected' : '' ?>><?= e($ed['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col">
                <label for="q" class="form-label small fw-semibold mb-1">Pesquisar</label>
                <div class="input-group">
                    <input type="search" id="q" name="q" class="form-control" value="<?= e($q) ?>"
                           placeholder="Título, autor ou assunto" title="Pesquisa em título, autores, orientadores, instituição, curso e palavras-chave" maxlength="100">
                    <button class="btn btn-primary px-3 px-md-4" type="submit">Pesquisar</button>
                </div>
            </div>
        </form>
    </div>
</section>

<div class="container mt-4">
    <nav aria-label="Filtrar por área do conhecimento">
        <ul class="nav abas-areas mb-3">
            <li class="nav-item">
                <a class="nav-link<?= !$area_id ? ' active' : '' ?>" <?= !$area_id ? 'aria-current="true"' : '' ?>
                   href="<?= e(url('vitrine.php', ['edicao' => $edicao_id, 'q' => $q])) ?>">
                    Todas <span class="badge"><?= $total_edicao ?></span>
                </a>
            </li>
            <?php foreach ($areas as $a): ?>
                <li class="nav-item">
                    <a class="nav-link<?= (int) $a['id'] === $area_id ? ' active' : '' ?>"
                       <?= (int) $a['id'] === $area_id ? 'aria-current="true"' : '' ?>
                       href="<?= e(url('vitrine.php', ['edicao' => $edicao_id, 'area' => $a['id'], 'q' => $q])) ?>">
                        <?= e($a['nome']) ?> <span class="badge"><?= (int) $a['total'] ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <div class="d-flex flex-wrap align-items-center gap-2 mb-3" aria-live="polite">
        <p class="mb-0">
            <strong><?= $resultado['total'] ?></strong> trabalho<?= $resultado['total'] == 1 ? '' : 's' ?> encontrado<?= $resultado['total'] == 1 ? '' : 's' ?>
            <?php if ($area_atual): ?> em <strong><?= e($area_atual['nome']) ?></strong><?php endif; ?>
            <?php if ($q !== ''): ?> para “<strong><?= e($q) ?></strong>”<?php endif; ?>
        </p>
        <?php if ($tem_filtro): ?>
            <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('vitrine.php', ['edicao' => $edicao_id])) ?>"><span aria-hidden="true">✕</span> Limpar filtros</a>
        <?php endif; ?>
    </div>

    <?php if (!$resultado['itens']): ?>
        <div class="estado-vazio" role="status">
            <div class="icone" aria-hidden="true">🔎</div>
            <p class="h5 mb-2">Nenhum trabalho encontrado</p>
            <p class="text-body-secondary mb-3">Tente outro termo de pesquisa, outra área ou outra edição.</p>
            <?php if ($tem_filtro): ?>
                <a href="<?= e(url('vitrine.php', ['edicao' => $edicao_id])) ?>" class="btn btn-primary">Ver todos os trabalhos da edição</a>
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
