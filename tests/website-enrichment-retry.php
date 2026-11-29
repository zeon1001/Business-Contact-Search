<?php
require_once __DIR__.'/../app/models/WebsiteEnrichment.php';
require_once __DIR__.'/../app/models/WebsiteLlmResponse.php';
function verifyRetry($value,$message){if(!$value)throw new RuntimeException($message);}
$first='00000000-0000-4000-8000-000000000001';$second='00000000-0000-4000-8000-000000000002';
$started='2026-11-08 01:00:00.000000';$next='2026-11-08 02:00:00.000000';
$row=['Summary'=>'N/A','MediaCheckedAt'=>'2026-11-07 00:00:00','EnrichmentLastRun'=>null,'EnrichmentAttemptedAt'=>null];
verifyRetry(WebsiteEnrichment::eligibleVersion($row,$first,$started),'legacy N/A failures recover automatically');
$row['Summary']=null;verifyRetry(WebsiteEnrichment::eligibleVersion($row,$first,$started),'new missing summaries remain pending');
$row['EnrichmentLastRun']=$first;$row['EnrichmentAttemptedAt']='2026-11-08 01:00:01.000000';
verifyRetry(!WebsiteEnrichment::eligibleVersion($row,$first,$started),'failure not attempted twice in one run');
verifyRetry(!WebsiteEnrichment::eligibleVersion($row,$second,$started),'overlapping runs respect attempts after their starting time');
verifyRetry(WebsiteEnrichment::eligibleVersion($row,$second,$next),'new run or resume retries previous failures');
$row['Summary']='Recovered summary';verifyRetry(!WebsiteEnrichment::eligibleVersion($row,$second,$next),'successful enrichment is not repeated');
$row['MediaCheckedAt']=null;verifyRetry(WebsiteEnrichment::eligibleVersion($row,$second,$next),'media backfill still available without another summary');
foreach([null,'','N/A',' N/A '] as $empty)verifyRetry(!WebsiteEnrichment::hasSummary($empty),'missing summary classification');
$envelope=fn($content)=>json_encode(['choices'=>[['message'=>['content'=>$content]]]]);
foreach([
    [json_encode(['error'=>['message'=>'Provider offline']]),503],
    [$envelope('{"summary":"Do not save HTTP errors"}'),429],
    [$envelope(''),200],[$envelope('Thinking process: no valid response'),200],
    [$envelope('{"summary":"","logo_url":null}'),200],[$envelope('{"summary":"N/A"}'),200],
    [$envelope('{"summary":[]}'),200],['{bad',200]
] as [$response,$code])verifyRetry(!WebsiteLlmResponse::parse($response,$code)['ok'],'invalid LLM response must be retryable');
$valid=WebsiteLlmResponse::parse($envelope("```json\n{\"summary\":\"Recovered business description\",\"logo_url\":\"/logo.png\",}\n```"),200);
verifyRetry($valid['ok']&&$valid['summary']==='Recovered business description'&&$valid['logo']==='/logo.png','healthy LLM succeeds after repair');
$db=new class {
    public $writes=[];
    public function prepare($sql){return new class($this,$sql){
        private $db;private $sql;private $params;
        function __construct($db,$sql){$this->db=$db;$this->sql=$sql;}
        function bind_param($types,&...$params){$this->params=$params;}
        function execute(){$this->db->writes[]=[$this->sql,$this->params];return true;}
        function close(){}
    };}
};
$model=new WebsiteEnrichment($db);
$model->recordAttempt('Google Maps','business','version.html','2026-11-07 00:00:00',$first);
$model->recordFailure('Google Maps','business','version.html','2026-11-07 00:00:00',$first,'LLM timeout');
foreach($db->writes as [$sql,$params]){
    $set=explode(' WHERE ',$sql,2)[0];
    verifyRetry(!preg_match('/\b(?:Summary|Logo|Favicon|BusinessImages|Filename|MediaCheckedAt)\s*=/i',$set),'failure metadata must not overwrite content or mark media complete');
    verifyRetry(str_contains($sql,'GoogleMapsEntitiesId=? AND Type=? AND Filename=? AND DownloadTimestamp <=> ?'),'writes target the precise source and archive version');
}
verifyRetry(str_contains($db->writes[1][0],'AND EnrichmentLastRun=?'),'stale errors cannot overwrite a newer run');
[$sql,$bindings]=$model->versions(['type'=>'Google Maps','run_id'=>$first,'run_started_at'=>$started],true);
verifyRetry(str_contains($sql,'HAVING (has_summary=0 OR media_checked=0) AND attempted_in_run=0 AND (attempted_at IS NULL OR attempted_at<?)'),'queue matches retry and concurrency guards');
verifyRetry($bindings===[$first,'Google Maps',$started],'run values bound in SQL placeholder order');
[$future]=$model->versions(['type'=>'Google Maps'],true);
verifyRetry(!str_contains($future,'has_failed=0'),'future runs include old failures regardless of previous attempt markers');
echo "PASS: legacy failure recovery, once-per-run attempts, resumed retries, content preservation, concurrent-run guards and LLM response validation.\n";
