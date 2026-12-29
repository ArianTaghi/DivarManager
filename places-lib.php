<?php
declare(strict_types=1);
// شهرها و محله‌ها در فایل‌های جدا و خارج از پوشه عمومی سایت کش می‌شوند.
function places_fallback(?string $city): array {
    $all = json_decode((string)@file_get_contents(__DIR__.'/data/places.json'), true);
    if (!is_array($all)) return [];
    return array_values(array_filter($all, static function ($p) use ($city) {
        return is_array($p) && ($city === null ? ($p['type'] ?? '') === '2' : (($p['type'] ?? '') === '4' && (string)($p['parent'] ?? '') === $city));
    }));
}
function places_post(string $url, array $body): ?array {
    if (!extension_loaded('curl')) return null;
    $ch=curl_init($url);
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($body ? $body : new stdClass(),JSON_UNESCAPED_UNICODE),CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>12,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);
    $response=curl_exec($ch); $status=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
    if (!is_string($response) || $status!==200 || strlen($response)>4000000) return null;
    $result=json_decode($response,true); return is_array($result)?$result:null;
}
function places_refresh(?string $city): ?array {
    if ($city===null) {
        $response=places_post('https://api.divar.ir/v8/postlist/w/places',[]);
        if (!isset($response['root']['children']) || !is_array($response['root']['children'])) return null;
        $result=[];
        $walk=function($node) use (&$walk,&$result) {
            if (!is_array($node)) return;
            if (($node['type']??'')==='CITY' && preg_match('/^\d+$/',(string)($node['id']??'')) && is_string($node['name']??null) && $node['name']!=='') {
                $result[]=['id'=>(string)$node['id'],'name'=>$node['name'],'type'=>'2'];
            }
            foreach (($node['children']??[]) as $child) $walk($child);
        };
        $walk($response['root']);
        return count($result)>0 ? $result : null;
    }
    $request=['payload'=>['@type'=>'type.googleapis.com/post_list.LazyFilterPayload','category'=>'real-estate','filter_name'=>'districts','place_ids'=>[$city],'version'=>'107']];
    $response=places_post('https://api.divar.ir/v8/w/lazy-multi-select-hierarchy-options',$request);
    if (!isset($response['options']['children']) || !is_array($response['options']['children'])) return null;
    $result=[];
    $walk=function($node) use (&$walk,&$result,$city) {
        if (!is_array($node)) return;
        $d=$node['data']??[]; $key=(string)($d['key']??'');
        if (preg_match('/^\d+$/',$key) && is_string($d['title']??null) && $d['title']!=='') $result[]=['id'=>$key,'name'=>$d['title'],'parent'=>$city,'type'=>'4'];
        foreach (($node['children']??[]) as $child) $walk($child);
    };
    foreach($response['options']['children'] as $child) $walk($child);
    return $result;
}
function get_places(?string $city=null): array {
    $key=$city===null?'cities':'city-'.$city;
    $dir=rtrim(sys_get_temp_dir(),DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'property-places-'.substr(hash('sha256',__DIR__),0,16);
    if(!is_dir($dir)) @mkdir($dir,0700,true);
    $path=$dir.DIRECTORY_SEPARATOR.$key.'.json';
    $cache=json_decode((string)@file_get_contents($path),true);
    if(!is_array($cache)||!isset($cache['items'],$cache['updated'])||!is_array($cache['items'])||!is_int($cache['updated'])) $cache=null;
    if ($cache && time()-$cache['updated']<86400) return ['items'=>$cache['items'],'source'=>'cache','updated'=>$cache['updated']];
    $live=places_refresh($city);
    if ($live!==null) {
        $updated=time(); $new=['items'=>$live,'updated'=>$updated];
        $tmp=@tempnam($dir,'places-');
        if($tmp!==false){ @chmod($tmp,0600); if(@file_put_contents($tmp,json_encode($new,JSON_UNESCAPED_UNICODE),LOCK_EX)!==false){if(!@rename($tmp,$path)) @unlink($tmp);} else @unlink($tmp); }
        return ['items'=>$live,'source'=>'live','updated'=>$updated];
    }
    if ($cache) return ['items'=>$cache['items'],'source'=>'stale','updated'=>$cache['updated']];
    return ['items'=>places_fallback($city),'source'=>'bundled','updated'=>null];
}
