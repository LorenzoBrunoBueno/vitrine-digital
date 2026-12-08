<?php
/** Cadastro e edição de trabalho (RF32, RF33, RF35, RF38–RF40, RF44, CA08, CA09). */
require __DIR__ . '/../../app/bootstrap.php';
require APP_DIR . '/repo/trabalhos_admin.php';
$usuario = exigir_login();
exigir_permissao('trabalhos.editar');

$id = param_int('id');
$atual = $id ? obter_trabalho_admin($id) : null;
if ($id && !$atual) {
    nao_encontrado();
}

$erros = [];
if (metodo_post()) {
    if (post_excedeu_limite()) {
        $erros[] = 'O envio ultrapassou o limite do servidor (' . ini_get('post_max_size') . '). Envie menos arquivos por vez ou arquivos menores.';
    } else {
        verificar_csrf();
        [$dados, $erros] = validar_trabalho($_POST, $atual);
        if (!$erros) {
            $novo_id = salvar_trabalho($id, $dados, (int) $usuario['id']);
            flash('success', $id ? 'Trabalho atualizado.' : 'Trabalho cadastrado.');
            redirecionar('admin/trabalho_form.php', ['id' => $novo_id]);
        }
    }
}

// Valores exibidos no formulário: o que foi enviado (se houve erro) ou o que está no banco.
if (metodo_post() && !empty($_POST)) {
    $v = $dados + ['palavras_texto' => implode(', ', $dados['palavras'])];
} elseif ($atual) {
    // Os valores convertidos vêm primeiro: no operador +, as chaves da esquerda prevalecem
    $v = [
        'autores'        => array_column($atual['autores'], 'nome'),
        'responsavel_id' => $atual['orientador_responsavel']['id'] ?? null,
        'colaboradores'  => array_map('intval', array_column($atual['orientadores_colaboradores'], 'id')),
        'palavras_texto' => implode(', ', array_column($atual['palavras'], 'termo')),
        'links'          => array_merge($atual['videos'], $atual['links']),
    ] + $atual;
} else {
    $padrao = edicao_padrao();
    $v = ['titulo' => '', 'resumo' => '', 'edicao_id' => $padrao['id'] ?? null, 'area_id' => null, 'subarea_id' => null,
          'instituicao_id' => null, 'uc_id' => null, 'status' => 'rascunho', 'destaque' => 0, 'autores' => [],
          'responsavel_id' => null, 'colaboradores' => [], 'palavras_texto' => '', 'links' => []];
}
$op = opcoes_formulario_trabalho();

function sel(mixed $a, mixed $b): string
{
    return (string) $a === (string) $b && $a !== null ? 'selected' : '';
}

admin_inicio($id ? 'Editar trabalho' : 'Novo trabalho', 'trabalhos');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0"><?= $id ? 'Editar trabalho' : 'Novo trabalho' ?></h1>
    <div class="d-flex gap-2">
        <?php if ($atual && $atual['status'] === 'publicado'): ?>
            <a class="btn btn-outline-secondary" href="<?= e(url('trabalho.php', ['id' => $id])) ?>" target="_blank" rel="noopener">Ver no site</a>
        <?php endif; ?>
        <a class="btn btn-outline-primary" href="<?= e(url('admin/trabalhos.php')) ?>">Voltar à lista</a>
    </div>
</div>

<?php if ($erros): ?>
    <div class="alert alert-danger" role="alert" tabindex="-1" id="erros">
        <p class="fw-semibold mb-1">Corrija os itens abaixo:</p>
        <ul class="mb-0"><?php foreach ($erros as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
        <?php if (!empty($_FILES)): ?><p class="mb-0 mt-2 small">Por segurança, os arquivos selecionados precisam ser escolhidos novamente.</p><?php endif; ?>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="row g-4">
    <?= campo_csrf() ?>
    <div class="col-xl-8">
        <div class="card mb-4"><div class="card-body">
            <h2 class="h5 mb-3">Dados principais</h2>
            <div class="mb-3">
                <label for="titulo" class="form-label">Título <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="titulo" name="titulo" maxlength="255" required value="<?= e($v['titulo']) ?>">
            </div>
            <div class="mb-3">
                <label for="resumo" class="form-label">Resumo <span class="text-danger">*</span></label>
                <textarea class="form-control" id="resumo" name="resumo" rows="7" maxlength="5000" required><?= e($v['resumo']) ?></textarea>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="area_id" class="form-label">Área do conhecimento <span class="text-danger">*</span></label>
                    <select class="form-select" id="area_id" name="area_id" required>
                        <option value="">Selecione…</option>
                        <?php foreach ($op['areas'] as $o): ?><option value="<?= $o['id'] ?>" <?= sel($o['id'], $v['area_id']) ?>><?= e($o['nome']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="subarea_id" class="form-label">Subárea</label>
                    <select class="form-select" id="subarea_id" name="subarea_id">
                        <option value="">Nenhuma</option>
                        <?php foreach ($op['subareas'] as $o): ?><option value="<?= $o['id'] ?>" data-area="<?= $o['area_id'] ?>" <?= sel($o['id'], $v['subarea_id']) ?>><?= e($o['nome']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="uc_id" class="form-label">Curso / unidade curricular <span class="text-danger">*</span></label>
                    <select class="form-select" id="uc_id" name="uc_id" required>
                        <option value="">Selecione…</option>
                        <?php $curso = null; foreach ($op['ucs'] as $o): ?>
                            <?php if ($o['curso'] !== $curso): ?><?= $curso !== null ? '</optgroup>' : '' ?><optgroup label="<?= e($o['curso']) ?>"><?php $curso = $o['curso']; endif; ?>
                            <option value="<?= $o['id'] ?>" <?= sel($o['id'], $v['uc_id']) ?>><?= e($o['nome']) ?></option>
                        <?php endforeach; ?><?= $curso !== null ? '</optgroup>' : '' ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="instituicao_id" class="form-label">Instituição</label>
                    <select class="form-select" id="instituicao_id" name="instituicao_id">
                        <option value="">Não informada</option>
                        <?php foreach ($op['instituicoes'] as $o): ?><option value="<?= $o['id'] ?>" <?= sel($o['id'], $v['instituicao_id']) ?>><?= e($o['nome']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label for="palavras" class="form-label">Palavras-chave</label>
                    <input type="text" class="form-control" id="palavras" name="palavras" value="<?= e($v['palavras_texto']) ?>" aria-describedby="palavras-ajuda">
                    <div id="palavras-ajuda" class="form-text">Separe por vírgula. Máximo de <?= MAX_PALAVRAS ?>.</div>
                </div>
            </div>
        </div></div>

        <div class="card mb-4"><div class="card-body">
            <h2 class="h5 mb-1">Autores <span class="text-danger">*</span></h2>
            <p class="form-text mt-0">De 1 a <?= MAX_AUTORES ?> autores, na ordem de exibição. Nomes já cadastrados aparecem como sugestão.</p>
            <datalist id="lista-autores"><?php foreach ($op['autores'] as $a): ?><option value="<?= e($a['nome']) ?>"><?php endforeach; ?></datalist>
            <div class="row g-2">
                <?php for ($i = 0; $i < MAX_AUTORES; $i++): ?>
                    <div class="col-md-6">
                        <label for="autor<?= $i ?>" class="visually-hidden">Autor <?= $i + 1 ?></label>
                        <input type="text" class="form-control" id="autor<?= $i ?>" name="autores[]" list="lista-autores" maxlength="160"
                               placeholder="Autor <?= $i + 1 ?>" value="<?= e($v['autores'][$i] ?? '') ?>" <?= $i === 0 ? 'required' : '' ?>>
                    </div>
                <?php endfor; ?>
            </div>

            <h2 class="h5 mt-4 mb-1">Professores orientadores</h2>
            <p class="form-text mt-0">Um responsável (obrigatório) e até <?= MAX_COLABORADORES ?> colaboradores.
                <?php if (pode('pessoas.editar')): ?><a href="<?= e(url('admin/cadastro.php', ['entidade' => 'orientadores', 'acao' => 'novo'])) ?>" target="_blank">Cadastrar orientador</a><?php endif; ?></p>
            <div class="row g-2">
                <div class="col-md-6">
                    <label for="responsavel_id" class="form-label small mb-0">Responsável <span class="text-danger">*</span></label>
                    <select class="form-select" id="responsavel_id" name="responsavel_id" required>
                        <option value="">Selecione…</option>
                        <?php foreach ($op['orientadores'] as $o): ?><option value="<?= $o['id'] ?>" <?= sel($o['id'], $v['responsavel_id']) ?>><?= e($o['nome']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <?php for ($i = 0; $i < MAX_COLABORADORES; $i++): ?>
                    <div class="col-md-6">
                        <label for="colab<?= $i ?>" class="form-label small mb-0">Colaborador <?= $i + 1 ?></label>
                        <select class="form-select" id="colab<?= $i ?>" name="colaboradores[]">
                            <option value="">Nenhum</option>
                            <?php foreach ($op['orientadores'] as $o): ?><option value="<?= $o['id'] ?>" <?= sel($o['id'], $v['colaboradores'][$i] ?? null) ?>><?= e($o['nome']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                <?php endfor; ?>
            </div>
        </div></div>

        <div class="card mb-4"><div class="card-body">
            <h2 class="h5 mb-3">Imagens</h2>
            <?php if (!empty($atual['imagens'])): ?>
                <p class="form-text mt-0">O texto alternativo descreve a imagem para quem usa leitor de tela.</p>
                <?php foreach ($atual['imagens'] as $img): ?>
                    <div class="d-flex gap-3 align-items-start mb-3">
                        <img src="<?= e(upload_url($img['miniatura'] ?: $img['caminho'])) ?>" alt="" class="miniatura-admin">
                        <div class="flex-grow-1">
                            <label class="form-label small mb-0" for="alt<?= $img['id'] ?>">Texto alternativo</label>
                            <input class="form-control form-control-sm" id="alt<?= $img['id'] ?>" name="imagens[<?= $img['id'] ?>][alt]" maxlength="255" value="<?= e($img['alt']) ?>">
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" id="rimg<?= $img['id'] ?>" name="imagens[<?= $img['id'] ?>][remover]" value="1">
                                <label class="form-check-label small text-danger" for="rimg<?= $img['id'] ?>">Remover esta imagem</label>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <label for="novas_imagens" class="form-label">Adicionar imagens</label>
            <input class="form-control" type="file" id="novas_imagens" name="novas_imagens[]" accept="image/jpeg,image/png,image/webp" multiple aria-describedby="img-ajuda">
            <div id="img-ajuda" class="form-text">JPG, PNG ou WebP, até <?= (int) config('upload_max_mb.imagem') ?> MB cada. As imagens são redimensionadas automaticamente. A primeira imagem é usada como capa.</div>

            <h2 class="h5 mt-4 mb-3">Pôster e documentos (PDF)</h2>
            <?php foreach ($atual['documentos'] ?? [] as $doc): ?>
                <div class="row g-2 align-items-center mb-2">
                    <div class="col-md-8">
                        <label class="visually-hidden" for="doc<?= $doc['id'] ?>">Título do documento</label>
                        <input class="form-control form-control-sm" id="doc<?= $doc['id'] ?>" name="documentos[<?= $doc['id'] ?>][titulo]" maxlength="255" value="<?= e($doc['titulo']) ?>">
                    </div>
                    <div class="col-md-4 d-flex gap-3 align-items-center">
                        <a class="small" href="<?= e(upload_url($doc['caminho'])) ?>" target="_blank" rel="noopener">Abrir (<?= e(formatar_bytes((int) $doc['tamanho'])) ?>)</a>
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="rdoc<?= $doc['id'] ?>" name="documentos[<?= $doc['id'] ?>][remover]" value="1">
                            <label class="form-check-label small text-danger" for="rdoc<?= $doc['id'] ?>">Remover</label>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <label for="novos_documentos" class="form-label">Adicionar PDFs</label>
            <input class="form-control" type="file" id="novos_documentos" name="novos_documentos[]" accept="application/pdf" multiple aria-describedby="doc-ajuda">
            <div id="doc-ajuda" class="form-text">Somente PDF, até <?= (int) config('upload_max_mb.documento') ?> MB cada. O limite total por envio é <?= e(ini_get('post_max_size')) ?>.</div>
        </div></div>

        <div class="card mb-4"><div class="card-body">
            <h2 class="h5 mb-1">Vídeos e links externos</h2>
            <p class="form-text mt-0">Vídeos do YouTube ou Vimeo aparecem incorporados na página do trabalho.</p>
            <div id="links">
                <?php $linhas = array_merge(array_values($v['links']), [[], []]); ?>
                <?php foreach ($linhas as $i => $l): ?>
                    <div class="row g-2 mb-2 linha-link">
                        <div class="col-md-2">
                            <label class="visually-hidden" for="ltipo<?= $i ?>">Tipo</label>
                            <select class="form-select" id="ltipo<?= $i ?>" name="links[<?= $i ?>][tipo]">
                                <option value="video" <?= ($l['tipo'] ?? '') === 'video' ? 'selected' : '' ?>>Vídeo</option>
                                <option value="link" <?= ($l['tipo'] ?? 'link') === 'link' ? 'selected' : '' ?>>Link</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="visually-hidden" for="ltitulo<?= $i ?>">Título</label>
                            <input class="form-control" id="ltitulo<?= $i ?>" name="links[<?= $i ?>][titulo]" placeholder="Título (ex.: Repositório)" maxlength="255" value="<?= e($l['titulo'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="visually-hidden" for="lurl<?= $i ?>">Endereço</label>
                            <input class="form-control" type="url" id="lurl<?= $i ?>" name="links[<?= $i ?>][url]" placeholder="https://" maxlength="500" value="<?= e($l['url'] ?? '') ?>">
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="adicionar-link">+ Adicionar linha</button>
        </div></div>
    </div>

    <div class="col-xl-4">
        <div class="card position-sticky" style="top: 1rem"><div class="card-body">
            <h2 class="h5 mb-3">Publicação</h2>
            <div class="mb-3">
                <label for="edicao_id" class="form-label">Edição <span class="text-danger">*</span></label>
                <select class="form-select" id="edicao_id" name="edicao_id" required>
                    <?php foreach ($op['edicoes'] as $o): ?><option value="<?= $o['id'] ?>" <?= sel($o['id'], $v['edicao_id']) ?>><?= e($o['nome']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <fieldset class="mb-3">
                <legend class="form-label fs-6">Situação</legend>
                <?php foreach (STATUS_VALIDOS as $s): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="status" id="status-<?= $s ?>" value="<?= $s ?>" <?= $v['status'] === $s ? 'checked' : '' ?>>
                        <label class="form-check-label" for="status-<?= $s ?>"><?= rotulo_status($s) ?></label>
                    </div>
                <?php endforeach; ?>
                <div class="form-text">Apenas trabalhos publicados aparecem na vitrine.</div>
            </fieldset>
            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" id="destaque" name="destaque" value="1" <?= !empty($v['destaque']) ? 'checked' : '' ?>>
                <label class="form-check-label" for="destaque">Exibir em destaque na página inicial</label>
            </div>
            <button class="btn btn-primary w-100" type="submit"><?= $id ? 'Salvar alterações' : 'Cadastrar trabalho' ?></button>
        </div></div>
    </div>
</form>

<template id="modelo-link">
    <div class="row g-2 mb-2 linha-link">
        <div class="col-md-2">
            <select class="form-select" name="links[__i__][tipo]" aria-label="Tipo"><option value="video">Vídeo</option><option value="link" selected>Link</option></select></div>
        <div class="col-md-4">
            <input class="form-control" name="links[__i__][titulo]" placeholder="Título (ex.: Repositório)" maxlength="255" aria-label="Título"></div>
        <div class="col-md-6">
            <input class="form-control" type="url" name="links[__i__][url]" placeholder="https://" maxlength="500" aria-label="Endereço"></div>
    </div>
</template>
<?php admin_fim();
