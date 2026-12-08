<?php
/** Política de privacidade (RNF16 – LGPD). Texto-base: revisar com a instituição. */
require __DIR__ . '/../app/bootstrap.php';
pagina_inicio('Política de Privacidade');
?>
<div class="container mt-4" style="max-width: 860px">
    <h1 class="h2">Política de privacidade</h1>
    <p>Esta vitrine segue a Lei Geral de Proteção de Dados Pessoais (Lei nº 13.709/2018).</p>
    <h2 class="h5 mt-4">Dados publicados</h2>
    <p>São exibidos publicamente apenas os dados necessários para a divulgação acadêmica dos trabalhos:
       título, resumo, nomes de autores e orientadores, curso, instituição e os materiais enviados pelos autores.
       E-mails e outros dados de contato não são exibidos.</p>
    <h2 class="h5 mt-4">Visitantes</h2>
    <p>A consulta à vitrine não exige cadastro. O site não usa cookies de rastreamento nem ferramentas de
       publicidade. Um cookie de sessão é usado somente na área administrativa.</p>
    <h2 class="h5 mt-4">Imagens</h2>
    <p>As imagens enviadas são redimensionadas e têm seus metadados (como localização GPS) removidos antes da publicação.</p>
    <h2 class="h5 mt-4">Seus direitos</h2>
    <p>Autores e orientadores podem solicitar a correção ou a remoção de seus dados pelo e-mail
       <a href="mailto:<?= e(config('site.email')) ?>"><?= e(config('site.email')) ?></a>.</p>
</div>
<?php pagina_fim();
