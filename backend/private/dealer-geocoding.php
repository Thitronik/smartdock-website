<?php
declare(strict_types=1);
namespace Smartdock;

function geocode_address(array $dealer): array {
    $dealer=dealer_address_fields($dealer);$a=[];
    foreach(['street','house_number','postal_code','city','country_code'] as $key)$a[$key]=trim((string)($dealer[$key]??''));
    $a['country_code']=strtoupper($a['country_code']);return $a;
}
function geocode_key(array $address): string {return hash('sha256',json_encode($address,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));}
function geocode_normalize(string $value): string {
    return strtolower(preg_replace('/[^a-zA-Z0-9]/','',iconv('UTF-8','ASCII//TRANSLIT//IGNORE',str_replace(['ß','–','—'],['ss','-','-'],$value))?:$value));
}
function geocode_candidate(array $rows,array $address): ?array {
    $matches=[];
    foreach($rows as $row){
        if(!is_array($row)||!is_array($row['address']??null))continue;$a=$row['address'];
        $road=$a['road']??$a['pedestrian']??$a['residential']??'';
        if(strtoupper($a['country_code']??'')!==$address['country_code']||geocode_normalize($a['postcode']??'')!==geocode_normalize($address['postal_code'])||geocode_normalize($a['house_number']??'')!==geocode_normalize($address['house_number'])||geocode_normalize($road)!==geocode_normalize($address['street']))continue;
        $towns=array_filter(array_map(fn($key)=>$a[$key]??'', ['city','town','village','municipality','hamlet']));
        if(!in_array(geocode_normalize($address['city']),array_map(__NAMESPACE__.'\\geocode_normalize',$towns),true))continue;
        if(!is_numeric($row['lat']??null)||!is_numeric($row['lon']??null))continue;
        $lat=(float)$row['lat'];$lon=(float)$row['lon'];if(!is_finite($lat)||!is_finite($lon)||abs($lat)>90||abs($lon)>180)continue;
        $matches[sprintf('%.5f,%.5f',$lat,$lon)]=['latitude'=>$lat,'longitude'=>$lon];
    }
    return count($matches)===1?array_values($matches)[0]:null;
}
function geocode_http(string $url): string {
    $agent='SMARTDOCK-DealerFinder/1.0 (+https://www.smartdock.de; smartdock@thitronik.de)';
    if(function_exists('curl_init')){
        $body='';$handle=curl_init($url);
        curl_setopt_array($handle,[CURLOPT_USERAGENT=>$agent,CURLOPT_HTTPHEADER=>['Accept: application/json'],CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>6,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_WRITEFUNCTION=>static function($h,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>262144)return 0;$body.=$chunk;return strlen($chunk);}]);
        $ok=curl_exec($handle);$status=(int)curl_getinfo($handle,CURLINFO_RESPONSE_CODE);$error=curl_errno($handle);curl_close($handle);
        if($ok===false)throw new \RuntimeException('transport_'.$error);
        if($status!==200)throw new \RuntimeException('http_'.$status);
        return $body;
    }
    if(!filter_var(ini_get('allow_url_fopen'),FILTER_VALIDATE_BOOLEAN))throw new \RuntimeException('transport_disabled');
    $body=@file_get_contents($url,false,stream_context_create(['http'=>['timeout'=>6,'follow_location'=>0,'header'=>"User-Agent: $agent\r\nAccept: application/json\r\n"],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]),0,262145);
    if(!is_string($body))throw new \RuntimeException('transport_failed');
    if(strlen($body)>262144)throw new \RuntimeException('response_size');
    return $body;
}
function geocode_lookup(array $config,array $address,?callable $transport=null): array {
    if(in_array('',$address,true)||!preg_match('/\A[A-Z]{2}\z/D',$address['country_code'])||$address['country_code']==='ZZ')return ['status'=>'incomplete'];
    if(($config['geocoding_enabled']??true)!==true)return ['status'=>'disabled'];
    $endpoint=$config['geocoding_endpoint']??'https://nominatim.openstreetmap.org/search';
    if(!is_string($endpoint)||!filter_var($endpoint,FILTER_VALIDATE_URL)||parse_url($endpoint,PHP_URL_SCHEME)!=='https'||parse_url($endpoint,PHP_URL_QUERY)!==null||parse_url($endpoint,PHP_URL_USER)!==null)return ['status'=>'unavailable','reason'=>'provider_config'];
    $directory=$config['geocoding_state_directory']??(dirname(__DIR__).'/smartdock-geocoding-state');
    if(!is_dir($directory)&&!@mkdir($directory,0700,true))return ['status'=>'unavailable','reason'=>'storage_directory'];
    // Shared lock: one request at a time across live/test on this hosting account.
    $lock=@fopen($directory.'/provider.lock','c+');if(!$lock)return ['status'=>'unavailable','reason'=>'storage_lock'];if(!flock($lock,LOCK_EX|LOCK_NB)){fclose($lock);return ['status'=>'busy'];}
    try{
        $file=$directory.'/'.hash('sha256',$endpoint.geocode_key($address)).'.json';
        $cached=is_file($file)?json_decode((string)@file_get_contents($file),true):null;
        if(is_array($cached)&&($cached['expires']??0)>time()&&is_array($cached['result']??null))return $cached['result'];
        rewind($lock);$last=(float)stream_get_contents($lock);
        if(microtime(true)-$last<1.1)return ['status'=>'busy'];
        ftruncate($lock,0);rewind($lock);fwrite($lock,(string)microtime(true));fflush($lock);
        $query=['format'=>'jsonv2','addressdetails'=>'1','limit'=>'5','street'=>$address['house_number'].' '.$address['street'],'postalcode'=>$address['postal_code'],'city'=>$address['city'],'countrycodes'=>strtolower($address['country_code'])];
        $url=$endpoint.'?'.http_build_query($query,'','&',PHP_QUERY_RFC3986);
        try{
            $raw=$transport?$transport($url):geocode_http($url);
            if(!is_string($raw)||strlen($raw)>262144)throw new \RuntimeException();
            $rows=json_decode($raw,true,32,JSON_THROW_ON_ERROR);if(!is_array($rows)||!array_is_list($rows))throw new \RuntimeException();
            $point=geocode_candidate($rows,$address);$result=$point?['status'=>'found']+$point:['status'=>'review'];
        }catch(\Throwable $error){$reason=$error instanceof \JsonException?'response_json':(preg_match('/\A(?:transport_\w+|http_\d+|response_size)\z/D',$error->getMessage())?$error->getMessage():'response_invalid');$result=['status'=>'unavailable','reason'=>$reason];}
        if(@file_put_contents($file,json_encode(['expires'=>time()+($result['status']==='found'?2592000:($result['status']==='review'?86400:60)),'result'=>$result],JSON_THROW_ON_ERROR),LOCK_EX)===false)return ['status'=>'unavailable','reason'=>'storage_write'];@chmod($file,0600);return $result;
    }finally{flock($lock,LOCK_UN);fclose($lock);}
}
function geocode_dealer_preview(\PDO $db,array $config,int $id): array {
    $q=$db->prepare("SELECT * FROM sd_dealer WHERE id=? AND status='active' AND (source_system IS NULL OR source_system<>'smartdock-internal')");$q->execute([$id]);$dealer=$q->fetch();
    return $dealer?geocode_lookup($config,geocode_address($dealer)):['status'=>'not_applicable'];
}
function geocode_dealer(\PDO $db,array $config,int $id,int $actor,bool $force=false): array {
    $q=$db->prepare("SELECT * FROM sd_dealer WHERE id=? AND status='active' AND (source_system IS NULL OR source_system<>'smartdock-internal')");$q->execute([$id]);$dealer=$q->fetch();
    if(!$dealer)return ['status'=>'not_applicable'];
    if(!$force&&$dealer['latitude']!==null&&$dealer['longitude']!==null)return ['status'=>'existing'];
    $address=geocode_address($dealer);$result=geocode_lookup($config,$address);if($result['status']!=='found')return $result;
    $db->beginTransaction();
    try{
        $q=$db->prepare("SELECT * FROM sd_dealer WHERE id=? AND status='active' FOR UPDATE");$q->execute([$id]);$fresh=$q->fetch();
        if(!$fresh||geocode_address($fresh)!==$address||$fresh['updated_at']!==$dealer['updated_at']){$db->rollBack();return ['status'=>'changed'];}
        if(!$force&&$fresh['latitude']!==null&&$fresh['longitude']!==null){$db->rollBack();return ['status'=>'existing'];}
        $moved=$fresh['latitude']===null||$fresh['longitude']===null||abs((float)$fresh['latitude']-$result['latitude'])>0.000001||abs((float)$fresh['longitude']-$result['longitude'])>0.000001;
        $q=$db->prepare("UPDATE sd_dealer SET latitude=?,longitude=?,finder_status=IF(? AND finder_status='approved','pending',finder_status) WHERE id=?");$q->execute([$result['latitude'],$result['longitude'],$moved,$id]);
        audit($db,$actor,'dealer.geocoded','dealer',$id,['provider'=>'Nominatim','address_hash'=>geocode_key($address)]);$db->commit();return $result;
    }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function geocode_request_dealer(\PDO $db,array $config,int $requestId,int $actor): array {
    $q=$db->prepare('SELECT m.dealer_id FROM sd_dealer_access_requests r JOIN sd_dealer_memberships m ON m.id=r.membership_id WHERE r.id=?');$q->execute([$requestId]);$id=$q->fetchColumn();
    return $id?geocode_dealer($db,$config,(int)$id,$actor):['status'=>'not_applicable'];
}
