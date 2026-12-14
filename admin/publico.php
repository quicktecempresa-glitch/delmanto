<?php
require __DIR__.'/base.php';

function publicBooks(bool $home): string {
    $books = array_filter(state()['books'],fn($book)=>$book['published']);
    if ($home) {
        $books = array_filter($books,fn($book)=>$book['slot']>0);
        uasort($books,fn($a,$b)=>$a['slot']<=>$b['slot']);
    }
    if (!$books) return $home ? '' : '<p>O catálogo está em atualização.</p>';
    $html = '';
    foreach ($books as $book) {
        $prefix = $home ? '' : '../';
        $src = $prefix.(isset($book['upload']) ? 'admin/'.coverUrl($book) : 'acervo/'.rawurlencode($book['cover']));
        $title = e($book['title']);
        $img = '<img src="'.e($src).'" loading="lazy" alt="Capa de '.$title.'">';
        $edition = e($book['edition']);
        $author = e($book['author']);
        $description = nl2br(e($book['description']));
        if ($home) {
            $summary = $book['summary']!=='' ? nl2br(e($book['summary'])) : $author.' · '.$description;
            $html .= '<article class="book"><div class="cover new-edition">'.$img.'</div><div>'
                .($edition!=='' ? '<p class="eyebrow">'.$edition.'</p>' : '')
                .'<h3>'.$title.'</h3><p>'.$summary.'</p></div></article>';
        } else {
            $html .= '<article class="book-record">'.$img.'<div>'
                .($edition!=='' ? '<p class="edition">'.$edition.'</p>' : '')
                .'<h2>'.$title.'</h2><p class="book-author">'.$author.'</p><p>'.$description.'</p></div></article>';
        }
    }
    return $html;
}

function renderPage(string $template, bool $home): void {
    header('Content-Type: text/html; charset=utf-8');
    try {
        $books = publicBooks($home);
        if (isset($_GET['livros'])) {
            echo $books;
            return;
        }
        $html = file_get_contents($template);
        $start = strpos($html,'<!-- catalogo -->');
        $end = strpos($html,'<!-- fim-catalogo -->');
        if ($start===false || $end===false) throw new RuntimeException('Modelo do catálogo inválido.');
        echo substr($html,0,$start).$books.substr($html,$end);
    } catch (Throwable $ex) {
        error_log('Delmanto: '.$ex->getMessage());
        http_response_code(503);
        echo 'O catálogo está temporariamente indisponível. Tente novamente em instantes.';
    }
}
