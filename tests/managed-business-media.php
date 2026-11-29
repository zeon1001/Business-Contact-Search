<?php
require_once __DIR__.'/../app/models/ManagedBusinessMedia.php';
require_once __DIR__.'/../app/models/ManagedBusinessStorage.php';
function mediaCheck($condition) { if (!$condition) throw new RuntimeException('Media validation check failed'); }
foreach (['www.zyber.co.nz','zyber.co.nz','example.technology','sub.example.com.'] as $domain) mediaCheck(ManagedBusinessMedia::url($domain)==='https://'.$domain);
mediaCheck(ManagedBusinessMedia::url('http://www.zyber.co.nz/path?q=1')==='http://www.zyber.co.nz/path?q=1');
foreach (['No Website',' no website ','NO WEBSITE','https://No Website'] as $value) mediaCheck(ManagedBusinessMedia::website($value)==='');
mediaCheck(ManagedBusinessMedia::website('example.com')==='https://example.com');
foreach (['bad domain.com','localhost','https://-bad.example','https://example..com','javascript:alert(1)','ftp://example.com','https://user:pass@example.com'] as $value) {
    try { ManagedBusinessMedia::url($value); throw new LogicException('Invalid URL accepted: '.$value); } catch (InvalidArgumentException $e) {}
}
$images=ManagedBusinessMedia::images('[{"source_url":"www.zyber.co.nz/office.png","path":"../../config.php","alt":"Office"}]');
mediaCheck($images[0]['source_url']==='https://www.zyber.co.nz/office.png' && !isset($images[0]['path']));
$root=sys_get_temp_dir().'/managed-media-'.ManagedBusinessStorage::uuid();$storage=new ManagedBusinessStorage($root);
$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jB6kAAAAASUVORK5CYII=');
$path=$storage->copyFavicon($png);mediaCheck(strpos($path,'favicons/')===0 && file_get_contents($storage->path($path))===$png);
$storage->delete($path);rmdir($root.'/favicons');rmdir($root);
echo "PASS: FQDN normalization, unsafe URL rejection, photo paths, and copied favicon bytes.\n";
