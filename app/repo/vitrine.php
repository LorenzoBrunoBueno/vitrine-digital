<?php
/**
 * Consultas da área PÚBLICA.
 *
 * REGRA IMPORTANTE (RN07, RN08, RN12, RN13, CA10): toda consulta deste arquivo
 * considera apenas trabalhos com status 'publicado'. Não crie consultas públicas
 * fora deste arquivo, para que essa regra fique concentrada em um único lugar.
 */
declare(strict_types=1);

const SQL_PUBLICADO = "t.status = 'publicado'";
const ITENS_POR_PAGINA = 12;

function edicoes_todas(): array
{
    return buscar_todos('SELECT id, nome, ano, descricao, atual FROM edicoes ORDER BY ano DESC, id DESC');
}

/** Edição exibida por padrão: a marcada como atual ou, na falta dela, a mais recente. */
function edicao_padrao(): ?array
{
    return buscar_um('SELECT id, nome, ano, descricao, atual FROM edicoes ORDER BY atual DESC, ano DESC, id DESC LIMIT 1');
}

function edicao_por_id(int $id): ?array
{
    return buscar_um('SELECT id, nome, ano, descricao, atual FROM edicoes WHERE id = ?', [$id]);
}

/** Edições com a quantidade de trabalhos publicados em cada uma (RF45, RF46). */
function edicoes_com_contagem(): array
{
    return buscar_todos(
        'SELECT e.id, e.nome, e.ano, e.descricao, e.atual, COUNT(t.id) AS total
           FROM edicoes e
           LEFT JOIN trabalhos t ON t.edicao_id = e.id AND ' . SQL_PUBLICADO . '
          GROUP BY e.id
          ORDER BY e.ano DESC, e.id DESC'
    );
}

/** Total de publicados (RF03). Sem edição = todas as edições. */
function total_publicados(?int $edicao_id = null): int
{
    $sql = 'SELECT COUNT(*) FROM trabalhos t WHERE ' . SQL_PUBLICADO;
    $params = [];
    if ($edicao_id) {
        $sql .= ' AND t.edicao_id = ?';
        $params[] = $edicao_id;
    }
    return (int) buscar_valor($sql, $params);
}

/** Áreas com a quantidade de publicados na edição (RF04, RF10, RN13). */
function areas_com_contagem(?int $edicao_id): array
{
    return buscar_todos(
        'SELECT a.id, a.nome, a.descricao, COUNT(t.id) AS total
           FROM areas a
           LEFT JOIN trabalhos t ON t.area_id = a.id AND ' . SQL_PUBLICADO . ' AND t.edicao_id = ?
          GROUP BY a.id
          ORDER BY a.nome',
        [$edicao_id ?? 0]
    );
}

/** Colunas e junções comuns às listagens em cartões. */
function sql_base_cartoes(): string
{
    return 'SELECT t.id, t.titulo, t.resumo, t.destaque,
                   a.nome AS area, e.nome AS edicao, i.sigla AS instituicao_sigla, i.nome AS instituicao,
                   c.nome AS curso,
                   (SELECT GROUP_CONCAT(au.nome ORDER BY ta.ordem SEPARATOR \', \')
                      FROM trabalho_autores ta JOIN autores au ON au.id = ta.autor_id
                     WHERE ta.trabalho_id = t.id) AS autores,
                   (SELECT COALESCE(ar.miniatura, ar.caminho) FROM arquivos ar
                     WHERE ar.trabalho_id = t.id AND ar.tipo = \'imagem\'
                     ORDER BY ar.ordem, ar.id LIMIT 1) AS capa,
                   (SELECT ar.alt FROM arquivos ar
                     WHERE ar.trabalho_id = t.id AND ar.tipo = \'imagem\'
                     ORDER BY ar.ordem, ar.id LIMIT 1) AS capa_alt
              FROM trabalhos t
              JOIN areas a   ON a.id = t.area_id
              JOIN edicoes e ON e.id = t.edicao_id
              JOIN unidades_curriculares u ON u.id = t.uc_id
              JOIN cursos c  ON c.id = u.curso_id
              LEFT JOIN instituicoes i ON i.id = t.instituicao_id';
}

/** Trabalhos em destaque da edição (RF06). */
function trabalhos_destaque(?int $edicao_id, int $limite = 6): array
{
    return buscar_todos(
        sql_base_cartoes() . ' WHERE ' . SQL_PUBLICADO . ' AND t.destaque = 1 AND t.edicao_id = ?
         ORDER BY t.atualizado_em DESC LIMIT ' . (int) $limite,
        [$edicao_id ?? 0]
    );
}

/** Escapa curingas do LIKE (% e _) digitados pelo visitante. */
function like(string $termo): string
{
    return '%' . addcslashes($termo, '%_\\') . '%';
}

/**
 * Busca da vitrine (RF08–RF18).
 * $filtros: edicao_id (int), area_id (int|null), q (texto livre)
 * O texto livre procura em título, autores, orientadores, instituição,
 * palavras-chave, curso e unidade curricular. EXISTS evita resultados repetidos.
 *
 * @return array{itens: array, total: int, paginas: int}
 */
function buscar_trabalhos(array $filtros, int $pagina = 1): array
{
    $where = [SQL_PUBLICADO, 't.edicao_id = :edicao'];
    $params = ['edicao' => $filtros['edicao_id'] ?? 0];

    if (!empty($filtros['area_id'])) {
        $where[] = 't.area_id = :area';
        $params['area'] = $filtros['area_id'];
    }

    $q = trim((string) ($filtros['q'] ?? ''));
    if ($q !== '') {
        // Com prepared statements reais, cada marcador só pode aparecer uma vez.
        $campos = [
            't.titulo LIKE :q1',
            'i.nome LIKE :q2',
            'i.sigla LIKE :q3',
            'c.nome LIKE :q4',
            'u.nome LIKE :q5',
            'EXISTS (SELECT 1 FROM trabalho_autores ta JOIN autores au ON au.id = ta.autor_id
                      WHERE ta.trabalho_id = t.id AND au.nome LIKE :q6)',
            'EXISTS (SELECT 1 FROM trabalho_palavras tp JOIN palavras_chave p ON p.id = tp.palavra_id
                      WHERE tp.trabalho_id = t.id AND p.termo LIKE :q7)',
            'EXISTS (SELECT 1 FROM trabalho_orientadores tor JOIN orientadores o ON o.id = tor.orientador_id
                      WHERE tor.trabalho_id = t.id AND o.nome LIKE :q8)',
        ];
        $where[] = '(' . implode(' OR ', $campos) . ')';
        for ($n = 1; $n <= 8; $n++) {
            $params['q' . $n] = like($q);
        }
    }

    $sql_where = ' WHERE ' . implode(' AND ', $where);
    $joins_contagem = ' FROM trabalhos t
              JOIN unidades_curriculares u ON u.id = t.uc_id
              JOIN cursos c ON c.id = u.curso_id
              LEFT JOIN instituicoes i ON i.id = t.instituicao_id';

    $total = (int) buscar_valor('SELECT COUNT(*)' . $joins_contagem . $sql_where, $params);
    $paginas = max(1, (int) ceil($total / ITENS_POR_PAGINA));
    $pagina = min(max(1, $pagina), $paginas);
    $offset = ($pagina - 1) * ITENS_POR_PAGINA;

    $itens = buscar_todos(
        sql_base_cartoes() . $sql_where . ' ORDER BY t.destaque DESC, t.titulo LIMIT ' . ITENS_POR_PAGINA . ' OFFSET ' . $offset,
        $params
    );

    return ['itens' => $itens, 'total' => $total, 'paginas' => $paginas, 'pagina' => $pagina];
}

/** Trabalho completo para a página de detalhes (RF19–RF30). Null se não publicado. */
function trabalho_publicado(int $id): ?array
{
    $t = buscar_um(
        'SELECT t.*, a.nome AS area, s.nome AS subarea, e.nome AS edicao, e.id AS edicao_id,
                i.nome AS instituicao, i.sigla AS instituicao_sigla, i.cidade, i.uf,
                u.nome AS uc, c.nome AS curso
           FROM trabalhos t
           JOIN areas a ON a.id = t.area_id
           LEFT JOIN subareas s ON s.id = t.subarea_id
           JOIN edicoes e ON e.id = t.edicao_id
           LEFT JOIN instituicoes i ON i.id = t.instituicao_id
           JOIN unidades_curriculares u ON u.id = t.uc_id
           JOIN cursos c ON c.id = u.curso_id
          WHERE t.id = ? AND ' . SQL_PUBLICADO,
        [$id]
    );
    if (!$t) {
        return null;
    }
    return $t + relacionamentos_trabalho($id);
}

/** Autores, orientadores, palavras-chave e materiais de um trabalho (usado também no admin). */
function relacionamentos_trabalho(int $id): array
{
    $orientadores = buscar_todos(
        'SELECT o.id, o.nome, o.titulacao, tor.papel
           FROM trabalho_orientadores tor JOIN orientadores o ON o.id = tor.orientador_id
          WHERE tor.trabalho_id = ?
          ORDER BY tor.papel = \'responsavel\' DESC, o.nome',
        [$id]
    );
    $arquivos = buscar_todos('SELECT * FROM arquivos WHERE trabalho_id = ? ORDER BY ordem, id', [$id]);
    $por_tipo = ['imagem' => [], 'documento' => [], 'video' => [], 'link' => []];
    foreach ($arquivos as $arq) {
        $por_tipo[$arq['tipo']][] = $arq;
    }

    return [
        'autores' => buscar_todos(
            'SELECT au.id, au.nome FROM trabalho_autores ta JOIN autores au ON au.id = ta.autor_id
              WHERE ta.trabalho_id = ? ORDER BY ta.ordem, au.nome',
            [$id]
        ),
        'orientador_responsavel' => array_values(array_filter($orientadores, fn($o) => $o['papel'] === 'responsavel'))[0] ?? null,
        'orientadores_colaboradores' => array_values(array_filter($orientadores, fn($o) => $o['papel'] === 'colaborador')),
        'palavras' => buscar_todos(
            'SELECT p.id, p.termo FROM trabalho_palavras tp JOIN palavras_chave p ON p.id = tp.palavra_id
              WHERE tp.trabalho_id = ? ORDER BY p.termo',
            [$id]
        ),
        'imagens'    => $por_tipo['imagem'],
        'documentos' => $por_tipo['documento'],
        'videos'     => $por_tipo['video'],
        'links'      => $por_tipo['link'],
    ];
}
