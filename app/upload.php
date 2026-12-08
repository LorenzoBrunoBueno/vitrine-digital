<?php
/**
 * Upload de imagens e documentos (RF39, RNF10, RNF16).
 *
 * Cuidados de segurança:
 * - o tipo é verificado pelo CONTEÚDO do arquivo (finfo), não pela extensão enviada
 * - o nome do arquivo é gerado pelo servidor (aleatório) e a extensão é definida por nós
 * - imagens são decodificadas e regravadas com GD: isso remove metadados (EXIF/GPS)
 *   e qualquer conteúdo escondido no arquivo original
 */
declare(strict_types=1);

const IMAGEM_LARGURA_MAX = 1600;
const IMAGEM_MINIATURA = 640;
const IMAGEM_PIXELS_MAX = 40_000_000; // ~40 megapixels (evita estourar a memória)
const MIMES_IMAGEM = ['image/jpeg', 'image/png', 'image/webp'];

/** Normaliza $_FILES['campo'] (múltiplo) em uma lista de arquivos, ignorando campos vazios. */
function arquivos_enviados(string $campo): array
{
    $f = $_FILES[$campo] ?? null;
    if (!$f || !is_array($f['name'])) {
        return [];
    }
    $lista = [];
    foreach ($f['name'] as $i => $nome) {
        if (($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $lista[] = [
            'nome'  => (string) $nome,
            'tmp'   => (string) $f['tmp_name'][$i],
            'erro'  => (int) $f['error'][$i],
            'tamanho' => (int) $f['size'][$i],
        ];
    }
    return $lista;
}

function mensagem_erro_upload(int $codigo, string $nome): string
{
    return match ($codigo) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE =>
            "O arquivo “{$nome}” excede o limite do servidor (" . ini_get('upload_max_filesize') . ').',
        UPLOAD_ERR_PARTIAL => "O envio de “{$nome}” foi interrompido. Tente novamente.",
        default => "Não foi possível receber o arquivo “{$nome}”.",
    };
}

function mime_real(string $caminho): string
{
    return (string) (new finfo(FILEINFO_MIME_TYPE))->file($caminho);
}

/** Valida uma imagem enviada. Devolve mensagem de erro ou null. */
function validar_imagem(array $arq): ?string
{
    if ($arq['erro'] !== UPLOAD_ERR_OK) {
        return mensagem_erro_upload($arq['erro'], $arq['nome']);
    }
    $max = (int) config('upload_max_mb.imagem', 5) * 1024 * 1024;
    if ($arq['tamanho'] > $max) {
        return "A imagem “{$arq['nome']}” passa de " . config('upload_max_mb.imagem') . ' MB.';
    }
    if (!is_uploaded_file($arq['tmp']) || !in_array(mime_real($arq['tmp']), MIMES_IMAGEM, true)) {
        return "“{$arq['nome']}” não é uma imagem JPG, PNG ou WebP válida.";
    }
    $info = @getimagesize($arq['tmp']);
    if (!$info || $info[0] * $info[1] > IMAGEM_PIXELS_MAX) {
        return "A imagem “{$arq['nome']}” é inválida ou grande demais em resolução.";
    }
    return null;
}

/** Valida um PDF enviado. Devolve mensagem de erro ou null. */
function validar_documento(array $arq): ?string
{
    if ($arq['erro'] !== UPLOAD_ERR_OK) {
        return mensagem_erro_upload($arq['erro'], $arq['nome']);
    }
    $max = (int) config('upload_max_mb.documento', 20) * 1024 * 1024;
    if ($arq['tamanho'] > $max) {
        return "O documento “{$arq['nome']}” passa de " . config('upload_max_mb.documento') . ' MB.';
    }
    if (!is_uploaded_file($arq['tmp']) || mime_real($arq['tmp']) !== 'application/pdf'
        || file_get_contents($arq['tmp'], false, null, 0, 5) !== '%PDF-') {
        return "“{$arq['nome']}” não é um PDF válido.";
    }
    return null;
}

function nome_aleatorio(): string
{
    return date('Y/m') . '/' . bin2hex(random_bytes(12));
}

function garantir_pasta(string $arquivo): void
{
    $pasta = dirname($arquivo);
    if (!is_dir($pasta) && !mkdir($pasta, 0775, true) && !is_dir($pasta)) {
        throw new RuntimeException("Não foi possível criar a pasta de uploads: $pasta");
    }
}

/** Corrige a rotação de fotos de celular (orientação gravada no EXIF). */
function corrigir_orientacao(GdImage $img, string $caminho): GdImage
{
    if (!function_exists('exif_read_data') || mime_real($caminho) !== 'image/jpeg') {
        return $img;
    }
    $exif = @exif_read_data($caminho);
    $angulo = match ((int) ($exif['Orientation'] ?? 1)) { 3 => 180, 6 => -90, 8 => 90, default => 0 };
    return $angulo ? (imagerotate($img, $angulo, 0) ?: $img) : $img;
}

function redimensionar(GdImage $img, int $largura_max): GdImage
{
    $l = imagesx($img);
    $a = imagesy($img);
    if ($l <= $largura_max) {
        return $img;
    }
    $nova_altura = (int) round($a * $largura_max / $l);
    $nova = imagecreatetruecolor($largura_max, $nova_altura);
    imagealphablending($nova, false);
    imagesavealpha($nova, true);
    imagecopyresampled($nova, $img, 0, 0, 0, 0, $largura_max, $nova_altura, $l, $a);
    return $nova;
}

function gravar_imagem(GdImage $img, string $destino): void
{
    garantir_pasta($destino);
    $ok = function_exists('imagewebp') ? imagewebp($img, $destino, 80) : imagejpeg($img, $destino, 82);
    if (!$ok) {
        throw new RuntimeException('Falha ao gravar a imagem.');
    }
}

/**
 * Processa uma imagem já validada: corrige rotação, reduz tamanho, gera miniatura.
 * Devolve os dados para a tabela arquivos (caminhos relativos a public/uploads).
 */
function salvar_imagem(array $arq): array
{
    $img = @imagecreatefromstring((string) file_get_contents($arq['tmp']));
    if (!$img) {
        throw new RuntimeException("Não foi possível ler a imagem {$arq['nome']}.");
    }
    imagepalettetotruecolor($img);
    imagealphablending($img, true);
    imagesavealpha($img, true);
    $img = corrigir_orientacao($img, $arq['tmp']);

    $ext = function_exists('imagewebp') ? '.webp' : '.jpg';
    $base = 'imagens/' . nome_aleatorio();
    $caminho = $base . $ext;
    $miniatura = $base . '_mini' . $ext;

    gravar_imagem(redimensionar($img, IMAGEM_LARGURA_MAX), UPLOAD_DIR . '/' . $caminho);
    gravar_imagem(redimensionar($img, IMAGEM_MINIATURA), UPLOAD_DIR . '/' . $miniatura);

    return [
        'caminho'   => $caminho,
        'miniatura' => $miniatura,
        'mime'      => $ext === '.webp' ? 'image/webp' : 'image/jpeg',
        'tamanho'   => filesize(UPLOAD_DIR . '/' . $caminho) ?: null,
    ];
}

/** Move um PDF já validado para a pasta de uploads. */
function salvar_documento(array $arq): array
{
    $caminho = 'documentos/' . nome_aleatorio() . '.pdf';
    $destino = UPLOAD_DIR . '/' . $caminho;
    garantir_pasta($destino);
    if (!move_uploaded_file($arq['tmp'], $destino)) {
        throw new RuntimeException("Falha ao salvar o documento {$arq['nome']}.");
    }
    return ['caminho' => $caminho, 'miniatura' => null, 'mime' => 'application/pdf', 'tamanho' => $arq['tamanho']];
}

/** Apaga arquivos físicos (usado na exclusão e quando um salvamento é desfeito). */
function apagar_arquivos_fisicos(array $caminhos): void
{
    foreach (array_filter($caminhos) as $c) {
        $completo = realpath(UPLOAD_DIR . '/' . $c);
        // Garante que só apaga arquivos de dentro da pasta de uploads
        if ($completo && str_starts_with($completo, realpath(UPLOAD_DIR) . DIRECTORY_SEPARATOR) && is_file($completo)) {
            unlink($completo);
        }
    }
}

/** Título legível a partir do nome original do arquivo ("poster_final.pdf" → "poster final"). */
function titulo_do_arquivo(string $nome): string
{
    $titulo = trim(str_replace(['_', '-'], ' ', pathinfo($nome, PATHINFO_FILENAME)));
    return mb_substr($titulo !== '' ? $titulo : 'Documento', 0, 255);
}
