<?php
/** Lista de trabalhos no admin, com troca rápida de situação e exclusão (RF32–RF35, RN09). */
require __DIR__ . '/../../app/bootstrap.php';
require APP_DIR . '/repo/trabalhos_admin.php';
exigir_permissao('trabalhos.editar');

if (metodo_post()) {
    verificar_csrf();
    $id = param_int('id', $_POST);
    $acao = $_POST['acao'] ?? '';
    if ($id && $acao === 'excluir') {
        exigir_permissao('trabalhos.excluir'); // RN09: só administradores excluem
        excluir_trabalho($id)
            ? flash('success', 'Trabalho excluído.')
            : flash('warning', 'Trabalho não encontrado.');
    } elseif ($id && $acao === 'status') {
        alterar_status($id, (string) ($_POST['status'] ?? ''))
            ? flash('success', 'Situação atualizada.')
            : flash('warning', 'Não foi possível alterar a situação.');
    }
    // Volta para a mesma listagem (mantendo filtros)
    $voltar = $_POST['voltar'] ?? '';
    parse_str(is_string($voltar) ? $voltar : '', $params);
    redirecionar('admin/trabalhos.php', array_intersect_key($params, array_flip(['status', 'edicao', 'q', 'pagina'])));
}

$filtros = [
    'status'    => param_texto('status', null, 20),
    'edicao_id' => param_int('edicao'),
    'q'         => param_texto('q', null, 100),
];
$res = listar_trabalhos_admin($filtros, param_int('pagina') ?? 1);
$edicoes = edicoes_todas();
$params_url = ['status' => $filtros['status'], 'edicao' => $filtros['edicao_id'], 'q' => $filtros['q']];
$query_atual = http_build_query(array_filter($params_url + ['pagina' => $res['pagina'] > 1 ? $res['pagina'] : null]));
$cores = ['publicado' => 'success', 'rascunho' => 'secondary', 'arquivado' => 'dark'];

admin_inicio('Trabalhos', 'trabalhos');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0">Trabalhos</h1>
    <a class="btn btn-primary" href="<?= e(url('admin/trabalho_form.php')) ?>">+ Novo trabalho</a>
</div>

<form class="row g-2 mb-3" method="get" role="search">
    <div class="col-md-5">
        <label class="visually-hidden" for="q">Pesquisar</label>
        <input class="form-control" type="search" id="q" name="q" value="<?= e($filtros['q']) ?>" placeholder="Título ou autor">
    </div>
    <div class="col-md-3">
        <label class="visually-hidden" for="edicao">Edição</label>
        <select class="form-select" id="edicao" name="edicao">
            <option value="">Todas as edições</option>
            <?php foreach ($edicoes as $ed): ?>
                <option value="<?= $ed['id'] ?>" <?= (int) $ed['id'] === $filtros['edicao_id'] ? 'selected' : '' ?>><?= e($ed['nome']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <label class="visually-hidden" for="status">Situação</label>
        <select class="form-select" id="status" name="status">
            <option value="">Todas as situações</option>
            <?php foreach (STATUS_VALIDOS as $s): ?>
                <option value="<?= $s ?>" <?= $s === $filtros['status'] ? 'selected' : '' ?>><?= rotulo_status($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit">Filtrar</button></div>
</form>

<p class="small text-body-secondary"><?= $res['total'] ?> trabalho(s)</p>

<?php
/** Formulário de troca rápida de situação (usado na tabela e nos cartões). */
function form_status(array $t, string $prefixo, string $query_atual, array $cores): void
{
    ?>
    <form method="post" class="d-flex gap-1 align-items-center">
        <?= campo_csrf() ?>
        <input type="hidden" name="acao" value="status">
        <input type="hidden" name="id" value="<?= $t['id'] ?>">
        <input type="hidden" name="voltar" value="<?= e($query_atual) ?>">
        <label class="visually-hidden" for="<?= $prefixo . $t['id'] ?>">Situação de <?= e($t['titulo']) ?></label>
        <select class="form-select form-select-sm border-<?= $cores[$t['status']] ?>" id="<?= $prefixo . $t['id'] ?>" name="status" data-autoenvio>
            <?php foreach (STATUS_VALIDOS as $s): ?>
                <option value="<?= $s ?>" <?= $s === $t['status'] ? 'selected' : '' ?>><?= rotulo_status($s) ?></option>
            <?php endforeach; ?>
        </select>
        <noscript><button class="btn btn-sm btn-outline-secondary">OK</button></noscript>
    </form>
    <?php
}

/** Botões Ver / Editar / Excluir. */
function acoes_trabalho(array $t, string $query_atual): void
{
    ?>
    <?php if ($t['status'] === 'publicado'): ?>
        <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('trabalho.php', ['id' => $t['id']])) ?>" target="_blank" rel="noopener">Ver</a>
    <?php endif; ?>
    <a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/trabalho_form.php', ['id' => $t['id']])) ?>">Editar</a>
    <?php if (pode('trabalhos.excluir')): ?>
        <form method="post" class="d-inline" data-confirmar="Excluir definitivamente “<?= e($t['titulo']) ?>” e todos os seus arquivos?">
            <?= campo_csrf() ?>
            <input type="hidden" name="acao" value="excluir">
            <input type="hidden" name="id" value="<?= $t['id'] ?>">
            <input type="hidden" name="voltar" value="<?= e($query_atual) ?>">
            <button class="btn btn-sm btn-outline-danger" type="submit">Excluir</button>
        </form>
    <?php endif; ?>
    <?php
}
?>

<?php if (!$res['itens']): ?>
    <div class="estado-vazio">Nenhum trabalho encontrado.</div>
<?php endif; ?>

<!-- Celular: cartões -->
<ul class="list-unstyled d-md-none d-grid gap-2">
    <?php foreach ($res['itens'] as $t): ?>
        <li class="card"><div class="card-body">
            <a class="link-titulo d-block" href="<?= e(url('admin/trabalho_form.php', ['id' => $t['id']])) ?>"><?= e($t['titulo']) ?></a>
            <div class="small text-body-secondary mb-2"><?= e($t['autores']) ?></div>
            <div class="small mb-2"><?= e($t['edicao']) ?> · <?= e($t['area']) ?><?= $t['destaque'] ? ' · <span class="badge badge-destaque">★ Destaque</span>' : '' ?></div>
            <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                <div><?php form_status($t, 'stm', $query_atual, $cores); ?></div>
                <div class="d-flex gap-1"><?php acoes_trabalho($t, $query_atual); ?></div>
            </div>
        </div></li>
    <?php endforeach; ?>
</ul>


<div class="table-responsive bg-white rounded shadow-sm d-none d-md-block">
    <table class="table table-hover mb-0">
        <thead><tr>
            <th scope="col">Título</th><th scope="col">Edição / Área</th><th scope="col">Situação</th>
            <th scope="col">Atualizado</th><th scope="col" class="text-end">Ações</th>
        </tr></thead>
        <tbody>
        <?php foreach ($res['itens'] as $t): ?>
            <tr>
                <td>
                    <a class="link-titulo" href="<?= e(url('admin/trabalho_form.php', ['id' => $t['id']])) ?>"><?= e($t['titulo']) ?></a>
                    <?= $t['destaque'] ? '<span class="badge badge-destaque ms-1">★ Destaque</span>' : '' ?>
                    <div class="small text-body-secondary"><?= e($t['autores']) ?></div>
                </td>
                <td class="small"><?= e($t['edicao']) ?><br><?= e($t['area']) ?></td>
                <td><?php form_status($t, 'st', $query_atual, $cores); ?></td>
                <td class="small text-nowrap"><?= e(date('d/m/Y H:i', strtotime($t['atualizado_em']))) ?></td>
                <td class="text-end text-nowrap"><?php acoes_trabalho($t, $query_atual); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="mt-3"><?= paginacao($res['pagina'], $res['paginas'], 'admin/trabalhos.php', $params_url) ?></div>
<?php admin_fim();
