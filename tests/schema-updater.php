<?php
// Run: php tests/schema-updater.php (no database connection or extensions required).
require_once __DIR__ . '/../app/models/SchemaUpdater.php';
if (!defined('MYSQLI_ASSOC')) define('MYSQLI_ASSOC', 1);
function verify($condition, $message) { if (!$condition) throw new RuntimeException($message); }
class SchemaTestRows {
    private $rows;
    public function __construct($rows) { $this->rows = $rows; }
    public function fetch_all($mode) { return $this->rows; }
}
class SchemaTestDatabase {
    public $tables = []; public $queries = []; public $failTable = null; public $views = [];
    private $definitions;
    public function __construct($definitions) { $this->definitions = $definitions; }
    public function real_escape_string($value) { return addslashes($value); }
    public function query($sql) {
        $this->queries[] = $sql;
        if (strpos($sql, 'SHOW FULL TABLES') === 0) {
            $names = strpos($sql, "'VIEW'") !== false ? $this->views : array_keys($this->tables);
            return new SchemaTestRows(array_map(function($name) { return ['Tables_in_test'=>$name, 'Table_type'=>'BASE TABLE']; }, $names));
        }
        if (preg_match('/^SHOW (COLUMNS|INDEX) FROM `([^`]+)`/', $sql, $m)) {
            if (!isset($this->tables[$m[2]])) throw new RuntimeException('Missing table');
            $key = $m[1] === 'COLUMNS' ? 'columns' : 'indexes'; $field = $m[1] === 'COLUMNS' ? 'Field' : 'Key_name';
            return new SchemaTestRows(array_map(function($name) use ($field) { return [$field=>$name]; }, array_keys($this->tables[$m[2]][$key])));
        }
        if (preg_match("/TABLE_NAME='([^']+)'/", $sql, $m)) {
            if (!isset($this->tables[$m[1]])) throw new RuntimeException('Missing table');
            return new SchemaTestRows(array_map(function($name) { return ['CONSTRAINT_NAME'=>$name]; }, array_keys($this->tables[$m[1]]['constraints'])));
        }
        if (preg_match('/^CREATE TABLE `([^`]+)`/', $sql, $m)) {
            if ($m[1] === $this->failTable) throw new RuntimeException('Test permission error');
            $this->tables[$m[1]] = $this->definitions[$m[1]]; return true;
        }
        if (preg_match('/^ALTER TABLE `([^`]+)` (.+)$/s', $sql, $m)) {
            if ($m[1] === $this->failTable) throw new RuntimeException('Test permission error');
            if (!isset($this->tables[$m[1]])) throw new RuntimeException('Missing table');
            foreach (SchemaUpdater::splitSql($m[2], ',') as $addition) {
                if (preg_match('/^ADD COLUMN `?([a-zA-Z_][a-zA-Z0-9_]*)/', $addition, $column)) $this->tables[$m[1]]['columns'][$column[1]] = $addition;
                elseif (strpos($addition, 'ADD PRIMARY KEY') === 0) $this->tables[$m[1]]['indexes']['PRIMARY'] = $addition;
                elseif (preg_match('/^ADD (?:(?:UNIQUE|FULLTEXT|SPATIAL)\s+)?(?:KEY|INDEX)\s+`?([a-zA-Z_][a-zA-Z0-9_]*)/', $addition, $index)) $this->tables[$m[1]]['indexes'][$index[1]] = $addition;
                elseif (preg_match('/^ADD CONSTRAINT `?([a-zA-Z_][a-zA-Z0-9_]*)/', $addition, $constraint)) $this->tables[$m[1]]['constraints'][$constraint[1]] = $addition;
                else throw new RuntimeException('Unexpected ALTER operation: ' . $addition);
            }
            return true;
        }
        throw new RuntimeException('Unexpected query: ' . $sql);
    }
}
$root = __DIR__ . '/../database/';
$files = array_map(function($file) use ($root) { return $root . $file; }, ['schema_application.sql','schema_business_matches.sql','schema_page_sessions.sql','schema_managed_businesses.sql','schema_business_social_media.sql']);
$definitions = SchemaUpdater::definitions($files);
verify(count($definitions) === 25, 'All 25 current application tables must be covered');
verify(isset($definitions['managed_business_contacts'], $definitions['managed_business_memberships']), 'Contacts and membership history must be included');
verify(isset($definitions['managed_businesses']['columns']['deleted_at']), 'Soft deletion must be included');
verify(isset($definitions['managed_businesses']['columns']['logo_path']), 'Copied logo paths must be included');
verify(isset($definitions['managed_business_notes'], $definitions['managed_business_note_attachments']), 'Notes and attachments must be included in schema repair');
verify(isset($definitions['managed_businesses']['indexes']['PRIMARY']), 'Inline primary keys must be repairable');
verify(isset($definitions['business_social_media']['columns']['social_media']), 'Direct business social links must have JSON storage');
verify(count(SchemaUpdater::splitSql("SELECT 'a;b'; /* ; */ SELECT (1 + 2); -- ;\n SELECT 'c'';d';")) === 3, 'Quoted delimiters and comments must be preserved');
verify(count(SchemaUpdater::splitSql("price DECIMAL(5,2), status ENUM('a,b','c'), name TEXT COMMENT 'a,b'", ',')) === 3, 'Nested commas must be preserved');
$db = new SchemaTestDatabase($definitions);
$result = (new SchemaUpdater($db))->run($files);
verify($result['success'] && count($result['changes']) === 25, 'Empty databases must get every missing table');
$result = (new SchemaUpdater($db))->run($files);
verify($result['success'] && !$result['changes'], 'A second run must be a no-op');
foreach(['Favicon','FaviconMime','FaviconURL','BusinessImages','MediaCheckedAt','MediaError','SourceURL','FinalURL','LastAttemptAt','DownloadStatus','DownloadError','EnrichmentLastRun','EnrichmentAttemptedAt','EnrichmentError'] as $column){
    verify(isset($db->tables['WebsiteDownload']['columns'][$column]), 'Website media/refresh column must be declared: '.$column);
    unset($db->tables['WebsiteDownload']['columns'][$column]);
}
unset($db->tables['WebsiteDownload']['indexes']['idx_wd_download_time']);
unset($db->tables['WebsiteDownload']['indexes']['idx_wd_timestamp']);
$result=(new SchemaUpdater($db))->run($files);
verify($result['success']&&count($result['changes'])===16,'Existing installations receive website media, retry tracking and both date indexes');
unset($db->tables['managed_businesses']['columns']['deleted_at'], $db->tables['managed_businesses']['indexes']['idx_mb_deleted']);
$result = (new SchemaUpdater($db))->run($files);
verify($result['success'] && count($result['changes']) === 2, 'Existing installations must receive the soft-delete column and index');
unset($db->tables['managed_businesses']['indexes']['PRIMARY']);
$result = (new SchemaUpdater($db))->run($files);
verify($result['success'] && count($result['changes']) === 1 && $result['changes'][0]['item'] === 'Index: PRIMARY', 'Missing inline primary keys must be repaired');
unset($db->tables['managed_business_sources']['constraints']['fk_mbs_business']);
$result = (new SchemaUpdater($db))->run($files);
verify($result['success'] && count($result['changes']) === 1, 'Missing named constraints must be repaired');
$jsonChecks = $definitions['google_maps_entities']['constraint_aliases'];
$jsonCheck = array_keys($jsonChecks)[0]; $oldName = $jsonChecks[$jsonCheck][0];
$db->tables['google_maps_entities']['constraints'][$oldName] = $db->tables['google_maps_entities']['constraints'][$jsonCheck];
unset($db->tables['google_maps_entities']['constraints'][$jsonCheck]);
$result = (new SchemaUpdater($db))->run($files);
verify($result['success'] && !$result['changes'], 'Existing MariaDB inline JSON checks must not be duplicated');
unset($db->tables['google_maps_entities']['constraints'][$oldName]);
$result = (new SchemaUpdater($db))->run($files);
verify($result['success'] && count($result['changes']) === 1, 'Missing inline JSON checks must be restored');
$db->tables['managed_businesses']['columns']['NAME'] = $db->tables['managed_businesses']['columns']['name']; unset($db->tables['managed_businesses']['columns']['name']);
$result = (new SchemaUpdater($db))->run($files);
verify($result['success'] && !$result['changes'], 'Column names must be compared case-insensitively');
unset($db->tables['managed_businesses']['columns']['deleted_at'], $db->tables['page_sessions']['columns']['client_os']);
$db->failTable = 'managed_businesses';
$result = (new SchemaUpdater($db))->run($files);
verify(!$result['success'] && count($result['errors']) === 1 && count($result['changes']) === 1, 'Partial failures must report completed repairs and errors');
$db->failTable = null;
$result = (new SchemaUpdater($db))->run($files);
verify($result['success'] && count($result['changes']) === 1, 'Retries must finish incomplete repairs');
$viewDb = new SchemaTestDatabase($definitions); $viewDb->tables = $db->tables; unset($viewDb->tables['maps']); $viewDb->views = ['maps'];
$result = (new SchemaUpdater($viewDb))->run($files);
verify(!$result['success'] && count($result['errors']) === 1, 'Conflicting views must be preserved and reported');
foreach ($db->queries as $sql) verify(!preg_match('/^\s*(?:DROP|DELETE|UPDATE|TRUNCATE|RENAME)\b|\b(?:MODIFY|CHANGE COLUMN)\b/i', $sql), 'No destructive schema operations may be issued');
echo "PASS: maintained schemas, SQL parsing, new installs, repeat runs, missing columns/indexes/constraints, case handling, partial failures, retries, and view conflicts.\n";
