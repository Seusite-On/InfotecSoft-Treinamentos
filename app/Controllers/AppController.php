<?php

namespace App\Controllers;

use App\Core\Controller;

/** Entrega o portal (página única em app/Views/app.html). */
class AppController extends Controller
{
    public function index(): void
    {
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-cache');
        $t = \App\Core\Tenant::current();
        if ($t === null) {
            readfile(BASE_PATH . '/app/Views/app.html');
            return;
        }
        echo self::forTenant((string) file_get_contents(BASE_PATH . '/app/Views/app.html'), $t);
    }

    /**
     * Portal de uma empresa do Zenim: troca a marca InfotecSoft pelo nome da empresa,
     * faz as chamadas /api e /media irem para /<empresa>/... e mostra a faixa do teste grátis.
     */
    public static function forTenant(string $html, array $t): string
    {
        $name = (string) $t['name'];
        $base = '/' . $t['slug'];
        $days = \App\Core\Tenant::daysLeft($t);
        $html = str_replace(['InfotecSoft Treinamentos', 'InfotecSoft'], [$name . ' · Treinamentos', $name], $html);
        $j = static fn($v) => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $css = '.logo{-webkit-mask:none!important;mask:none!important;background:none!important;aspect-ratio:auto!important;'
            . 'font-weight:800;letter-spacing:-.02em;font-size:22px;line-height:1.1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:inherit}'
            . '.logo::before{content:' . $j($name) . '}.l-art .logo{font-size:30px}header .brand .logo,.side .logo{font-size:18px}.l-mark,.robo-lid-logo{display:none!important}'
            . '#zn-trial{position:fixed;left:50%;bottom:14px;transform:translateX(-50%);z-index:9999;display:flex;align-items:center;gap:10px;'
            . 'background:#0A1F44;color:#fff;border:1px solid rgba(140,190,255,.35);border-radius:99px;padding:8px 8px 8px 16px;'
            . 'font:600 13px Inter,system-ui,sans-serif;box-shadow:0 10px 30px rgba(0,0,0,.3);max-width:calc(100vw - 24px)}'
            . '#zn-trial a{background:#1E6FE0;color:#fff;border-radius:99px;padding:7px 12px;text-decoration:none;white-space:nowrap}'
            . '@media(max-width:760px){#zn-trial{bottom:78px;font-size:12px}}';
        $wa = 'https://wa.me/5564992738032?text=' . rawurlencode('Olá! Quero contratar o Zenim para o portal ' . $base . ' (' . $name . ').');
        $js = 'window.ZBASE=' . $j($base) . ';window.ZTENANT=' . $j(['nome' => $name, 'dias' => $days, 'status' => $t['status']]) . ';'
            . '(function(){var B=window.ZBASE,fx=function(u){return typeof u==="string"&&/^\/(api|media)\//.test(u)?B+u:u};'
            . 'var f=window.fetch;window.fetch=function(u,o){return f.call(this,fx(u),o)};'
            . 'var x=XMLHttpRequest.prototype.open;XMLHttpRequest.prototype.open=function(m,u){arguments[1]=fx(u);return x.apply(this,arguments)};'
            . 'var d=window.ZTENANT.dias,W=' . $j($wa) . ';if(d!==null){document.addEventListener("DOMContentLoaded",function(){'
            . 'var e=document.createElement("div");e.id="zn-trial";var s=document.createElement("span");'
            . 's.textContent=d>0?"Teste grátis: faltam "+d+" dia"+(d>1?"s":""):"Último dia do teste grátis";'
            . 'var a=document.createElement("a");a.href=W;a.target="_blank";a.rel="noopener";a.textContent="Contratar";'
            . 'e.appendChild(s);e.appendChild(a);document.body.appendChild(e)})}})();';
        $inject = '<style>' . $css . '</style><script>' . $js . '</script>';
        $pos = stripos($html, '<head>');
        return $pos === false ? $inject . $html : substr_replace($html, '<head>' . $inject, $pos, 6);
    }

    /** Versão do portal publicada (muda a cada publicação) — o navegador avisa para atualizar. */
    public static function version(): string
    {
        $f = BASE_PATH . '/app/Views/app.html';
        return is_file($f) ? substr(md5((string) filemtime($f) . filesize($f)), 0, 10) : '';
    }

    public function versionJson(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['ok' => true, 'v' => self::version()]);
    }
}
