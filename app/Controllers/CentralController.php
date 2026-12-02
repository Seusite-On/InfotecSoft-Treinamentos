<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Migrator;
use App\Core\RateLimiter;
use App\Core\Tenant;
use App\Core\TenantPDO;

/**
 * Páginas do Zenim que não pertencem a nenhuma empresa (app.zenim.me):
 *  /cadastro  -> a empresa cria o próprio portal com 15 dias grátis
 *  /painel    -> o dono do Zenim vê as empresas e libera / bloqueia
 * e a tela de "teste encerrado" de um portal bloqueado.
 */
final class CentralController
{
    private const WHATS = '5564992738032';

    public function handle(string $page): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
        if ($page === 'cadastro') {
            if ($method === 'POST' && $path === '/cadastro/api') { $this->signup(); return; }
            if ($path === '/') { header('Location: /cadastro', true, 302); return; }
            $this->html(self::view('cadastro', ['csrf' => self::csrf()]));
            return;
        }
        if ($page === 'painel') { (new OwnerPanel())->handle($method, $path); return; }
        http_response_code(404);
        $this->html(self::view('nao-encontrado', []));
    }

    /** Portal bloqueado (teste acabou ou bloqueio manual). */
    public static function blockedPage(array $t): void
    {
        $api = str_starts_with((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/api/');
        http_response_code(402);
        if ($api) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'blocked' => true, 'message' => 'O teste grátis deste portal terminou. Fale com o Zenim para continuar.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        $wa = 'https://wa.me/' . self::WHATS . '?text=' . rawurlencode('Olá! Quero contratar o Zenim para o portal /' . $t['slug'] . ' (' . $t['name'] . ').');
        echo self::view('bloqueado', ['name' => $t['name'], 'wa' => $wa, 'teste' => $t['status'] === 'teste']);
    }

    private function signup(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $in = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($in) || !hash_equals((string) ($_SESSION['zcsrf'] ?? ''), (string) ($in['csrf'] ?? ''))) {
            $this->json(419, ['ok' => false, 'message' => 'A página expirou. Recarregue e tente de novo.']);
            return;
        }
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $rl = new RateLimiter(STORAGE_PATH . '/security/central_limits.json');
        if ($rl->tooManyAttempts('signup:' . $ip, 5, 86400)) {
            $this->json(429, ['ok' => false, 'message' => 'Muitos cadastros deste local hoje. Tente amanhã ou fale com a gente no WhatsApp.']);
            return;
        }
        $v = [
            'empresa' => trim((string) ($in['empresa'] ?? '')),
            'slug' => strtolower(trim((string) ($in['slug'] ?? ''))),
            'cnpj' => preg_replace('/\D/', '', (string) ($in['cnpj'] ?? '')),
            'nome' => trim((string) ($in['nome'] ?? '')),
            'email' => strtolower(trim((string) ($in['email'] ?? ''))),
            'fone' => preg_replace('/\D/', '', (string) ($in['fone'] ?? '')),
            'user' => trim((string) ($in['user'] ?? '')),
            'pw' => (string) ($in['pw'] ?? ''),
        ];
        $e = [];
        if (mb_strlen($v['empresa']) < 2 || mb_strlen($v['empresa']) > 80) $e['empresa'] = 'Informe o nome da empresa.';
        if ($err = Tenant::slugError($v['slug'])) $e['slug'] = $err;
        if (strlen($v['cnpj']) !== 14 || !valid_cnpj($v['cnpj'])) $e['cnpj'] = 'CNPJ inválido. Confira os números.';
        if (count(array_filter(explode(' ', $v['nome']), fn($p) => mb_strlen($p) > 1)) < 2 || mb_strlen($v['nome']) > 120) $e['nome'] = 'Informe seu nome e sobrenome.';
        if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($v['email']) > 150) $e['email'] = 'Informe um e-mail válido.';
        if (strlen($v['fone']) < 10 || strlen($v['fone']) > 13) $e['fone'] = 'Informe um WhatsApp com DDD.';
        if (!preg_match('/^[a-zA-Z0-9._-]{3,30}$/', $v['user'])) $e['user'] = 'Use de 3 a 30 caracteres: letras, números, ponto, hífen ou _.';
        if (!password_is_strong($v['pw'])) $e['pw'] = password_rule_message();
        if ($e) { $this->json(422, ['ok' => false, 'errors' => $e]); return; }
        $rl->hit('signup:' . $ip, 86400);

        try {
            $t = self::createTenant($v, $ip);
        } catch (\Throwable $ex) {
            error_log('[zenim] falha ao criar empresa: ' . $ex->getMessage());
            $this->json(500, ['ok' => false, 'message' => 'Não foi possível criar o portal agora. Tente de novo em instantes.']);
            return;
        }
        $this->json(200, ['ok' => true, 'url' => '/' . $t['slug'] . '/', 'usuario' => $v['user'], 'dias' => Tenant::TRIAL_DAYS]);
    }

    /** Cria a empresa, as tabelas dela (vazias) e o administrador. Desfaz tudo se algo falhar. */
    public static function createTenant(array $v, string $ip = ''): array
    {
        $pdo = Database::connection();
        Tenant::ensureCentral();
        $now = date('Y-m-d H:i:s');
        $pdo->prepare('INSERT INTO zenim_tenants (slug, name, status, trial_ends_at, owner_name, owner_email, owner_phone, cnpj, created_ip, created_at)
            VALUES (?, ?, \'teste\', ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$v['slug'], $v['empresa'], date('Y-m-d H:i:s', time() + Tenant::TRIAL_DAYS * 86400),
                $v['nome'], $v['email'], $v['fone'] ?: null, format_doc($v['cnpj']), mb_substr($ip, 0, 45), $now]);
        $id = (int) $pdo->lastInsertId();
        $t = Tenant::find($v['slug']);
        $previous = Tenant::current();
        Tenant::use($t);
        try {
            Migrator::run();
            // As migrações trazem o catálogo da InfotecSoft: o portal novo começa vazio
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            foreach (TenantPDO::TABLES as $tb) {
                if ($tb !== 'migrations') $pdo->exec("DELETE FROM $tb");
            }
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            $pdo->prepare('INSERT INTO companies (cnpj, name, active, created_at) VALUES (?, ?, 1, ?)')->execute([$v['cnpj'], $v['empresa'], $now]);
            $cid = (int) $pdo->lastInsertId();
            $pdo->prepare("INSERT INTO users (name, company_name, company_id, document, email, username, password, must_change_password, role, status, created_at, notif_seen_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 0, 'admin', 'aprovado', ?, ?)")
                ->execute([$v['nome'], $v['empresa'], $cid, format_doc($v['cnpj']), $v['email'], $v['user'], password_hash($v['pw'], PASSWORD_DEFAULT), $now, $now]);
        } catch (\Throwable $ex) {
            try {
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
                foreach (TenantPDO::TABLES as $tb) $pdo->exec("DROP TABLE IF EXISTS $tb");
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            } catch (\Throwable $ignored) {}
            $previous ? Tenant::use($previous) : null;
            $pdo->prepare('DELETE FROM zenim_tenants WHERE tenant_id = ?')->execute([$id]);
            throw $ex;
        }
        $previous ? Tenant::use($previous) : null;
        return $t;
    }

    public static function csrf(): string
    {
        if (empty($_SESSION['zcsrf'])) $_SESSION['zcsrf'] = bin2hex(random_bytes(24));
        return $_SESSION['zcsrf'];
    }

    /** Monta uma página de app/Views/zenim/<nome>.php com as variáveis dadas. */
    public static function view(string $name, array $vars): string
    {
        $e = static fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        extract($vars, EXTR_SKIP);
        ob_start();
        require BASE_PATH . '/app/Views/zenim/_topo.php';
        require BASE_PATH . '/app/Views/zenim/' . $name . '.php';
        require BASE_PATH . '/app/Views/zenim/_fim.php';
        return (string) ob_get_clean();
    }

    private function html(string $s): void
    {
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        echo $s;
    }

    private function json(int $code, array $data): void
    {
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
