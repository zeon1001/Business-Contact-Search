<?php
/** Validation shared by manual entry and directory enrichment. */
class ManagedBusinessMedia {
    public static function website($value) {
        if (preg_match('#^(?:https?://)?no\s+website/?$#i', trim((string)$value))) return '';
        return self::url($value);
    }
    public static function url($value) {
        $value = trim((string)$value);
        if ($value === '') return '';
        if (strpos($value, '://') === false) $value = 'https://' . $value;
        $parts = parse_url($value);
        $host = $parts['host'] ?? '';
        if (function_exists('idn_to_ascii')) $host = idn_to_ascii($host, IDNA_DEFAULT) ?: $host;
        if (!$parts || !in_array(strtolower($parts['scheme'] ?? ''), ['http','https'], true) || isset($parts['user']) || isset($parts['pass']) || !filter_var(rtrim($host,'.'), FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || strpos(rtrim($host,'.'),'.') === false || !preg_match('/[a-z]/i', substr(strrchr(rtrim($host,'.'),'.'),1)) || preg_match('/[\x00-\x20\x7f]/', $value)) throw new InvalidArgumentException('Enter a valid website domain or HTTP(S) URL.');
        if (mb_strlen($value)>2048) throw new InvalidArgumentException('Website URL is too long.');
        return $value;
    }
    public static function images($value) {
        if ($value === null || $value === '') return null;
        if (is_string($value)) $value = json_decode($value,true,512,JSON_THROW_ON_ERROR);
        if (!is_array($value) || array_values($value) !== $value || count($value)>18) throw new InvalidArgumentException('Invalid business images.');
        $result=[];
        foreach ($value as $image) {
            if (!is_array($image) || !is_string($image['source_url'] ?? null)) throw new InvalidArgumentException('Invalid business image link.');
            $entry=['source_url'=>self::url($image['source_url']), 'alt'=>mb_substr((string)($image['alt'] ?? ''),0,255)];
            if (isset($image['path']) && preg_match('#^data/website-media/[a-f0-9-]{36}\.(png|jpg|gif|webp|avif)$#D',$image['path'])) $entry['path']=$image['path'];
            $result[]=$entry;
        }
        return $result;
    }
}
