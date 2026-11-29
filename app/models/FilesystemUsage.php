<?php
/** File metadata only: never reads file contents or follows symbolic links. */
class FilesystemUsage {
    public static function measure(array $paths, array $excluded = []) {
        $usage = ['file_count' => 0, 'size_bytes' => 0, 'complete' => true];
        $normalize = static function ($path) {
            return rtrim(str_replace('\\', '/', realpath($path) ?: $path), '/');
        };
        $excluded = array_map($normalize, $excluded);
        $visited = [];
        $scan = static function ($path) use (&$scan, &$usage, &$visited, $excluded, $normalize) {
            if (is_link($path)) return;
            $normalized = $normalize($path);
            foreach ($excluded as $exclude) {
                if ($normalized === $exclude || strpos($normalized, $exclude . '/') === 0) return;
            }
            if (isset($visited[$normalized])) return;
            $visited[$normalized] = true;
            if (is_dir($path)) {
                $directory = @opendir($path);
                if ($directory === false) { $usage['complete'] = false; return; }
                try {
                    while (($name = readdir($directory)) !== false) {
                        if (in_array($name, ['.', '..', '.htaccess', '.gitkeep', '.export.lock'], true)) continue;
                        $scan($path . '/' . $name);
                    }
                } finally { closedir($directory); }
            } elseif (is_file($path)) {
                $size = @filesize($path);
                if ($size === false) { $usage['complete'] = false; return; }
                $usage['file_count']++;
                $usage['size_bytes'] += $size;
            } elseif (file_exists($path)) {
                $usage['complete'] = false;
            }
        };
        foreach ($paths as $path) $scan($path);
        return $usage;
    }
}
