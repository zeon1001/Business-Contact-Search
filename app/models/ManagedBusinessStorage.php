<?php
require_once __DIR__ . '/PhpUploadLimits.php';
/** Private file storage; browser access is through the managed-business APIs. */
class ManagedBusinessStorage {
    public const MAX_FILE_BYTES = 20971520;
    private $root;

    public function __construct($root = null) {
        $this->root = $root ?? __DIR__ . '/../../data/managed-businesses';
    }

    public static function uuid() {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);
        return substr($hex,0,8).'-'.substr($hex,8,4).'-'.substr($hex,12,4).'-'.substr($hex,16,4).'-'.substr($hex,20);
    }

    public static function originalName($name) {
        $name = basename(str_replace('\\', '/', (string)$name));
        $name = preg_replace('/[\x00-\x1f\x7f]/u', '', $name);
        $name = trim($name ?? '');
        if ($name === '' || $name === '.' || $name === '..' || mb_strlen($name) > 255) throw new InvalidArgumentException('Choose a file with a valid name (up to 255 characters).');
        return $name;
    }

    public static function diskName($original) {
        $stem = strtolower(pathinfo($original, PATHINFO_FILENAME));
        $stem = trim(preg_replace('/[^a-z0-9]+/', '-', $stem), '-');
        // All attachments use .bin on disk, so uploaded scripts cannot execute.
        // The original filename and extension are retained in the database/download.
        return substr($stem ?: 'attachment', 0, 70) . '-' . self::uuid() . '.bin';
    }

    public function path($relative) {
        if (!is_string($relative) || !preg_match('#^(logos|favicons|attachments)/[a-z0-9][a-z0-9.-]*\.(png|jpg|gif|webp|avif|ico|bin)$#D', $relative)) throw new RuntimeException('Invalid stored file path');
        return $this->root . '/' . $relative;
    }

    private function directory($name) {
        $directory = $this->root . '/' . $name;
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) throw new RuntimeException('Managed-business file storage is not writable.');
        return $directory;
    }

    public function copyLogo($bytes) {
        if (!is_string($bytes) || strlen($bytes) > self::MAX_FILE_BYTES) throw new InvalidArgumentException('The enriched logo is too large.');
        $info = @getimagesizefromstring($bytes);
        $extensions = ['image/png'=>'png','image/jpeg'=>'jpg','image/gif'=>'gif','image/webp'=>'webp'];
        if (!$info || !isset($extensions[$info['mime']])) throw new InvalidArgumentException('The enriched logo is not a supported image.');
        $this->directory('logos');
        $relative = 'logos/' . self::uuid() . '.' . $extensions[$info['mime']];
        $written = file_put_contents($this->path($relative), $bytes, LOCK_EX);
        if ($written !== strlen($bytes)) {
            if (is_file($this->path($relative))) unlink($this->path($relative));
            throw new RuntimeException('Could not copy the enriched logo.');
        }
        chmod($this->path($relative), 0640);
        return $relative;
    }

    public function copyFavicon($bytes) {
        if (!is_string($bytes) || strlen($bytes) > self::MAX_FILE_BYTES) throw new InvalidArgumentException('The enriched favicon is too large.');
        require_once __DIR__ . '/WebsiteMedia.php';
        $info = WebsiteMedia::info($bytes,true);
        $extensions = ['image/png'=>'png','image/jpeg'=>'jpg','image/gif'=>'gif','image/webp'=>'webp','image/avif'=>'avif','image/x-icon'=>'ico'];
        if (!$info || !isset($extensions[$info['mime']])) throw new InvalidArgumentException('The enriched favicon is not a supported image.');
        $this->directory('favicons');
        $relative = 'favicons/' . self::uuid() . '.' . $extensions[$info['mime']];
        $written = file_put_contents($this->path($relative), $bytes, LOCK_EX);
        if ($written !== strlen($bytes)) {
            if (is_file($this->path($relative))) unlink($this->path($relative));
            throw new RuntimeException('Could not copy the enriched favicon.');
        }
        chmod($this->path($relative), 0640);
        return $relative;
    }

    public function upload($file) {
        if (!is_array($file) || !is_string($file['name'] ?? null) || !is_string($file['tmp_name'] ?? null) || !is_int($file['error'] ?? null)) throw new InvalidArgumentException('Invalid attachment upload.');
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $message = in_array($file['error'] ?? null, [UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE], true) ? 'A file exceeds the server upload limit.' : 'A file did not upload completely. Please select it again.';
            throw new InvalidArgumentException($message);
        }
        $original = self::originalName($file['name']);
        $temp = $file['tmp_name'];
        if (!is_uploaded_file($temp)) throw new InvalidArgumentException('Invalid upload.');
        $size = filesize($temp);
        $limits=PhpUploadLimits::current();
        if (!$limits['enabled']) throw new InvalidArgumentException('File uploads are disabled in PHP configuration.');
        if ($size === false || ($limits['file_bytes']>0 && $size>$limits['file_bytes'])) throw new InvalidArgumentException('The attachment exceeds the PHP upload_max_filesize limit.');
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temp) ?: 'application/octet-stream';
        $extension = mb_substr(strtolower(pathinfo($original, PATHINFO_EXTENSION)), 0, 32);
        $this->directory('attachments');
        $relative = 'attachments/' . self::diskName($original);
        if (!move_uploaded_file($temp, $this->path($relative))) throw new RuntimeException('Could not save the attachment.');
        chmod($this->path($relative), 0640);
        return ['original_name'=>$original,'stored_path'=>$relative,'extension'=>$extension,'mime_type'=>$mime,'size_bytes'=>$size];
    }

    public function delete($relative) {
        $path = $this->path($relative);
        if (is_file($path) && !unlink($path)) throw new RuntimeException('Could not remove a stored file.');
    }
}
