<?php
require_once __DIR__ . '/ManagedBusinessMedia.php';
require_once __DIR__ . '/ManagedBusinessMemberships.php';
class ManagedBusiness {
    public $db;
    public const FIELDS = ['name','legal_name','unit_suite','street_address','address_line_2','suburb','city','region','postcode','country_code','phone','email','website_url','description','logo_url','favicon_url','industry_code','industry_name','notes','additional_industries','opening_hours','business_images'];
    private const JSON_FIELDS = ['additional_industries','opening_hours','business_images'];

    public function __construct($config) {
        $c = $config['database'];
        $this->db = new mysqli($c['host'], $c['user'], $c['pass'], $c['db'], $c['port']);
        if ($this->db->connect_errno) throw new RuntimeException('Database connection failed');
        $this->db->set_charset('utf8mb4');
    }

    public function query($sql, $params = []) {
        $s = $this->db->prepare($sql);
        if (!$s) throw new RuntimeException($this->db->error);
        if ($params) $s->bind_param(str_repeat('s', count($params)), ...$params);
        if (!$s->execute()) throw new RuntimeException($s->error);
        return $s;
    }

    public function details($id) {
        $today=ManagedBusinessMemberships::today();
        $business = $this->query('SELECT *, ST_Y(geocode) latitude, ST_X(geocode) longitude, '.ManagedBusinessMemberships::currentExpression().' is_member FROM managed_businesses WHERE id=? AND archived_at IS NULL AND deleted_at IS NULL', [$today,$today,$id])->get_result()->fetch_assoc();
        if (!$business) return null;
        // MySQL's binary POINT is represented by its two coordinates in the API.
        unset($business['geocode']);
        $business['sources'] = $this->query('SELECT * FROM managed_business_sources WHERE managed_business_id=? ORDER BY linked_at,id', [$id])->get_result()->fetch_all(MYSQLI_ASSOC);
        $business['field_state'] = $this->query('SELECT * FROM managed_business_field_state WHERE managed_business_id=? ORDER BY field_name', [$id])->get_result()->fetch_all(MYSQLI_ASSOC);
        $business['enrichment_runs'] = $this->query('SELECT r.* FROM managed_business_enrichment_runs r JOIN managed_business_sources s ON s.id=r.source_link_id WHERE s.managed_business_id=? ORDER BY r.started_at DESC,r.id DESC', [$id])->get_result()->fetch_all(MYSQLI_ASSOC);
        $business['field_history'] = $this->query('SELECT * FROM managed_business_field_history WHERE managed_business_id=? ORDER BY recorded_at DESC,id DESC', [$id])->get_result()->fetch_all(MYSQLI_ASSOC);
        return $business;
    }

    public function softDelete($id) {
        $statement = $this->query('UPDATE managed_businesses SET deleted_at=UTC_TIMESTAMP(6), updated_at=UTC_TIMESTAMP(6) WHERE id=? AND archived_at IS NULL AND deleted_at IS NULL', [$id]);
        if ($statement->affected_rows > 0) return true;
        // Retried requests are successful without changing the original deletion time.
        return (bool)$this->query('SELECT id FROM managed_businesses WHERE id=? AND deleted_at IS NOT NULL', [$id])->get_result()->fetch_assoc();
    }

    public function enrichedLogo($candidate) {
        $types = ['companies_office'=>['NZBN','Companies Office'], 'google_maps'=>['GoogleMapsEntitiesId','Google Maps']];
        if (!isset($types[$candidate['source_type'] ?? ''])) throw new InvalidArgumentException('This source has no enriched logo.');
        [$column,$type] = $types[$candidate['source_type']];
        $row = $this->query("SELECT Logo FROM WebsiteDownload WHERE $column=? AND Type=? AND Logo IS NOT NULL AND LENGTH(Logo)>0 ORDER BY DownloadTimestamp DESC LIMIT 1", [$candidate['source_record_id'],$type])->get_result()->fetch_assoc();
        if (!$row) throw new InvalidArgumentException('The enriched logo is no longer available. Look up the business again.');
        return $row['Logo'];
    }

    public function enrichedFavicon($candidate) {
        $types = ['companies_office'=>['NZBN','Companies Office'], 'google_maps'=>['GoogleMapsEntitiesId','Google Maps']];
        if (!isset($types[$candidate['source_type'] ?? ''])) throw new InvalidArgumentException('This source has no enriched favicon.');
        [$column,$type] = $types[$candidate['source_type']];
        $row = $this->query("SELECT Favicon FROM WebsiteDownload WHERE $column=? AND Type=? AND Favicon IS NOT NULL AND LENGTH(Favicon)>0 ORDER BY DownloadTimestamp DESC LIMIT 1", [$candidate['source_record_id'],$type])->get_result()->fetch_assoc();
        if (!$row) throw new InvalidArgumentException('The enriched favicon is no longer available. Look up the business again.');
        return $row['Favicon'];
    }

    public function lookup($name, $address, $config, $linkedSources = []) {
        // Escape LIKE metacharacters; never treat user input as a search pattern.
        $pattern = '%' . strtr($name, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $matches = []; $warnings = [];
        $queries = [
            'companies_office' => "SELECT CAST(a.NZBN AS CHAR) source_record_id, a.ENTITYNAME name,
                a.ENTITYNAME legal_name, a.ADDRESS1 street_address, a.ADDRESS2 suburb,
                a.ADDRESS3 city, a.ADDRESS4 address_line_2,
                CASE WHEN UPPER(TRIM(a.COUNTRY)) IN ('NZ','NEW ZEALAND','NZL') THEN 'NZ' WHEN CHAR_LENGTH(TRIM(a.COUNTRY))=2 THEN UPPER(TRIM(a.COUNTRY)) ELSE NULL END country_code,
                a.POSTCODE postcode, ST_Y(a.geocode) latitude, ST_X(a.geocode) longitude,
                (SELECT WEBSITE FROM nzbn_websites w WHERE w.NZBN=a.NZBN LIMIT 1) website_url,
                (SELECT Summary FROM WebsiteDownload w WHERE w.NZBN=a.NZBN AND w.Type='Companies Office' AND Summary IS NOT NULL ORDER BY DownloadTimestamp DESC LIMIT 1) description,
                EXISTS(SELECT 1 FROM WebsiteDownload w WHERE w.NZBN=a.NZBN AND w.Type='Companies Office' AND w.Logo IS NOT NULL AND LENGTH(w.Logo)>0) has_enriched_logo,
                (SELECT CLASSIFICATIONCODE FROM nzbn_bic b WHERE b.NZBN=a.NZBN LIMIT 1) industry_code,
                (SELECT CLASSIFICATION FROM nzbn_bic b WHERE b.NZBN=a.NZBN LIMIT 1) industry_name
                FROM nzbn_registered_office_address a WHERE %FILTER% LIMIT 15",
            'google_maps' => "SELECT id source_record_id, name, unit_suite, street_address, suburb, city, post_code postcode,
                CASE WHEN UPPER(TRIM(country)) IN ('NZ','NEW ZEALAND','NZL') THEN 'NZ' WHEN CHAR_LENGTH(TRIM(country))=2 THEN UPPER(TRIM(country)) ELSE NULL END country_code,
                website website_url, phone, primary_industry industry_name, additional_industries, opening_hours, ST_Y(geocode) latitude, ST_X(geocode) longitude,
                (SELECT Summary FROM WebsiteDownload w WHERE w.GoogleMapsEntitiesId=CONVERT(google_maps_entities.id USING utf8mb3) COLLATE utf8mb3_bin AND w.Type='Google Maps' AND Summary IS NOT NULL ORDER BY DownloadTimestamp DESC LIMIT 1) description,
                EXISTS(SELECT 1 FROM WebsiteDownload w WHERE w.GoogleMapsEntitiesId=CONVERT(google_maps_entities.id USING utf8mb3) COLLATE utf8mb3_bin AND w.Type='Google Maps' AND w.Logo IS NOT NULL AND LENGTH(w.Logo)>0) has_enriched_logo
                FROM google_maps_entities WHERE %FILTER% LIMIT 15"
        ];
        $filters = ['companies_office'=>["a.ENTITYNAME LIKE ? ESCAPE '!'",'a.NZBN=?'], 'google_maps'=>["name LIKE ? ESCAPE '!'",'id=?']];
        foreach ($queries as $source => $sql) {
            try {
                $rows = $this->query(str_replace('%FILTER%',$filters[$source][0],$sql), [$pattern])->get_result()->fetch_all(MYSQLI_ASSOC);
                // Exact linked records are fetched independently of names and result limits.
                foreach ($linkedSources as $link) if ($link['source_type'] === $source) {
                    $rows = array_merge($rows,$this->query(str_replace('%FILTER%',$filters[$source][1],$sql),[$link['source_record_id']])->get_result()->fetch_all(MYSQLI_ASSOC));
                }
                foreach ($rows as $row) {
                    $hasLogo = (bool)$row['has_enriched_logo']; unset($row['has_enriched_logo']);
                    $hasFavicon = false;
                    try {
                        $column = $source === 'companies_office' ? 'NZBN' : 'GoogleMapsEntitiesId';
                        $type = $source === 'companies_office' ? 'Companies Office' : 'Google Maps';
                        $media = $this->query("SELECT FaviconURL favicon_url, BusinessImages business_images, (Favicon IS NOT NULL AND LENGTH(Favicon)>0) has_favicon FROM WebsiteDownload WHERE $column=? AND Type=? ORDER BY DownloadTimestamp DESC LIMIT 1",[$row['source_record_id'],$type])->get_result()->fetch_assoc();
                        if ($media) { $hasFavicon=(bool)$media['has_favicon']; unset($media['has_favicon']); $row=array_merge($row,$media); }
                    } catch (Throwable $e) { $warnings[]='Website media unavailable; update the database schema.'; }
                    $matches[] = ['source_type'=>$source, 'source_record_id'=>$row['source_record_id'], 'has_enriched_logo'=>$hasLogo, 'has_enriched_favicon'=>$hasFavicon, 'fields'=>$row];
                }
            } catch (Throwable $e) { $warnings[] = str_replace('_',' ', $source) . ' lookup unavailable'; }
        }
        try {
            require_once __DIR__ . '/Osm.php';
            $osm = new Osm($config);
            $osmRecords = array_column(array_filter($linkedSources,function($s){return $s['source_type']==='openstreetmap';}),'source_record_id');
            foreach ($osm->searchManagedBusinesses($name,$osmRecords) as $row) {
                $matches[] = ['source_type'=>'openstreetmap','source_record_id'=>$row['source_record_id'],'fields'=>$row];
            }
            $osm->close();
        } catch (Throwable $e) { $warnings[] = 'OpenStreetMap lookup unavailable'; }
        // Address overlap ranks suggestions; user confirmation is always required.
        $tokens = preg_split('/[^\pL\pN]+/u', mb_strtolower($address), -1, PREG_SPLIT_NO_EMPTY);
        foreach ($matches as &$m) {
            unset($m['fields']['source_record_id']);
            if (isset($m['fields']['website_url'])) {
                try { $m['fields']['website_url'] = ManagedBusinessMedia::website($m['fields']['website_url']); }
                catch (InvalidArgumentException $e) { unset($m['fields']['website_url']); }
            }
            $m['fields'] = array_filter($m['fields'], function($v) { return $v !== null && $v !== ''; });
            $haystack = mb_strtolower(implode(' ', array_intersect_key($m['fields'], array_flip(['street_address','suburb','city','postcode']))));
            $m['address_score'] = count(array_filter($tokens, function($t) use ($haystack) { return strpos($haystack, $t) !== false; }));
            $m['looked_up_at'] = gmdate('Y-m-d H:i:s');
        }
        unset($m);
        $unique = [];
        foreach ($matches as $match) {
            $key = $match['source_type'] . ':' . $match['source_record_id'];
            $match['linked_match'] = false;
            foreach ($linkedSources as $link) if ($link['source_type']===$match['source_type'] && (string)$link['source_record_id']===(string)$match['source_record_id']) $match['linked_match']=true;
            $unique[$key] = $match;
        }
        $matches = array_values($unique);
        usort($matches, function($a,$b) { return ($b['linked_match'] <=> $a['linked_match']) ?: ($b['address_score'] <=> $a['address_score']); });
        return ['matches'=>$matches,'warnings'=>$warnings];
    }

    public function create($input, $candidates) {
        $values = []; $origins = $input['origins'] ?? [];
        foreach (self::FIELDS as $f) {
            $v = $input['fields'][$f] ?? '';
            if ($f==='business_images') { $v=ManagedBusinessMedia::images($v); }
            if (in_array($f,self::JSON_FIELDS,true)) { $values[$f]=self::jsonField($v); continue; }
            if (!is_scalar($v)) throw new InvalidArgumentException('Invalid field: ' . $f);
            $values[$f] = trim((string)$v);
        }
        if (!$values['name'] || !$values['street_address']) throw new InvalidArgumentException('Name and street address are required');
        $limits = ['name'=>255,'legal_name'=>255,'unit_suite'=>100,'street_address'=>255,'address_line_2'=>255,'suburb'=>100,'city'=>100,'region'=>100,'postcode'=>32,'country_code'=>2,'phone'=>100,'email'=>320,'website_url'=>2048,'logo_url'=>2048,'favicon_url'=>2048,'industry_code'=>32,'industry_name'=>255,'description'=>16000,'notes'=>16000];
        foreach ($limits as $f=>$max) if (mb_strlen($values[$f]) > $max) throw new InvalidArgumentException($f . ' is too long');
        if ($values['email'] && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Invalid email');
        foreach (['website_url','logo_url','favicon_url'] as $f) $values[$f] = $f==='website_url' ? ManagedBusinessMedia::website($values[$f]) : ManagedBusinessMedia::url($values[$f]);
        $lat = $input['fields']['latitude'] ?? ''; $lon = $input['fields']['longitude'] ?? '';
        $hasPoint = $lat !== '' || $lon !== '';
        if ($hasPoint && (!is_numeric($lat) || !is_numeric($lon) || abs((float)$lat)>90 || abs((float)$lon)>180)) throw new InvalidArgumentException('Enter valid latitude and longitude together');
        $accepted = [];
        foreach ($origins as $field=>$token) {
            if (!array_key_exists($field,$values) && $field !== 'geocode') continue;
            if (!isset($candidates[$token])) throw new InvalidArgumentException('Lookup expired. Search again or enter details manually');
            $c = $candidates[$token];
            if ($c['expires'] < time()) throw new InvalidArgumentException('Lookup expired. Search again');
            if ($field==='geocode') $same=$hasPoint && (float)$lat === (float)($c['fields']['latitude'] ?? 999) && (float)$lon === (float)($c['fields']['longitude'] ?? 999);
            elseif ($field==='business_images') $same=isset($c['fields'][$field]) && self::jsonField(ManagedBusinessMedia::images($c['fields'][$field]))===$values[$field];
            elseif (in_array($field,self::JSON_FIELDS,true)) $same=isset($c['fields'][$field]) && self::jsonField($c['fields'][$field])===$values[$field];
            else $same=isset($c['fields'][$field]) && ($field==='website_url' ? ManagedBusinessMedia::website($c['fields'][$field]) : (in_array($field,['logo_url','favicon_url'],true) ? ManagedBusinessMedia::url($c['fields'][$field]) : trim((string)$c['fields'][$field]))) === $values[$field];
            if ($same) $accepted[$field] = $token;
        }
        $logoToken = $input['logo_source_token'] ?? '';
        if (!is_string($logoToken)) throw new InvalidArgumentException('Invalid logo selection.');
        $logoBytes = null;
        if ($logoToken !== '') {
            if (!isset($candidates[$logoToken]) || $candidates[$logoToken]['expires'] < time() || empty($candidates[$logoToken]['has_enriched_logo'])) throw new InvalidArgumentException('Logo lookup expired. Look up the business again.');
            $logoBytes = $this->enrichedLogo($candidates[$logoToken]);
            $accepted['logo_path'] = $logoToken;
        }
        $faviconToken = $input['favicon_source_token'] ?? '';
        if (!is_string($faviconToken)) throw new InvalidArgumentException('Invalid favicon selection.');
        $faviconBytes = null;
        if ($faviconToken !== '') {
            if (!isset($candidates[$faviconToken]) || $candidates[$faviconToken]['expires'] < time() || empty($candidates[$faviconToken]['has_enriched_favicon'])) throw new InvalidArgumentException('Favicon lookup expired. Look up the business again.');
            $faviconBytes = $this->enrichedFavicon($candidates[$faviconToken]);
            $accepted['favicon_path'] = $faviconToken;
        }
        require_once __DIR__ . '/ManagedBusinessStorage.php';
        $storage = $this->storage(); $copiedLogo = null; $copiedFavicon = null;
        $initialNotes = $values['notes']; $values['notes'] = '';
        $this->db->begin_transaction();
        try {
            if ($logoBytes !== null) { $copiedLogo = $storage->copyLogo($logoBytes); $values['logo_path'] = $copiedLogo; }
            if ($faviconBytes !== null) { $copiedFavicon = $storage->copyFavicon($faviconBytes); $values['favicon_path'] = $copiedFavicon; }
            $columns = implode(',',array_keys($values));
            $this->query('INSERT INTO managed_businesses (' . $columns . ') VALUES (' . implode(',',array_fill(0,count($values),'?')) . ')', array_values($values));
            $id = $this->db->insert_id;
            if ($hasPoint) $this->query('UPDATE managed_businesses SET geocode=POINT(?,?) WHERE id=?',[$lon,$lat,$id]);
            $links = []; $sourceLinks = [];
            foreach (array_unique(array_values($accepted)) as $token) {
                $c = $candidates[$token];
                $sourceKey = $c['source_type'] . ':' . $c['source_record_id'];
                if (!isset($sourceLinks[$sourceKey])) {
                    $this->query("INSERT INTO managed_business_sources (managed_business_id,source_type,source_record_id,relationship_type,status,match_method,confirmed_at,last_checked_at) VALUES (?,?,?,?,'confirmed','manual_selection',UTC_TIMESTAMP(6),?)",[$id,$c['source_type'],$c['source_record_id'],$c['source_type']==='companies_office'?'legal_entity':'business_location',$c['looked_up_at']]);
                    $sourceLinks[$sourceKey] = $this->db->insert_id;
                }
                $link = $sourceLinks[$sourceKey];
                $snapshot = json_encode($c['fields'], JSON_THROW_ON_ERROR);
                $this->query("INSERT INTO managed_business_enrichment_runs (source_link_id,started_at,completed_at,status,source_hash,source_snapshot) VALUES (?,?,?,'succeeded',?,?)",[$link,$c['looked_up_at'],$c['looked_up_at'],hash('sha256',$snapshot),$snapshot]);
                $links[$token] = [$link,$this->db->insert_id,$c['looked_up_at']];
            }
            if ($hasPoint) $values['geocode'] = ['latitude'=>(float)$lat,'longitude'=>(float)$lon];
            foreach ($values as $field=>$value) {
                if ($value === '' || $value === null) continue;
                $a = isset($accepted[$field]) ? $links[$accepted[$field]] : [null,null,null];
                $origin = $a[0] ? 'source' : 'manual';
                $this->query('INSERT INTO managed_business_field_state (managed_business_id,field_name,origin,source_link_id,enrichment_run_id,refresh_policy,enriched_at,last_verified_at) VALUES (?,?,?,?,?,?,?,?)',[$id,$field,$origin,$a[0],$a[1],$a[0]?'follow_source':'manual_only',$a[2],$a[2]]);
                $historyValue=in_array($field,self::JSON_FIELDS,true)?json_decode($value,true,512,JSON_THROW_ON_ERROR):$value;
                $this->query("INSERT INTO managed_business_field_history (managed_business_id,field_name,new_value,origin,source_link_id,enrichment_run_id,action) VALUES (?,?,?,?,?,?,'applied')",[$id,$field,json_encode($historyValue,JSON_THROW_ON_ERROR),$origin,$a[0],$a[1]]);
            }
            if ($initialNotes !== '') {
                require_once __DIR__ . '/ManagedBusinessNoteDocument.php';
                $note = ManagedBusinessNoteDocument::validate(['ops'=>[['insert'=>$initialNotes . "\n"]]]);
                $this->query('INSERT INTO managed_business_notes (managed_business_id,content_delta,plain_text) VALUES (?,?,?)',[$id,$note['content_delta'],$note['plain_text']]);
            }
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            $this->db->rollback();
            if ($copiedLogo !== null) { try { $storage->delete($copiedLogo); } catch (Throwable $cleanup) { error_log($cleanup->getMessage()); } }
            if ($copiedFavicon !== null) { try { $storage->delete($copiedFavicon); } catch (Throwable $cleanup) { error_log($cleanup->getMessage()); } }
            throw $e;
        }
    }

    public function update($id, $fields, $baseline) {
        if (!is_array($fields) || !is_array($baseline)) throw new InvalidArgumentException('Invalid business changes');
        $allowed = array_merge(self::FIELDS,['latitude','longitude']);
        foreach ($fields as $field=>$value) {
            if (!in_array($field,$allowed,true) || !array_key_exists($field,$baseline)) throw new InvalidArgumentException('Invalid field: '.$field);
        }
        if (array_key_exists('latitude',$fields) !== array_key_exists('longitude',$fields)) throw new InvalidArgumentException('Enter latitude and longitude together');
        $limits = ['name'=>255,'legal_name'=>255,'unit_suite'=>100,'street_address'=>255,'address_line_2'=>255,'suburb'=>100,'city'=>100,'region'=>100,'postcode'=>32,'country_code'=>2,'phone'=>100,'email'=>320,'website_url'=>2048,'logo_url'=>2048,'favicon_url'=>2048,'industry_code'=>32,'industry_name'=>255,'description'=>16000,'notes'=>16000];
        $normalize = static function($field,$value) {
            if (in_array($field,self::JSON_FIELDS,true)) {
                if ($value===null || $value==='') return null;
                try { return json_decode(self::jsonField($value),true,512,JSON_THROW_ON_ERROR); }
                catch (JsonException $e) { throw new InvalidArgumentException('Invalid JSON for '.$field); }
            }
            if ($value!==null && !is_scalar($value)) throw new InvalidArgumentException('Invalid field: '.$field);
            $value=trim((string)$value);
            if ($field==='latitude' || $field==='longitude') {
                if ($value==='') return null;
                if (!is_numeric($value) || !is_finite((float)$value) || abs((float)$value)>($field==='latitude'?90:180)) throw new InvalidArgumentException('Invalid '.$field);
                return (float)$value;
            }
            return $value==='' ? null : $value;
        };
        $this->db->begin_transaction();
        try {
            $business=$this->query('SELECT *, ST_Y(geocode) latitude, ST_X(geocode) longitude FROM managed_businesses WHERE id=? AND archived_at IS NULL AND deleted_at IS NULL FOR UPDATE',[$id])->get_result()->fetch_assoc();
            if (!$business) { http_response_code(404); throw new InvalidArgumentException('Business not found'); }
            // Clean older placeholders even when a different business field was edited.
            if (!array_key_exists('website_url',$fields) && preg_match('#^(?:https?://)?no\s+website/?$#i',trim((string)($business['website_url'] ?? '')))) {
                $fields['website_url']='';$baseline['website_url']=$business['website_url'];
            }
            $changes=[];
            foreach ($fields as $field=>$raw) {
                $value=$normalize($field,$raw);
                if (isset($limits[$field]) && mb_strlen((string)$value)>$limits[$field]) throw new InvalidArgumentException($field.' is too long');
                if (in_array($field,['name','street_address'],true) && $value===null) throw new InvalidArgumentException('Name and street address are required');
                if ($field==='email' && $value!==null && !filter_var($value,FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Invalid email');
                if (in_array($field,['website_url','logo_url','favicon_url'],true) && $value!==null) $value=$field==='website_url' ? (ManagedBusinessMedia::website($value) ?: null) : ManagedBusinessMedia::url($value);
                if ($field==='business_images' && $value!==null) $value=ManagedBusinessMedia::images($value);
                $old=$normalize($field,$business[$field] ?? null);
                if ($old===$value) continue;
                if ($old!==$normalize($field,$baseline[$field])) { http_response_code(409); throw new InvalidArgumentException('The saved '.str_replace('_',' ',$field).' changed while you were editing. Close and reopen the editor to load the latest values.'); }
                $changes[$field]=['old'=>$old,'new'=>$value];
            }
            if (array_key_exists('latitude',$fields)) {
                $lat=$normalize('latitude',$fields['latitude']); $lon=$normalize('longitude',$fields['longitude']);
                if (($lat===null)!==($lon===null)) throw new InvalidArgumentException('Enter valid latitude and longitude together');
                if (isset($changes['latitude']) || isset($changes['longitude'])) {
                    // Coordinates are one logical field, including its conflict check and history.
                    foreach (['latitude','longitude'] as $coordinate) if ($normalize($coordinate,$business[$coordinate] ?? null)!==$normalize($coordinate,$baseline[$coordinate])) { http_response_code(409); throw new InvalidArgumentException('Map coordinates changed while you were editing. Reopen the editor.'); }
                    $oldLat=$normalize('latitude',$business['latitude'] ?? null); $oldLon=$normalize('longitude',$business['longitude'] ?? null);
                    $changes['geocode']=['old'=>$oldLat===null?null:['latitude'=>$oldLat,'longitude'=>$oldLon],'new'=>$lat===null?null:['latitude'=>$lat,'longitude'=>$lon]];
                    unset($changes['latitude'],$changes['longitude']);
                }
            }
            // A replacement URL must take precedence over a previously downloaded image.
            foreach (['logo','favicon'] as $kind) if (isset($changes[$kind.'_url'])) {
                if (($business[$kind.'_path'] ?? null)!==($baseline[$kind.'_path'] ?? null)) { http_response_code(409); throw new InvalidArgumentException('The saved '.$kind.' changed while you were editing. Reopen the editor.'); }
                if (!empty($business[$kind.'_path'])) $changes[$kind.'_path']=['old'=>$business[$kind.'_path'],'new'=>null];
            }
            $assignments=[]; $params=[];
            foreach ($changes as $field=>$change) {
                if ($field==='geocode' && $change['new']!==null) { $assignments[]='geocode=POINT(?,?)'; $params[]=$change['new']['longitude']; $params[]=$change['new']['latitude']; }
                else { $assignments[]='`'.$field.'`=?'; $params[]=in_array($field,self::JSON_FIELDS,true) && $change['new']!==null ? json_encode($change['new'],JSON_THROW_ON_ERROR) : $change['new']; }
                $this->query("INSERT INTO managed_business_field_state (managed_business_id,field_name,origin,refresh_policy) VALUES (?,?,'manual','manual_only') ON DUPLICATE KEY UPDATE origin='manual',source_link_id=NULL,enrichment_run_id=NULL,refresh_policy='manual_only',value_set_at=UTC_TIMESTAMP(6),enriched_at=NULL,last_verified_at=NULL",[$id,$field]);
                $this->query("INSERT INTO managed_business_field_history (managed_business_id,field_name,old_value,new_value,origin,action) VALUES (?,?,?,?,'manual',?)",[$id,$field,json_encode($change['old'],JSON_THROW_ON_ERROR),json_encode($change['new'],JSON_THROW_ON_ERROR),$change['new']===null?'cleared':'applied']);
            }
            if ($changes) { $params[]=$id; $this->query('UPDATE managed_businesses SET '.implode(',',$assignments).',updated_at=UTC_TIMESTAMP(6) WHERE id=?',$params); }
            $this->db->commit();
            return array_keys($changes);
        } catch (Throwable $e) { $this->db->rollback(); throw $e; }
    }

    protected function storage() { return new ManagedBusinessStorage(); }
    private static function jsonField($value) {
        if ($value===null || $value==='') return null;
        try {
            if (is_string($value)) $value=json_decode($value,true,512,JSON_THROW_ON_ERROR);
            if (!is_array($value)) throw new InvalidArgumentException('Invalid directory hours or industries.');
            $encoded=json_encode($value,JSON_THROW_ON_ERROR);
            if (strlen($encoded)>262144) throw new InvalidArgumentException('Directory hours or industries are too large.');
            return $encoded;
        } catch (JsonException $e) { throw new InvalidArgumentException('Invalid directory hours or industries.'); }
    }
}
