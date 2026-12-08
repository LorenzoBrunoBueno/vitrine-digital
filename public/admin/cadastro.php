<?php
/**
 * Cadastros simples: listagem, inclusão, edição e exclusão.
 * A entidade vem de ?entidade=... e é definida em app/repo/cadastros.php.
 */
require __DIR__ . '/../../app/bootstrap.php';
require APP_DIR . '/repo/cadastros.php';

$entidades = entidades_cadastro();
$chave = (string) ($_GET['entidade'] ?? '');
$def = $entidades[$chave] ?? null;
if (!$def) {
    nao_encontrado();
}
exigir_permissao($def['permissao']);

$tabela = $def['tabela'];
$id = param_int('id');
$acao = $_GET['acao'] ?? ($id ? 'editar' : 'listar');
$erros = [];
$valores = null;

// ---------------- Gravação e exclusão ----------------
if (metodo_post()) {
    verificar_csrf();
    if (($_POST['acao'] ?? '') === 'excluir') {
        exigir_permissao($def['permissao_excluir']);
        try {
            consulta("DELETE FROM $tabela WHERE id = ?", [param_int('id', $_POST)]);
            flash('success', ucfirst($def['singular']) . ' excluído(a).');
        } catch (PDOException $e) {
            if (!erro_registro_em_uso($e)) throw $e;
            flash('danger', 'Não é possível excluir: este registro está vinculado a trabalhos ou a outros cadastros.');
        }
        redirecionar('admin/cadastro.php', ['entidade' => $chave]);
    }

    [$valores, $erros] = validar_cadastro($def, $_POST);
    if (!$erros) {
        try {
            salvar_cadastro($def, $id, $valores);
            flash('success', ucfirst($def['singular']) . ' salvo(a).');
            redirecionar('admin/cadastro.php', ['entidade' => $chave]);
        } catch (PDOException $e) {
            if (!erro_duplicado($e)) throw $e;
            $erros[] = 'Já existe um registro com esses dados.';
        }
    }
    $acao = $id ? 'editar' : 'novo';
}

// ---------------- Formulário ----------------
if ($acao === 'novo' || $acao === 'editar') {
    if ($valores === null) {
        $valores = $id ? buscar_um("SELECT * FROM $tabela WHERE id = ?", [$id]) : [];
        if ($id && !$valores) nao_encontrado();
    }
    admin_inicio($def['titulo'], $chave);
    ?>
    <h1 class="h3 mb-3"><?= $id ? 'Editar' : 'Novo(a)' ?> <?= e($def['singular']) ?></h1>
    <?php if ($erros): ?>
        <div class="alert alert-danger" role="alert" id="erros" tabindex="-1"><ul class="mb-0"><?php foreach ($erros as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" class="card" style="max-width: 720px"><div class="card-body">
        <?= campo_csrf() ?>
        <?php foreach ($def['campos'] as $nome => $c): $val = $valores[$nome] ?? null; $obr = !empty($c['obrigatorio']); ?>
            <div class="mb-3">
                <?php if ($c['tipo'] === 'checkbox'): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="<?= $nome ?>" name="<?= $nome ?>" value="1" <?= $val ? 'checked' : '' ?>>
                        <label class="form-check-label" for="<?= $nome ?>"><?= e($c['rotulo']) ?></label>
                    </div>
                <?php else: ?>
                    <label class="form-label" for="<?= $nome ?>"><?= e($c['rotulo']) ?><?= $obr ? ' <span class="text-danger">*</span>' : '' ?></label>
                    <?php if ($c['tipo'] === 'textarea'): ?>
                        <textarea class="form-control" id="<?= $nome ?>" name="<?= $nome ?>" rows="4" maxlength="<?= $c['max'] ?? '' ?>" <?= $obr ? 'required' : '' ?>><?= e($val) ?></textarea>
                    <?php elseif ($c['tipo'] === 'select'): ?>
                        <select class="form-select" id="<?= $nome ?>" name="<?= $nome ?>" <?= $obr ? 'required' : '' ?>>
                            <option value="">Selecione…</option>
                            <?php foreach (opcoes_campo($c) as $op_id => $op_nome): ?>
                                <option value="<?= $op_id ?>" <?= (string) $op_id === (string) $val ? 'selected' : '' ?>><?= e($op_nome) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else:
                        $tipo_html = ['numero' => 'number', 'email' => 'email'][$c['tipo']] ?? 'text'; ?>
                        <input class="form-control" type="<?= $tipo_html ?>" id="<?= $nome ?>" name="<?= $nome ?>" value="<?= e($val) ?>"
                               <?= isset($c['max']) ? 'maxlength="' . $c['max'] . '"' : '' ?>
                               <?= $c['tipo'] === 'uf' ? 'maxlength="2" pattern="[A-Za-z]{2}" style="max-width:6rem"' : '' ?>
                               <?= isset($c['min']) ? 'min="' . $c['min'] . '"' : '' ?> <?= isset($c['max_valor']) ? 'max="' . $c['max_valor'] . '"' : '' ?>
                               <?= $obr ? 'required' : '' ?>>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <div class="d-flex gap-2">
            <button class="btn btn-primary" type="submit">Salvar</button>
            <a class="btn btn-outline-secondary" href="<?= e(url('admin/cadastro.php', ['entidade' => $chave])) ?>">Cancelar</a>
        </div>
    </div></form>
    <?php
    admin_fim();
    exit;
}

// ---------------- Listagem ----------------
$q = param_texto('q', null, 100);
$where = $q !== '' ? ' WHERE nome LIKE ?' : '';
$params = $q !== '' ? [like($q)] : [];
$total = (int) buscar_valor("SELECT COUNT(*) FROM $tabela$where", $params);
$por_pagina = 30;
$paginas = max(1, (int) ceil($total / $por_pagina));
$pagina = min(max(1, param_int('pagina') ?? 1), $paginas);
$linhas = buscar_todos("SELECT * FROM $tabela$where ORDER BY {$def['ordem']} LIMIT $por_pagina OFFSET " . (($pagina - 1) * $por_pagina), $params);

$colunas = array_filter($def['campos'], fn($c) => ($c['lista'] ?? true));
$rotulos_select = [];
foreach ($colunas as $nome => $c) {
    if ($c['tipo'] === 'select') $rotulos_select[$nome] = opcoes_campo($c);
}

admin_inicio($def['titulo'], $chave);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0"><?= e($def['titulo']) ?></h1>
    <a class="btn btn-primary" href="<?= e(url('admin/cadastro.php', ['entidade' => $chave, 'acao' => 'novo'])) ?>">+ Novo(a) <?= e($def['singular']) ?></a>
</div>
<form class="row g-2 mb-3" method="get" role="search" style="max-width: 560px">
    <input type="hidden" name="entidade" value="<?= e($chave) ?>">
    <div class="col"><label class="visually-hidden" for="q">Pesquisar por nome</label>
        <input class="form-control" type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Pesquisar por nome"></div>
    <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Pesquisar</button></div>
</form>
<div class="table-responsive bg-white rounded shadow-sm">
    <table class="table table-hover mb-0">
        <thead><tr>
            <?php foreach ($colunas as $c): ?><th scope="col"><?= e(preg_replace('/\s*\(.*\)$/', '', $c['rotulo'])) ?></th><?php endforeach; ?>
            <th scope="col" class="text-end">Ações</th>
        </tr></thead>
        <tbody>
        <?php if (!$linhas): ?><tr><td colspan="<?= count($colunas) + 1 ?>" class="text-center py-4">Nenhum registro.</td></tr><?php endif; ?>
        <?php foreach ($linhas as $l): ?>
            <tr>
                <?php foreach ($colunas as $nome => $c): ?>
                    <td><?php
                        if ($c['tipo'] === 'checkbox') echo $l[$nome] ? '<span class="badge text-bg-warning">Sim</span>' : '';
                        elseif ($c['tipo'] === 'select') echo e($rotulos_select[$nome][$l[$nome]] ?? '');
                        else echo e($l[$nome]);
                    ?></td>
                <?php endforeach; ?>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/cadastro.php', ['entidade' => $chave, 'id' => $l['id']])) ?>">Editar</a>
                    <?php if (pode($def['permissao_excluir'])): ?>
                        <form method="post" class="d-inline" data-confirmar="Excluir “<?= e($l['nome']) ?>”?">
                            <?= campo_csrf() ?>
                            <input type="hidden" name="acao" value="excluir">
                            <input type="hidden" name="id" value="<?= $l['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit">Excluir</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="mt-3"><?= paginacao($pagina, $paginas, 'admin/cadastro.php', ['entidade' => $chave, 'q' => $q]) ?></div>
<?php admin_fim();
