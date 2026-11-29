<?php
/** Container defaults and Settings overrides, stored outside the application image. */
class ContainerSettings {
    public static function path() {
        return getenv('APP_SETTINGS_FILE') ?: '/var/lib/business-contact-search/settings.json';
    }

    public static function defaults() {
        $env = static function ($key, $default = '') {
            $value = getenv($key);
            return $value === false ? $default : $value;
        };
        $root = dirname(__DIR__, 2);
        return [
            'database' => ['host'=>$env('DB_HOST', 'database'), 'port'=>(int)$env('DB_PORT', '3306'), 'user'=>$env('DB_USER', 'business_contacts'), 'pass'=>$env('DB_PASSWORD'), 'db'=>$env('DB_NAME', 'business_contacts'), 'zombie_query_timeout'=>180],
            'app' => ['name'=>'Business Contact Search', 'debug'=>false, 'timezone'=>$env('TZ', 'Pacific/Auckland')],
            'apollo' => ['apikey'=>$env('APOLLO_API_KEY'), 'base_url'=>'https://api.apollo.io/api/v1', 'webhook_url'=>''],
            'google_places' => ['api_key'=>$env('GOOGLE_PLACES_API_KEY')],
            'geocoding' => ['url'=>$env('NOMINATIM_URL', 'http://nominatim:8080'), 'threads'=>5],
            'browser' => ['host'=>'browser', 'port'=>3000, 'token'=>$env('BROWSER_TOKEN')],
            'osm' => ['host'=>'osm-tile-server', 'port'=>5432, 'user'=>'renderer', 'pass'=>$env('OSM_DB_PASSWORD'), 'db'=>'gis'],
            'map' => ['default_lat'=>-41.0, 'default_lng'=>174.0, 'default_zoom'=>5, 'tile_provider'=>'local', 'local_tile_url'=>$env('MAP_TILE_URL', '/tiles/{z}/{x}/{y}.png'), 'public_tile_url'=>'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', 'geojson_file'=>'uploads/boundaries/nz.geojson'],
            'upload' => ['kml_dir'=>$root.'/uploads/kml', 'logo_dir'=>$root.'/uploads/logos'],
            'website_download' => ['download_path'=>$root.'/data/website-downloads', 'threads'=>5],
            'website_enrichment' => ['website_dir'=>$root.'/data/website-downloads', 'threads'=>5, 'request_timeout'=>60, 'connect_timeout'=>10, 'max_html_chars'=>20000, 'logo_max_dim'=>512, 'logo_min_dim'=>32, 'logo_quality_start'=>85, 'logo_quality_min'=>40, 'logo_quality_step'=>5, 'logo_scale_step'=>0.8],
            'llm' => ['providers'=>[]],
        ];
    }

    public static function load() {
        $config = self::defaults();
        $path = self::path();
        if (!is_file($path)) return $config;
        $overrides = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($overrides)) throw new RuntimeException('Invalid container settings.');
        $config = array_replace_recursive($config, $overrides);
        if (isset($overrides['llm']['providers'])) $config['llm']['providers'] = $overrides['llm']['providers'];
        return $config;
    }

    public static function save(array $config) {
        $path = self::path();
        $temporary = tempnam(dirname($path), '.settings-');
        if ($temporary === false) throw new RuntimeException('Container settings directory is not writable.');
        try {
            $json = json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
            if (file_put_contents($temporary, $json, LOCK_EX) !== strlen($json)) throw new RuntimeException('Could not save container settings.');
            chmod($temporary, 0600);
            if (!rename($temporary, $path)) throw new RuntimeException('Could not replace container settings.');
        } finally {
            if (is_file($temporary)) unlink($temporary);
        }
    }
}
