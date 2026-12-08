<?php
/** Login da área administrativa (RF31, RNF04). */
require __DIR__ . '/../../app/bootstrap.php';

if (usuario_atual()) {
    redirecionar('admin/index.php');
}

$erro = null;
$email = '';
if (metodo_post()) {
    verificar_csrf();
    $email = param_texto('email', $_POST, 160);
    $erro = tentar_login($email, (string) ($_POST['senha'] ?? ''));
    if ($erro === null) {
        $voltar = $_SESSION['voltar_para'] ?? null;
        unset($_SESSION['voltar_para']);
        // Só aceita voltar para páginas internas do admin (evita redirecionamento aberto)
        $base_admin = rtrim((string) config('base_url'), '/') . '/admin/';
        if (is_string($voltar) && str_starts_with($voltar, $base_admin) && !str_contains($voltar, '//')) {
            header('Location: ' . $voltar);
            exit;
        }
        redirecionar('admin/index.php');
    }
}

cabecalho_html('Entrar – Administração');
?>
<body class="admin d-flex align-items-center min-vh-100">
<main class="container" style="max-width: 420px">
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h1 class="h4 mb-1">Área administrativa</h1>
            <p class="text-body-secondary small mb-4"><?= e(config('site.nome')) ?></p>
            <?php if ($erro): ?>
                <div class="alert alert-danger" role="alert"><?= e($erro) ?></div>
            <?php endif; ?>
            <form method="post" novalidate>
                <?= campo_csrf() ?>
                <div class="mb-3">
                    <label for="email" class="form-label">E-mail</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" required autocomplete="username" autofocus>
                </div>
                <div class="mb-4">
                    <label for="senha" class="form-label">Senha</label>
                    <input type="password" class="form-control" id="senha" name="senha" required autocomplete="current-password">
                </div>
                <button class="btn btn-primary w-100" type="submit">Entrar</button>
            </form>
        </div>
    </div>
    <p class="text-center mt-3 small"><a href="<?= e(url('index.php')) ?>">← Voltar ao site</a></p>
</main>
</body>
</html>
