<?php
/** Gerenciamento de usuários (administradores e editores). Somente admin. */
require __DIR__ . '/../../app/bootstrap.php';
$eu = exigir_login();
exigir_permissao('usuarios.gerenciar');

$id = param_int('id');
$acao = $_GET['acao'] ?? ($id ? 'editar' : 'listar');
$erros = [];
$v = null;

function total_admins_ativos(?int $exceto = null): int
{
    return (int) buscar_valor("SELECT COUNT(*) FROM usuarios WHERE perfil = 'admin' AND ativo = 1 AND id <> ?", [$exceto ?? 0]);
}

if (metodo_post()) {
    verificar_csrf();

    if (($_POST['acao'] ?? '') === 'excluir') {
        $alvo = param_int('id', $_POST);
        if ($alvo === (int) $eu['id']) {
            flash('danger', 'Você não pode excluir o seu próprio usuário.');
        } elseif (total_admins_ativos($alvo) === 0) {
            flash('danger', 'Não é possível excluir o último administrador ativo.');
        } else {
            consulta('DELETE FROM usuarios WHERE id = ?', [$alvo]);
            flash('success', 'Usuário excluído.');
        }
        redirecionar('admin/usuarios.php');
    }

    $v = [
        'nome'   => param_texto('nome', $_POST, 120),
        'email'  => mb_strtolower(param_texto('email', $_POST, 160)),
        'perfil' => ($_POST['perfil'] ?? '') === 'admin' ? 'admin' : 'editor',
        'ativo'  => !empty($_POST['ativo']) ? 1 : 0,
    ];
    $senha = (string) ($_POST['senha'] ?? '');

    if ($v['nome'] === '') $erros[] = 'Informe o nome.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $erros[] = 'Informe um e-mail válido.';
    if (!$id || $senha !== '') {
        if ($msg = validar_senha($senha)) $erros[] = $msg;
        if ($senha !== ($_POST['senha2'] ?? '')) $erros[] = 'A confirmação de senha não confere.';
    }
    if ($id === (int) $eu['id'] && ($v['perfil'] !== 'admin' || !$v['ativo'])) {
        $erros[] = 'Você não pode remover o seu próprio acesso de administrador.';
    }
    if ($id && ($v['perfil'] !== 'admin' || !$v['ativo']) && total_admins_ativos($id) === 0) {
        $erros[] = 'O sistema precisa de pelo menos um administrador ativo.';
    }

    if (!$erros) {
        try {
            if ($id) {
                consulta('UPDATE usuarios SET nome = ?, email = ?, perfil = ?, ativo = ? WHERE id = ?',
                    [$v['nome'], $v['email'], $v['perfil'], $v['ativo'], $id]);
                if ($senha !== '') {
                    consulta('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [password_hash($senha, PASSWORD_DEFAULT), $id]);
                }
            } else {
                consulta('INSERT INTO usuarios (nome, email, senha_hash, perfil, ativo) VALUES (?, ?, ?, ?, ?)',
                    [$v['nome'], $v['email'], password_hash($senha, PASSWORD_DEFAULT), $v['perfil'], $v['ativo']]);
            }
            flash('success', 'Usuário salvo.');
            redirecionar('admin/usuarios.php');
        } catch (PDOException $e) {
            if (!erro_duplicado($e)) throw $e;
            $erros[] = 'Já existe um usuário com este e-mail.';
        }
    }
    $acao = $id ? 'editar' : 'novo';
}

if ($acao === 'novo' || $acao === 'editar') {
    if ($v === null) {
        $v = $id ? buscar_um('SELECT id, nome, email, perfil, ativo FROM usuarios WHERE id = ?', [$id])
                 : ['nome' => '', 'email' => '', 'perfil' => 'editor', 'ativo' => 1];
        if (!$v) nao_encontrado();
    }
    admin_inicio('Usuários', 'usuarios');
    ?>
    <h1 class="h3 mb-3"><?= $id ? 'Editar usuário' : 'Novo usuário' ?></h1>
    <?php if ($erros): ?>
        <div class="alert alert-danger" id="erros" tabindex="-1"><ul class="mb-0"><?php foreach ($erros as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" class="card" style="max-width: 640px"><div class="card-body">
        <?= campo_csrf() ?>
        <div class="mb-3"><label class="form-label" for="nome">Nome <span class="text-danger">*</span></label>
            <input class="form-control" id="nome" name="nome" maxlength="120" required value="<?= e($v['nome']) ?>"></div>
        <div class="mb-3"><label class="form-label" for="email">E-mail <span class="text-danger">*</span></label>
            <input class="form-control" type="email" id="email" name="email" maxlength="160" required value="<?= e($v['email']) ?>" autocomplete="off"></div>
        <div class="mb-3"><label class="form-label" for="perfil">Perfil</label>
            <select class="form-select" id="perfil" name="perfil">
                <option value="editor" <?= $v['perfil'] === 'editor' ? 'selected' : '' ?>>Editor – cadastra, edita e publica trabalhos</option>
                <option value="admin" <?= $v['perfil'] === 'admin' ? 'selected' : '' ?>>Administrador – acesso total</option>
            </select></div>
        <div class="row g-3 mb-3">
            <div class="col-md-6"><label class="form-label" for="senha">Senha <?= $id ? '(deixe em branco para manter)' : '<span class="text-danger">*</span>' ?></label>
                <input class="form-control" type="password" id="senha" name="senha" autocomplete="new-password" <?= $id ? '' : 'required' ?> aria-describedby="senha-ajuda"></div>
            <div class="col-md-6"><label class="form-label" for="senha2">Confirmar senha</label>
                <input class="form-control" type="password" id="senha2" name="senha2" autocomplete="new-password"></div>
            <div id="senha-ajuda" class="form-text mt-1">Mínimo de 8 caracteres, com letras e números.</div>
        </div>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="ativo" name="ativo" value="1" <?= $v['ativo'] ? 'checked' : '' ?>>
            <label class="form-check-label" for="ativo">Ativo (pode entrar no sistema)</label>
        </div>
        <button class="btn btn-primary" type="submit">Salvar</button>
        <a class="btn btn-outline-secondary" href="<?= e(url('admin/usuarios.php')) ?>">Cancelar</a>
    </div></form>
    <?php
    admin_fim();
    exit;
}

$usuarios = buscar_todos('SELECT id, nome, email, perfil, ativo, criado_em FROM usuarios ORDER BY nome');
admin_inicio('Usuários', 'usuarios');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Usuários</h1>
    <a class="btn btn-primary" href="<?= e(url('admin/usuarios.php', ['acao' => 'novo'])) ?>">+ Novo usuário</a>
</div>
<div class="table-responsive bg-white rounded shadow-sm">
    <table class="table table-hover mb-0">
        <thead><tr><th scope="col">Nome</th><th scope="col">E-mail</th><th scope="col">Perfil</th><th scope="col">Situação</th><th scope="col" class="text-end">Ações</th></tr></thead>
        <tbody>
        <?php foreach ($usuarios as $u): ?>
            <tr>
                <td><?= e($u['nome']) ?><?= (int) $u['id'] === (int) $eu['id'] ? ' <span class="badge text-bg-info">você</span>' : '' ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= $u['perfil'] === 'admin' ? 'Administrador' : 'Editor' ?></td>
                <td><?= $u['ativo'] ? '<span class="badge text-bg-success">Ativo</span>' : '<span class="badge text-bg-secondary">Inativo</span>' ?></td>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/usuarios.php', ['id' => $u['id']])) ?>">Editar</a>
                    <?php if ((int) $u['id'] !== (int) $eu['id']): ?>
                        <form method="post" class="d-inline" data-confirmar="Excluir o usuário <?= e($u['nome']) ?>?">
                            <?= campo_csrf() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit">Excluir</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php admin_fim();
