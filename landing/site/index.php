<?php
/*
 * zenim.me — página de venda do Zenim (site separado do portal).
 * Publicar: enviar index.php, .htaccess, landing.html (= ../index.html) e entrar.html (= ../entrar.html) para
 * domains/zenim.me/public_html. Qualquer outro endereço vai para o portal
 * da InfotecSoft (links antigos de quando o portal rodava em zenim.me).
 */
$uri  = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$path = parse_url($uri, PHP_URL_PATH) ?: '/';

if ($path === '/' || $path === '/index.html' || $path === '/index.php') {
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Strict-Transport-Security: max-age=31536000');
    header('Cache-Control: no-cache');
    readfile(__DIR__ . '/landing.html');
    exit;
}

// Área do cliente: a pessoa digita o endereço do portal da empresa dela
if ($path === '/entrar' || $path === '/entrar/' || $path === '/login') {
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Cache-Control: no-cache');
    readfile(__DIR__ . '/entrar.html');
    exit;
}

$get = in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true);
header('Location: https://infotecsoft.zenim.me' . $uri, true, $get ? 301 : 308);
