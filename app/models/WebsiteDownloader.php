<?php
require_once __DIR__.'/WebsiteDownloadQueue.php';
require_once __DIR__.'/WebsiteMedia.php';
require_once __DIR__.'/ManagedBusinessStorage.php';
class WebsiteDownloader {
    private $db;private $queue;private $root;private $fetch;
    public function __construct($db,$queue,$root=null,$fetch=null) { $this->db=$db;$this->queue=$queue;$this->root=$root??__DIR__.'/../../data/website-downloads';$this->fetch=$fetch??[WebsiteMedia::class,'fetchPublic']; }
    public static function lockName($type,$id) { return 'website-job-'.substr(hash('sha256',$type.':'.$id),0,42); }
    private function execute($sql,$params=[]) {
        $s=$this->db->prepare($sql);if(!$s)throw new RuntimeException($this->db->error);
        if($params)$s->bind_param(str_repeat('s',count($params)),...$params);if(!$s->execute())throw new RuntimeException($s->error);$s->close();
    }
    public function download($input) {
        $type=WebsiteDownloadQueue::type($input['type']??'Companies Office');$id=(string)($input['id']??'');
        if($id===''||strlen($id)>255||($type==='Companies Office'&&!ctype_digit($id)))throw new InvalidArgumentException('Invalid website business ID.');
        $mode=$input['download_mode']??'new';if(!in_array($mode,['new','refresh'],true))throw new InvalidArgumentException('Invalid download mode.');
        $cutoff=$mode==='refresh'?WebsiteDownloadQueue::date($input['cutoff']??''):null;
        $started=$mode==='refresh'?WebsiteDownloadQueue::date($input['refresh_started_at']??''):null;
        $lock=self::lockName($type,$id);$column=$type==='Google Maps'?'GoogleMapsEntitiesId':'NZBN';
        if((int)($this->queue->rows('SELECT GET_LOCK(?,0) acquired',[$lock])[0]['acquired']??0)!==1)return ['status'=>'skip','id'=>$id];
        $newPath=null;
        try {
            $entity=$this->queue->entity($type,$id);if(!$entity)return ['status'=>'skip','id'=>$id];
            $valid="Filename IS NOT NULL AND Filename NOT IN ('','PENDING','N/A')";
            $previous=$this->queue->rows("SELECT COUNT(*) records,MAX(CASE WHEN $valid THEN 1 ELSE 0 END) has_download,MAX(CASE WHEN $valid THEN DownloadTimestamp END) latest_download,MAX(COALESCE(LastAttemptAt,DownloadTimestamp)) last_attempt,MAX(Filename='PENDING') has_pending FROM WebsiteDownload WHERE $column=? AND Type=?",[$id,$type])[0];
            if($mode==='refresh') {
                if(empty($previous['has_download'])||($previous['latest_download']!==null&&WebsiteDownloadQueue::date($previous['latest_download'])>$cutoff)||($previous['last_attempt']!==null&&WebsiteDownloadQueue::date($previous['last_attempt'])>=$started))return ['status'=>'skip','id'=>$id];
            } elseif((int)$previous['records']>0 && (!empty($previous['has_download'])||empty($previous['has_pending'])||($previous['last_attempt']!==null&&strtotime($previous['last_attempt'].' UTC')>=time()-900)))return ['status'=>'skip','id'=>$id];
            $url=trim($entity['website']);if(!preg_match('#^https?://#i',$url))$url='https://'.$url;$url=WebsiteMedia::resolve($url,$url);
            if((int)$previous['records']===0)$this->execute("INSERT INTO WebsiteDownload (Type,$column,Filename,LastAttemptAt,DownloadStatus,SourceURL) VALUES (?,?,'PENDING',UTC_TIMESTAMP(6),'running',?)",[$type,$id,$url]);
            else $this->execute("UPDATE WebsiteDownload SET LastAttemptAt=UTC_TIMESTAMP(6),DownloadStatus='running',DownloadError=NULL WHERE $column=? AND Type=?",[$id,$type]);
            $status='failed';$reason=null;$filename=null;$final=null;
            try {
                if(!$url)throw new InvalidArgumentException('Invalid website URL.');
                $got=call_user_func($this->fetch,$url,8388608,15);$final=$got['url']??$url;
                if(!is_dir($this->root)&&!mkdir($this->root,0750,true)&&!is_dir($this->root))throw new RuntimeException('Website download folder is not writable.');
                $filename=ManagedBusinessStorage::uuid().'.html';$newPath=$this->root.'/'.$filename;
                if(file_put_contents($newPath,$got['body'],LOCK_EX)!==strlen($got['body']))throw new RuntimeException('Could not save the website HTML.');
                if($mode==='refresh'){
                    // Each refresh creates an archive version; preserve previous enrichment.
                    $this->execute("INSERT INTO WebsiteDownload (Type,$column,Filename,DownloadTimestamp,SourceURL,FinalURL,LastAttemptAt,DownloadStatus) VALUES (?,?,?,UTC_TIMESTAMP(),?,?,UTC_TIMESTAMP(6),'success')",[$type,$id,$filename,$url,$final]);
                }else{
                    $this->execute("UPDATE WebsiteDownload SET Filename=?,DownloadTimestamp=UTC_TIMESTAMP(),SourceURL=?,FinalURL=?,DownloadStatus='success',DownloadError=NULL,Summary=NULL,MediaCheckedAt=NULL WHERE $column=? AND Type=? AND Filename='PENDING'",[$filename,$url,$final,$id,$type]);
                }
                $status='success';$newPath=null;
            } catch(Throwable $e) {
                $reason=$e->getMessage();if($newPath!==null&&is_file($newPath)){unlink($newPath);$newPath=null;}
                // Refresh failures preserve all working archives, timestamps and enrichment.
                $this->execute("UPDATE WebsiteDownload SET DownloadStatus='failed',DownloadError=?".($mode==='new'?",Filename='N/A'":'')." WHERE $column=? AND Type=?",[$reason,$id,$type]);
            }
            return ['status'=>$status,'id'=>$id,'business_name'=>$entity['name'],'website'=>$entity['website'],'lat'=>$entity['lat']===null?null:(float)$entity['lat'],'lon'=>$entity['lng']===null?null:(float)$entity['lng'],'filename'=>$status==='success'?$filename:null,'fail_reason'=>$reason,'refresh'=>$mode==='refresh'];
        } finally {
            if($newPath!==null&&is_file($newPath))unlink($newPath);
            try{$this->queue->rows('SELECT RELEASE_LOCK(?) released',[$lock]);}catch(Throwable $e){error_log($e->getMessage());}
        }
    }
}
