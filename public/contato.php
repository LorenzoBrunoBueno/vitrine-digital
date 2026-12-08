<?php
/** Contato — dados vêm de app/config.php (site.*). */
require __DIR__ . '/../app/bootstrap.php';
pagina_inicio('Contato', 'contato');
?>
<div class="container mt-4" style="max-width: 860px">
    <h1 class="h2">Contato</h1>
    <p>Dúvidas sobre a mostra ou sobre algum trabalho publicado? Fale com a organização.</p>
    <dl class="row">
        <dt class="col-sm-3">Instituição</dt><dd class="col-sm-9"><?= e(config('site.instituicao')) ?></dd>
        <dt class="col-sm-3">Endereço</dt><dd class="col-sm-9"><?= e(config('site.endereco')) ?></dd>
        <dt class="col-sm-3">E-mail</dt><dd class="col-sm-9"><a href="mailto:<?= e(config('site.email')) ?>"><?= e(config('site.email')) ?></a></dd>
        <dt class="col-sm-3">Telefone</dt><dd class="col-sm-9"><?= e(config('site.telefone')) ?></dd>
    </dl>
</div>
<?php pagina_fim();
