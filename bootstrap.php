<?php

declare(strict_types=1);
date_default_timezone_set('America/Sao_Paulo');

error_reporting(E_ALL);
ini_set('display_errors', '0');      // a API responde JSON; erros vão para o log (ver handler abaixo)
ini_set('log_errors', '1');

define('BASE_PATH', __DIR__);

/* ---------- Autoload: Composer se existir; senão, PSR-4 próprio (App\ -> app/) ---------- */
$composer = __DIR__ . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
if (is_file($composer)) {
    require $composer;
} else {
    spl_autoload_register(static function (string $class): void {
        if (str_starts_with($class, 'App\\')) {
            $file = __DIR__ . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
            if (is_file($file)) {
                require $file;
            }
        }
    });
}

/* ---------- .env (phpdotenv se instalado; senão, leitor simples com as mesmas regras) ----------
 * Procura primeiro na pasta do projeto e depois na pasta de cima. Na hospedagem com deploy por Git,
 * o projeto fica dentro de public_html e o .env fica FORA dela (domains/<site>/.env), assim o Git
 * nunca apaga nem expõe o arquivo. */
$envDir = null;
foreach ([BASE_PATH, dirname(BASE_PATH)] as $d) {
    if (is_file($d . '/.env')) { $envDir = $d; break; }
}
/* site.env (opcional, ao lado do .env): ajustes só deste site, lidos ANTES do .env e por isso
 * têm prioridade. Usado no app.zenim.me (MULTI_TENANT, ZENIM_SETUP_CODE, STORAGE_PATH) para não
 * precisar mexer no .env copiado do portal. */
if ($envDir !== null && is_file($envDir . '/site.env')) {
    foreach (file($envDir . '/site.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim(preg_replace('/^\xEF\xBB\xBF/', '', $line));
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        $v = trim($v, "\"'");
        putenv("$k=$v");
        $_ENV[$k] = $v;
        $_SERVER[$k] = $v;
    }
}
if ($envDir !== null && class_exists(\Dotenv\Dotenv::class)) {
    \Dotenv\Dotenv::createImmutable($envDir)->safeLoad();
} elseif ($envDir !== null) {
    foreach (file($envDir . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim(preg_replace('/^\xEF\xBB\xBF/', '', $line)); // ignora BOM (arquivo salvo pelo Bloco de Notas/PowerShell)
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        $v = trim($v, "\"'");
        if (getenv($k) === false) {
            putenv("$k=$v");
            $_ENV[$k] = $v;
        }
    }
}

/* Multiempresa (app.zenim.me): descobre a empresa pelo endereço antes de tudo */
\App\Core\Tenant::boot();

/* Pasta de dados (vídeos enviados, miniaturas, limites de acesso). STORAGE_PATH no .env manda;
 * senão, se o .env está fora do projeto, os dados ficam ao lado dele (fora da pasta pública). */
$storage = getenv('STORAGE_PATH') ?: '';
if ($storage === '') {
    $storage = ($envDir !== null && $envDir !== BASE_PATH) ? $envDir . '/storage' : BASE_PATH . '/storage';
}
if (\App\Core\Tenant::id() !== null) {
    $storage = rtrim($storage, '/\\') . '/tenants/' . \App\Core\Tenant::id();   // cada empresa com a sua pasta
}
define('STORAGE_PATH', rtrim($storage, '/\\'));
unset($envDir, $storage);

foreach (glob(__DIR__ . '/app/Helpers/*.php') as $helper) {
    require_once $helper;
}

/* Scripts de linha de comando (migrate, seed) só precisam até aqui */
if (PHP_SAPI === 'cli') {
    return;
}

// Security Headers (mesmo padrão do Stok Net + liberações do player do YouTube e dos vídeos)
header_remove('X-Powered-By');
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: SAMEORIGIN");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()");
header("Cross-Origin-Opener-Policy: same-origin");
if (is_https()) {
    header("Strict-Transport-Security: max-age=31536000; includeSubDomains");
}
header("Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'; object-src 'none'; "
    . "script-src 'self' 'unsafe-inline' https://www.youtube.com https://s.ytimg.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
    . "img-src 'self' data: blob: https://img.youtube.com https://i.ytimg.com https://*.ytimg.com; font-src 'self' data: https://fonts.gstatic.com; "
    . "connect-src 'self'; media-src 'self' blob:; frame-src https://www.youtube-nocookie.com https://www.youtube.com"
    . (is_https() ? "; upgrade-insecure-requests" : ""));

// Erros não tratados viram JSON 500 nas rotas /api (e nunca expõem detalhes ao usuário)
set_exception_handler(static function (\Throwable $e): void {
    error_log('[treinamentos] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    $msg = 'Erro interno no servidor.';
    if ($e instanceof \PDOException) {
        $msg = 'Serviço temporariamente indisponível. Tente novamente em instantes.';
    }
    echo json_encode(['ok' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
});

// Depois de um deploy por Git (sem terminal), aplica as migrações pendentes na primeira visita
\App\Core\Migrator::autoRun();

$routesFile = __DIR__ . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . 'web.php';
if (is_file($routesFile)) {
    require $routesFile;
}

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = is_https();
    $sid = 'treinamentos_sid' . (\App\Core\Tenant::multi() ? '_' . (\App\Core\Tenant::id() ?? 'central') : '');
    session_name($isHttps ? '__Host-' . $sid : $sid);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.gc_maxlifetime', '43200');
    session_start();
    // Sessão expira após 12 h sem uso
    if (isset($_SESSION['user'], $_SESSION['last_seen']) && time() - (int) $_SESSION['last_seen'] > 43200) {
        \App\Core\Auth::logout();
        session_start();
    }
    $_SESSION['last_seen'] = time();
    // Uma sessão nunca vale em outra empresa (mesmo copiando o cookie)
    if (\App\Core\Tenant::multi()) {
        $tk = \App\Core\Tenant::id() ?? 'central';
        if (isset($_SESSION['tenant']) && $_SESSION['tenant'] !== $tk) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['tenant'] = $tk;
    }
}
