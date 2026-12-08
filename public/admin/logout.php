<?php
/** Encerra a sessão. Só aceita POST com token CSRF (um link GET poderia ser forjado). */
require __DIR__ . '/../../app/bootstrap.php';

if (!metodo_post()) {
    redirecionar('admin/index.php');
}
verificar_csrf();
fazer_logout();
redirecionar('admin/login.php');
