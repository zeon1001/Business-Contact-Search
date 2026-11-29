<?php
/** Discover and persist website favicons and representative raster photographs. */
class WebsiteMedia {
    private $root;
    private $fetch;
    public function __construct($root=null,$fetch=null) { $this->root=$root??__DIR__.'/../../data/website-media';$this->fetch=$fetch??[self::class,'fetchPublic']; }
    public static function resolve($base,$relative) {
        $relative=html_entity_decode(trim((string)$relative),ENT_QUOTES|ENT_HTML5,'UTF-8');
        if ($relative===''||preg_match('/[\x00-\x20]/',$relative)||preg_match('#^(?:data|javascript|mailto|blob):#i',$relative)) return null;
        $b=parse_url($base);if (!$b||empty($b['host'])) return null;
        if (substr($relative,0,2)==='//') $relative=($b['scheme']??'https').':'.$relative;
        elseif (!preg_match('#^[a-z][a-z0-9+.-]*:#i',$relative)) {
            $origin=($b['scheme']??'https').'://'.$b['host'].(isset($b['port'])?':'.$b['port']:'');
            $relative=$origin.(substr($relative,0,1)==='/'?$relative:((substr($relative,0,1)==='?'?($b['path']??'/'):preg_replace('#[^/]*$#','',$b['path']??'/')).$relative));
        }
        $p=parse_url($relative);if (!$p||!in_array(strtolower($p['scheme']??''),['http','https'],true)||empty($p['host'])||isset($p['user'])||isset($p['pass'])) return null;
        $segments=[];foreach (explode('/',$p['path']??'/') as $part) { if ($part==='..') array_pop($segments);elseif ($part!=='.'&&$part!=='') $segments[]=$part; }
        $path='/'.implode('/',$segments);if (substr($p['path']??'',-1)==='/'&&$path!=='/') $path.='/';
        $url=strtolower($p['scheme']).'://'.$p['host'].(isset($p['port'])?':'.$p['port']:'').$path.(isset($p['query'])?'?'.$p['query']:'');
        return strlen($url)<=2048?$url:null;
    }
    public static function publicIp($ip) {
        if (stripos($ip,'::ffff:')===0) return self::publicIp(substr($ip,7));
        return (bool)filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE);
    }
    public static function fetchPublic($url,$maxBytes=8388608,$timeout=5) {
        $deadline=microtime(true)+$timeout;
        for ($redirect=0;$redirect<4;$redirect++) {
            $url=self::resolve($url,$url);if (!$url) throw new RuntimeException('Invalid website resource URL.');
            $p=parse_url($url);$host=trim($p['host'],'[]');$port=$p['port']??($p['scheme']==='https'?443:80);
            $ips=filter_var($host,FILTER_VALIDATE_IP)?[$host]:array_values(array_filter(array_merge(array_column(@dns_get_record($host,DNS_A)?:[],'ip'),array_column(@dns_get_record($host,DNS_AAAA)?:[],'ipv6'))));
            if (!$ips) throw new RuntimeException('Website resource host could not be resolved.');
            foreach ($ips as $ip) if (!self::publicIp($ip)) throw new RuntimeException('Website resource must use a public internet address.');
            $remaining=(int)ceil($deadline-microtime(true));if ($remaining<1) throw new RuntimeException('Website resource timed out.');
            $body='';$headers='';$large=false;$ch=curl_init($url);
            $address=strpos($ips[0],':')!==false?'['.$ips[0].']':$ips[0];
            curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>false,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>min(5,$remaining),CURLOPT_TIMEOUT=>$remaining,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,CURLOPT_RESOLVE=>[$host.':'.$port.':'.$address],CURLOPT_USERAGENT=>'BusinessContactSearch/1.0 (website enrichment)',CURLOPT_ENCODING=>'',CURLOPT_WRITEFUNCTION=>function($ch,$chunk) use (&$body,&$large,$maxBytes){if(strlen($body)+strlen($chunk)>$maxBytes){$large=true;return 0;}$body.=$chunk;return strlen($chunk);},CURLOPT_HEADERFUNCTION=>function($ch,$line) use (&$headers){if(strlen($headers)+strlen($line)>32768)return 0;$headers.=$line;return strlen($line);}]);
            // Keep the validated, pinned connection independent of environment proxy settings.
            curl_setopt($ch,CURLOPT_PROXY,'');
            $ok=curl_exec($ch);$error=curl_error($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);
            if ($ok===false) throw new RuntimeException($large?'Website resource exceeds the size limit.':($error?:'Website resource request failed.'));
            if ($status>=300&&$status<400&&preg_match('/^Location:\s*(.+)$/mi',$headers,$m)) { $url=self::resolve($url,trim($m[1]));continue; }
            if ($status<200||$status>=300||$body==='') throw new RuntimeException('Website resource returned HTTP '.$status.'.');
            return ['body'=>$body,'url'=>$url];
        }
        throw new RuntimeException('Website resource redirected too many times.');
    }
    private static function unwanted($value) { return (bool)preg_match('#(?:^|[/_.\s-])(logo|favicon|icon|sprite|social|pixel|placeholder|loader|spinner|advert|badge)(?:[\d/_.\s-]|s\b|$)#i',$value); }
    public static function discover($html,$website) {
        $dom=new DOMDocument();$before=libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8">'.substr($html,0,4194304),LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);libxml_clear_errors();libxml_use_internal_errors($before);
        $base=$website;$bases=$dom->getElementsByTagName('base');if ($bases->length) $base=self::resolve($website,$bases->item(0)->getAttribute('href'))??$website;
        $icons=[];$images=[];
        $add=function($raw,$score,$alt='') use (&$images,$base){$url=self::resolve($base,$raw);if($url&&!self::unwanted($url.' '.$alt))$images[$url]=['url'=>$url,'score'=>max($score,$images[$url]['score']??0),'alt'=>mb_substr($alt,0,255)];};
        foreach ($dom->getElementsByTagName('link') as $link) {
            $rel=strtolower($link->getAttribute('rel'));
            if (preg_match('/(?:^|\s)(?:icon|apple-touch-icon|apple-touch-icon-precomposed)(?:\s|$)/',$rel)) { $url=self::resolve($base,$link->getAttribute('href'));if($url)$icons[$url]=strpos($rel,'apple')!==false?60:100; }
        }
        foreach ($dom->getElementsByTagName('meta') as $meta) if (in_array(strtolower($meta->getAttribute('property')?:$meta->getAttribute('name')),['og:image','og:image:url','og:image:secure_url','twitter:image','twitter:image:src'],true)) $add($meta->getAttribute('content'),100);
        foreach ($dom->getElementsByTagName('script') as $script) if (strtolower($script->getAttribute('type'))==='application/ld+json') {
            $walk=function($value,$depth=0) use (&$walk,$add){if(!is_array($value)||$depth>12)return;foreach($value as $key=>$entry){if($key==='image'){foreach(is_array($entry)&&array_values($entry)===$entry?$entry:[$entry] as $img){$url=is_string($img)?$img:($img['url']??$img['contentUrl']??null);if(is_string($url))$add($url,90);}}elseif($key!=='logo'&&is_array($entry))$walk($entry,$depth+1);}};
            $walk(json_decode($script->textContent,true));
        }
        foreach ($dom->getElementsByTagName('img') as $img) {
            $hint=$img->getAttribute('alt').' '.$img->getAttribute('class').' '.$img->getAttribute('id');$parent=$img->parentNode;
            for($i=0;$i<3&&$parent instanceof DOMElement;$i++,$parent=$parent->parentNode)$hint.=' '.$parent->getAttribute('class').' '.$parent->getAttribute('id');
            if(self::unwanted($hint))continue;
            $w=(int)$img->getAttribute('width');$h=(int)$img->getAttribute('height');if(($w>0&&$w<120)||($h>0&&$h<100))continue;
            $raw=$img->getAttribute('data-src')?:$img->getAttribute('data-lazy-src')?:$img->getAttribute('data-original')?:$img->getAttribute('src');
            $srcset=$img->getAttribute('data-srcset')?:$img->getAttribute('srcset');
            if($srcset){$best=0;foreach(explode(',',$srcset) as $entry)if(preg_match('/^\s*(\S+)\s+(\d+(?:\.\d+)?)[wx]\s*$/',$entry,$m)&&$m[2]>$best){$raw=$m[1];$best=(float)$m[2];}}
            $score=30+(preg_match('/hero|team|office|building|store|product|service|gallery|banner|cover|photo/i',$hint)?35:0)+($w>=600?10:0);$add($raw,$score,$img->getAttribute('alt'));
        }
        foreach ($dom->getElementsByTagName('*') as $el) if (preg_match('/hero|banner|cover|gallery/i',$el->getAttribute('class').' '.$el->getAttribute('id'))&&preg_match('/background(?:-image)?\s*:[^;]*url\([\'"]?([^\)\'"]+)/i',$el->getAttribute('style'),$m)) $add($m[1],70);
        $fallback=self::resolve($website,'/favicon.ico');if($fallback&&!isset($icons[$fallback]))$icons[$fallback]=1;
        arsort($icons);usort($images,function($a,$b){return $b['score']<=>$a['score'];});
        return ['icons'=>array_slice(array_keys($icons),0,6),'images'=>array_slice(array_values($images),0,18)];
    }
    public static function info($bytes,$favicon=false) {
        $info=@getimagesizefromstring($bytes);
        if($info&&in_array($info['mime'],['image/png','image/jpeg','image/gif','image/webp','image/avif'],true)&&$info[0]<=12000&&$info[1]<=12000&&$info[0]*$info[1]<=40000000)return ['mime'=>$info['mime'],'width'=>$info[0],'height'=>$info[1]];
        if($favicon&&strlen($bytes)>=22&&substr($bytes,0,4)==="\0\0\1\0"){
            $entry=unpack('vcount/Cwidth/Cheight/Ccolours/Creserved/vplanes/vbits/Vsize/Voffset',substr($bytes,4,18));
            if($entry['count']>0&&$entry['offset']>=22&&$entry['size']>0&&$entry['offset']+$entry['size']<=strlen($bytes))return ['mime'=>'image/x-icon','width'=>$entry['width']?:256,'height'=>$entry['height']?:256];
        }
        return null;
    }
    public function path($relative) {
        if(!is_string($relative)||!preg_match('#^data/website-media/([a-f0-9-]{36}\.(?:png|jpg|gif|webp|avif))$#D',$relative,$m))throw new RuntimeException('Invalid website image path.');
        return $this->root.'/'.$m[1];
    }
    public function cleanup($images) { foreach($images as $image){$path=$this->path($image['path']);if(is_file($path))unlink($path);} }
    public function collect($html,$website) {
        $found=self::discover($html,$website);$result=['favicon'=>null,'favicon_mime'=>null,'favicon_url'=>null,'images'=>[],'warnings'=>[]];$seen=[];$start=microtime(true);$total=0;
        foreach($found['icons'] as $url){if(microtime(true)-$start>15)break;try{$got=call_user_func($this->fetch,$url,524288,3);$info=self::info($got['body'],true);if(!$info)continue;$result['favicon']=$got['body'];$result['favicon_mime']=$info['mime'];$result['favicon_url']=$url;break;}catch(Throwable $e){}}
        try {
            foreach($found['images'] as $candidate){if(count($result['images'])>=6||microtime(true)-$start>15||$total>=25165824)break;
                try{$got=call_user_func($this->fetch,$candidate['url'],8388608,3);$bytes=$got['body'];$info=self::info($bytes);if(!$info||$info['width']<240||$info['height']<120||max($info['width'],$info['height'])/min($info['width'],$info['height'])>6)continue;$hash=hash('sha256',$bytes);if(isset($seen[$hash]))continue;
                    if(!is_dir($this->root)&&!mkdir($this->root,0750,true)&&!is_dir($this->root))throw new RuntimeException('Website image folder is not writable.');
                    require_once __DIR__.'/ManagedBusinessStorage.php';$ext=['image/png'=>'png','image/jpeg'=>'jpg','image/gif'=>'gif','image/webp'=>'webp','image/avif'=>'avif'][$info['mime']];$relative='data/website-media/'.ManagedBusinessStorage::uuid().'.'.$ext;
                    if(file_put_contents($this->path($relative),$bytes,LOCK_EX)!==strlen($bytes)){if(is_file($this->path($relative)))unlink($this->path($relative));throw new RuntimeException('Could not save a website image.');}
                    chmod($this->path($relative),0640);$result['images'][]=['path'=>$relative,'source_url'=>$candidate['url'],'alt'=>$candidate['alt'],'mime'=>$info['mime'],'width'=>$info['width'],'height'=>$info['height'],'size_bytes'=>strlen($bytes),'sha256'=>$hash];$seen[$hash]=true;$total+=strlen($bytes);
                }catch(Throwable $e){$result['warnings'][]='An image could not be downloaded or saved.';}
            }
        }catch(Throwable $e){$this->cleanup($result['images']);throw $e;}
        $result['warnings']=array_values(array_unique($result['warnings']));return $result;
    }
    public function persist($db,$type,$id,$filename,$html,$website,$downloadTimestamp=false) {
        $media=$this->collect($html,$website);$idColumn=$type==='Google Maps'?'GoogleMapsEntitiesId':'NZBN';$favicon=$media['favicon'];$mime=$media['favicon_mime'];$url=$media['favicon_url'];$photos=$media['images']?json_encode($media['images'],JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE):null;$error=$media['warnings']?implode(' ',$media['warnings']):null;
        try {
            $scoped=$downloadTimestamp!==false;
            $s=$db->prepare("UPDATE WebsiteDownload SET Favicon=COALESCE(?,Favicon),FaviconMime=COALESCE(?,FaviconMime),FaviconURL=COALESCE(?,FaviconURL),BusinessImages=COALESCE(?,BusinessImages),MediaCheckedAt=UTC_TIMESTAMP(6),MediaError=? WHERE $idColumn=? AND Type=? AND Filename=?".($scoped?' AND DownloadTimestamp <=> ?':''));
            $params=[$favicon,$mime,$url,$photos,$error,$id,$type,$filename];if($scoped)$params[]=$downloadTimestamp;
            $s->bind_param('bsssssss'.($scoped?'s':''),...$params);if($favicon!==null)$s->send_long_data(0,$favicon);if(!$s->execute())throw new RuntimeException($s->error);$affected=$s->affected_rows;$s->close();
            if(!$affected)throw new RuntimeException('Website changed while its media was being enriched.');
        }catch(Throwable $e){$this->cleanup($media['images']);throw $e;}
        return $media;
    }
}
