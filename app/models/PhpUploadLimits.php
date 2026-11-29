<?php
/** Shared web-runtime limits for managed-business note attachments. */
class PhpUploadLimits {
    public static function bytes($value) {
        if (!preg_match('/^\s*(\d+)\s*([KMG]?)\s*$/iD',(string)$value,$match)) throw new InvalidArgumentException('Invalid PHP upload size.');
        $power=[''=>0,'K'=>1,'M'=>2,'G'=>3][strtoupper($match[2])];
        return (int)min(PHP_INT_MAX,(float)$match[1]*pow(1024,$power));
    }
    public static function current() {
        return self::fromIni([
            'file_uploads'=>ini_get('file_uploads'),
            'upload_max_filesize'=>ini_get('upload_max_filesize'),
            'post_max_size'=>ini_get('post_max_size'),
            'max_file_uploads'=>ini_get('max_file_uploads'),
        ]);
    }
    public static function fromIni($settings) {
        return [
            'enabled'=>filter_var($settings['file_uploads'],FILTER_VALIDATE_BOOLEAN),
            'file_bytes'=>self::bytes($settings['upload_max_filesize']),
            'request_bytes'=>self::bytes($settings['post_max_size']),
            'max_files'=>max(0,(int)$settings['max_file_uploads']),
        ];
    }
}
