<?php
/**
 * Regras e persistência de trabalhos na área administrativa (RF32–RF35, RF38–RF40, RN01–RN06, RN14).
 */
declare(strict_types=1);

require_once APP_DIR . '/upload.php';

const MAX_AUTORES = 5;          // RN04
const MAX_COLABORADORES = 3;    // RN14
const MAX_PALAVRAS = 10;
const STATUS_VALIDOS = ['rascunho', 'publicado', 'arquivado'];

function listar_trabalhos_admin(array $f, int $pagina): array
{
    $where = ['1 = 1'];
    $params = [];
    if (!empty($f['status']) && in_array($f['status'], STATUS_VALIDOS, true)) {
        $where[] = 't.status = :status';
        $params['status'] = $f['status'];
    }
    if (!empty($f['edicao_id'])) {
        $where[] = 't.edicao_id = :edicao';
        $params['edicao'] = $f['edicao_id'];
    }
    if (($f['q'] ?? '') !== '') {
        $where[] = '(t.titulo LIKE :q1 OR EXISTS (SELECT 1 FROM trabalho_autores ta JOIN autores au ON au.id = ta.autor_id
                      WHERE ta.trabalho_id = t.id AND au.nome LIKE :q2))';
        $params['q1'] = $params['q2'] = like($f['q']);
    }
    $sql_where = ' WHERE ' . implode(' AND ', $where);
    $total = (int) buscar_valor('SELECT COUNT(*) FROM trabalhos t' . $sql_where, $params);
    $por_pagina = 20;
    $paginas = max(1, (int) ceil($total / $por_pagina));
    $pagina = min(max(1, $pagina), $paginas);

    $itens = buscar_todos(
        'SELECT t.id, t.titulo, t.status, t.destaque, t.atualizado_em, a.nome AS area, e.nome AS edicao,
                (SELECT GROUP_CONCAT(au.nome ORDER BY ta.ordem SEPARATOR \', \')
                   FROM trabalho_autores ta JOIN autores au ON au.id = ta.autor_id WHERE ta.trabalho_id = t.id) AS autores
           FROM trabalhos t
           JOIN areas a ON a.id = t.area_id
           JOIN edicoes e ON e.id = t.edicao_id' . $sql_where . '
          ORDER BY t.atualizado_em DESC
          LIMIT ' . $por_pagina . ' OFFSET ' . (($pagina - 1) * $por_pagina),
        $params
    );
    return ['itens' => $itens, 'total' => $total, 'paginas' => $paginas, 'pagina' => $pagina];
}

function obter_trabalho_admin(int $id): ?array
{
    $t = buscar_um('SELECT * FROM trabalhos WHERE id = ?', [$id]);
    return $t ? $t + relacionamentos_trabalho($id) : null;
}

/** Listas usadas nos selects do formulário. */
function opcoes_formulario_trabalho(): array
{
    return [
        'edicoes'      => buscar_todos('SELECT id, nome FROM edicoes ORDER BY ano DESC, nome'),
        'areas'        => buscar_todos('SELECT id, nome FROM areas ORDER BY nome'),
        'subareas'     => buscar_todos('SELECT id, area_id, nome FROM subareas ORDER BY nome'),
        'instituicoes' => buscar_todos('SELECT id, nome FROM instituicoes ORDER BY nome'),
        'ucs'          => buscar_todos('SELECT u.id, u.nome, c.nome AS curso FROM unidades_curriculares u
                                         JOIN cursos c ON c.id = u.curso_id ORDER BY c.nome, u.nome'),
        'orientadores' => buscar_todos('SELECT id, nome FROM orientadores ORDER BY nome'),
        'autores'      => buscar_todos('SELECT DISTINCT nome FROM autores ORDER BY nome'),
    ];
}

function existe(string $tabela, ?int $id): bool
{
    // $tabela vem sempre do código, nunca do usuário
    return $id !== null && (bool) buscar_valor("SELECT 1 FROM $tabela WHERE id = ?", [$id]);
}

/** Lê uma lista de textos do POST (array), limpa e remove vazios e repetidos. */
function lista_textos(mixed $valores, int $max_len): array
{
    $resultado = [];
    foreach ((array) $valores as $v) {
        if (!is_string($v)) {
            continue;
        }
        $v = mb_substr(trim(preg_replace('/\s+/', ' ', $v)), 0, $max_len);
        if ($v !== '' && !in_array(mb_strtolower($v), array_map('mb_strtolower', $resultado), true)) {
            $resultado[] = $v;
        }
    }
    return $resultado;
}

/**
 * Valida o formulário. Devolve [dados normalizados, lista de erros].
 * Os uploads também são validados aqui, ANTES de gravar qualquer coisa.
 */
function validar_trabalho(array $post, ?array $atual): array
{
    $erros = [];
    $d = [
        'titulo'         => mb_substr(trim((string) ($post['titulo'] ?? '')), 0, 255),
        'resumo'         => trim((string) ($post['resumo'] ?? '')),
        'edicao_id'      => param_int('edicao_id', $post),
        'area_id'        => param_int('area_id', $post),
        'subarea_id'     => param_int('subarea_id', $post),
        'instituicao_id' => param_int('instituicao_id', $post),
        'uc_id'          => param_int('uc_id', $post),
        'status'         => (string) ($post['status'] ?? 'rascunho'),
        'destaque'       => !empty($post['destaque']) ? 1 : 0,
        'autores'        => lista_textos($post['autores'] ?? [], 160),
        'responsavel_id' => param_int('responsavel_id', $post),
        'colaboradores'  => array_values(array_unique(array_filter(array_map('intval', (array) ($post['colaboradores'] ?? []))))),
        'palavras'       => lista_textos(preg_split('/[,;]/', (string) ($post['palavras'] ?? '')), 80),
        'links'          => [],
        'imagens'        => (array) ($post['imagens'] ?? []),
        'documentos'     => (array) ($post['documentos'] ?? []),
    ];

    // RN02: título, resumo e pelo menos um autor
    if ($d['titulo'] === '') $erros[] = 'Informe o título do trabalho.';
    if ($d['resumo'] === '') $erros[] = 'Informe o resumo do trabalho.';
    if (mb_strlen($d['resumo']) > 5000) $erros[] = 'O resumo deve ter no máximo 5000 caracteres.';
    if (!$d['autores']) $erros[] = 'Informe pelo menos um autor.';
    // RN04
    if (count($d['autores']) > MAX_AUTORES) $erros[] = 'Um trabalho pode ter no máximo ' . MAX_AUTORES . ' autores.';

    if (!existe('edicoes', $d['edicao_id'])) $erros[] = 'Selecione a edição.';
    // RN03
    if (!existe('areas', $d['area_id'])) $erros[] = 'Selecione a área do conhecimento.';
    if ($d['subarea_id'] && !buscar_valor('SELECT 1 FROM subareas WHERE id = ? AND area_id = ?', [$d['subarea_id'], $d['area_id']])) {
        $erros[] = 'A subárea selecionada não pertence à área escolhida.';
    }
    if ($d['instituicao_id'] && !existe('instituicoes', $d['instituicao_id'])) $erros[] = 'Instituição inválida.';
    // RN01
    if (!existe('unidades_curriculares', $d['uc_id'])) $erros[] = 'Selecione o curso e a unidade curricular.';
    if (!in_array($d['status'], STATUS_VALIDOS, true)) $erros[] = 'Situação inválida.';

    // RN14: um responsável e até 3 colaboradores, sem repetir pessoas
    if (!existe('orientadores', $d['responsavel_id'])) $erros[] = 'Selecione o professor responsável.';
    $d['colaboradores'] = array_values(array_filter($d['colaboradores'], fn($id) => $id !== $d['responsavel_id']));
    if (count($d['colaboradores']) > MAX_COLABORADORES) $erros[] = 'São permitidos no máximo ' . MAX_COLABORADORES . ' professores colaboradores.';
    foreach ($d['colaboradores'] as $c) {
        if (!existe('orientadores', $c)) $erros[] = 'Professor colaborador inválido.';
    }

    if (count($d['palavras']) > MAX_PALAVRAS) $erros[] = 'Informe no máximo ' . MAX_PALAVRAS . ' palavras-chave.';

    // Vídeos e links externos (RF28, RF30, RF40)
    foreach ((array) ($post['links'] ?? []) as $l) {
        $url = trim((string) ($l['url'] ?? ''));
        $titulo = mb_substr(trim((string) ($l['titulo'] ?? '')), 0, 255);
        $tipo = ($l['tipo'] ?? '') === 'video' ? 'video' : 'link';
        if ($url === '') {
            continue;
        }
        if (!url_externa_valida($url) || mb_strlen($url) > 500) {
            $erros[] = "O endereço “{$url}” não é válido (use http:// ou https://).";
            continue;
        }
        $d['links'][] = ['tipo' => $tipo, 'titulo' => $titulo, 'url' => $url];
    }

    // Uploads
    $d['novas_imagens'] = arquivos_enviados('novas_imagens');
    $d['novos_documentos'] = arquivos_enviados('novos_documentos');
    foreach ($d['novas_imagens'] as $arq) {
        if ($msg = validar_imagem($arq)) $erros[] = $msg;
    }
    foreach ($d['novos_documentos'] as $arq) {
        if ($msg = validar_documento($arq)) $erros[] = $msg;
    }

    return [$d, $erros];
}

/** Procura pelo nome (sem diferenciar maiúsculas/acentos) ou cria. */
function obter_ou_criar(string $tabela, string $coluna, string $valor): int
{
    $id = buscar_valor("SELECT id FROM $tabela WHERE $coluna = ? ORDER BY id LIMIT 1", [$valor]);
    if ($id) {
        return (int) $id;
    }
    consulta("INSERT INTO $tabela ($coluna) VALUES (?)", [$valor]);
    return (int) db()->lastInsertId();
}

/**
 * Grava o trabalho e todos os relacionamentos em uma única transação.
 * Se algo falhar, o banco volta ao estado anterior e os arquivos novos são apagados.
 */
function salvar_trabalho(?int $id, array $d, int $usuario_id): int
{
    $arquivos_novos = [];   // caminhos gravados nesta operação (apagar se der erro)
    $arquivos_remover = []; // caminhos a apagar depois do commit

    try {
        $id = transacao(function () use ($id, $d, $usuario_id, &$arquivos_novos, &$arquivos_remover): int {
            $campos = [
                $d['titulo'], $d['resumo'], $d['edicao_id'], $d['area_id'], $d['subarea_id'],
                $d['instituicao_id'], $d['uc_id'], $d['status'], $d['destaque'],
            ];
            if ($id) {
                consulta(
                    'UPDATE trabalhos SET titulo = ?, resumo = ?, edicao_id = ?, area_id = ?, subarea_id = ?,
                            instituicao_id = ?, uc_id = ?, status = ?, destaque = ? WHERE id = ?',
                    [...$campos, $id]
                );
            } else {
                consulta(
                    'INSERT INTO trabalhos (titulo, resumo, edicao_id, area_id, subarea_id, instituicao_id, uc_id, status, destaque, criado_por)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [...$campos, $usuario_id]
                );
                $id = (int) db()->lastInsertId();
            }

            // Autores (RN04, RN05): reaproveita o cadastro existente pelo nome
            consulta('DELETE FROM trabalho_autores WHERE trabalho_id = ?', [$id]);
            foreach ($d['autores'] as $ordem => $nome) {
                consulta('INSERT INTO trabalho_autores (trabalho_id, autor_id, ordem) VALUES (?, ?, ?)',
                    [$id, obter_ou_criar('autores', 'nome', $nome), $ordem + 1]);
            }

            // Orientadores (RN14)
            consulta('DELETE FROM trabalho_orientadores WHERE trabalho_id = ?', [$id]);
            consulta('INSERT INTO trabalho_orientadores (trabalho_id, orientador_id, papel) VALUES (?, ?, \'responsavel\')',
                [$id, $d['responsavel_id']]);
            foreach ($d['colaboradores'] as $c) {
                consulta('INSERT INTO trabalho_orientadores (trabalho_id, orientador_id, papel) VALUES (?, ?, \'colaborador\')', [$id, $c]);
            }

            // Palavras-chave
            consulta('DELETE FROM trabalho_palavras WHERE trabalho_id = ?', [$id]);
            foreach ($d['palavras'] as $termo) {
                consulta('INSERT IGNORE INTO trabalho_palavras (trabalho_id, palavra_id) VALUES (?, ?)',
                    [$id, obter_ou_criar('palavras_chave', 'termo', $termo)]);
            }

            // Vídeos e links: substitui a lista inteira
            consulta('DELETE FROM arquivos WHERE trabalho_id = ? AND tipo IN (\'video\', \'link\')', [$id]);
            foreach ($d['links'] as $ordem => $l) {
                consulta('INSERT INTO arquivos (trabalho_id, tipo, titulo, url, ordem) VALUES (?, ?, ?, ?, ?)',
                    [$id, $l['tipo'], $l['titulo'] ?: null, $l['url'], $ordem + 1]);
            }

            // Imagens e documentos já existentes: atualizar texto ou remover.
            // O filtro por trabalho_id impede alterar arquivos de outro trabalho.
            foreach (['imagens' => 'alt', 'documentos' => 'titulo'] as $grupo => $coluna) {
                foreach ($d[$grupo] as $arq_id => $dados) {
                    $arq = buscar_um('SELECT id, caminho, miniatura FROM arquivos WHERE id = ? AND trabalho_id = ?', [(int) $arq_id, $id]);
                    if (!$arq) {
                        continue;
                    }
                    if (!empty($dados['remover'])) {
                        consulta('DELETE FROM arquivos WHERE id = ?', [$arq['id']]);
                        array_push($arquivos_remover, $arq['caminho'], $arq['miniatura']);
                    } else {
                        $texto = mb_substr(trim((string) ($dados[$coluna] ?? '')), 0, 255);
                        consulta("UPDATE arquivos SET $coluna = ? WHERE id = ?", [$texto !== '' ? $texto : $d['titulo'], $arq['id']]);
                    }
                }
            }

            // Novos uploads
            $ordem = (int) buscar_valor('SELECT COALESCE(MAX(ordem), 0) FROM arquivos WHERE trabalho_id = ?', [$id]);
            foreach ($d['novas_imagens'] as $i => $arq) {
                $salvo = salvar_imagem($arq);
                array_push($arquivos_novos, $salvo['caminho'], $salvo['miniatura']);
                consulta('INSERT INTO arquivos (trabalho_id, tipo, caminho, miniatura, alt, mime, tamanho, ordem)
                          VALUES (?, \'imagem\', ?, ?, ?, ?, ?, ?)',
                    [$id, $salvo['caminho'], $salvo['miniatura'], 'Imagem ' . ($i + 1) . ' do trabalho ' . $d['titulo'],
                     $salvo['mime'], $salvo['tamanho'], ++$ordem]);
            }
            foreach ($d['novos_documentos'] as $arq) {
                $salvo = salvar_documento($arq);
                $arquivos_novos[] = $salvo['caminho'];
                consulta('INSERT INTO arquivos (trabalho_id, tipo, titulo, caminho, mime, tamanho, ordem)
                          VALUES (?, \'documento\', ?, ?, ?, ?, ?)',
                    [$id, titulo_do_arquivo($arq['nome']), $salvo['caminho'], $salvo['mime'], $salvo['tamanho'], ++$ordem]);
            }

            return $id;
        });
    } catch (Throwable $e) {
        apagar_arquivos_fisicos($arquivos_novos);
        throw $e;
    }

    apagar_arquivos_fisicos($arquivos_remover);
    return $id;
}

/** Exclui o trabalho (RF34, RN09) e seus arquivos físicos. */
function excluir_trabalho(int $id): bool
{
    $caminhos = [];
    foreach (buscar_todos('SELECT caminho, miniatura FROM arquivos WHERE trabalho_id = ?', [$id]) as $a) {
        array_push($caminhos, $a['caminho'], $a['miniatura']);
    }
    $apagou = consulta('DELETE FROM trabalhos WHERE id = ?', [$id])->rowCount() > 0;
    if ($apagou) {
        apagar_arquivos_fisicos($caminhos);
    }
    return $apagou;
}

function alterar_status(int $id, string $status): bool
{
    if (!in_array($status, STATUS_VALIDOS, true)) {
        return false;
    }
    return consulta('UPDATE trabalhos SET status = ? WHERE id = ?', [$status, $id])->rowCount() > 0;
}

/** Indicadores do painel (RF41). */
function indicadores_painel(): array
{
    $por_status = array_fill_keys(STATUS_VALIDOS, 0);
    foreach (buscar_todos('SELECT status, COUNT(*) AS total FROM trabalhos GROUP BY status') as $l) {
        $por_status[$l['status']] = (int) $l['total'];
    }
    return [
        'total'      => array_sum($por_status),
        'por_status' => $por_status,
        'por_edicao' => buscar_todos(
            'SELECT e.nome, e.atual,
                    SUM(t.status = \'publicado\') AS publicados, SUM(t.status = \'rascunho\') AS rascunhos,
                    SUM(t.status = \'arquivado\') AS arquivados, COUNT(t.id) AS total
               FROM edicoes e LEFT JOIN trabalhos t ON t.edicao_id = e.id
              GROUP BY e.id ORDER BY e.ano DESC'
        ),
        'recentes'   => buscar_todos('SELECT id, titulo, status, atualizado_em FROM trabalhos ORDER BY atualizado_em DESC LIMIT 5'),
    ];
}
