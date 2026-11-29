<?php
/** Add missing objects from maintained application schemas. Never alter or drop existing objects. */
class SchemaUpdater {
    private $db;
    private $changes = [];
    private $errors = [];

    public function __construct($db) {
        $this->db = $db;
    }

    /** Split SQL outside quoted strings, comments and nested parentheses. */
    public static function splitSql($sql, $delimiter = ';') {
        $parts = []; $part = ''; $depth = 0; $quote = null; $length = strlen($sql);
        for ($i = 0; $i < $length; $i++) {
            $c = $sql[$i]; $next = $sql[$i + 1] ?? '';
            if ($quote !== null) {
                $part .= $c;
                if ($c === '\\' && $next !== '') { $part .= $next; $i++; }
                elseif ($c === $quote) {
                    if ($next === $quote) { $part .= $next; $i++; }
                    else $quote = null;
                }
                continue;
            }
            if ($c === "'" || $c === '"' || $c === '`') { $quote = $c; $part .= $c; continue; }
            if (($c === '-' && $next === '-' && ctype_space($sql[$i + 2] ?? ' ')) || $c === '#') {
                while ($i < $length && $sql[$i] !== "\n") $i++;
                $part .= ' '; continue;
            }
            if ($c === '/' && $next === '*') {
                $end = strpos($sql, '*/', $i + 2);
                if ($end === false) throw new RuntimeException('Unclosed schema comment');
                $i = $end + 1; $part .= ' '; continue;
            }
            if ($c === '(') $depth++;
            elseif ($c === ')') $depth--;
            if ($depth < 0) throw new RuntimeException('Unbalanced schema parentheses');
            if ($c === $delimiter && $depth === 0) {
                if (trim($part) !== '') $parts[] = trim($part);
                $part = '';
            } else $part .= $c;
        }
        if ($quote !== null || $depth !== 0) throw new RuntimeException('Incomplete schema definition');
        if (trim($part) !== '') $parts[] = trim($part);
        return $parts;
    }

    private static function identifier($name) {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', $name)) throw new RuntimeException('Invalid schema identifier');
        return '`' . $name . '`';
    }

    public static function definitions($files) {
        $tables = [];
        foreach ($files as $file) {
            $sql = file_get_contents($file);
            if ($sql === false) throw new RuntimeException('Schema file unavailable: ' . basename($file));
            foreach (self::splitSql($sql) as $statement) {
                if (!preg_match('/^CREATE TABLE(?: IF NOT EXISTS)?\s+`?([a-zA-Z_][a-zA-Z0-9_]*)`?\s*\((.*)\)\s*(ENGINE\s*=.*)$/is', $statement, $m)) throw new RuntimeException('Unsupported statement in ' . basename($file));
                $table = $m[1]; $columns = []; $indexes = []; $constraints = []; $constraintAliases = [];
                foreach (self::splitSql($m[2], ',') as $definition) {
                    if (preg_match('/^PRIMARY\s+KEY\b/i', $definition)) $indexes['PRIMARY'] = $definition;
                    elseif (preg_match('/^(?:(?:UNIQUE|FULLTEXT|SPATIAL)\s+)?(?:KEY|INDEX)\s+`?([a-zA-Z_][a-zA-Z0-9_]*)`?\s*\(/i', $definition, $key)) $indexes[$key[1]] = $definition;
                    elseif (preg_match('/^CONSTRAINT\s+`?([a-zA-Z_][a-zA-Z0-9_]*)`?\s+(?:FOREIGN KEY|CHECK)\b/i', $definition, $constraint)) $constraints[$constraint[1]] = $definition;
                    elseif (preg_match('/^`?([a-zA-Z_][a-zA-Z0-9_]*)`?\s+/', $definition, $column) && !preg_match('/^(?:FOREIGN|CHECK|CONSTRAINT|UNIQUE)\b/i', $definition)) {
                        // Normalize inline keys so they can be repaired even when
                        // the column itself already exists (managed-business IDs).
                        if (preg_match('/\s+PRIMARY\s+KEY\b/i', $definition)) {
                            $definition = preg_replace('/\s+PRIMARY\s+KEY\b/i', '', $definition);
                            $indexes['PRIMARY'] = 'PRIMARY KEY (' . self::identifier($column[1]) . ')';
                        }
                        // Exported JSON columns carry inline CHECK clauses. Give
                        // these a stable name so an existing column can be repaired.
                        if (preg_match('/\s+CHECK\s*(\(.*\))\s*$/is', $definition, $check, PREG_OFFSET_CAPTURE)) {
                            $name = 'chk_schema_' . substr(hash('sha256', $table . ':' . $column[1]), 0, 20);
                            $constraints[$name] = 'CONSTRAINT ' . self::identifier($name) . ' CHECK ' . $check[1][0];
                            // MariaDB names the original inline JSON check after its column.
                            $constraintAliases[$name] = [$column[1]];
                            $definition = substr($definition, 0, $check[0][1]);
                        }
                        $columns[$column[1]] = $definition;
                    }
                    else throw new RuntimeException('Unsupported definition in ' . $table);
                }
                $tables[$table] = ['create' => 'CREATE TABLE ' . self::identifier($table) . ' (' . implode(",\n", array_merge(array_values($columns), array_values($indexes), array_values($constraints))) . ') ' . $m[3], 'columns' => $columns, 'indexes' => $indexes, 'constraints' => $constraints, 'constraint_aliases' => $constraintAliases];
            }
        }
        return $tables;
    }

    private function execute($sql) {
        $result = $this->db->query($sql);
        if ($result === false) throw new RuntimeException($this->db->error);
        return $result;
    }

    private function rows($sql) {
        return $this->execute($sql)->fetch_all(MYSQLI_ASSOC);
    }

    private function apply($sql, $table, $items) {
        try {
            $this->execute($sql);
            foreach ($items as $item) $this->changes[] = ['table' => $table, 'item' => $item];
        } catch (Throwable $e) {
            $this->errors[] = ['table' => $table, 'items' => $items, 'error' => $e->getMessage()];
        }
    }

    public function run($files) {
        // Validate the full manifest before executing any DDL.
        $tables = self::definitions($files);
        $existing = [];
        foreach ($this->rows("SHOW FULL TABLES WHERE Table_type='BASE TABLE'") as $row) $existing[array_values($row)[0]] = true;
        $views = [];
        foreach ($this->rows("SHOW FULL TABLES WHERE Table_type='VIEW'") as $row) $views[array_values($row)[0]] = true;
        foreach ($tables as $table => $definition) {
            if (isset($views[$table])) { $this->errors[] = ['table'=>$table, 'items'=>['Table'], 'error'=>'A view already uses this name.']; continue; }
            if (!isset($existing[$table])) {
                $this->apply($definition['create'], $table, ['Table']);
                continue;
            }
            try {
                $columns = array_fill_keys(array_map('strtolower', array_column($this->rows('SHOW COLUMNS FROM ' . self::identifier($table)), 'Field')), true);
                $indexes = array_fill_keys(array_map('strtolower', array_column($this->rows('SHOW INDEX FROM ' . self::identifier($table)), 'Key_name')), true);
                $additions = []; $items = [];
                foreach ($definition['columns'] as $name => $sql) {
                    if (isset($columns[strtolower($name)])) continue;
                    $additions[] = 'ADD COLUMN ' . $sql; $items[] = 'Column: ' . $name;
                }
                foreach ($definition['indexes'] as $name => $sql) {
                    if (isset($indexes[strtolower($name)])) continue;
                    $additions[] = 'ADD ' . $sql; $items[] = 'Index: ' . $name;
                }
                // Group columns with indexes so a missing AUTO_INCREMENT primary key
                // can be restored in the same statement as its index.
                if ($additions) $this->apply('ALTER TABLE ' . self::identifier($table) . ' ' . implode(', ', $additions), $table, $items);
            } catch (Throwable $e) {
                $this->errors[] = ['table'=>$table, 'items'=>['Schema inspection'], 'error'=>$e->getMessage()];
            }
        }
        // Foreign keys can refer to tables and columns repaired in the first pass.
        foreach ($tables as $table => $definition) {
            if (!$definition['constraints'] || isset($views[$table])) continue;
            try {
                $escaped = $this->db->real_escape_string($table);
                $existingConstraints = array_fill_keys(array_map('strtolower', array_column($this->rows("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$escaped'"), 'CONSTRAINT_NAME')), true);
                foreach ($definition['constraints'] as $name => $sql) {
                    $names = array_merge([$name], $definition['constraint_aliases'][$name] ?? []);
                    $present = false;
                    foreach ($names as $alias) if (isset($existingConstraints[strtolower($alias)])) $present = true;
                    if (!$present) $this->apply('ALTER TABLE ' . self::identifier($table) . ' ADD ' . $sql, $table, ['Constraint: ' . $name]);
                }
            } catch (Throwable $e) {
                $this->errors[] = ['table'=>$table, 'items'=>['Constraint inspection'], 'error'=>$e->getMessage()];
            }
        }
        return ['success'=>!$this->errors, 'checked_tables'=>count($tables), 'changes'=>$this->changes, 'errors'=>$this->errors];
    }
}
