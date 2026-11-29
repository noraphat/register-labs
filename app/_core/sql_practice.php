<?php
declare(strict_types=1);

/**
 * A deliberately small SQL SELECT parser and in-memory executor.
 * Ported from noraphat.dev (app/Support/SqlPractice.php): student SQL is parsed into an
 * allowlisted AST and run over PHP arrays, it never reaches MySQL.
 */

if (!defined('REG_BOOT')) { http_response_code(404); exit; }

final class SqlPractice
{
    public const MAX_QUERY_BYTES = 1000;
    public const MAX_ROWS = 50;
    public const MAX_EXECUTION_MS = 100;

    // Virtual tables of the register lab, built from lab_members / lab_reg_flows in _core/data.php
    public const COLUMNS = [
        'members' => [
            'id' => 'integer', 'version' => 'string', 'student_id' => 'string', 'first_name' => 'string',
            'last_name' => 'string', 'email' => 'string', 'phone' => 'string', 'photo' => 'string',
            'password_type' => 'string', 'auth_id' => 'string', 'created_at' => 'datetime', 'updated_at' => 'datetime',
        ],
        'flows' => [
            'auth_id' => 'string', 'version' => 'string', 'step' => 'integer', 'accepted' => 'boolean',
            'student_id' => 'string', 'created_at' => 'datetime', 'expires_at' => 'datetime',
        ],
    ];

    private array $tokens = [];
    private int $at = 0;

    public static function tables(): array
    {
        return array_keys(self::COLUMNS);
    }

    public static function schema(string $table): array
    {
        if (!isset(self::COLUMNS[$table])) {
            throw new \InvalidArgumentException('ไม่พบตารางนี้ในชุดข้อมูลฝึก');
        }
        return array_map(
            static fn(string $name, string $type): array => ['name' => $name, 'type' => $type],
            array_keys(self::COLUMNS[$table]),
            array_values(self::COLUMNS[$table])
        );
    }

    /** Parse one allowlisted SELECT statement into an AST. No SQL is sent to the database. */
    public static function parse(string $sql): array
    {
        $sql = trim($sql);
        if ($sql === '') {
            throw new \InvalidArgumentException('กรุณาใส่คำสั่ง SELECT');
        }
        if (strlen($sql) > self::MAX_QUERY_BYTES) {
            throw new \InvalidArgumentException('คำสั่งยาวเกิน ' . self::MAX_QUERY_BYTES . ' bytes');
        }
        $p = new self();
        $p->tokens = $p->tokenize($sql);
        return $p->select();
    }

    /** Execute an already parsed query against rows already scoped to one owner. */
    public static function execute(array $ast, array $rows, ?int $budgetMs = null): array
    {
        $budgetMs ??= self::MAX_EXECUTION_MS;
        if ($budgetMs < 1) {
            throw new \InvalidArgumentException('Query ใช้เวลานานเกินขีดจำกัด กรุณาลดเงื่อนไขหรือจำนวนผลลัพธ์');
        }
        $started = hrtime(true);
        $deadline = $started + ($budgetMs * 1_000_000);
        $filtered = [];
        foreach ($rows as $row) {
            if (hrtime(true) > $deadline) {
                throw new \InvalidArgumentException('Query ใช้เวลานานเกินขีดจำกัด กรุณาลดเงื่อนไขหรือจำนวนผลลัพธ์');
            }
            if ($ast['where'] === null || self::matches($ast['where'], $row, $ast['table'])) {
                $filtered[] = $row;
            }
        }

        if ($ast['order'] !== null) {
            $column = $ast['order']['column'];
            $factor = $ast['order']['direction'] === 'DESC' ? -1 : 1;
            usort($filtered, static function (array $a, array $b) use ($column, $factor): int {
                $cmp = ($a[$column] ?? null) <=> ($b[$column] ?? null);
                return $cmp * $factor;
            });
        }

        $matched = count($filtered);
        $filtered = array_slice($filtered, 0, $ast['limit']);
        $columns = $ast['columns'] === ['*'] ? array_keys(self::COLUMNS[$ast['table']]) : $ast['columns'];
        $out = [];
        foreach ($filtered as $row) {
            if (hrtime(true) > $deadline) {
                throw new \InvalidArgumentException('Query ใช้เวลานานเกินขีดจำกัด กรุณาลดเงื่อนไขหรือจำนวนผลลัพธ์');
            }
            $projected = [];
            foreach ($columns as $column) {
                $projected[$column] = $row[$column] ?? null;
            }
            $out[] = $projected;
        }

        return [
            'table' => $ast['table'], 'columns' => $columns, 'rows' => $out,
            'row_count' => count($out), 'matched_count' => $matched,
            'duration_ms' => round((hrtime(true) - $started) / 1_000_000, 2),
            'limit' => $ast['limit'],
        ];
    }

    private function select(): array
    {
        $this->keyword('SELECT');
        $columns = [];
        if ($this->accept('star')) {
            $columns = ['*'];
        } else {
            do {
                $columns[] = $this->identifier('ชื่อ column');
            } while ($this->accept('comma'));
        }
        $this->keyword('FROM');
        $table = strtolower($this->identifier('ชื่อตาราง'));
        if (!isset(self::COLUMNS[$table])) {
            throw new \InvalidArgumentException('อนุญาตเฉพาะตาราง: ' . implode(', ', self::tables()));
        }
        if ($columns !== ['*']) {
            if (count($columns) !== count(array_unique(array_map('strtolower', $columns)))) {
                throw new \InvalidArgumentException('ระบุ column ซ้ำใน SELECT');
            }
            foreach ($columns as &$column) {
                $column = strtolower($column);
                $this->assertColumn($table, $column);
            }
            unset($column);
        }

        $where = null;
        $order = null;
        $limit = self::MAX_ROWS;
        if ($this->acceptKeyword('WHERE')) {
            $where = $this->orExpression($table);
        }
        if ($this->acceptKeyword('ORDER')) {
            $this->keyword('BY');
            $column = strtolower($this->identifier('column หลัง ORDER BY'));
            $this->assertColumn($table, $column);
            $direction = 'ASC';
            if ($this->acceptKeyword('ASC')) {
                $direction = 'ASC';
            } elseif ($this->acceptKeyword('DESC')) {
                $direction = 'DESC';
            }
            $order = ['column' => $column, 'direction' => $direction];
        }
        if ($this->acceptKeyword('LIMIT')) {
            $token = $this->take('number', 'LIMIT ต้องเป็นจำนวนเต็ม 1–' . self::MAX_ROWS);
            if (!ctype_digit($token['value'])) {
                throw new \InvalidArgumentException('LIMIT ต้องเป็นจำนวนเต็ม 1–' . self::MAX_ROWS);
            }
            $limit = (int) $token['value'];
            if ($limit < 1 || $limit > self::MAX_ROWS) {
                throw new \InvalidArgumentException('LIMIT ต้องอยู่ระหว่าง 1–' . self::MAX_ROWS);
            }
        }
        $this->accept('semicolon');
        $this->take('eof', 'รองรับคำสั่ง SELECT เดียวเท่านั้น');

        return ['type' => 'select', 'table' => $table, 'columns' => $columns, 'where' => $where, 'order' => $order, 'limit' => $limit];
    }

    private function orExpression(string $table): array
    {
        $left = $this->andExpression($table);
        while ($this->acceptKeyword('OR')) {
            $left = ['type' => 'or', 'left' => $left, 'right' => $this->andExpression($table)];
        }
        return $left;
    }

    private function andExpression(string $table): array
    {
        $left = $this->condition($table);
        while ($this->acceptKeyword('AND')) {
            $left = ['type' => 'and', 'left' => $left, 'right' => $this->condition($table)];
        }
        return $left;
    }

    private function condition(string $table): array
    {
        if ($this->accept('lparen')) {
            $node = $this->orExpression($table);
            $this->take('rparen', 'วงเล็บใน WHERE ปิดไม่ครบ');
            return $node;
        }
        $column = strtolower($this->identifier('column ใน WHERE'));
        $this->assertColumn($table, $column);
        if ($this->acceptKeyword('LIKE')) {
            $operator = 'LIKE';
        } else {
            $operator = $this->take('operator', 'รองรับ =, !=, <>, >, <, >=, <= และ LIKE')['value'];
        }
        $value = $this->literal();
        $this->assertValueType($table, $column, $operator, $value);
        return ['type' => 'condition', 'column' => $column, 'operator' => $operator, 'value' => $value];
    }

    private function literal(): mixed
    {
        $t = $this->peek();
        if ($t['type'] === 'string') {
            $this->at++;
            return $t['value'];
        }
        if ($t['type'] === 'number') {
            $this->at++;
            return str_contains($t['value'], '.') ? (float) $t['value'] : (int) $t['value'];
        }
        if ($t['type'] === 'keyword' && in_array($t['value'], ['TRUE', 'FALSE'], true)) {
            $this->at++;
            return $t['value'] === 'TRUE';
        }
        throw new \InvalidArgumentException('ค่าหลัง operator ต้องเป็น string, number, true หรือ false');
    }

    private function assertColumn(string $table, string $column): void
    {
        if (!isset(self::COLUMNS[$table][$column])) {
            throw new \InvalidArgumentException("ไม่พบ column '$column' ในตาราง $table");
        }
    }

    private function assertValueType(string $table, string $column, string $operator, mixed $value): void
    {
        $type = self::COLUMNS[$table][$column];
        if ($operator === 'LIKE' && !in_array($type, ['string', 'datetime'], true)) {
            throw new \InvalidArgumentException('LIKE ใช้ได้กับ column ข้อความเท่านั้น');
        }
        $ok = match ($type) {
            'integer', 'number' => is_int($value) || is_float($value),
            'boolean' => is_bool($value),
            default => is_string($value),
        };
        if (!$ok) {
            throw new \InvalidArgumentException("ชนิดค่าที่ใช้กับ '$column' ไม่ถูกต้อง (ต้องเป็น $type)");
        }
    }

    private static function matches(array $node, array $row, string $table): bool
    {
        if ($node['type'] === 'and') {
            return self::matches($node['left'], $row, $table) && self::matches($node['right'], $row, $table);
        }
        if ($node['type'] === 'or') {
            return self::matches($node['left'], $row, $table) || self::matches($node['right'], $row, $table);
        }
        $actual = $row[$node['column']] ?? null;
        $value = $node['value'];
        return match ($node['operator']) {
            '=' => $actual === $value || (is_numeric($actual) && is_numeric($value) && (float) $actual === (float) $value),
            '!=', '<>' => !($actual === $value || (is_numeric($actual) && is_numeric($value) && (float) $actual === (float) $value)),
            '>' => $actual > $value, '<' => $actual < $value, '>=' => $actual >= $value, '<=' => $actual <= $value,
            'LIKE' => self::like((string) $actual, (string) $value),
            default => false,
        };
    }

    private static function like(string $actual, string $pattern): bool
    {
        $regex = preg_quote($pattern, '/');
        $regex = str_replace(['%', '_'], ['.*', '.'], $regex);
        return preg_match('/^' . $regex . '$/iu', $actual) === 1;
    }

    /** Tokenizer is stateful and rejects comments/unknown punctuation before parsing. */
    private function tokenize(string $sql): array
    {
        $tokens = [];
        $length = strlen($sql);
        for ($i = 0; $i < $length;) {
            $c = $sql[$i];
            if (ctype_space($c)) {
                $i++;
                continue;
            }
            if (($c === '-' && ($sql[$i + 1] ?? '') === '-') || $c === '#' || ($c === '/' && ($sql[$i + 1] ?? '') === '*')) {
                throw new \InvalidArgumentException('ไม่อนุญาต SQL comment ในแบบฝึกหัดนี้');
            }
            if ($c === "'") {
                $i++;
                $value = '';
                $closed = false;
                while ($i < $length) {
                    if ($sql[$i] === "'") {
                        if (($sql[$i + 1] ?? '') === "'") {
                            $value .= "'";
                            $i += 2;
                            continue;
                        }
                        $i++;
                        $closed = true;
                        break;
                    }
                    if (ord($sql[$i]) < 32) {
                        throw new \InvalidArgumentException('string literal มี control character ที่ไม่อนุญาต');
                    }
                    $value .= $sql[$i++];
                }
                if (!$closed) {
                    throw new \InvalidArgumentException('string literal ปิด quote ไม่ครบ');
                }
                $tokens[] = ['type' => 'string', 'value' => $value];
                continue;
            }
            if (ctype_alpha($c) || $c === '_') {
                $start = $i++;
                while ($i < $length && (ctype_alnum($sql[$i]) || $sql[$i] === '_')) {
                    $i++;
                }
                $value = substr($sql, $start, $i - $start);
                $upper = strtoupper($value);
                $keywords = ['SELECT', 'FROM', 'WHERE', 'AND', 'OR', 'LIKE', 'ORDER', 'BY', 'ASC', 'DESC', 'LIMIT', 'TRUE', 'FALSE'];
                $tokens[] = ['type' => in_array($upper, $keywords, true) ? 'keyword' : 'identifier', 'value' => in_array($upper, $keywords, true) ? $upper : $value];
                continue;
            }
            if (ctype_digit($c) || ($c === '-' && ctype_digit($sql[$i + 1] ?? ''))) {
                $start = $i++;
                while ($i < $length && ctype_digit($sql[$i])) {
                    $i++;
                }
                if (($sql[$i] ?? '') === '.') {
                    $i++;
                    if (!ctype_digit($sql[$i] ?? '')) {
                        throw new \InvalidArgumentException('รูปแบบตัวเลขไม่ถูกต้อง');
                    }
                    while ($i < $length && ctype_digit($sql[$i])) {
                        $i++;
                    }
                }
                $tokens[] = ['type' => 'number', 'value' => substr($sql, $start, $i - $start)];
                continue;
            }
            $two = substr($sql, $i, 2);
            if (in_array($two, ['!=', '<>', '>=', '<='], true)) {
                $tokens[] = ['type' => 'operator', 'value' => $two];
                $i += 2;
                continue;
            }
            $single = ['=' => 'operator', '>' => 'operator', '<' => 'operator', '*' => 'star', ',' => 'comma', '(' => 'lparen', ')' => 'rparen', ';' => 'semicolon'];
            if (isset($single[$c])) {
                $tokens[] = ['type' => $single[$c], 'value' => $c];
                $i++;
                continue;
            }
            throw new \InvalidArgumentException("ไม่รองรับอักขระ '$c'");
        }
        $tokens[] = ['type' => 'eof', 'value' => ''];
        return $tokens;
    }

    private function identifier(string $label): string
    {
        return $this->take('identifier', "ต้องระบุ $label")['value'];
    }

    private function keyword(string $value): void
    {
        $t = $this->take('keyword', "ต้องมีคำว่า $value");
        if ($t['value'] !== $value) {
            throw new \InvalidArgumentException("คาดว่าจะพบ $value แต่พบ {$t['value']}");
        }
    }

    private function acceptKeyword(string $value): bool
    {
        $t = $this->peek();
        if ($t['type'] === 'keyword' && $t['value'] === $value) {
            $this->at++;
            return true;
        }
        return false;
    }

    private function accept(string $type): bool
    {
        if ($this->peek()['type'] === $type) {
            $this->at++;
            return true;
        }
        return false;
    }

    private function take(string $type, string $message): array
    {
        $t = $this->peek();
        if ($t['type'] !== $type) {
            throw new \InvalidArgumentException($message);
        }
        $this->at++;
        return $t;
    }

    private function peek(): array
    {
        return $this->tokens[$this->at] ?? ['type' => 'eof', 'value' => ''];
    }
}
