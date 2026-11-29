<?php
require_once __DIR__.'/ManagedBusinessMedia.php';

/** Use confirmed source IDs to share contacts with the directory contact lists. */
class ManagedBusinessContacts {
    private $model;
    public function __construct($model) { $this->model=$model; }
    public function load($id,$page=1) {
        $business=$this->model->details($id);
        if (!$business) { http_response_code(404); throw new InvalidArgumentException('Business not found.'); }
        $targets=$this->model->query("SELECT DISTINCT d.Id,d.DirectoryId,d.DirectoryGeneralOrganizationId,d.BusinessDirectoryListId
            FROM BusinessDirectoryListBusiness d
            JOIN BusinessDirectoryList l ON l.Id=d.BusinessDirectoryListId
            JOIN managed_business_sources s ON s.managed_business_id=? AND s.status='confirmed'
              AND ((s.source_type='companies_office' AND l.DataSource='Companies Office' AND s.source_record_id=CONVERT(d.NZBN USING utf8mb4) COLLATE utf8mb4_bin)
                OR (s.source_type='google_maps' AND l.DataSource='Google Maps' AND s.source_record_id=CONVERT(d.GoogleMapsId USING utf8mb4) COLLATE utf8mb4_bin))
            WHERE COALESCE(d.Deleted,0)=0 ORDER BY d.Id",[$id])->get_result()->fetch_all(MYSQLI_ASSOC);
        $domain='';
        $website=ManagedBusinessMedia::website($business['website_url'] ?? '');
        if ($website!=='') $domain=preg_replace('/^www\./i','',strtolower(parse_url($website,PHP_URL_HOST)));
        $contacts=[];
        if ($targets) {
            $ids=array_column($targets,'Id');$placeholders=implode(',',array_fill(0,count($ids),'?'));
            $contacts=$this->model->query("SELECT p.Id id,p.ApolloPersonId person_id,p.FullName full_name,p.FirstName first_name,p.LastName last_name,p.Title title,p.Email email,p.DirectPhone direct_phone,p.LinkedinUrl linkedin_url,p.City city,p.Country country,p.Seniority seniority
                FROM BusinessDirectoryListApolloPeople p WHERE p.BusinessDirectoryListBusinessId IN ($placeholders) ORDER BY p.TimeEnriched DESC,p.Id",$ids)->get_result()->fetch_all(MYSQLI_ASSOC);
        }
        $unique=[];
        foreach ($contacts as $contact) { $key=$contact['person_id'] ?: 'record-'.$contact['id']; if (!isset($unique[$key])) $unique[$key]=$contact; }
        $page=max(1,(int)$page);$all=array_values($unique);
        return ['contacts'=>array_slice($all,($page-1)*25,25),'total'=>count($all),'page'=>$page,'per_page'=>25,'targets'=>$targets,'domain'=>$domain];
    }
    public function search($id,$page,$config,$apollo=null) {
        $context=$this->load($id);$targets=$context['targets'];$owned=$apollo===null;
        require_once __DIR__.'/ApolloSync.php';
        $apollo=$apollo ?? new ApolloSync($config);
        try {
            $orgs=[];
            foreach ($targets as &$target) {
                $org=$target['DirectoryGeneralOrganizationId'];
                if (!$org && !empty($target['DirectoryId'])) {
                    try {
                        $account=$apollo->apolloRequest('GET','/accounts/'.rawurlencode($target['DirectoryId']));
                        $org=($account['account'] ?? $account)['organization_id'] ?? null;
                    } catch (Throwable $e) {
                        if (!$context['domain']) throw new InvalidArgumentException('The linked Apollo account could not be resolved. Check its connection or add a business website.');
                    }
                }
                $target['search_org']=$org;
                if ($org) $orgs[$org]=$org;
            }
            unset($target);
            if (!$orgs && !$context['domain']) throw new InvalidArgumentException('Add a website or link a directory business with an Apollo organization before searching.');
            $page=max(1,min(500,(int)$page));$query=['page='.$page,'per_page=25'];
            foreach ($orgs as $org) $query[]='organization_ids[]='.rawurlencode($org);
            if (!$orgs) $query[]='q_organization_domains_list[]='.rawurlencode($context['domain']);
            $result=$apollo->apolloRequest('POST','/mixed_people/api_search?'.implode('&',$query));
            if (isset($result['error']) || isset($result['error_code'])) throw new RuntimeException('The contact provider could not complete the search.');
            $people=$result['people'] ?? [];$saved=0;
            foreach ($targets as $target) {
                $forTarget=array_values(array_filter($people,function($person) use ($target,$orgs) {
                    $org=$person['organization_id'] ?? $person['organization']['id'] ?? null;
                    return !$orgs || ($target['search_org'] && $org===$target['search_org']);
                }));
                // A basic search must not overwrite names or profiles enriched earlier.
                $existing=$this->model->query('SELECT ApolloPersonId FROM BusinessDirectoryListApolloPeople WHERE BusinessDirectoryListBusinessId=?',[$target['Id']])->get_result()->fetch_all(MYSQLI_ASSOC);
                $existingIds=array_flip(array_filter(array_column($existing,'ApolloPersonId')));
                $forTarget=array_values(array_filter($forTarget,function($person) use ($existingIds) { return !empty($person['id']) && !isset($existingIds[$person['id']]); }));
                foreach ($forTarget as &$person) {
                    if (empty($person['last_name'])) $person['last_name']=$person['last_name_obfuscated'] ?? null;
                    if (empty($person['name'])) $person['name']=trim(($person['first_name'] ?? '').' '.($person['last_name'] ?? ''));
                }
                unset($person);
                $saved+=$apollo->insertApolloPeople($target['Id'],$forTarget);
            }
            $contacts=[];
            foreach ($people as $person) $contacts[]=[
                'person_id'=>$person['id'] ?? null,'full_name'=>$person['name'] ?? '', 'first_name'=>$person['first_name'] ?? '', 'last_name'=>$person['last_name'] ?? ($person['last_name_obfuscated'] ?? ''),
                'title'=>$person['title'] ?? '', 'email'=>$person['email'] ?? '', 'direct_phone'=>'', 'linkedin_url'=>$person['linkedin_url'] ?? '',
                'city'=>$person['city'] ?? '', 'country'=>$person['country'] ?? '', 'seniority'=>$person['seniority'] ?? '',
                'has_email'=>!empty($person['has_email']),'has_phone'=>!empty($person['has_direct_phone'])];
            return ['contacts'=>$contacts,'total'=>(int)($result['pagination']['total_entries'] ?? $result['total_entries'] ?? count($people)),'page'=>$page,'per_page'=>25,'saved'=>$saved,'can_save'=>(bool)$targets];
        } finally { if ($owned) $apollo->close(); }
    }
}
