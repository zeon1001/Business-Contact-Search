<?php
require_once __DIR__ . '/../app/models/FilesystemUsage.php';
function checkUsage($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
$root = sys_get_temp_dir() . '/filesystem-usage-' . bin2hex(random_bytes(8));
mkdir($root . '/images', 0700, true);
mkdir($root . '/images-old', 0700);
$files = [
    '/page.html' => 'hello', '/images/photo.png' => '123',
    '/images-old/photo.png' => '1234', '/empty' => '',
    '/.htaccess' => 'deny', '/images/.gitkeep' => '',
];
try {
    foreach ($files as $name => $bytes) file_put_contents($root . $name, $bytes);
    $usage = FilesystemUsage::measure([$root, $root . '/images']);
    checkUsage($usage === ['file_count' => 4, 'size_bytes' => 12, 'complete' => true], 'Count nested files once, include empty files, and exclude control files.');
    $usage = FilesystemUsage::measure([$root], [$root . '/images']);
    checkUsage($usage['file_count'] === 3 && $usage['size_bytes'] === 9, 'Exclude only the selected directory, retaining similarly named siblings.');
    $usage = FilesystemUsage::measure([$root . '/missing']);
    checkUsage($usage === ['file_count' => 0, 'size_bytes' => 0, 'complete' => true], 'Not-yet-created storage should report zero.');
    if (@symlink($root, $root . '/images/loop')) {
        $usage = FilesystemUsage::measure([$root]);
        checkUsage($usage['file_count'] === 4 && $usage['size_bytes'] === 12, 'Do not follow symbolic links or loops.');
    }
    echo "PASS: recursive file counts, sizes, exclusions, overlapping paths, missing folders, and symbolic links.\n";
} finally {
    if (is_link($root . '/images/loop')) unlink($root . '/images/loop');
    foreach ($files as $name => $bytes) if (is_file($root . $name)) unlink($root . $name);
    rmdir($root . '/images');
    rmdir($root . '/images-old');
    rmdir($root);
}
