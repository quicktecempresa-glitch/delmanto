<?php
require __DIR__.'/base.php';
$id = $_GET['id'] ?? '';
if (!is_string($id) || !preg_match('/^[a-f0-9]{40}$/D',$id)) { http_response_code(404); exit; }
$file = DATA.$id.'.php';
$public = false;
foreach (state()['books'] as $book) {
    if (($book['upload'] ?? '') === $id && $book['published']) $public = true;
}
if (!$public) {
    require __DIR__.'/sessao.php';
    if (!signedIn(state())) { http_response_code(404); exit; }
}
$image = is_file($file) ? base64_decode(substr(file_get_contents($file),strlen(GUARD)),true) : false;
$info = $image ? @getimagesizefromstring($image) : false;
if (!$info || !in_array($info['mime'],['image/jpeg','image/png','image/webp'],true)) {
    http_response_code(404); exit;
}
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Content-Type: '.$info['mime']);
echo $image;
