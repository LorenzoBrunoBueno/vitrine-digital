<?php
/** Sobre o evento. Texto provisório: substituir pelo conteúdo oficial da instituição. */
require __DIR__ . '/../app/bootstrap.php';
pagina_inicio('Sobre o Evento', 'sobre');
?>
<div class="container mt-4" style="max-width: 860px">
    <h1 class="h2">Sobre o evento</h1>
    <p class="lead">A <?= e(config('site.nome')) ?> reúne os projetos desenvolvidos por estudantes e professores da <?= e(config('site.instituicao')) ?>.</p>
    <h2 class="h4 mt-4">Objetivos</h2>
    <ul>
        <li>Divulgar a produção acadêmica dos cursos da instituição.</li>
        <li>Valorizar o trabalho de estudantes e professores orientadores.</li>
        <li>Aproximar a comunidade, empresas e futuros estudantes dos projetos desenvolvidos.</li>
        <li>Preservar o histórico das edições anteriores da mostra.</li>
    </ul>
    <h2 class="h4 mt-4">Como consultar os trabalhos</h2>
    <p>Na <a href="<?= e(url('vitrine.php')) ?>">vitrine de trabalhos</a> é possível filtrar por área do conhecimento,
       escolher a edição e pesquisar por título, autor, orientador, instituição, curso ou palavra-chave.</p>
</div>
<?php pagina_fim();
