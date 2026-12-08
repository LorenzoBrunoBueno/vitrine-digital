<?php
/** Edições da mostra (RF45, RF46). */
require __DIR__ . '/../app/bootstrap.php';

$edicoes = edicoes_com_contagem();
pagina_inicio('Edições', 'edicoes');
?>
<div class="container mt-4">
    <h1 class="h2">Edições da mostra</h1>
    <p>Selecione uma edição para consultar os trabalhos apresentados.</p>
    <?php if (!$edicoes): ?>
        <div class="alert alert-info">Nenhuma edição cadastrada ainda.</div>
    <?php endif; ?>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
        <?php foreach ($edicoes as $ed): ?>
            <div class="col">
                <div class="card h-100 area-card">
                    <div class="card-body d-flex flex-column">
                        <h2 class="h5 card-title">
                            <?= e($ed['nome']) ?>
                            <?php if ($ed['atual']): ?><span class="badge text-bg-warning ms-1">Edição atual</span><?php endif; ?>
                        </h2>
                        <p class="small text-body-secondary mb-2">Ano: <?= (int) $ed['ano'] ?> · <?= (int) $ed['total'] ?> trabalho<?= $ed['total'] == 1 ? '' : 's' ?></p>
                        <p class="flex-grow-1"><?= e($ed['descricao']) ?></p>
                        <a class="btn btn-primary stretched-link" href="<?= e(url('vitrine.php', ['edicao' => $ed['id']])) ?>">
                            Ver trabalhos<span class="visually-hidden"> da <?= e($ed['nome']) ?></span>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php pagina_fim();
