<?php
require __DIR__.'/base.php';
require __DIR__.'/sessao.php';

function hidden(string $action): void {
    echo '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'"><input type="hidden" name="action" value="'.e($action).'">';
}
function passwords(): void { ?>
  <label>Nova senha<input name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
  <small>Use pelo menos 12 caracteres.</small>
  <label>Confirme a senha<input name="confirm" type="password" autocomplete="new-password" required></label>
<?php }

$error = '';
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        $notice = processForm((string)($_POST['action'] ?? ''));
        if ($notice) $_SESSION['message']=$notice;
        header('Location: ./',true,303);
        exit;
    } catch (DomainException $ex) {
        $error = $ex->getMessage();
        http_response_code(422);
    } catch (Throwable $ex) {
        error_log('Delmanto: '.$ex->getMessage());
        $error = 'Não foi possível salvar. Verifique o espaço e a permissão de escrita em admin/dados.';
        http_response_code(500);
    }
}
try {
    $data=state();
} catch (Throwable $ex) {
    http_response_code(500);
    exit('O catálogo está indisponível. Verifique o arquivo de dados da hospedagem.');
}
$logged=signedIn($data);
if ($logged) $_SESSION['last']=time();
$setup=!$data['user'];
$books=$data['books'];
$id=(string)($_GET['editar'] ?? '');
$editing=$logged && (isset($_GET['novo']) || isset($books[$id]));
$passwordPage=$logged && isset($_GET['senha']);
$book=$books[$id] ?? [];
$value=function(string $key,string $default='') use ($book): string {
    $raw=$_POST[$key] ?? $book[$key] ?? $default;
    return is_scalar($raw) ? (string)$raw : $default;
};
$title=!$logged ? ($setup?'Criar acesso':'Entrar no painel') :
    ($passwordPage?'Alterar senha':($editing?($book?'Editar livro':'Adicionar livro'):'Livros do escritório'));
?>
<!doctype html>
<html lang="pt-BR"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?=e($title)?> · Delmanto Advocacia</title>
<link rel="stylesheet" href="painel.css"><script defer src="painel.js"></script>
</head><body>
<header><div class="wrap bar"><a href="./"><img class="logo" src="../acervo/delmanto-oficial.svg" alt="Delmanto Advocacia"></a>
<nav><a href="../livros/" target="_blank" rel="noopener">Ver catálogo</a>
<?php if ($logged): ?><a href="./?senha">Alterar senha</a><form method="post"><?php hidden('logout') ?><button class="link">Sair</button></form><?php endif ?></nav>
</div></header>
<main class="wrap">
<?php if ($logged && ($editing || $passwordPage)): ?><a class="back" href="./">Voltar aos livros</a><?php endif ?>
<div class="heading"><div><p class="eyebrow">Administração do acervo</p><h1><?=e($title)?></h1></div>
<?php if ($logged && !$editing && !$passwordPage): ?><a class="button gold" href="./?novo">+ Adicionar livro</a><?php endif ?></div>
<?php if ($error): ?><p class="error" role="alert"><?=e($error)?></p><?php endif ?>
<?php if ($message): ?><p class="notice" role="status"><?=e($message)?></p><?php endif ?>
<?php if (!$logged): ?>
<div class="login">
  <form method="post" class="panel fields">
    <?php hidden($setup?'setup':'login') ?>
    <?php if ($setup): ?>
      <p>No primeiro acesso, informe o código de ativação e escolha o e-mail e a senha que usará para administrar os livros.</p>
      <label>Código de ativação<input name="code" autocomplete="off" required></label>
    <?php endif ?>
    <label>E-mail<input type="email" name="email" autocomplete="username" required maxlength="254" value="<?=e($value('email'))?>"></label>
    <?php if ($setup): passwords(); else: ?>
      <label>Senha<input type="password" name="password" autocomplete="current-password" required></label>
    <?php endif ?>
    <button class="button gold"><?=$setup?'Criar acesso':'Entrar'?></button>
  </form><div class="art" aria-hidden="true"></div>
</div>
<?php elseif ($passwordPage): ?>
<form class="panel fields narrow" method="post"><?php hidden('password') ?>
<label>Senha atual<input type="password" name="current" autocomplete="current-password" required></label>
<?php passwords() ?><button class="button gold">Salvar nova senha</button></form>
<?php elseif ($editing): ?>
<form method="post" enctype="multipart/form-data" class="editor">
  <?php hidden('save') ?>
  <input type="hidden" name="id" value="<?=e($id)?>">
  <input type="hidden" name="version" value="<?=e($value('version',(string)$data['version']))?>">
  <section class="panel fields">
    <label>Título do livro<input name="title" maxlength="220" required value="<?=e($value('title'))?>"></label>
    <label>Autor ou autores<input name="author" maxlength="350" required value="<?=e($value('author'))?>"></label>
    <label>Edição do livro<input name="edition" maxlength="120" placeholder="4ª edição · Saraiva Jur · 2025" value="<?=e($value('edition'))?>" <?=$book?'':'required'?>></label>
    <label>Descrição<textarea name="description" rows="5" maxlength="4000" required><?=e($value('description'))?></textarea></label>
    <label>Capa do livro<input id="cover" type="file" name="cover" accept="image/jpeg,image/png,image/webp" <?=$book?'':'required'?>></label>
    <small>JPG, PNG ou WebP de até 5 MB. <?=$book?'Para manter a capa atual, deixe o campo vazio.':''?> Após um erro de envio, selecione novamente a imagem.</small>
    <label>Exibição no site<select name="status">
      <?php $draft=$value('status',($book && !$book['published'])?'draft':'published')==='draft'; ?>
      <option value="published" <?=$draft?'':'selected'?>>Publicado no catálogo</option>
      <option value="draft" <?=$draft?'selected':''?>>Rascunho privado</option>
    </select></label>
    <label>Destaque na página inicial<select name="slot">
      <option value="0">Sem destaque</option>
      <?php foreach ([1,2] as $slot):
          $current='';
          foreach ($books as $entry) if ($entry['slot']===$slot) $current=$entry['title']; ?>
        <option value="<?=$slot?>" <?=(int)$value('slot')===$slot?'selected':''?>><?=$slot?>º destaque<?=e($current?' · '.$current:' · Livre')?></option>
      <?php endforeach ?>
    </select></label>
    <small>Ao ocupar uma posição, o livro anterior continua no catálogo. Salvar como rascunho retira o livro do site e libera o destaque.</small>
    <label>Resumo para a página inicial (opcional)<textarea name="summary" rows="2" maxlength="450"><?=e($value('summary'))?></textarea></label>
    <small>Se deixar em branco, a página inicial usará a descrição.</small>
    <div class="actions"><button class="button gold" id="save"><?=$draft?'Salvar rascunho':'Salvar e publicar'?></button><a href="./">Cancelar</a></div>
  </section>
  <aside><p class="eyebrow">Prévia do catálogo</p><article class="preview">
    <div class="cover-box"><img id="preview-cover" <?=$book?'src="'.e(coverUrl($book)).'"':'hidden'?> alt="Prévia da capa"><span id="empty-cover" <?=$book?'hidden':''?>>Selecione a capa</span></div>
    <div><p data-preview="edition"></p><h2 data-preview="title">Título do livro</h2><strong data-preview="author"></strong><p data-preview="description"></p></div>
  </article></aside>
</form>
<?php else: ?>
<p class="intro">Adicione novos títulos sempre que quiser ou edite os livros cadastrados. Os dois destaques da página inicial podem ser trocados a qualquer momento.</p>
<section aria-label="Livros cadastrados" class="list">
<?php foreach ($books as $key=>$item): ?>
  <article class="row">
    <img src="<?=e(coverUrl($item))?>" alt="" loading="lazy">
    <div><small><?=$item['published']?'Publicado':'Rascunho privado'?><?=$item['slot']?' · '.$item['slot'].'º destaque':''?></small>
      <h2><?=e($item['title'])?></h2><p><?=e($item['author'])?></p><p><?=e($item['edition'])?></p>
    </div><a class="button outline" href="./?editar=<?=e($key)?>" aria-label="Editar <?=e($item['title'])?>">Editar</a>
  </article>
<?php endforeach ?>
</section>
<?php endif ?>
</main></body></html>
