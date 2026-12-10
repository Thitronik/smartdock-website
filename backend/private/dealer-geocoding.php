<?php
declare(strict_types=1);
namespace Smartdock;

function geocode_address(array $dealer): array {
    $dealer=dealer_address_fields($dealer);$a=[];
    foreach(['street','house_number','postal_code','city','country_code'] as $key)$a[$key]=trim((string)($dealer[$key]??''));
    $a['country_code']=strtoupper($a['country_code']);return $a;
}
function geocode_key(array $address): string {$key=$address;foreach($key as $name=>$value)$key[$name]=$name==='house_number'?geocode_house($value):geocode_normalize($name==='city'?geocode_locality_name($value):$value);return hash('sha256','address-v4:'.json_encode($key,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));}
function geocode_normalize(string $value): string {
    $value=strtr($value,['ß'=>'ss','ä'=>'a','Ä'=>'A','ö'=>'o','Ö'=>'O','ü'=>'u','Ü'=>'U','č'=>'c','Č'=>'C','ć'=>'c','Ć'=>'C','š'=>'s','Š'=>'S','ž'=>'z','Ž'=>'Z','đ'=>'d','Đ'=>'D','é'=>'e','É'=>'E','è'=>'e','ê'=>'e','á'=>'a','à'=>'a','ñ'=>'n','Ñ'=>'N','í'=>'i','ó'=>'o','ú'=>'u','–'=>'-','—'=>'-']);
    return strtolower(preg_replace('/[^a-zA-Z0-9]/','',iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$value)?:$value));
}
function geocode_house(string $value): string {return strtolower(preg_replace('/\s+/u','',str_replace(['–','—'],['-','-'],trim($value))));}
function geocode_name_matches(string $left,string $right,bool $locality=false): bool {
    if($locality){$left=preg_replace('/\A(?:grad|gemeinde|city of|ville de)\s+/iu','',$left);$right=preg_replace('/\A(?:grad|gemeinde|city of|ville de)\s+/iu','',$right);}
    $left=geocode_normalize($left);$right=geocode_normalize($right);if($left===$right)return $left!=='';
    // Only long names and very small edits; never guess numeric road designations.
    preg_match_all('/\d+/',$left,$ln);preg_match_all('/\d+/',$right,$rn);if($ln[0]!==$rn[0])return false;
    $length=min(strlen($left),strlen($right));$limit=$length>=18?2:($length>=($locality?6:8)?1:0);
    if($limit===0||abs(strlen($left)-strlen($right))>$limit)return false;
    if(levenshtein($left,$right)<=$limit)return true;
    if(strlen($left)===strlen($right)){$diff=[];for($i=0;$i<strlen($left);$i++)if($left[$i]!==$right[$i])$diff[]=$i;
        return count($diff)===2&&$diff[1]===$diff[0]+1&&$left[$diff[0]]===$right[$diff[1]]&&$left[$diff[1]]===$right[$diff[0]];}
    return false;
}
function geocode_locality_name(string $name): string {return trim(preg_replace('/\A(?:grad|gemeinde|city of|ville de)\s+/iu','',$name));}
function geocode_same_location(array $a,array $b): bool {return geocode_key($a)===geocode_key($b);}
function geocode_address_candidate(array $rows,array $address): ?array {
    $exact=[];$suggestions=[];
    foreach($rows as $row){
        $a=$row['address']??null;if(!is_array($a))continue;
        $road=trim((string)($a['road']??$a['pedestrian']??$a['residential']??''));$house=trim((string)($a['house_number']??''));
        if(strtoupper($a['country_code']??'')!==$address['country_code']||geocode_normalize($a['postcode']??'')!==geocode_normalize($address['postal_code'])||($house!==''&&geocode_house($house)!==geocode_house($address['house_number']))||!geocode_name_matches($road,$address['street']))continue;
        $towns=array_filter(array_map(fn($k)=>geocode_locality_name((string)($a[$k]??'')),['city','town','village','municipality','hamlet']));
        $town='';$exactTown=false;foreach($towns as $name)if(geocode_normalize($name)===geocode_normalize($address['city'])){$town=$name;$exactTown=true;break;}
        if($town==='')foreach($towns as $name)if(geocode_name_matches($name,$address['city'],true)){$town=$name;break;}
        if($town==='')continue;
        $fields=['street'=>$road,'house_number'=>$house!==''?$house:$address['house_number'],'postal_code'=>$a['postcode'],'city'=>$town,'country_code'=>$address['country_code']];
        foreach(['street'=>200,'house_number'=>50,'postal_code'=>32,'city'=>200,'country_code'=>2] as $k=>$max)if(strlen($fields[$k])>$max||preg_match('/[\x00-\x1F\x7F]/',$fields[$k]))continue 2;
        $match=['fields'=>$fields,'text'=>dealer_address_text($fields),'house_verified'=>$house!==''];$key=geocode_key($fields);
        if($exactTown&&geocode_normalize($road)===geocode_normalize($address['street']))$exact[$key]=['status'=>'normalized']+$match;
        else $suggestions[$key]=['status'=>'suggested']+$match;
    }
    $matches=$exact?:$suggestions;return count($matches)===1?array_values($matches)[0]:null;
}
function geocode_apply_spelling(array $dealer,array $result): array {
    $match=$result['address_match']??null;
    if(is_array($match)&&($match['status']??'')==='normalized'){$dealer=array_replace($dealer,$match['fields']);$dealer['original_address']=dealer_address_text($dealer);}
    return $dealer;
}
function geocode_candidate(array $rows,array $address,bool $tolerant=false): ?array {
    $matches=[];
    foreach($rows as $row){
        if(!is_array($row)||!is_array($row['address']??null))continue;$a=$row['address'];
        $road=$a['road']??$a['pedestrian']??$a['residential']??'';
        if(strtoupper($a['country_code']??'')!==$address['country_code']||geocode_normalize($a['postcode']??'')!==geocode_normalize($address['postal_code'])||geocode_house($a['house_number']??'')!==geocode_house($address['house_number']))continue;
        if($tolerant?!geocode_name_matches($road,$address['street']):geocode_normalize($road)!==geocode_normalize($address['street']))continue;
        $towns=array_filter(array_map(fn($key)=>$a[$key]??'', ['city','town','village','municipality','hamlet']));
        if($tolerant?!array_filter($towns,fn($town)=>geocode_name_matches($town,$address['city'],true)):!in_array(geocode_normalize($address['city']),array_map(__NAMESPACE__.'\\geocode_normalize',$towns),true))continue;
        if(!is_numeric($row['lat']??null)||!is_numeric($row['lon']??null))continue;
        $lat=(float)$row['lat'];$lon=(float)$row['lon'];if(!is_finite($lat)||!is_finite($lon)||abs($lat)>90||abs($lon)>180)continue;
        $matches[sprintf('%.5f,%.5f',$lat,$lon)]=['latitude'=>$lat,'longitude'=>$lon]+($tolerant?['matched_address'=>trim($road.' '.$a['house_number']).', '.$a['postcode'].' '.($a['city']??$a['town']??$a['village']??$a['municipality']??$a['hamlet']??'').', '.strtoupper($a['country_code'])]:[]);
    }
    return count($matches)===1?array_values($matches)[0]:null;
}
function geocode_rows_result(array $rows,array $address): array {
    $match=geocode_address_candidate($rows,$address);$extra=$match?['address_match'=>$match]:[];
    $point=geocode_candidate($rows,$address);if($point)return ['status'=>'found']+$point+$extra;
    $point=geocode_candidate($rows,$address,true);if($point)return ['status'=>'suggested']+$point+$extra;
    $possible=[];foreach($rows as $row){$p=geocode_candidate([$row],$address,true);if($p)$possible[sprintf('%.5f,%.5f',$p['latitude'],$p['longitude'])]=true;}
    return ['status'=>'review']+(count($possible)>1?['reason'=>'ambiguous']:[])+$extra;
}
function geocode_photon_rows(array $features): array {
    $rows=[];foreach($features as $feature){
        $p=$feature['properties']??[];$g=$feature['geometry']??[];$c=$g['coordinates']??[];
        if(($g['type']??'')!=='Point'||count($c)!==2)continue;
        $rows[]=['lat'=>$c[1],'lon'=>$c[0],'address'=>['road'=>$p['street']??'','house_number'=>$p['housenumber']??'','postcode'=>$p['postcode']??'','city'=>$p['city']??'','town'=>$p['locality']??'','country_code'=>$p['countrycode']??'']];
    }return $rows;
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
            $result=geocode_rows_result($rows,$address);
            // Occasional fallback only: Photon uses the same OSM data with typo-tolerant search.
            if($result['status']==='review'&&($result['reason']??'')!=='ambiguous'&&($config['geocoding_spelling_enabled']??true)===true){
                $fallback=$config['geocoding_spelling_endpoint']??'https://photon.komoot.io/api/';
                if(is_string($fallback)&&filter_var($fallback,FILTER_VALIDATE_URL)&&parse_url($fallback,PHP_URL_SCHEME)==='https'&&parse_url($fallback,PHP_URL_QUERY)===null&&parse_url($fallback,PHP_URL_USER)===null){
                    try{
                        rewind($lock);$sent=(float)stream_get_contents($lock);$wait=1.1-(microtime(true)-$sent);if($wait>0)usleep((int)ceil($wait*1000000));
                        ftruncate($lock,0);rewind($lock);fwrite($lock,(string)microtime(true));fflush($lock);
                        $fallbackUrl=$fallback.'?'.http_build_query(['q'=>$address['street'].' '.$address['house_number'].', '.$address['postal_code'].' '.$address['city'],'countrycode'=>$address['country_code'],'limit'=>'5'],'','&',PHP_QUERY_RFC3986);
                        $json=json_decode($transport?$transport($fallbackUrl):geocode_http($fallbackUrl),true,32,JSON_THROW_ON_ERROR);
                        if(is_array($json['features']??null)&&array_is_list($json['features'])){$fallbackResult=geocode_rows_result(geocode_photon_rows($json['features']),$address);if(in_array($fallbackResult['status'],['found','suggested'],true)||!isset($result['address_match']))$result=$fallbackResult;}
                    }catch(\Throwable){$result['spelling_unavailable']=true;/* Preserve the primary no-match result. */}
                }
            }
        }catch(\Throwable $error){$reason=$error instanceof \JsonException?'response_json':(preg_match('/\A(?:transport_\w+|http_\d+|response_size)\z/D',$error->getMessage())?$error->getMessage():'response_invalid');$result=['status'=>'unavailable','reason'=>$reason];}
        if(@file_put_contents($file,json_encode(['expires'=>time()+(!empty($result['spelling_unavailable'])?60:($result['status']==='found'?2592000:(in_array($result['status'],['review','suggested'],true)?86400:60))),'result'=>$result],JSON_THROW_ON_ERROR),LOCK_EX)===false)return ['status'=>'unavailable','reason'=>'storage_write'];@chmod($file,0600);return $result;
    }finally{flock($lock,LOCK_UN);fclose($lock);}
}
function geocode_dealer_preview(\PDO $db,array $config,int $id): array {
    $q=$db->prepare("SELECT * FROM sd_dealer WHERE id=? AND status='active' AND (source_system IS NULL OR source_system<>'smartdock-internal')");$q->execute([$id]);$dealer=$q->fetch();
    if(!$dealer)return ['status'=>'not_applicable'];$address=geocode_address($dealer);$result=geocode_lookup($config,$address);
    if(isset($result['address_match'])){
        $token=bin2hex(random_bytes(24));$proposals=$_SESSION['dealer_address_proposals']??[];
        $proposals=array_filter($proposals,fn($p)=>($p['expires']??0)>time());$proposals=array_slice($proposals,-19,null,true);
        $proposals[$token]=['dealer_id'=>$id,'address'=>$address,'fields'=>$result['address_match']['fields'],'status'=>$result['address_match']['status'],'expires'=>time()+900];$_SESSION['dealer_address_proposals']=$proposals;
        $result['address_match']['token']=$token;
    }return $result;
}
function geocode_dealer(\PDO $db,array $config,int $id,int $actor,bool $force=false): array {
    $q=$db->prepare("SELECT * FROM sd_dealer WHERE id=? AND status='active' AND (source_system IS NULL OR source_system<>'smartdock-internal')");$q->execute([$id]);$dealer=$q->fetch();
    if(!$dealer)return ['status'=>'not_applicable'];
    if(!$force&&$dealer['latitude']!==null&&$dealer['longitude']!==null)return ['status'=>'existing'];
    $address=geocode_address($dealer);$result=geocode_lookup($config,$address);$spelling=($result['address_match']['status']??'')==='normalized';if($result['status']!=='found'&&!$spelling)return $result;
    $db->beginTransaction();
    try{
        $q=$db->prepare("SELECT * FROM sd_dealer WHERE id=? AND status='active' FOR UPDATE");$q->execute([$id]);$fresh=$q->fetch();
        if(!$fresh||geocode_address($fresh)!==$address||$fresh['updated_at']!==$dealer['updated_at']){$db->rollBack();return ['status'=>'changed'];}
        if(!$force&&$fresh['latitude']!==null&&$fresh['longitude']!==null){$db->rollBack();return ['status'=>'existing'];}
        if($spelling){$v=geocode_apply_spelling($fresh,$result);$q=$db->prepare('UPDATE sd_dealer SET street=?,house_number=?,postal_code=?,city=?,country_code=?,original_address=? WHERE id=?');$q->execute([$v['street'],$v['house_number'],$v['postal_code'],$v['city'],$v['country_code'],$v['original_address'],$id]);audit($db,$actor,'dealer.address_normalized','dealer',$id,[]);}
        if($result['status']!=='found'){$db->commit();return $result;}
        $moved=$fresh['latitude']===null||$fresh['longitude']===null||abs((float)$fresh['latitude']-$result['latitude'])>0.000001||abs((float)$fresh['longitude']-$result['longitude'])>0.000001;
        $q=$db->prepare("UPDATE sd_dealer SET latitude=?,longitude=?,finder_status=IF(? AND finder_status='approved','pending',finder_status) WHERE id=?");$q->execute([$result['latitude'],$result['longitude'],(int)$moved,$id]);
        audit($db,$actor,'dealer.geocoded','dealer',$id,['provider'=>'Nominatim','address_hash'=>geocode_key($address)]);$db->commit();return $result;
    }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function geocode_request_dealer(\PDO $db,array $config,int $requestId,int $actor): array {
    $q=$db->prepare('SELECT m.dealer_id FROM sd_dealer_access_requests r JOIN sd_dealer_memberships m ON m.id=r.membership_id WHERE r.id=?');$q->execute([$requestId]);$id=$q->fetchColumn();
    return $id?geocode_dealer($db,$config,(int)$id,$actor):['status'=>'not_applicable'];
}
