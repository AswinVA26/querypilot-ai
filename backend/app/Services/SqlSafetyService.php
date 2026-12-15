<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class SqlSafetyService
{
    /**
     * Conservative lexical guard. Production deployments should add a maintained
     * MySQL SQL parser/AST validator and database-side resource controls.
     */
    public function validate(string $sql): string
    {
        $sql = trim($sql);
        if ($sql === '' || strlen($sql) > 12000) {
            throw ValidationException::withMessages(['sql' => 'SQL is empty or too long.']);
        }

        // One statement only; comments and statement delimiters are rejected.
        if (str_contains($sql, ';') || preg_match('/(--|#|\\/\\*|\\*\\/)/', $sql)) {
            throw ValidationException::withMessages(['sql' => 'Multiple statements and SQL comments are not allowed.']);
        }

        if (!preg_match('/^SELECT\\b/i', $sql)) {
            throw ValidationException::withMessages(['sql' => 'Only SELECT queries are permitted.']);
        }

        $blocked = '/\\b(INSERT|UPDATE|DELETE|REPLACE|DROP|ALTER|CREATE|TRUNCATE|GRANT|REVOKE|CALL|EXEC|EXECUTE|LOAD_FILE|INTO\\s+OUTFILE|INTO\\s+DUMPFILE|LOCK|UNLOCK|SET|USE|HANDLER|PREPARE|DEALLOCATE)\\b/i';
        if (preg_match($blocked, $sql)) {
            throw ValidationException::withMessages(['sql' => 'The query contains a prohibited SQL operation.']);
        }

        // Prevent SELECT ... FOR UPDATE / lock clauses.
        if (preg_match('/\\bFOR\\s+(UPDATE|SHARE)\\b/i', $sql)) {
            throw ValidationException::withMessages(['sql' => 'Locking reads are not permitted.']);
        }

        $max = max(1, (int) config('analytics.max_rows', 500));
        if (!preg_match('/\\bLIMIT\\s+\\d+\\b/i', $sql)) {
            $sql .= ' LIMIT ' . $max;
        } else {
            $sql = preg_replace_callback('/\\bLIMIT\\s+(\\d+)\\b/i', fn ($m) => 'LIMIT ' . min((int) $m[1], $max), $sql, 1);
        }

        return $sql;
    }
}
