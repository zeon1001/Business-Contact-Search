<?php
require_once __DIR__.'/../app/models/WebsiteEnrichment.php';
function ensure($condition,$message){if(!$condition)throw new RuntimeException($message);}
class EnrichmentRangeCapture extends WebsiteEnrichment {
    public $queries=[];public $results=[];
    public function __construct(){}
    public function rows($sql,$params=[]){$this->queries[]=[$sql,$params];return array_shift($this->results)??[];}
}
$model=new EnrichmentRangeCapture();
$filter=['type'=>'Companies Office','download_from'=>'2026-01-01T00:00:00.000Z','download_to'=>'2026-11-07T01:02:03.000Z','postcodes'=>'1010,1020','city'=>'Auckland'];
[$sql,$params]=$model->versions($filter);
ensure(str_contains($sql,'wd.DownloadTimestamp>=? AND wd.DownloadTimestamp<=?'),'inclusive direct timestamp predicates');
ensure(!str_contains($sql,'DATE(wd.DownloadTimestamp)'),'date index remains usable');
ensure(str_contains($sql,'EXISTS(')&&!str_contains($sql,' JOIN '),'addresses cannot multiply archive versions');
ensure(str_contains($sql,'wd.Filename,wd.DownloadTimestamp'),'distinct archive versions');
ensure($params===['Companies Office','2026-01-01 00:00:00.000000','2026-11-07 01:02:03.000000','1010','1020','%Auckland%','1010','1020','%Auckland%'],'bound date and location values');
ensure(!str_contains($sql,"Summary <> 'N/A' AND MediaCheckedAt"),'summaries independent of media backfill');
foreach([
    ['download_from'=>'2026-01-01 00:00:00'],
    ['download_from'=>'2026-11-07 00:00:00','download_to'=>'2026-01-01 00:00:00'],
    ['download_from'=>'bad','download_to'=>'2026-01-01 00:00:00']
] as $bad){try{WebsiteEnrichment::range($bad);throw new LogicException('bad range accepted');}catch(InvalidArgumentException $e){}}
[$undated]=$model->versions($filter+['include_undated'=>1]);ensure(str_contains($undated,'OR wd.DownloadTimestamp IS NULL'),'explicit inclusion of legacy undated versions');
[$only]=$model->versions(['undated_only'=>1]);ensure(str_contains($only,'wd.DownloadTimestamp IS NULL'),'undated-only database');
$model->results=[[['Type'=>'Companies Office','total'=>4,'enriched'=>3,'failed'=>1,'logos'=>2,'media_pending'=>4,'pending'=>4]],[['n'=>4]],[]];
$stats=$model->stats($filter);ensure($stats['percentage']===75.0&&$stats['logos']===2,'existing summaries produce nonzero percentage with incomplete media');
ensure($stats['media_pending']===4&&$stats['pending']===4,'media backfill remains queued');
ensure($model->count($filter)===4,'candidate count');$model->candidates($filter);
ensure($model->queries[0][1]===$model->queries[1][1]&&$model->queries[1][1]===$model->queries[2][1],'stats/count/worker use identical bindings');
ensure(str_contains($model->queries[1][0],'HAVING (has_summary=0 OR media_checked=0)'),'legacy failures remain eligible');
$worker=file_get_contents(__DIR__.'/../app/api/enrichment/summarise-website.php');
ensure(substr_count($worker,'DownloadTimestamp <=> ?')===2,'read and summary updates scoped to the exact version');
ensure(str_contains($worker,'$html,$mediaWebsite,$versionTimestamp'),'media writes scoped to the version');
echo "PASS: existing summaries, version metrics, inclusive ranges, shared candidate predicates, undated archives and version-scoped updates.\n";
