<?php
$secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'],true)
    && preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$/D',$_SERVER['HTTP_HOST'] ?? '');
if (!$secure && !$local) {
    http_response_code(403);
    exit('Acesse o painel pelo endereço seguro que começa com https://');
}
ini_set('session.use_strict_mode','1');
ini_set('session.use_only_cookies','1');
ini_set('session.gc_maxlifetime','3600');
session_name('DELMANTOBOOKS');
$cookiePath = rtrim(dirname($_SERVER['SCRIPT_NAME']),'/').'/';
session_set_cookie_params(['path'=>$cookiePath,'secure'=>$secure,'httponly'=>true,'samesite'=>'Strict']);
if (!session_start()) {
    http_response_code(503);
    exit('A hospedagem não conseguiu iniciar a sessão. Verifique a configuração de sessões do PHP.');
}
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; img-src 'self' blob:; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function signedIn(array $data): bool {
    return isset($data['user']['hash'], $_SESSION['auth'], $_SESSION['last'])
        && time()-$_SESSION['last'] < 3600
        && hash_equals(hash('sha256',$data['user']['hash']),$_SESSION['auth']);
}

function signIn(array $data): void {
    session_regenerate_id(true);
    $_SESSION = ['auth'=>hash('sha256',$data['user']['hash']), 'last'=>time(), 'csrf'=>bin2hex(random_bytes(32))];
}

function newPassword(): string {
    $pass = $_POST['password'] ?? '';
    if (!is_string($pass) || strlen($pass)<12 || strlen($pass)>72 || trim($pass)==='' || str_contains($pass,chr(0))) {
        throw new DomainException('Use uma senha de pelo menos 12 caracteres e até 72 bytes.');
    }
    if ($pass !== ($_POST['confirm'] ?? '')) throw new DomainException('A confirmação da senha precisa ser igual à senha.');
    return password_hash($pass,PASSWORD_DEFAULT);
}

function authenticate(array &$data, string $action): void {
    $ip = hash('sha256',$_SERVER['REMOTE_ADDR'] ?? '');
    $now = time();
    $data['attempts'] = array_filter($data['attempts'],fn($row)=>$row['until']>$now);
    if (($data['attempts'][$ip]['count'] ?? 0) >= 8) {
        throw new DomainException('Muitas tentativas. Aguarde 15 minutos para tentar novamente.');
    }
    $email = strtolower(field('email',254));
    $ok = false;
    if ($action==='setup' && !$data['user']) {
        $hash = require __DIR__.'/ativacao.php';
        $ok = hash_equals($hash,hash('sha256',field('code',128)));
        if ($ok) {
            if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Informe um e-mail válido.');
            $data['user'] = ['email'=>$email,'hash'=>newPassword()];
        }
    } elseif ($action==='login' && $data['user']) {
        $pass = $_POST['password'] ?? '';
        $ok = is_string($pass) && strlen($pass)<=72 && password_verify($pass,$data['user']['hash'])
            && hash_equals($data['user']['email'],$email);
    }
    if (!$ok) {
        $data['attempts'][$ip] ??= ['count'=>0,'until'=>$now+900];
        $data['attempts'][$ip]['count']++;
        saveState($data);
        throw new DomainException('Confira os dados de acesso e tente novamente.');
    }
    unset($data['attempts'][$ip]);
    saveState($data);
    signIn($data);
}

function processForm(string $action): string {
    if (empty($_POST)) throw new DomainException('O envio excedeu o limite do servidor. Tente uma capa menor.');
    if (!hash_equals($_SESSION['csrf'],(string)($_POST['csrf'] ?? ''))) {
        throw new DomainException('A sessão mudou. Atualize a página e tente novamente.');
    }
    if ($action==='logout') {
        $_SESSION=[];
        session_destroy();
        return '';
    }
    $lock = fopen(DATA.'escrita.lock','c');
    if (!$lock || !flock($lock,LOCK_EX)) throw new RuntimeException('Verifique a permissão de escrita.');
    try {
        clearstatcache();
        $data = state();
        if (in_array($action,['setup','login'],true)) {
            authenticate($data,$action);
            return $action==='setup' ? 'Acesso criado. Você já pode administrar o catálogo.' : '';
        }
        if (!signedIn($data)) throw new DomainException('Entre novamente para continuar.');
        if ($action==='password') {
            if (!password_verify((string)($_POST['current'] ?? ''),$data['user']['hash'])) {
                throw new DomainException('Confira a senha atual.');
            }
            $data['user']['hash'] = newPassword();
            saveState($data);
            signIn($data);
            return 'Senha atualizada.';
        }
        if ($action!=='save') throw new DomainException('Operação inválida.');
        updateBook($data);
        saveState($data);
        return $_POST['status']==='published' ? 'Livro publicado no catálogo.' : 'Rascunho salvo. O livro está visível apenas no painel.';
    } finally {
        flock($lock,LOCK_UN);
        fclose($lock);
    }
}
