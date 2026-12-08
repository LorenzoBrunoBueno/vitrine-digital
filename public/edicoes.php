<?php
/** Edições da mostra (RF45, RF46). */
require __DIR__ . '/../app/bootstrap.php';

$edicoes = edicoes_com_contagem();
pagina_inicio('Edições', 'edicoes');
?>
<section class="cabecalho-pagina py-4">
    <div class="container">
        <h1 class="h2 mb-1">Edições da mostra</h1>
        <p class="mb-0 text-body-secondary">Selecione uma edição para consultar os trabalhos apresentados.</p>
    </div>
</section>

<div class="container mt-4">
    <?php if (!$edicoes): ?>
        <div class="estado-vazio"><p class="mb-0">Nenhuma edição cadastrada ainda.</p></div>
    <?php endif; ?>
    <ul class="list-unstyled d-grid gap-3 mb-0">
        <?php foreach ($edicoes as $ed): $total = (int) $ed['total']; ?>
            <li class="edicao-item<?= $ed['atual'] ? ' atual' : '' ?>">
                <span class="ano" aria-hidden="true"><?= (int) $ed['ano'] ?></span>
                <div class="info">
                    <?php if ($ed['atual']): ?><span class="badge badge-destaque mb-1">Edição atual</span><?php endif; ?>
                    <h2 class="h5 mb-1"><?= e($ed['nome']) ?></h2>
                    <?php if ($ed['descricao']): ?><p class="mb-1"><?= e($ed['descricao']) ?></p><?php endif; ?>
                    <p class="small text-body-secondary mb-0"><?= $total ?> trabalho<?= $total === 1 ? '' : 's' ?> publicado<?= $total === 1 ? '' : 's' ?></p>
                </div>
                <a class="btn btn-primary" href="<?= e(url('vitrine.php', ['edicao' => $ed['id']])) ?>">
                    Ver trabalhos<span class="visually-hidden"> da <?= e($ed['nome']) ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
<?php pagina_fim();
