<?php
/**
 * Definição dos cadastros simples (RF36–RF38, RF42, RF43).
 * Cada entidade descreve seus campos; a página admin/cadastro.php monta
 * listagem, formulário, validação e exclusão a partir desta descrição.
 *
 * Tipos de campo: texto, textarea, numero, email, uf, checkbox, select
 */
declare(strict_types=1);

function entidades_cadastro(): array
{
    return [
        'edicoes' => [
            'titulo' => 'Edições', 'singular' => 'edição', 'tabela' => 'edicoes',
            'permissao' => 'cadastros.gerenciar', 'permissao_excluir' => 'cadastros.gerenciar',
            'ordem' => 'ano DESC, nome',
            'campos' => [
                'nome'      => ['rotulo' => 'Nome', 'tipo' => 'texto', 'obrigatorio' => true, 'max' => 120],
                'ano'       => ['rotulo' => 'Ano', 'tipo' => 'numero', 'obrigatorio' => true, 'min' => 2000, 'max_valor' => 2100],
                'descricao' => ['rotulo' => 'Descrição', 'tipo' => 'textarea', 'max' => 2000, 'lista' => false],
                'atual'     => ['rotulo' => 'Edição atual (exibida por padrão no site)', 'tipo' => 'checkbox', 'unico' => true],
            ],
        ],
        'areas' => [
            'titulo' => 'Áreas do conhecimento', 'singular' => 'área', 'tabela' => 'areas',
            'permissao' => 'cadastros.gerenciar', 'permissao_excluir' => 'cadastros.gerenciar',
            'ordem' => 'nome',
            'campos' => [
                'nome'      => ['rotulo' => 'Nome', 'tipo' => 'texto', 'obrigatorio' => true, 'max' => 100],
                'descricao' => ['rotulo' => 'Descrição curta', 'tipo' => 'texto', 'max' => 255],
            ],
        ],
        'subareas' => [
            'titulo' => 'Subáreas', 'singular' => 'subárea', 'tabela' => 'subareas',
            'permissao' => 'cadastros.gerenciar', 'permissao_excluir' => 'cadastros.gerenciar',
            'ordem' => 'nome',
            'campos' => [
                'area_id' => ['rotulo' => 'Área', 'tipo' => 'select', 'obrigatorio' => true, 'opcoes' => 'SELECT id, nome FROM areas ORDER BY nome'],
                'nome'    => ['rotulo' => 'Nome', 'tipo' => 'texto', 'obrigatorio' => true, 'max' => 100],
            ],
        ],
        'instituicoes' => [
            'titulo' => 'Instituições de ensino', 'singular' => 'instituição', 'tabela' => 'instituicoes',
            'permissao' => 'cadastros.gerenciar', 'permissao_excluir' => 'cadastros.gerenciar',
            'ordem' => 'nome',
            'campos' => [
                'nome'   => ['rotulo' => 'Nome', 'tipo' => 'texto', 'obrigatorio' => true, 'max' => 160],
                'sigla'  => ['rotulo' => 'Sigla', 'tipo' => 'texto', 'max' => 30],
                'cidade' => ['rotulo' => 'Cidade', 'tipo' => 'texto', 'max' => 100],
                'uf'     => ['rotulo' => 'UF', 'tipo' => 'uf'],
            ],
        ],
        'cursos' => [
            'titulo' => 'Cursos', 'singular' => 'curso', 'tabela' => 'cursos',
            'permissao' => 'cadastros.gerenciar', 'permissao_excluir' => 'cadastros.gerenciar',
            'ordem' => 'nome',
            'campos' => [
                'nome' => ['rotulo' => 'Nome', 'tipo' => 'texto', 'obrigatorio' => true, 'max' => 160],
            ],
        ],
        'ucs' => [
            'titulo' => 'Unidades curriculares', 'singular' => 'unidade curricular', 'tabela' => 'unidades_curriculares',
            'permissao' => 'cadastros.gerenciar', 'permissao_excluir' => 'cadastros.gerenciar',
            'ordem' => 'curso_id, nome',
            'campos' => [
                'curso_id' => ['rotulo' => 'Curso', 'tipo' => 'select', 'obrigatorio' => true, 'opcoes' => 'SELECT id, nome FROM cursos ORDER BY nome'],
                'nome'     => ['rotulo' => 'Nome', 'tipo' => 'texto', 'obrigatorio' => true, 'max' => 160],
            ],
        ],
        'autores' => [
            'titulo' => 'Autores', 'singular' => 'autor', 'tabela' => 'autores',
            'permissao' => 'pessoas.editar', 'permissao_excluir' => 'pessoas.excluir',
            'ordem' => 'nome',
            'campos' => [
                'nome'  => ['rotulo' => 'Nome', 'tipo' => 'texto', 'obrigatorio' => true, 'max' => 160],
                'email' => ['rotulo' => 'E-mail (não é exibido no site)', 'tipo' => 'email', 'max' => 160],
            ],
        ],
        'orientadores' => [
            'titulo' => 'Orientadores', 'singular' => 'orientador', 'tabela' => 'orientadores',
            'permissao' => 'pessoas.editar', 'permissao_excluir' => 'pessoas.excluir',
            'ordem' => 'nome',
            'campos' => [
                'nome'      => ['rotulo' => 'Nome', 'tipo' => 'texto', 'obrigatorio' => true, 'max' => 160],
                'titulacao' => ['rotulo' => 'Titulação (ex.: Mestre)', 'tipo' => 'texto', 'max' => 60],
                'email'     => ['rotulo' => 'E-mail (não é exibido no site)', 'tipo' => 'email', 'max' => 160],
            ],
        ],
    ];
}

/** Opções [id => nome] de um campo select. */
function opcoes_campo(array $campo): array
{
    return array_column(buscar_todos($campo['opcoes']), 'nome', 'id');
}

/** Valida o POST conforme a definição. Devolve [valores, erros]. */
function validar_cadastro(array $def, array $post): array
{
    $valores = [];
    $erros = [];
    foreach ($def['campos'] as $nome => $c) {
        $bruto = $post[$nome] ?? null;
        $valor = is_string($bruto) ? trim($bruto) : null;

        switch ($c['tipo']) {
            case 'checkbox':
                $valores[$nome] = !empty($bruto) ? 1 : 0;
                continue 2;
            case 'numero':
                $num = filter_var($valor, FILTER_VALIDATE_INT);
                if ($valor !== '' && $valor !== null && ($num === false
                    || (isset($c['min']) && $num < $c['min']) || (isset($c['max_valor']) && $num > $c['max_valor']))) {
                    $erros[] = "{$c['rotulo']}: valor inválido.";
                }
                $valor = $num === false ? null : $num;
                break;
            case 'select':
                $num = filter_var($valor, FILTER_VALIDATE_INT);
                $valor = $num === false ? null : $num;
                if ($valor !== null && !array_key_exists($valor, opcoes_campo($c))) {
                    $erros[] = "{$c['rotulo']}: opção inválida.";
                }
                break;
            case 'email':
                if ($valor !== '' && $valor !== null && !filter_var($valor, FILTER_VALIDATE_EMAIL)) {
                    $erros[] = "{$c['rotulo']}: e-mail inválido.";
                }
                break;
            case 'uf':
                $valor = mb_strtoupper((string) $valor);
                if ($valor !== '' && !preg_match('/^[A-Z]{2}$/', $valor)) {
                    $erros[] = 'UF deve ter 2 letras.';
                }
                break;
        }

        if (is_string($valor) && isset($c['max']) && mb_strlen($valor) > $c['max']) {
            $erros[] = "{$c['rotulo']}: máximo de {$c['max']} caracteres.";
        }
        if (!empty($c['obrigatorio']) && ($valor === null || $valor === '')) {
            $erros[] = "{$c['rotulo']}: campo obrigatório.";
        }
        $valores[$nome] = ($valor === '') ? null : $valor;
    }
    return [$valores, $erros];
}

function salvar_cadastro(array $def, ?int $id, array $valores): int
{
    $tabela = $def['tabela'];
    $colunas = array_keys($valores);

    return transacao(function () use ($def, $tabela, $colunas, $valores, $id): int {
        // Campo "único" (ex.: edição atual): ao marcar um registro, desmarca os demais
        foreach ($def['campos'] as $nome => $c) {
            if (!empty($c['unico']) && !empty($valores[$nome])) {
                consulta("UPDATE $tabela SET $nome = 0 WHERE $nome = 1");
            }
        }
        if ($id) {
            $sets = implode(', ', array_map(fn($c) => "$c = ?", $colunas));
            consulta("UPDATE $tabela SET $sets WHERE id = ?", [...array_values($valores), $id]);
            return $id;
        }
        $marcadores = implode(', ', array_fill(0, count($colunas), '?'));
        consulta("INSERT INTO $tabela (" . implode(', ', $colunas) . ") VALUES ($marcadores)", array_values($valores));
        return (int) db()->lastInsertId();
    });
}
