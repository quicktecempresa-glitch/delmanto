<?php
declare(strict_types=1);

ini_set('display_errors', '0');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
const DATA = __DIR__ . '/dados/';
const STATE = DATA . 'catalogo.php';
const GUARD = "<?php exit; ?>\n";

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function state(): array {
    if (!is_file(STATE)) {
        $books = json_decode(file_get_contents(__DIR__.'/originais.json'), true, 512, JSON_THROW_ON_ERROR);
        return ['user'=>null, 'books'=>$books, 'version'=>0, 'attempts'=>[]];
    }
    $raw = file_get_contents(STATE);
    if (!str_starts_with($raw, GUARD)) throw new RuntimeException('Arquivo de dados inválido.');
    return json_decode(substr($raw, strlen(GUARD)), true, 512, JSON_THROW_ON_ERROR);
}

// The lock stays on a separate file while the complete new snapshot replaces the old one.
function saveState(array $data): void {
    $raw = GUARD.json_encode($data, JSON_THROW_ON_ERROR | JSON_HEX_TAG);
    $tmp = DATA.bin2hex(random_bytes(16)).'.php';
    try {
        if (file_put_contents($tmp, $raw) !== strlen($raw) || !rename($tmp, STATE)) {
            throw new RuntimeException('Falha ao gravar.');
        }
    } finally {
        if (is_file($tmp)) unlink($tmp);
    }
}

function coverUrl(array $book): string {
    return isset($book['upload']) ? 'capa.php?id='.$book['upload'] : '../acervo/'.rawurlencode($book['cover']);
}

function field(string $key, int $limit, bool $required=true): string {
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) throw new DomainException('Revise os campos.');
    $value = trim($value);
    if ($required && $value === '') throw new DomainException('Preencha todos os campos obrigatórios.');
    if (!preg_match('//u', $value) || preg_match_all('/./us', $value) > $limit) {
        throw new DomainException('Revise o tamanho dos campos.');
    }
    return $value;
}

function receiveCover(): string {
    $file = $_FILES['cover'] ?? [];
    if (($file['error'] ?? -1) !== UPLOAD_ERR_OK || $file['size'] > 5242880 || !is_uploaded_file($file['tmp_name'])) {
        throw new DomainException('Escolha uma capa de até 5 MB, respeitando o limite da hospedagem.');
    }
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
        || min($info[0], $info[1]) < 1 || $info[0]*$info[1] > 24000000) {
        throw new DomainException('Envie uma imagem JPG, PNG ou WebP válida de até 24 megapixels.');
    }
    // Never use a client filename or serve uploaded bytes as executable code.
    $id = bin2hex(random_bytes(20));
    $image = file_get_contents($file['tmp_name']);
    if ($image === false || $image === '') throw new RuntimeException('Falha ao ler capa.');
    $payload = GUARD.base64_encode($image);
    if (file_put_contents(DATA.$id.'.php',$payload) !== strlen($payload)) {
        throw new RuntimeException('Falha ao gravar capa.');
    }
    return $id;
}

function updateBook(array &$data): void {
    if (field('version',20) !== (string)$data['version']) {
        throw new DomainException('O catálogo mudou em outra janela. Reabra o livro antes de salvar.');
    }
    $id = field('id',40,false);
    if ($id !== '' && !isset($data['books'][$id])) throw new DomainException('Livro indisponível.');
    $book = $data['books'][$id] ?? [];
    $book['title'] = field('title',220);
    $book['author'] = field('author',350);
    $book['edition'] = field('edition',120,false);
    $book['description'] = field('description',4000);
    $book['summary'] = field('summary',450,false);
    $book['published'] = field('status',20) === 'published';
    $slot = $book['published'] ? field('slot',1) : '0';
    if (!in_array($slot,['0','1','2'],true)) throw new DomainException('Escolha uma posição válida.');
    $book['slot'] = $book['published'] ? (int)$slot : 0;
    if (($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $book['upload'] = receiveCover();
    }
    if (!isset($book['cover']) && !isset($book['upload'])) throw new DomainException('Escolha a capa do livro.');
    if ($book['slot']) {
        foreach ($data['books'] as $otherId=>$other) {
            if ($other['slot'] === $book['slot']) $data['books'][$otherId]['slot'] = 0;
        }
    }
    if ($id === '') {
        $data['books'] = [bin2hex(random_bytes(12))=>$book] + $data['books'];
    } else {
        $data['books'][$id] = $book;
    }
    $data['version']++;
}
