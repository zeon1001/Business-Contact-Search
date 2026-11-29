<?php
/**
 * Page Session Manager
 *
 * Tracks page loads with a GUID that is embedded as a SQL comment in all
 * SELECT queries. On each page load, kills zombie SELECTs that have been
 * running longer than the configured timeout.
 */

class DatabaseConnectionException extends RuntimeException {}

class PageSession {
    private $mysqli;
    private $sessionId;
    private $config;
    private $clientIp;
    private $clientOs;
    private $clientBrowser;

    /** @var PageSession|null Singleton for global access */
    private static $instance = null;

    /**
     * @param array $config Application config array
     */
    public function __construct($config) {
        $this->config = $config;
        try {
            $this->mysqli = @new mysqli(
                $config['database']['host'],
                $config['database']['user'],
                $config['database']['pass'],
                $config['database']['db'],
                $config['database']['port'] ?? 3306
            );
        } catch (mysqli_sql_exception $exception) {
            throw new DatabaseConnectionException('PageSession DB connection failed', 0, $exception);
        }

        if ($this->mysqli->connect_errno) {
            throw new DatabaseConnectionException("PageSession DB connection failed: " . $this->mysqli->connect_error);
        }

        $this->sessionId = self::generateUuid();

        // Capture client details from the HTTP request
        $this->clientIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $this->clientOs = self::parseOs($ua);
        $this->clientBrowser = self::parseBrowser($ua);
    }

    /**
     * Boot the session: insert row, kill zombies, purge old sessions.
     *
     * @param string $pageRequested  Route path (e.g. "map", "businesses")
     */
    public function boot($pageRequested) {
        $this->insertSession($pageRequested);
        $this->killZombieQueries();
        $this->purgeOldSessions();
        self::$instance = $this;
    }

    /**
     * Get the current session GUID.
     *
     * @return string UUID v4
     */
    public function getSessionId() {
        return $this->sessionId;
    }

    /**
     * Get the SQL comment prefix to prepend to SELECT queries.
     * Includes session GUID, client IP, OS and browser for process list visibility.
     *
     * @return string e.g. "/* bcs:UUID | ip:1.2.3.4 | Windows 11 | Chrome 131 * /"
     */
    public function getSqlComment() {
        $parts = ['bcs:' . $this->sessionId];
        $parts[] = 'ip:' . $this->clientIp;
        $parts[] = $this->clientOs;
        $parts[] = $this->clientBrowser;
        // Sanitize to prevent premature comment closure from crafted user agents
        $comment = str_replace(['*/', "\0"], ['* /', ''], implode(' | ', $parts));
        return '/* ' . $comment . ' */ ';
    }

    /**
     * Get the singleton instance (set during boot).
     *
     * @return PageSession|null
     */
    public static function getInstance() {
        return self::$instance;
    }

    /**
     * Static helper: returns the SQL comment prefix if a session is active,
     * otherwise returns an empty string. Safe to call from any model.
     *
     * @return string
     */
    public static function sqlPrefix() {
        if (self::$instance !== null) {
            return self::$instance->getSqlComment();
        }
        return '';
    }

    /**
     * Insert a page_sessions row for this request.
     */
    private function insertSession($pageRequested) {
        // Ensure the table exists (silently ignore if already there)
        $this->mysqli->query("
            CREATE TABLE IF NOT EXISTS page_sessions (
                session_id     CHAR(36)     NOT NULL,
                ip_address     VARCHAR(45)  NOT NULL,
                page_requested VARCHAR(255) NOT NULL,
                time_requested DATETIME     NOT NULL DEFAULT (UTC_TIMESTAMP()),
                client_os      VARCHAR(50)  NOT NULL DEFAULT '',
                client_browser VARCHAR(50)  NOT NULL DEFAULT '',
                user_agent     VARCHAR(512) NOT NULL DEFAULT '',
                PRIMARY KEY (session_id),
                INDEX idx_time_requested (time_requested)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Add columns if upgrading from older schema
        $col = $this->mysqli->query("SHOW COLUMNS FROM page_sessions LIKE 'client_os'");
        if ($col && $col->num_rows === 0) {
            $this->mysqli->query("ALTER TABLE page_sessions ADD COLUMN client_os VARCHAR(50) NOT NULL DEFAULT '' AFTER time_requested, ADD COLUMN client_browser VARCHAR(50) NOT NULL DEFAULT '' AFTER client_os, ADD COLUMN user_agent VARCHAR(512) NOT NULL DEFAULT '' AFTER client_browser");
        }
        if ($col) $col->free();

        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $stmt = $this->mysqli->prepare(
            "INSERT INTO page_sessions (session_id, ip_address, page_requested, time_requested, client_os, client_browser, user_agent) VALUES (?, ?, ?, UTC_TIMESTAMP(), ?, ?, ?)"
        );
        if ($stmt) {
            $stmt->bind_param("ssssss", $this->sessionId, $this->clientIp, $pageRequested, $this->clientOs, $this->clientBrowser, $ua);
            $stmt->execute();
            $stmt->close();
        }
    }

    /**
     * Kill SELECT queries that have been running longer than the configured timeout.
     * Only targets queries against the configured database name.
     */
    private function killZombieQueries() {
        $timeout = (int)($this->config['database']['zombie_query_timeout'] ?? 180);
        if ($timeout <= 0) {
            return;
        }

        $dbName = $this->config['database']['db'];

        // Query the process list for long-running SELECTs on our database
        $result = $this->mysqli->query("SHOW FULL PROCESSLIST");
        if (!$result) {
            return;
        }

        while ($row = $result->fetch_assoc()) {
            // Only target queries on our database
            if (strcasecmp($row['db'] ?? '', $dbName) !== 0) {
                continue;
            }

            // Only target active queries (not sleeping connections)
            // 'Query' = text-protocol queries, 'Execute' = prepared-statement execution
            $cmd = $row['Command'] ?? '';
            if (strcasecmp($cmd, 'Query') !== 0 && strcasecmp($cmd, 'Execute') !== 0) {
                continue;
            }

            // Only target queries running longer than the timeout
            if ((int)($row['Time'] ?? 0) < $timeout) {
                continue;
            }

            // Only target SELECT queries (check the Info field after any comment prefix)
            $info = trim($row['Info'] ?? '');
            // Strip leading SQL comment if present
            $stripped = preg_replace('#^/\*.*?\*/\s*#', '', $info);
            if (stripos($stripped, 'SELECT') !== 0) {
                continue;
            }

            // Don't kill our own connection
            if ((int)$row['Id'] === (int)$this->mysqli->thread_id) {
                continue;
            }

            // Kill the zombie query
            $threadId = (int)$row['Id'];
            $this->mysqli->query("KILL {$threadId}");
        }

        $result->free();
    }

    /**
     * Remove page_sessions rows older than 24 hours.
     */
    private function purgeOldSessions() {
        $this->mysqli->query(
            "DELETE FROM page_sessions WHERE time_requested < UTC_TIMESTAMP() - INTERVAL 24 HOUR"
        );
    }

    /**
     * Generate a UUID v4.
     *
     * @return string e.g. "550e8400-e29b-41d4-a716-446655440000"
     */
    private static function generateUuid() {
        $data = random_bytes(16);
        // Set version to 0100 (UUID v4)
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        // Set bits 6-7 to 10 (RFC 4122 variant)
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    /**
     * Parse operating system from User-Agent string.
     */
    private static function parseOs($ua) {
        if (empty($ua)) return 'Unknown OS';

        if (preg_match('/Windows NT 10\.0/', $ua)) {
            // Windows 10 and 11 both report NT 10.0; can't distinguish reliably
            return 'Windows 10/11';
        }
        if (preg_match('/Windows NT (\d+\.\d+)/', $ua, $m)) {
            $map = ['6.3' => '8.1', '6.2' => '8', '6.1' => '7', '6.0' => 'Vista', '5.1' => 'XP'];
            return 'Windows ' . ($map[$m[1]] ?? $m[1]);
        }
        if (preg_match('/Mac OS X ([\d_]+)/', $ua, $m)) {
            return 'macOS ' . str_replace('_', '.', $m[1]);
        }
        if (preg_match('/Android ([\d.]+)/', $ua, $m)) return 'Android ' . $m[1];
        if (preg_match('/iPhone OS ([\d_]+)/', $ua, $m)) return 'iOS ' . str_replace('_', '.', $m[1]);
        if (preg_match('/iPad.*OS ([\d_]+)/', $ua, $m)) return 'iPadOS ' . str_replace('_', '.', $m[1]);
        if (stripos($ua, 'CrOS') !== false) return 'ChromeOS';
        if (stripos($ua, 'Linux') !== false) return 'Linux';

        return 'Unknown OS';
    }

    /**
     * Parse browser name and major version from User-Agent string.
     */
    private static function parseBrowser($ua) {
        if (empty($ua)) return 'Unknown Browser';

        // Order matters: check specific browsers before generic Chrome/Safari
        if (preg_match('/Edg(?:e|A|iOS)?\/([\d]+)/', $ua, $m)) return 'Edge ' . $m[1];
        if (preg_match('/OPR\/([\d]+)/', $ua, $m)) return 'Opera ' . $m[1];
        if (preg_match('/Vivaldi\/([\d.]+)/', $ua, $m)) return 'Vivaldi ' . $m[1];
        if (preg_match('/Brave/', $ua)) return 'Brave';
        if (preg_match('/Firefox\/([\d]+)/', $ua, $m)) return 'Firefox ' . $m[1];
        if (preg_match('/Chrome\/([\d]+)/', $ua, $m)) return 'Chrome ' . $m[1];
        if (preg_match('/Version\/([\d.]+).*Safari/', $ua, $m)) return 'Safari ' . $m[1];

        return 'Unknown Browser';
    }

    public function close() {
        if ($this->mysqli) {
            $this->mysqli->close();
            $this->mysqli = null;
        }
    }
}
