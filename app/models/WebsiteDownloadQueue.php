<?php
/** Shared predicates for refresh previews, candidate batches and per-record checks. */
class WebsiteDownloadQueue {
    private $db;
    private $config;
    public function __construct($db,$config=[]) { $this->db=$db;$this->config=$config; }
    public static function type($type) {
        if (!in_array($type,['Companies Office','Google Maps'],true)) throw new InvalidArgumentException('Invalid website source.');
        return $type;
    }
    public static function date($value) {
        if (!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?Z?$/D',$value)) throw new InvalidArgumentException('Choose a valid refresh date.');
        try { $date=new DateTimeImmutable($value,new DateTimeZone('UTC')); } catch (Throwable $e) { throw new InvalidArgumentException('Choose a valid refresh date.'); }
        if ($date->format('Y-m-d')!==substr($value,0,10)) throw new InvalidArgumentException('Choose a valid refresh date.');
        return $date->format('Y-m-d H:i:s.u');
    }
    public function rows($sql,$params=[]) {
        $s=$this->db->prepare($sql);if (!$s) throw new RuntimeException($this->db->error);
        if ($params) $s->bind_param(str_repeat('s',count($params)),...$params);
        if (!$s->execute()) throw new RuntimeException($s->error);
        $rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();return $rows;
    }
    private function base($input) {
        $type=self::type($input['type']??'Companies Office');$gm=$type==='Google Maps';$prefix=$gm?'g':'a';
        $where=$gm?["g.website IS NOT NULL","TRIM(g.website)<>''"]:["w.WEBSITE IS NOT NULL","TRIM(w.WEBSITE)<>''","w.WEBSITE<>'No website'"];
        $params=[];
        if ((int)($input['map_id']??0)>0) {
            require_once __DIR__.'/Map.php';$mapModel=new Map($this->config);$map=$mapModel->getById((int)$input['map_id']);
            if (!$map) throw new InvalidArgumentException('Map not found.');
            $coords=$mapModel->parseKmlCoordinates($map['coordinates']);$mapModel->close();
            if (count($coords)<3) throw new InvalidArgumentException('Map polygon needs at least three points.');
            if ($coords[0]!==$coords[count($coords)-1]) $coords[]=$coords[0];
            $points=array_map(function($c){return (float)$c[1].' '.(float)$c[0];},$coords);
            $where[]="$prefix.geocode IS NOT NULL AND ST_Contains(ST_GeomFromText(?),$prefix.geocode)";$params[]='POLYGON(('.implode(',',$points).'))';
        } else {
            $filters=[];$codes=array_values(array_filter(array_map('trim',explode(',',(string)($input['postcodes']??'')))));
            if ($codes) { if (count($codes)>200) throw new InvalidArgumentException('Too many postcodes.');$filters[]=($gm?'g.post_code':'a.POSTCODE').' IN ('.implode(',',array_fill(0,count($codes),'?')).')';$params=array_merge($params,$codes); }
            foreach (['suburb'=>$gm?'g.suburb':'a.ADDRESS2','city'=>$gm?'g.city':'a.ADDRESS3'] as $key=>$column) if (trim($input[$key]??'')!=='') { $filters[]="$column LIKE ?";$params[]='%'.trim($input[$key]).'%'; }
            if ($filters) $where[]='('.implode(' OR ',$filters).')';
        }
        $sql=$gm?'SELECT g.id,g.website,g.name,ST_Y(g.geocode) lat,ST_X(g.geocode) lng FROM google_maps_entities g':'SELECT CAST(w.NZBN AS CHAR) id,MIN(w.WEBSITE) website,MIN(a.ENTITYNAME) name,MIN(ST_Y(a.geocode)) lat,MIN(ST_X(a.geocode)) lng FROM nzbn_websites w JOIN nzbn_registered_office_address a ON a.NZBN=w.NZBN';
        $sql.=' WHERE '.implode(' AND ',$where).($gm?'':' GROUP BY w.NZBN');
        return [$sql,$params,$type];
    }
    private function joined($input) {
        [$base,$params,$type]=$this->base($input);$id=$type==='Google Maps'?'GoogleMapsEntitiesId':'NZBN';
        $valid="Filename IS NOT NULL AND Filename NOT IN ('','PENDING','N/A')";
        $sql="SELECT b.*,wd.latest_download,wd.has_download,wd.last_attempt,wd.has_pending,wd.id download_id FROM ($base) b LEFT JOIN (SELECT $id id,MAX(CASE WHEN $valid THEN DownloadTimestamp END) latest_download,MAX(CASE WHEN $valid THEN 1 ELSE 0 END) has_download,MAX(COALESCE(LastAttemptAt,DownloadTimestamp)) last_attempt,MAX(CASE WHEN Filename='PENDING' THEN 1 ELSE 0 END) has_pending FROM WebsiteDownload WHERE Type=? AND $id IS NOT NULL GROUP BY $id) wd ON wd.id=b.id";
        $params[]=$type;return [$sql,$params];
    }
    private function eligible($input) {
        [$sql,$params]=$this->joined($input);$mode=$input['download_mode']??'new';
        if ($mode==='refresh') {
            $where='q.has_download=1 AND (q.latest_download IS NULL OR q.latest_download<=?)';$params[]=self::date($input['cutoff']??'');
            if (!empty($input['refresh_started_at'])) { $where.=' AND (q.last_attempt IS NULL OR q.last_attempt<?)';$params[]=self::date($input['refresh_started_at']); }
        } elseif ($mode==='new') $where="(q.download_id IS NULL OR (q.has_download=0 AND q.has_pending=1 AND (q.last_attempt IS NULL OR q.last_attempt<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 15 MINUTE))))";
        else throw new InvalidArgumentException('Invalid download mode.');
        return ["FROM ($sql) q WHERE $where",$params];
    }
    public function count($input) { [$sql,$params]=$this->eligible($input);return (int)$this->rows('SELECT COUNT(*) n '.$sql,$params)[0]['n']; }
    public function batch($input) { [$sql,$params]=$this->eligible($input);return $this->rows('SELECT q.id,q.website,q.name,q.lat,q.lng,q.latest_download '.$sql.' ORDER BY q.latest_download,q.id LIMIT 1000',$params); }
    public function entity($type,$id) { [$sql,$params]=$this->base(['type'=>$type]);$params[]=$id;return $this->rows("SELECT b.* FROM ($sql) b WHERE b.id=?",$params)[0]??null; }
    public function timeline($input) {
        [$sql,$params]=$this->joined($input);
        $stats=$this->rows("SELECT MIN(q.latest_download) earliest,MAX(q.latest_download) latest,COUNT(*) total,SUM(q.latest_download IS NULL) undated FROM ($sql) q WHERE q.has_download=1",$params)[0];
        $span=$stats['earliest']&&$stats['latest']?strtotime($stats['latest'].' UTC')-strtotime($stats['earliest'].' UTC'):0;
        $steps=[60=>'minute',3600=>'hour',86400=>'day',604800=>'week',2592000=>'month',31536000=>'year'];$seconds=31536000;$scale='year';
        foreach ($steps as $step=>$label) if ($span/$step<=250) { $seconds=$step;$scale=$label;break; }
        if ($span/$seconds>250) $seconds=(int)ceil($span/250);
        $rows=$this->rows("SELECT FLOOR(TIMESTAMPDIFF(SECOND,'1970-01-01 00:00:00',q.latest_download)/$seconds) bucket_id,MAX(q.latest_download) cutoff,COUNT(*) n FROM ($sql) q WHERE q.has_download=1 AND q.latest_download IS NOT NULL GROUP BY bucket_id ORDER BY bucket_id",$params);
        // Preserve gaps so equal slider distances represent equal time intervals.
        $buckets=[];$byId=[];
        foreach($rows as $row)$byId[(int)$row['bucket_id']]=$row;
        if($byId){
            for($i=min(array_keys($byId));$i<=max(array_keys($byId));$i++){
                $row=$byId[$i]??null;
                $buckets[]=['cutoff'=>$row?$row['cutoff']:gmdate('Y-m-d H:i:s',($i+1)*$seconds-1),'count'=>$row?(int)$row['n']:0];
            }
        }
        return ['earliest'=>$stats['earliest'],'latest'=>$stats['latest'],'total'=>(int)$stats['total'],'undated'=>(int)$stats['undated'],'scale'=>$scale,'buckets'=>$buckets];
    }
}
