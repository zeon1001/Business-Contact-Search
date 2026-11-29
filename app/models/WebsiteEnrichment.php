<?php
require_once __DIR__.'/WebsiteDownloadQueue.php';

/** Shared date/location predicates for archive-version statistics and work. */
class WebsiteEnrichment extends WebsiteDownloadQueue {
    private $config;
    private $writeDb;
    public function __construct($db,$config=[]){parent::__construct($db,$config);$this->config=$config;$this->writeDb=$db;}
    public static function hasSummary($value){return is_string($value)&&!in_array(trim($value),['','N/A'],true);}
    public static function runId($value){
        if(!is_string($value)||!preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/iD',$value))throw new InvalidArgumentException('Start or resume enrichment to create a new run.');
        return strtolower($value);
    }
    public static function eligibleVersion($row,$run,$started){
        if(!$row||($row['EnrichmentLastRun']??null)===$run)return false;
        if(($row['EnrichmentAttemptedAt']??null)!==null&&self::date($row['EnrichmentAttemptedAt'])>=self::date($started))return false;
        return !self::hasSummary($row['Summary']??null)||($row['MediaCheckedAt']??null)===null;
    }
    public function recordAttempt($type,$id,$filename,$timestamp,$run){
        $column=self::type($type)==='Google Maps'?'GoogleMapsEntitiesId':'NZBN';$run=self::runId($run);
        $s=$this->writeDb->prepare("UPDATE WebsiteDownload SET EnrichmentLastRun=?,EnrichmentAttemptedAt=UTC_TIMESTAMP(6),EnrichmentError=NULL WHERE $column=? AND Type=? AND Filename=? AND DownloadTimestamp <=> ?");
        $s->bind_param('sssss',$run,$id,$type,$filename,$timestamp);if(!$s->execute())throw new RuntimeException($s->error);$s->close();
    }
    public function recordFailure($type,$id,$filename,$timestamp,$run,$reason){
        $column=self::type($type)==='Google Maps'?'GoogleMapsEntitiesId':'NZBN';$run=self::runId($run);$reason=mb_substr($reason,0,2000);
        $s=$this->writeDb->prepare("UPDATE WebsiteDownload SET EnrichmentError=? WHERE $column=? AND Type=? AND Filename=? AND DownloadTimestamp <=> ? AND EnrichmentLastRun=?");
        $s->bind_param('ssssss',$reason,$id,$type,$filename,$timestamp,$run);if(!$s->execute())throw new RuntimeException($s->error);$s->close();
    }
    public static function range($input){
        $from=$input['download_from']??null;$to=$input['download_to']??null;
        if(($from===null)!==($to===null))throw new InvalidArgumentException('Choose both download dates.');
        if($from===null)return [];
        $from=self::date($from);$to=self::date($to);
        if($from>$to)throw new InvalidArgumentException('The start date must be on or before the end date.');
        return ['download_from'=>$from,'download_to'=>$to];
    }
    public function versions($input,$pending=false){
        $where=["wd.Filename IS NOT NULL","wd.Filename NOT IN ('','N/A','PENDING')"];$params=[];
        if(!empty($input['type'])){$where[]='wd.Type=?';$params[]=self::type($input['type']);}
        $range=self::range($input);
        if($range){$where[]=!empty($input['include_undated'])?'((wd.DownloadTimestamp>=? AND wd.DownloadTimestamp<=?) OR wd.DownloadTimestamp IS NULL)':'(wd.DownloadTimestamp>=? AND wd.DownloadTimestamp<=?)';$params[]=$range['download_from'];$params[]=$range['download_to'];}
        elseif(!empty($input['undated_only']))$where[]='wd.DownloadTimestamp IS NULL';
        $filters=[];$locationParams=[];
        if((int)($input['map_id']??0)>0){
            require_once __DIR__.'/Map.php';$model=new Map($this->config);
            try{$map=$model->getById((int)$input['map_id']);if(!$map)throw new InvalidArgumentException('Map not found.');$coords=$model->parseKmlCoordinates($map['coordinates']);}finally{$model->close();}
            if(count($coords)<3)throw new InvalidArgumentException('Map needs at least three points.');
            if($coords[0]!==$coords[count($coords)-1])$coords[]=$coords[0];
            $points=array_map(fn($c)=>(float)$c[1].' '.(float)$c[0],$coords);
            $filters[]='ST_Contains(ST_GeomFromText(?),source.geocode)';$locationParams[]='POLYGON(('.implode(',',$points).'))';
        }else{
            $codes=array_values(array_filter(array_map('trim',explode(',',(string)($input['postcodes']??'')))));
            if(count($codes)>200)throw new InvalidArgumentException('Too many postcodes.');
            if($codes){$filters[]='source.POSTCODE IN ('.implode(',',array_fill(0,count($codes),'?')).')';$locationParams=array_merge($locationParams,$codes);}
            foreach(['suburb'=>'ADDRESS2','city'=>'ADDRESS3'] as $key=>$column)if(trim($input[$key]??'')!==''){$filters[]="source.$column LIKE ?";$locationParams[]='%'.trim($input[$key]).'%';}
        }
        if($filters){
            $co=implode(' OR ',$filters);$gm=str_replace(['source.POSTCODE','source.ADDRESS2','source.ADDRESS3'],['source.post_code','source.suburb','source.city'],$co);
            $where[]="((wd.Type='Companies Office' AND EXISTS(SELECT 1 FROM nzbn_registered_office_address source WHERE source.NZBN=wd.NZBN AND ($co))) OR (wd.Type='Google Maps' AND EXISTS(SELECT 1 FROM google_maps_entities source WHERE source.id=wd.GoogleMapsEntitiesId AND ($gm))))";
            $params=array_merge($params,$locationParams,$locationParams);
        }
        // Address duplicates cannot multiply versions; repeated rows for one archive count once.
        $started=$pending&&isset($input['run_started_at'])?self::date($input['run_started_at']):null;
        $run=$pending&&isset($input['run_id'])?self::runId($input['run_id']):null;
        $runSelect=$run?',MAX(CASE WHEN wd.EnrichmentLastRun=? THEN 1 ELSE 0 END) attempted_in_run':'';
        if($run)array_unshift($params,$run);
        $sql="SELECT wd.Type,wd.NZBN,wd.GoogleMapsEntitiesId,wd.Filename,wd.DownloadTimestamp,
            MAX(CASE WHEN TRIM(COALESCE(wd.Summary,'')) NOT IN ('','N/A') THEN 1 ELSE 0 END) has_summary,
            MAX(CASE WHEN TRIM(COALESCE(wd.Summary,''))='N/A' OR wd.EnrichmentError IS NOT NULL THEN 1 ELSE 0 END) has_failed,
            MAX(CASE WHEN OCTET_LENGTH(wd.Logo)>0 THEN 1 ELSE 0 END) has_logo,
            MAX(CASE WHEN wd.MediaCheckedAt IS NOT NULL THEN 1 ELSE 0 END) media_checked,
            MAX(wd.EnrichmentAttemptedAt) attempted_at $runSelect
            FROM WebsiteDownload wd WHERE ".implode(' AND ',$where).'
            GROUP BY wd.Type,wd.NZBN,wd.GoogleMapsEntitiesId,wd.Filename,wd.DownloadTimestamp';
        if($pending){
            $sql.=' HAVING (has_summary=0 OR media_checked=0)';
            if($run)$sql.=' AND attempted_in_run=0';
            if($started){$sql.=' AND (attempted_at IS NULL OR attempted_at<?)';$params[]=$started;}
        }
        return [$sql,$params];
    }
    public static function metrics($row){
        $result=[];foreach(['total','enriched','failed','logos','media_pending','pending'] as $key)$result[$key]=(int)($row[$key]??0);
        $result['percentage']=$result['total']?round(100*$result['enriched']/$result['total'],1):0;
        $result['failed_pct']=$result['total']?round(100*$result['failed']/$result['total'],1):0;
        return $result;
    }
    public function stats($input){
        [$sql,$params]=$this->versions($input);
        $rows=$this->rows("SELECT v.Type,COUNT(*) total,SUM(has_summary) enriched,SUM(has_failed=1 AND has_summary=0) failed,SUM(has_logo) logos,SUM(media_checked=0) media_pending,SUM(has_summary=0 OR media_checked=0) pending FROM ($sql) v GROUP BY v.Type",$params);
        $types=['Companies Office'=>self::metrics([]),'Google Maps'=>self::metrics([])];
        foreach($rows as $row)$types[$row['Type']]=self::metrics($row);
        $combined=[];foreach(['total','enriched','failed','logos','media_pending','pending'] as $key)$combined[$key]=$types['Companies Office'][$key]+$types['Google Maps'][$key];
        return self::metrics($combined)+['companies_office'=>$types['Companies Office'],'google_maps'=>$types['Google Maps']];
    }
    public function count($input){[$sql,$params]=$this->versions($input,true);return (int)$this->rows("SELECT COUNT(*) n FROM ($sql) v",$params)[0]['n'];}
    public function candidates($input){[$sql,$params]=$this->versions($input,true);return $this->rows($sql.' ORDER BY wd.DownloadTimestamp,wd.Filename LIMIT 20',$params);}
    public function timeline($input=[]){
        $row=$this->rows("SELECT MIN(DownloadTimestamp) earliest,MAX(DownloadTimestamp) latest,SUM(DownloadTimestamp IS NULL) undated FROM WebsiteDownload WHERE Filename IS NOT NULL AND Filename NOT IN ('','N/A','PENDING')")[0];
        return ['earliest'=>$row['earliest'],'latest'=>$row['latest'],'undated'=>(int)$row['undated']];
    }
}
