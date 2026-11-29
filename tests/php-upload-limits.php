<?php
require_once __DIR__.'/../app/models/PhpUploadLimits.php';
function checkUploadLimit($condition){if(!$condition)throw new RuntimeException('PHP upload limit check failed.');}
foreach (['100M'=>104857600,'2m'=>2097152,'8K'=>8192,'1G'=>1073741824,' 1024 '=>1024,'0'=>0] as $setting=>$bytes) checkUploadLimit(PhpUploadLimits::bytes($setting)===$bytes);
$settings=['file_uploads'=>'1','upload_max_filesize'=>'100M','post_max_size'=>'100M','max_file_uploads'=>'100'];
$limits=PhpUploadLimits::fromIni($settings);
checkUploadLimit($limits===['enabled'=>true,'file_bytes'=>104857600,'request_bytes'=>104857600,'max_files'=>100]);
$settings['file_uploads']='Off';$settings['post_max_size']='0';$settings['max_file_uploads']='0';
$limits=PhpUploadLimits::fromIni($settings);checkUploadLimit(!$limits['enabled'] && $limits['request_bytes']===0 && $limits['max_files']===0);
foreach (['bad','-2M','100MB',''] as $setting){try{PhpUploadLimits::bytes($setting);throw new RuntimeException('Invalid limit accepted.');}catch(InvalidArgumentException $expected){}}
echo "PASS: PHP upload size units, active setting mapping, disabled uploads, and unlimited request size.\n";
