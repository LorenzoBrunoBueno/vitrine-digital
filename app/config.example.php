<?php
/**
 * Copie este arquivo para app/config.php e ajuste os valores.
 * app/config.php NÃO deve ir para o repositório (contém a senha do banco).
 */
return [
    'db' => [
        'host'    => '127.0.0.1',
        'porta'   => 3306,
        'nome'    => 'vitrine',
        'usuario' => 'root',
        'senha'   => '',
    ],

    // Caminho do site no servidor, sem barra no final.
    //   ''         → site na raiz do domínio (http://localhost:8000/)
    //   '/vitrine' → site numa subpasta (http://servidor.senac.br/vitrine/)
    'base_url' => '',

    // true apenas em desenvolvimento: mostra detalhes dos erros na tela (RNF13).
    'debug' => false,

    // Limites de upload em MB. O php.ini precisa permitir pelo menos esses valores
    // (upload_max_filesize e post_max_size).
    'upload_max_mb' => [
        'imagem'    => 5,
        'documento' => 20,
    ],

    'site' => [
        'nome'        => 'Vitrine Digital de Projetos Acadêmicos',
        'instituicao' => 'Faculdade Senac Joinville',
        'email'       => 'contato@example.org',
        'telefone'    => '(47) 0000-0000',
        'endereco'    => 'Joinville – SC',
    ],
];
