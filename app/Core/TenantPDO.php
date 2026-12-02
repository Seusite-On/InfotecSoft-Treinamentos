<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;

/**
 * Conexão usada no modo multiempresa (MULTI_TENANT=1): cada empresa tem as próprias
 * tabelas no mesmo banco, com um prefixo (t12_users, t12_lessons...). O código do portal
 * continua escrevendo "users", "lessons"... e esta classe troca o nome da tabela antes de
 * mandar o SQL ao MySQL. Assim os dados de uma empresa nunca se misturam com os de outra.
 *
 * Só nomes de tabela fora de textos entre aspas são trocados. Nomes de chave estrangeira
 * (fk_...) também ganham o prefixo, porque precisam ser únicos no banco inteiro.
 */
final class TenantPDO extends PDO
{
    /** Tabelas de cada empresa. Tabela nova numa migração? Acrescente aqui. */
    public const TABLES = [
        'systems', 'modules', 'users', 'user_permissions', 'user_module_access', 'lessons',
        'companies', 'suggestions', 'access_logs', 'lesson_views', 'quizzes', 'quiz_questions',
        'quiz_attempts', 'notif_reads', 'lesson_notes', 'migrations',
    ];

    private static array $cache = [];

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return parent::prepare(self::rewrite($query, Tenant::prefix()), $options);
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $sql = self::rewrite($query, Tenant::prefix());
        return $fetchMode === null ? parent::query($sql) : parent::query($sql, $fetchMode, ...$fetchModeArgs);
    }

    public function exec(string $statement): int|false
    {
        return parent::exec(self::rewrite($statement, Tenant::prefix()));
    }

    public static function rewrite(string $sql, string $prefix): string
    {
        if ($prefix === '') {
            return $sql;
        }
        $key = $prefix . "\0" . $sql;
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }
        static $tables = null;
        $tables ??= array_flip(self::TABLES);
        $out = '';
        $n = strlen($sql);
        $i = 0;
        $prev = '';
        while ($i < $n) {
            $c = $sql[$i];
            if ($c === "'" || $c === '"') {                       // texto entre aspas: copia sem mexer
                $j = $i + 1;
                while ($j < $n) {
                    if ($sql[$j] === '\\') { $j += 2; continue; }
                    if ($sql[$j] === $c) {
                        if ($j + 1 < $n && $sql[$j + 1] === $c) { $j += 2; continue; }
                        break;
                    }
                    $j++;
                }
                $out .= substr($sql, $i, $j - $i + 1);
                $i = $j + 1;
                $prev = $c;
                continue;
            }
            if ($c === '`') {                                      // `identificador`
                $j = strpos($sql, '`', $i + 1);
                $j = $j === false ? $n : $j;
                $name = substr($sql, $i + 1, $j - $i - 1);
                $out .= '`' . (self::isTarget($name, $prev, $tables) ? $prefix . $name : $name) . '`';
                $i = $j + 1;
                $prev = '`';
                continue;
            }
            if ($c === '_' || ctype_alpha($c)) {
                $j = $i + 1;
                while ($j < $n && ($sql[$j] === '_' || ctype_alnum($sql[$j]))) $j++;
                $name = substr($sql, $i, $j - $i);
                $out .= self::isTarget($name, $prev, $tables) ? $prefix . $name : $name;
                $i = $j;
                $prev = 'w';
                continue;
            }
            if (!ctype_space($c)) $prev = $c;
            $out .= $c;
            $i++;
        }
        if (count(self::$cache) > 500) self::$cache = [];
        return self::$cache[$key] = $out;
    }

    private static function isTarget(string $name, string $prev, array $tables): bool
    {
        if ($prev === '.') return false;                           // alias.coluna
        $l = strtolower($name);
        return isset($tables[$l]) || str_starts_with($l, 'fk_');
    }
}
