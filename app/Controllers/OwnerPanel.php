<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\RateLimiter;
use App\Core\Tenant;

/**
 * Painel do dono do Zenim (app.zenim.me/painel): lista as empresas e libera, estende ou bloqueia.
 * Senha: na primeira vez, o dono cria a senha usando o código ZENIM_SETUP_CODE do .env;
 * a senha fica guardada só como hash em storage/zenim_owner.json.
 */
final class OwnerPanel
{
    private function file(): string { return STORAGE_PATH . '/zenim_owner.json'; }

    private function hash(): string
    {
        $f = $this->file();
        $j = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
        return is_array($j) ? (string) ($j['hash'] ?? '') : '';
    }

    public function handle(string $method, string $path): void
    {
        $rl = new RateLimiter(STORAGE_PATH . '/security/central_limits.json');
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $msg = '';
        if ($method === 'POST' && !hash_equals((string) ($_SESSION['zcsrf'] ?? ''), (string) ($_POST['csrf'] ?? ''))) {
            $this->page('login', ['msg' => 'A página expirou. Tente de novo.']);
            return;
        }
        if ($this->hash() === '') {                                   // primeira vez: criar a senha
            if ($method === 'POST' && $path === '/painel/criar') {
                $code = (string) getenv('ZENIM_SETUP_CODE');
                if ($rl->tooManyAttempts('owner:' . $ip, 10, 900)) $msg = 'Muitas tentativas. Espere 15 minutos.';
                elseif ($code === '' || !hash_equals($code, (string) ($_POST['codigo'] ?? ''))) { $rl->hit('owner:' . $ip, 900); $msg = 'Código de configuração incorreto.'; }
                elseif (!password_is_strong((string) ($_POST['senha'] ?? '')) || strlen((string) $_POST['senha']) < 10) $msg = 'A senha precisa de pelo menos 10 caracteres, com letras e números.';
                elseif (($_POST['senha'] ?? '') !== ($_POST['senha2'] ?? '')) $msg = 'As duas senhas não são iguais.';
                else {
                    @mkdir(dirname($this->file()), 0775, true);
                    file_put_contents($this->file(), json_encode(['hash' => password_hash((string) $_POST['senha'], PASSWORD_DEFAULT), 'criado' => date('c')]));
                    @chmod($this->file(), 0600);
                    session_regenerate_id(true);
                    $_SESSION['zowner'] = true;
                    header('Location: /painel', true, 303);
                    return;
                }
            }
            $this->page('painel-criar', ['msg' => $msg]);
            return;
        }
        if ($path === '/painel/sair') { unset($_SESSION['zowner']); header('Location: /painel', true, 303); return; }
        if (empty($_SESSION['zowner'])) {
            if ($method === 'POST' && $path === '/painel/entrar') {
                if ($rl->tooManyAttempts('owner:' . $ip, 10, 900)) $msg = 'Muitas tentativas. Espere 15 minutos.';
                elseif (password_verify((string) ($_POST['senha'] ?? ''), $this->hash())) {
                    $rl->reset('owner:' . $ip);
                    session_regenerate_id(true);
                    $_SESSION['zowner'] = true;
                    header('Location: /painel', true, 303);
                    return;
                } else { $rl->hit('owner:' . $ip, 900); $msg = 'Senha incorreta.'; }
            }
            $this->page('login', ['msg' => $msg]);
            return;
        }
        if ($method === 'POST' && $path === '/painel/acao') {
            $msg = $this->action((int) ($_POST['id'] ?? 0), (string) ($_POST['acao'] ?? ''));
        }
        Tenant::ensureCentral();
        $rows = Database::connection()->query('SELECT * FROM zenim_tenants ORDER BY created_at DESC')->fetchAll();
        $this->page('painel', ['rows' => $rows, 'msg' => $msg]);
    }

    private function action(int $id, string $a): string
    {
        $pdo = Database::connection();
        $set = match ($a) {
            'mes' => ["status = 'ativo', plan = 'mensal', paid_until = DATE_ADD(GREATEST(CURDATE(), COALESCE(paid_until, CURDATE())), INTERVAL 1 MONTH)", 'Liberado por 1 mês.'],
            'ano' => ["status = 'ativo', plan = 'anual', paid_until = DATE_ADD(GREATEST(CURDATE(), COALESCE(paid_until, CURDATE())), INTERVAL 1 YEAR)", 'Liberado por 1 ano.'],
            'mais7' => ["status = 'teste', trial_ends_at = DATE_ADD(GREATEST(NOW(), trial_ends_at), INTERVAL 7 DAY)", 'Teste estendido em 7 dias.'],
            'bloquear' => ["status = 'bloqueado'", 'Portal bloqueado.'],
            'ativar' => ["status = 'ativo'", 'Portal ativo.'],
            default => null,
        };
        if (!$set || $id < 1) return 'Ação inválida.';
        $pdo->prepare('UPDATE zenim_tenants SET ' . $set[0] . ', updated_at = NOW() WHERE tenant_id = ?')->execute([$id]);
        return $set[1];
    }

    private function page(string $view, array $vars): void
    {
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
        $vars['csrf'] = CentralController::csrf();
        echo CentralController::view($view, $vars);
    }
}
