<?php
/** Painel com indicadores (RF41). */
require __DIR__ . '/../../app/bootstrap.php';
require APP_DIR . '/repo/trabalhos_admin.php';
exigir_login();

$ind = indicadores_painel();
$cores = ['publicado' => 'success', 'rascunho' => 'secondary', 'arquivado' => 'dark'];

admin_inicio('Painel', 'painel');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <h1 class="h3 mb-0">Painel</h1>
    <?php if (pode('trabalhos.editar')): ?>
        <a class="btn btn-primary" href="<?= e(url('admin/trabalho_form.php')) ?>">+ Novo trabalho</a>
    <?php endif; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card indicador"><div class="card-body">
            <div class="text-body-secondary small">Trabalhos cadastrados</div>
            <div class="valor"><?= $ind['total'] ?></div>
        </div></div>
    </div>
    <?php foreach ($ind['por_status'] as $status => $total): ?>
        <div class="col-sm-6 col-xl-3">
            <a class="card indicador text-decoration-none" href="<?= e(url('admin/trabalhos.php', ['status' => $status])) ?>"><div class="card-body">
                <div class="text-body-secondary small"><?= e(rotulo_status($status)) ?>s</div>
                <div class="valor text-<?= $cores[$status] ?>"><?= $total ?></div>
            </div></a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card"><div class="card-body">
            <h2 class="h5">Por edição</h2>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th scope="col">Edição</th><th scope="col" class="text-end">Publicados</th><th scope="col" class="text-end">Rascunhos</th><th scope="col" class="text-end">Arquivados</th><th scope="col" class="text-end">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($ind['por_edicao'] as $l): ?>
                        <tr>
                            <td><?= e($l['nome']) ?><?= $l['atual'] ? ' <span class="badge badge-destaque">atual</span>' : '' ?></td>
                            <td class="text-end"><?= (int) $l['publicados'] ?></td>
                            <td class="text-end"><?= (int) $l['rascunhos'] ?></td>
                            <td class="text-end"><?= (int) $l['arquivados'] ?></td>
                            <td class="text-end fw-semibold"><?= (int) $l['total'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card"><div class="card-body">
            <h2 class="h5">Atualizados recentemente</h2>
            <ul class="list-group list-group-flush">
                <?php foreach ($ind['recentes'] as $t): ?>
                    <li class="list-group-item px-0 d-flex justify-content-between gap-2">
                        <a class="link-titulo fw-normal" href="<?= e(url('admin/trabalho_form.php', ['id' => $t['id']])) ?>"><?= e(resumir($t['titulo'], 60)) ?></a>
                        <span class="badge text-bg-<?= $cores[$t['status']] ?> align-self-start"><?= e(rotulo_status($t['status'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div></div>
    </div>
</div>
<?php admin_fim();
