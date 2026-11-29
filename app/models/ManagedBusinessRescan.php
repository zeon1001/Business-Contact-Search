<?php
require_once __DIR__ . '/ManagedBusinessStorage.php';

/** Directory comparisons and explicitly selected updates, with per-field history. */
class ManagedBusinessRescan {
    private $model;
    private $storage;
    private const JSON_FIELDS = ['additional_industries','opening_hours','business_images'];
    private const LIMITS = ['name'=>255,'legal_name'=>255,'unit_suite'=>100,'street_address'=>255,'address_line_2'=>255,'suburb'=>100,'city'=>100,'region'=>100,'postcode'=>32,'country_code'=>2,'phone'=>100,'email'=>320,'website_url'=>2048,'logo_url'=>2048,'favicon_url'=>2048,'industry_code'=>32,'industry_name'=>255,'description'=>16000];

    public function __construct($model, $storage = null) { $this->model=$model; $this->storage=$storage ?? new ManagedBusinessStorage(); }
    private function query($sql,$params=[]) { return $this->model->query($sql,$params); }
    private function business($id,$lock=false) {
        $row=$this->query('SELECT *,ST_Y(geocode) latitude,ST_X(geocode) longitude FROM managed_businesses WHERE id=? AND archived_at IS NULL AND deleted_at IS NULL' . ($lock?' FOR UPDATE':''),[$id])->get_result()->fetch_assoc();
        if (!$row) { http_response_code(404); throw new InvalidArgumentException('Business not found.'); }
        unset($row['geocode']); return $row;
    }
    private static function canonical($value) {
        if (is_array($value)) {
            if (array_values($value)!==$value) ksort($value);
            foreach ($value as &$entry) $entry=self::canonical($entry);
            unset($entry);
        }
        return $value;
    }
    private static function same($a,$b) {
        if (is_array($a)||is_array($b)) return self::canonical($a)===self::canonical($b);
        return trim((string)$a)===trim((string)$b);
    }
    private static function emptyValue($value) { return $value===null || $value==='' || $value===[]; }
    private static function currentValue($business,$field) {
        if ($field==='geocode') {
            if ($business['latitude']===null || $business['longitude']===null) return null;
            return ['latitude'=>(float)$business['latitude'],'longitude'=>(float)$business['longitude']];
        }
        $value=$business[$field] ?? null;
        if (in_array($field,self::JSON_FIELDS,true) && is_string($value)) return json_decode($value,true,512,JSON_THROW_ON_ERROR);
        return $value;
    }
    private function sourceValue($candidate,$field) {
        $fields=$candidate['fields'];
        if ($field==='geocode') {
            $lat=$fields['latitude'] ?? null; $lon=$fields['longitude'] ?? null;
            if (!is_numeric($lat)||!is_numeric($lon)||!is_finite((float)$lat)||!is_finite((float)$lon)||abs((float)$lat)>90||abs((float)$lon)>180) throw new InvalidArgumentException('Invalid source coordinates.');
            return ['latitude'=>(float)$lat,'longitude'=>(float)$lon];
        }
        $value=$fields[$field] ?? null;
        if (in_array($field,self::JSON_FIELDS,true)) {
            if ($field==='business_images') return ManagedBusinessMedia::images($value);
            if (is_string($value)) $value=json_decode($value,true,512,JSON_THROW_ON_ERROR);
            if (!is_array($value) || strlen(json_encode($value,JSON_THROW_ON_ERROR))>262144) throw new InvalidArgumentException('Invalid source ' . str_replace('_',' ',$field) . '.');
            return $value;
        }
        if (!isset(self::LIMITS[$field]) || !is_scalar($value)) throw new InvalidArgumentException('Invalid source field.');
        $value=trim((string)$value);
        if (mb_strlen($value)>self::LIMITS[$field] || strlen($value)>65535) throw new InvalidArgumentException('Source ' . str_replace('_',' ',$field) . ' is too long.');
        if ($field==='name' && $value==='') throw new InvalidArgumentException('The business name cannot be empty.');
        if ($field==='email' && $value!=='' && !filter_var($value,FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Invalid source email.');
        if (in_array($field,['website_url','logo_url','favicon_url'],true)) $value=$field==='website_url' ? ManagedBusinessMedia::website($value) : ManagedBusinessMedia::url($value);
        return $value;
    }
    private function logoHash($business) {
        if (empty($business['logo_path'])) return null;
        $path=$this->storage->path($business['logo_path']);
        return is_file($path) ? hash_file('sha256',$path) : null;
    }

    private function faviconHash($business) {
        if (empty($business['favicon_path'])) return null;
        $path=$this->storage->path($business['favicon_path']);
        return is_file($path) ? hash_file('sha256',$path) : null;
    }

    public function scan($id,$config) {
        $business=$this->business($id);
        $sources=$this->query("SELECT source_type,source_record_id FROM managed_business_sources WHERE managed_business_id=? AND status='confirmed'",[$id])->get_result()->fetch_all(MYSQLI_ASSOC);
        $result=$this->model->lookup($business['name'],$business['street_address'] ?? '',$config,$sources);
        $currentLogoHash=$this->logoHash($business); $currentFaviconHash=$this->faviconHash($business); $matches=[];
        foreach ($result['matches'] as $candidate) {
            $candidate['business_id']=(string)$id; $candidate['baseline']=[]; $candidate['differences']=[]; $normalized=[];
            foreach (array_merge(array_keys(self::LIMITS),self::JSON_FIELDS,['geocode']) as $field) {
                if ($field==='geocode' ? !isset($candidate['fields']['latitude'],$candidate['fields']['longitude']) : !isset($candidate['fields'][$field])) continue;
                try {
                    $value=$this->sourceValue($candidate,$field);
                    if (self::emptyValue($value) || ($field==='description' && strcasecmp($value,'N/A')===0)) continue;
                    if ($field==='geocode') { $normalized['latitude']=$value['latitude']; $normalized['longitude']=$value['longitude']; }
                    else $normalized[$field]=$value;
                    $old=self::currentValue($business,$field);
                    if (self::same($old,$value)) continue;
                    $candidate['baseline'][$field]=$old;
                    $candidate['differences'][$field]=['current_value'=>$old,'source_value'=>$value,'kind'=>self::emptyValue($old)?'fill':'replace'];
                } catch (InvalidArgumentException | JsonException $e) { $result['warnings'][]=$candidate['source_type'] . ': ' . $e->getMessage(); }
            }
            if (!empty($candidate['has_enriched_logo'])) {
                try {
                    $bytes=$this->model->enrichedLogo($candidate); $info=@getimagesizefromstring($bytes);
                    if (!$info || !in_array($info['mime'],['image/png','image/jpeg','image/gif','image/webp'],true) || strlen($bytes)>ManagedBusinessStorage::MAX_FILE_BYTES) throw new InvalidArgumentException('Enriched logo is unavailable or unsupported.');
                    $candidate['logo_hash']=hash('sha256',$bytes);
                    if ($candidate['logo_hash']!==$currentLogoHash) {
                        $old=$business['logo_path'] ?? null;
                        $candidate['baseline']['logo_path']=$old;
                        $candidate['baseline_logo_hash']=$currentLogoHash;
                        $candidate['baseline_logo_url']=$business['logo_url'] ?? null;
                        $candidate['differences']['logo_path']=['current_value'=>$old ?: ($business['logo_url'] ?? null),'source_value'=>'Enriched company logo','kind'=>empty($business['logo_path'])&&empty($business['logo_url'])?'fill':'replace'];
                    }
                } catch (Throwable $e) { $candidate['has_enriched_logo']=false; $result['warnings'][]=$candidate['source_type'] . ': Logo lookup unavailable.'; }
            }
            if (!empty($candidate['has_enriched_favicon'])) {
                try {
                    $bytes=$this->model->enrichedFavicon($candidate); require_once __DIR__ . '/WebsiteMedia.php'; $info=WebsiteMedia::info($bytes,true);
                    if (!$info || !in_array($info['mime'],['image/png','image/jpeg','image/gif','image/webp','image/avif','image/x-icon'],true) || strlen($bytes)>ManagedBusinessStorage::MAX_FILE_BYTES) throw new InvalidArgumentException('Enriched favicon is unavailable or unsupported.');
                    $candidate['favicon_hash']=hash('sha256',$bytes);
                    if ($candidate['favicon_hash']!==$currentFaviconHash) {
                        $old=$business['favicon_path'] ?? null;
                        $candidate['baseline']['favicon_path']=$old;
                        $candidate['baseline_favicon_hash']=$currentFaviconHash;
                        $candidate['baseline_favicon_url']=$business['favicon_url'] ?? null;
                        $candidate['differences']['favicon_path']=['current_value'=>$old ?: ($business['favicon_url'] ?? null),'source_value'=>'Enriched company favicon','kind'=>empty($business['favicon_path'])&&empty($business['favicon_url'])?'fill':'replace'];
                    }
                } catch (Throwable $e) { $candidate['has_enriched_favicon']=false; $result['warnings'][]=$candidate['source_type'] . ': Favicon lookup unavailable.'; }
            }
            $candidate['fields']=$normalized;
            $matches[]=$candidate;
        }
        return ['business'=>$business,'matches'=>$matches,'warnings'=>array_values(array_unique($result['warnings']))];
    }

    public function apply($id,$selections,$candidates) {
        if (!is_array($selections) || !$selections || count($selections)>count(self::LIMITS)+6) throw new InvalidArgumentException('Select at least one directory value to apply.');
        $this->model->db->begin_transaction(); $copiedLogo=null; $copiedFavicon=null;
        try {
            $business=$this->business($id,true); $changes=[]; $selectedCandidates=[];
            foreach ($selections as $field=>$token) {
                if ((!isset(self::LIMITS[$field])&&!in_array($field,array_merge(self::JSON_FIELDS,['geocode','logo_path','favicon_path']),true)) || !is_string($token)) throw new InvalidArgumentException('Invalid directory selection.');
                $candidate=$candidates[$token] ?? null;
                if (!$candidate || ($candidate['expires'] ?? 0)<time() || (string)($candidate['business_id'] ?? '')!==(string)$id || !isset($candidate['differences'][$field]) || !array_key_exists($field,$candidate['baseline'] ?? [])) throw new InvalidArgumentException('This rescan has expired. Rescan the directories and select values again.');
                $old=self::currentValue($business,$field);
                if ($field==='logo_path') {
                    if (empty($candidate['has_enriched_logo']) || empty($candidate['logo_hash'])) throw new InvalidArgumentException('Invalid logo selection.');
                    $hash=$this->logoHash($business);
                    if ($hash===$candidate['logo_hash']) continue;
                    if (!self::same($old,$candidate['baseline'][$field]) || $hash!==$candidate['baseline_logo_hash'] || !self::same($business['logo_url'] ?? null,$candidate['baseline_logo_url'])) $this->conflict($field);
                    $bytes=$this->model->enrichedLogo($candidate);
                    if (hash('sha256',$bytes)!==$candidate['logo_hash']) { http_response_code(409); throw new InvalidArgumentException('The directory logo changed after this scan. Rescan before applying it.'); }
                    $value=$bytes;
                } elseif ($field==='favicon_path') {
                    if (empty($candidate['has_enriched_favicon']) || empty($candidate['favicon_hash'])) throw new InvalidArgumentException('Invalid favicon selection.');
                    $hash=$this->faviconHash($business);
                    if ($hash===$candidate['favicon_hash']) continue;
                    if (!self::same($old,$candidate['baseline'][$field]) || $hash!==$candidate['baseline_favicon_hash'] || !self::same($business['favicon_url'] ?? null,$candidate['baseline_favicon_url'])) $this->conflict($field);
                    $bytes=$this->model->enrichedFavicon($candidate);
                    if (hash('sha256',$bytes)!==$candidate['favicon_hash']) { http_response_code(409); throw new InvalidArgumentException('The directory favicon changed after this scan. Rescan before applying it.'); }
                    $value=$bytes;
                } else {
                    $value=$this->sourceValue($candidate,$field);
                    if (self::same($old,$value)) continue;
                    if (!self::same($old,$candidate['baseline'][$field])) $this->conflict($field);
                }
                $changes[$field]=['old'=>$old,'new'=>$value,'token'=>$token]; $selectedCandidates[$token]=$candidate;
            }
            if (!$changes) { $this->model->db->commit(); return []; }
            if (isset($changes['logo_path'])) { $copiedLogo=$this->storage->copyLogo($changes['logo_path']['new']); $changes['logo_path']['new']=$copiedLogo; }
            if (isset($changes['favicon_path'])) { $copiedFavicon=$this->storage->copyFavicon($changes['favicon_path']['new']); $changes['favicon_path']['new']=$copiedFavicon; }
            $links=[];
            foreach ($selectedCandidates as $token=>$candidate) {
                $source=$this->query('SELECT id FROM managed_business_sources WHERE managed_business_id=? AND source_type=? AND source_record_id=? FOR UPDATE',[$id,$candidate['source_type'],$candidate['source_record_id']])->get_result()->fetch_assoc();
                if ($source) {
                    $linkId=$source['id'];
                    $this->query("UPDATE managed_business_sources SET status='confirmed',match_method='manual_rescan',confirmed_at=COALESCE(confirmed_at,UTC_TIMESTAMP(6)),last_checked_at=? WHERE id=?",[$candidate['looked_up_at'],$linkId]);
                } else {
                    $this->query("INSERT INTO managed_business_sources (managed_business_id,source_type,source_record_id,relationship_type,status,match_method,confirmed_at,last_checked_at) VALUES (?,?,?,?,'confirmed','manual_rescan',UTC_TIMESTAMP(6),?)",[$id,$candidate['source_type'],$candidate['source_record_id'],$candidate['source_type']==='companies_office'?'legal_entity':'business_location',$candidate['looked_up_at']]);
                    $linkId=$this->model->db->insert_id;
                }
                $snapshot=$candidate['fields'];
                if (isset($candidate['logo_hash'])) $snapshot['logo_sha256']=$candidate['logo_hash'];
                if (isset($candidate['favicon_hash'])) $snapshot['favicon_sha256']=$candidate['favicon_hash'];
                $json=json_encode($snapshot,JSON_THROW_ON_ERROR);
                $this->query("INSERT INTO managed_business_enrichment_runs (source_link_id,started_at,completed_at,status,source_hash,source_snapshot) VALUES (?,?,UTC_TIMESTAMP(6),'succeeded',?,?)",[$linkId,$candidate['looked_up_at'],hash('sha256',$json),$json]);
                $links[$token]=[$linkId,$this->model->db->insert_id,$candidate['looked_up_at']];
            }
            $assignments=[]; $params=[];
            foreach ($changes as $field=>$change) {
                if ($field==='geocode') { $assignments[]='geocode=POINT(?,?)';$params[]=$change['new']['longitude'];$params[]=$change['new']['latitude']; }
                else { $assignments[]='`'.$field.'`=?';$params[]=in_array($field,self::JSON_FIELDS,true)?json_encode($change['new'],JSON_THROW_ON_ERROR):$change['new']; }
                [$linkId,$runId,$lookedUp]=$links[$change['token']];
                $this->query("INSERT INTO managed_business_field_state (managed_business_id,field_name,origin,source_link_id,enrichment_run_id,refresh_policy,enriched_at,last_verified_at) VALUES (?,?,'source',?,?,'follow_source',?,?) ON DUPLICATE KEY UPDATE origin='source',source_link_id=VALUES(source_link_id),enrichment_run_id=VALUES(enrichment_run_id),refresh_policy='follow_source',value_set_at=UTC_TIMESTAMP(6),enriched_at=VALUES(enriched_at),last_verified_at=VALUES(last_verified_at)",[$id,$field,$linkId,$runId,$lookedUp,$lookedUp]);
                $this->query("INSERT INTO managed_business_field_history (managed_business_id,field_name,old_value,new_value,origin,source_link_id,enrichment_run_id,action) VALUES (?,?,?,?,'source',?,?,'applied')",[$id,$field,json_encode($change['old'],JSON_THROW_ON_ERROR),json_encode($change['new'],JSON_THROW_ON_ERROR),$linkId,$runId]);
            }
            $params[]=$id;
            $this->query('UPDATE managed_businesses SET '.implode(',',$assignments).',updated_at=UTC_TIMESTAMP(6) WHERE id=?',$params);
            $this->model->db->commit();
            // Prior logo files remain available as the historical values in field history.
            return array_keys($changes);
        } catch (Throwable $e) {
            $this->model->db->rollback();
            if ($copiedLogo!==null) { try { $this->storage->delete($copiedLogo); } catch (Throwable $cleanup) { error_log($cleanup->getMessage()); } }
            if ($copiedFavicon!==null) { try { $this->storage->delete($copiedFavicon); } catch (Throwable $cleanup) { error_log($cleanup->getMessage()); } }
            throw $e;
        }
    }
    private function conflict($field) {
        http_response_code(409);
        throw new InvalidArgumentException('The saved '.str_replace('_',' ',$field).' changed after this scan. Rescan to compare the latest values.');
    }
}
