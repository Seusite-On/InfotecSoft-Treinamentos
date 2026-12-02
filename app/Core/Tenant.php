<?php

declare(strict_types=1);

namespace App\Core;

use App\Config\Database;

/**
 * Empresa atual no modo multiempresa (MULTI_TENANT=1, app.zenim.me).
 *
 * O endereço é app.zenim.me/<empresa>/... : o primeiro pedaço do caminho escolhe a empresa
 * (tabela zenim_tenants) e é retirado do REQUEST_URI antes das rotas, então o resto do
 * portal funciona como sempre. Fora do modo multiempresa (o portal da InfotecSoft)
 * nada disto é usado e o prefixo é vazio.
 */
final class Tenant
{
    public const TRIAL_DAYS = 15;
    /** Endereços que não podem virar nome de empresa. */
    public const RESERVED = ['api', 'media', 'cadastro', 'painel', 'entrar', 'login', 'admin', 'app', 'www', 'zenim',
        'suporte', 'ajuda', 'static', 'assets', 'public', 'public_html', 'storage', 'demo', 'teste', 'infotecsoft'];

    private static ?array $current = null;
    private static string $prefix = '';
    private static bool $multi = false;
    /** Página "central" (cadastro, painel) quando não há empresa no endereço. */
    private static ?string $central = null;

    public static function multi(): bool { return self::$multi; }
    public static function current(): ?array { return self::$current; }
    public static function id(): ?int { return self::$current ? (int) self::$current['tenant_id'] : null; }
    public static function prefix(): string { return self::$prefix; }
    public static function central(): ?string { return self::$central; }
    /** Caminho base para links e chamadas: "/acme" no modo multiempresa, "" no portal único. */
    public static function base(): string { return self::$current ? '/' . self::$current['slug'] : ''; }

    /** Chamado pelo bootstrap. Define a empresa (ou a página central) desta requisição. */
    public static function boot(): void
    {
        self::$multi = getenv('MULTI_TENANT') === '1';
        if (!self::$multi) {
            return;
        }
        // Proteção: sem empresa definida, qualquer consulta a tabelas de empresa vai para
        // tabelas que não existem, e nunca para as de outro portal no mesmo banco.
        self::$prefix = 'zz_sem_empresa_';
        if (PHP_SAPI === 'cli') {
            return;
        }
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $seg = explode('/', trim($path, '/'))[0] ?? '';
        if ($seg === '' || in_array(strtolower($seg), ['cadastro', 'painel'], true)) {
            self::$central = $seg === '' ? 'cadastro' : strtolower($seg);
            return;
        }
        $row = self::find($seg);
        if (!$row) {
            self::$central = 'nao-encontrado';
            return;
        }
        if ($path === '/' . $seg) {                                  // /acme -> /acme/
            header('Location: /' . $row['slug'] . '/', true, 301);
            exit;
        }
        self::use($row);
        $rest = substr($path, strlen('/' . $seg)) ?: '/';
        $qs = parse_url($uri, PHP_URL_QUERY);
        $_SERVER['REQUEST_URI'] = $rest . ($qs !== null && $qs !== false ? '?' . $qs : '');
    }

    public static function use(array $row): void
    {
        self::$current = $row;
        self::$prefix = 't' . (int) $row['tenant_id'] . '_';
    }

    public static function find(string $slug): ?array
    {
        if (!preg_match('/^[a-z0-9-]{2,40}$/i', $slug)) return null;
        self::ensureCentral();
        $st = Database::connection()->prepare('SELECT * FROM zenim_tenants WHERE slug = ? LIMIT 1');
        $st->execute([strtolower($slug)]);
        $r = $st->fetch();
        return $r ?: null;
    }

    /** Teste acabou e não foi liberado, ou bloqueado à mão. */
    public static function blocked(?array $t = null): bool
    {
        $t ??= self::$current;
        if (!$t) return false;
        if ($t['status'] === 'bloqueado') return true;
        return $t['status'] === 'teste' && strtotime((string) $t['trial_ends_at']) < time();
    }

    public static function daysLeft(?array $t = null): ?int
    {
        $t ??= self::$current;
        if (!$t || $t['status'] !== 'teste') return null;
        return max(0, (int) ceil((strtotime((string) $t['trial_ends_at']) - time()) / 86400));
    }

    public static function slugError(string $slug): ?string
    {
        if (!preg_match('/^[a-z0-9](?:[a-z0-9-]{1,28}[a-z0-9])$/', $slug)) {
            return 'Use de 3 a 30 letras minúsculas, números ou hífen (sem espaço, sem acento).';
        }
        if (in_array($slug, self::RESERVED, true)) return 'Este endereço não está disponível. Escolha outro.';
        if (self::find($slug)) return 'Este endereço já está em uso. Escolha outro.';
        return null;
    }

    /** Tabela central das empresas (sem prefixo). */
    public static function ensureCentral(): void
    {
        static $done = false;
        if ($done) return;
        $done = true;
        Database::connection()->exec("CREATE TABLE IF NOT EXISTS zenim_tenants (
            tenant_id INT AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(40) NOT NULL,
            name VARCHAR(120) NOT NULL,
            status ENUM('teste','ativo','bloqueado') NOT NULL DEFAULT 'teste',
            plan VARCHAR(20) NULL,
            trial_ends_at DATETIME NOT NULL,
            paid_until DATE NULL,
            owner_name VARCHAR(120) NOT NULL,
            owner_email VARCHAR(150) NOT NULL,
            owner_phone VARCHAR(20) NULL,
            cnpj VARCHAR(18) NULL,
            notes VARCHAR(500) NULL,
            created_ip VARCHAR(45) NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NULL,
            UNIQUE KEY uq_zenim_tenants_slug (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
}
