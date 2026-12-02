<?php

/*
 * zenim.me = página de venda do Zenim; o portal roda em infotecsoft.zenim.me.
 * Só vale quando o projeto foi publicado por Git DENTRO da pasta pública do site
 * (…/public_html/public_html/index.php). No formato antigo (publicar-hostinger.bat),
 * zenim.me continua sendo o portal, para nada quebrar antes da mudança.
 */
$zHost = strtolower(preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
$zGitLayout = basename(dirname(__DIR__)) === 'public_html' || getenv('ZENIM_LANDING') === '1';
if ($zGitLayout && in_array($zHost, ['zenim.me', 'www.zenim.me'], true)) {
    $zUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $zPath = parse_url($zUri, PHP_URL_PATH) ?: '/';
    if ($zPath === '/' || $zPath === '/index.html') {
        header('Content-Type: text/html; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Cache-Control: no-cache');
        readfile(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'landing' . DIRECTORY_SEPARATOR . 'index.html');
        exit;
    }
    // Qualquer outro endereço antigo (API, vídeos, links) vai para o portal novo
    $zGet = in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true);
    header('Location: https://infotecsoft.zenim.me' . $zUri, true, $zGet ? 301 : 308);
    exit;
}
unset($zHost, $zGitLayout);

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Core\Route;
use App\Core\Tenant;

// Zenim multiempresa (app.zenim.me): cadastro/painel e portais com teste encerrado
if (Tenant::multi()) {
    if (Tenant::central() !== null) {
        (new \App\Controllers\CentralController())->handle(Tenant::central());
        exit;
    }
    if (Tenant::blocked()) {
        \App\Controllers\CentralController::blockedPage(Tenant::current());
        exit;
    }
}

Route::dispatch();
