<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

/**
 * Aplica os arquivos database/migrations/*.sql que ainda não estão na tabela `migrations`.
 * Usado pelo script database/scripts/migrate.php e, sozinho, na primeira visita depois de um
 * deploy por Git (autoRun), quando não há terminal para rodar o script.
 */
final class Migrator
{
    /** Erros do MySQL que significam "já aplicado" (coluna/índice/tabela já existe ou já foi removida). */
    private const IGNORE = [1050, 1060, 1061, 1091];

    public static function files(): array
    {
        $dir = BASE_PATH . '/database/migrations';
        $files = array_merge(glob($dir . '/*.sql') ?: [], glob($dir . '/*.SQL') ?: []);
        sort($files);
        return $files;
    }

    /**
     * Roda as migrações pendentes. $log recebe uma linha por evento.
     * @return int quantas foram aplicadas
     * @throws \Throwable na primeira que falhar (as anteriores continuam gravadas)
     */
    public static function run(?callable $log = null): int
    {
        $log ??= static function (string $m): void {};
        $db = DB::connection();
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('CREATE TABLE IF NOT EXISTS migrations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )');
        $done = $db->query('SELECT migration FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
        $files = self::files();
        $log('Found ' . count($files) . ' migration files');
        $log('Already executed: ' . count($done));

        $count = 0;
        foreach ($files as $file) {
            $name = basename($file);
            if (in_array($name, $done, true)) {
                continue;
            }
            $log("Migrating: $name");
            $statements = array_filter(array_map('trim', explode(';', (string) file_get_contents($file))));
            foreach ($statements as $sql) {
                try {
                    $db->exec($sql);
                } catch (PDOException $e) {
                    if (in_array((int) ($e->errorInfo[1] ?? 0), self::IGNORE, true)) {
                        $log('   [!] Ignorado (já aplicado): ' . substr($sql, 0, 50) . '...');
                        continue;
                    }
                    $log("Failed:    $name");
                    throw $e;
                }
            }
            $db->prepare('INSERT INTO migrations (migration) VALUES (?)')->execute([$name]);
            $log("Migrated:  $name");
            $count++;
        }
        return $count;
    }

    /**
     * Confere de forma barata (um arquivo de marcação) se há migração nova desde a última visita.
     * Se houver, roda uma única vez, com trava, e grava a marcação. Nunca derruba a página:
     * se falhar, registra no log e tenta de novo na próxima visita.
     */
    public static function autoRun(): void
    {
        if (getenv('AUTO_MIGRATE') === '0') {
            return;
        }
        if (Tenant::multi() && Tenant::id() === null) {
            return; // página central: não há tabelas de empresa para atualizar
        }
        $files = self::files();
        if ($files === []) {
            return;
        }
        $stamp = count($files) . '|' . basename(end($files));
        $dir = STORAGE_PATH . '/security';
        $mark = $dir . '/schema_version.txt';
        if (is_file($mark) && trim((string) @file_get_contents($mark)) === $stamp) {
            return;
        }
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return;
        }
        $lock = @fopen($dir . '/migrate.lock', 'c');
        if ($lock === false) {
            return;
        }
        try {
            if (!flock($lock, LOCK_EX)) {
                return;
            }
            if (is_file($mark) && trim((string) @file_get_contents($mark)) === $stamp) {
                return; // outra requisição já aplicou enquanto esta esperava
            }
            $n = self::run();
            @file_put_contents($mark, $stamp);
            if ($n > 0) {
                error_log("[treinamentos] migrações aplicadas automaticamente: $n");
            }
        } catch (\Throwable $e) {
            error_log('[treinamentos] falha na migração automática: ' . $e->getMessage());
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
