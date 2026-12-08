<?php
/**
 * Página de erro genérica (RNF13). Espera $titulo e $mensagem definidos.
 * Funciona mesmo que o erro aconteça antes de o layout ser carregado.
 */
$titulo ??= 'Erro';
$mensagem ??= 'Ocorreu um erro.';
$esc = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

if (function_exists('pagina_inicio')) {
    try {
        pagina_inicio($titulo);
        ?>
        <div class="container py-5 text-center">
            <h1 class="h2"><?= $esc($titulo) ?></h1>
            <p class="lead"><?= $esc($mensagem) ?></p>
            <a class="btn btn-primary" href="<?= $esc(url('index.php')) ?>">Voltar à página inicial</a>
        </div>
        <?php
        pagina_fim();
        return;
    } catch (Throwable) {
        // Se o layout falhar (ex.: banco fora do ar), cai na versão simples abaixo.
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $esc($titulo) ?></title></head>
<body style="font-family: system-ui, sans-serif; text-align: center; padding: 3rem;">
    <h1><?= $esc($titulo) ?></h1>
    <p><?= $esc($mensagem) ?></p>
</body>
</html>
