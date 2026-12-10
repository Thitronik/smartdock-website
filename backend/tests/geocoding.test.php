<?php
declare(strict_types=1);
require __DIR__.'/../private/dealer-access.php';require __DIR__.'/../private/dealer-geocoding.php';
function geo_check(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);echo "PASS $label\n";}
$a=['street'=>'Example Street','house_number'=>'5','postal_code'=>'24340','city'=>'Example City','country_code'=>'DE'];
$row=['lat'=>'54.5','lon'=>'9.8','address'=>['road'=>'Example Street','house_number'=>'5','postcode'=>'24340','city'=>'Example City','country_code'=>'de']];
geo_check(Smartdock\geocode_candidate([$row],$a)===['latitude'=>54.5,'longitude'=>9.8],'Full address match provides coordinates');
foreach(['road'=>'Other Road','house_number'=>'6','postcode'=>'12345','city'=>'Other City','country_code'=>'fr'] as $key=>$value){$bad=$row;$bad['address'][$key]=$value;geo_check(Smartdock\geocode_candidate([$bad],$a)===null,'Mismatch refuses automatic point: '.$key);}
$bad=$row;unset($bad['address']['house_number']);geo_check(Smartdock\geocode_candidate([$bad],$a)===null,'Road centroid is not an address match');
$bad=$row;$bad['lat']='91';geo_check(Smartdock\geocode_candidate([$bad],$a)===null,'Out of range latitude refused');
$other=$row;$other['lat']='55';geo_check(Smartdock\geocode_candidate([$row,$other],$a)===null,'Two distinct matching locations require review');
geo_check(Smartdock\geocode_candidate([$row,$row],$a)!==null,'Duplicate OSM objects at the same point are harmless');
$variants=[['EXAMPLE STREET','EXAMPLE CITY'],['Example Street','Exámple City'],['Exampel Street','Example City'],['Example Street','Example Ciy'],['Example Street','City of Example City']];
foreach($variants as [$street,$city]){
 $input=array_replace($a,['street'=>$street,'city'=>$city]);
 $match=Smartdock\geocode_rows_result([$row],$input);geo_check(in_array($match['status'],['found','suggested'],true),'Minor spelling variant yields a precise draft: '.$street.' / '.$city);
}
geo_check(Smartdock\geocode_rows_result([$row],array_replace($a,['street'=>'Example Stret']))['status']==='suggested','Typo requires manual confirmation');
geo_check(Smartdock\geocode_normalize('KAŠTELA')===Smartdock\geocode_normalize('Kastela'),'Croatian diacritics and casing normalize consistently');
geo_check(Smartdock\geocode_name_matches('Kastlea','Grad Kaštela',true),'Minor locality transposition matches after administrative prefix');
geo_check(!Smartdock\geocode_name_matches('Road 12','Road 13'),'Road numbers cannot be fuzzy matched');
geo_check(Smartdock\geocode_candidate([$row],array_replace($a,['house_number'=>'5-']),true)===null,'House number punctuation is not discarded');
$bad=$row;$bad['address']['road']='Other Road';geo_check(Smartdock\geocode_rows_result([$bad],$a)['status']==='review','Different road is refused');
$bad=$row;$bad['lat']='55';geo_check(Smartdock\geocode_rows_result([$row,$bad],array_replace($a,['street'=>'Example Stret']))['reason']==='ambiguous','Conflicting near matches remain ambiguous');
// Address spelling can be verified without claiming a precise house coordinate.
$streetOnly=['address'=>['road'=>'Ulica Primjernih knezova','postcode'=>'12345','town'=>'Grad Primjerčela','village'=>'Primjersko Selo','country_code'=>'hr']];
$entered=['street'=>'ulica Primjernih knezova','house_number'=>'5','postal_code'=>'12345','city'=>'Primjercela','country_code'=>'HR'];
$match=Smartdock\geocode_address_candidate([$streetOnly,$streetOnly],$entered);
geo_check($match['status']==='normalized'&&$match['fields']['city']==='Primjerčela'&&$match['fields']['street']==='Ulica Primjernih knezova','Road/locality spelling is canonical even without an OSM house point');
geo_check($match['fields']['house_number']==='5'&&!$match['house_verified'],'Unverified house number is retained and labelled');
$applied=Smartdock\geocode_apply_spelling($entered,['address_match'=>$match]);
geo_check($applied['original_address']==='Ulica Primjernih knezova 5, 12345 Primjerčela','Public address is rebuilt from corrected structured fields');
geo_check(Smartdock\geocode_same_location($entered,Smartdock\geocode_address($applied)),'Casing/accent corrections preserve the location');
$typo=array_replace($entered,['street'=>'Ulica Primjernih knezov']);$suggestion=Smartdock\geocode_address_candidate([$streetOnly],$typo);
geo_check($suggestion['status']==='suggested'&&Smartdock\geocode_apply_spelling($typo,['address_match'=>$suggestion])===$typo,'Actual spelling changes require explicit confirmation');
$wrong=$streetOnly;$wrong['address']['postcode']='12346';geo_check(Smartdock\geocode_address_candidate([$wrong],$entered)===null,'Wrong postcode cannot rewrite public address');
$wrong=$streetOnly;$wrong['address']['house_number']='9';geo_check(Smartdock\geocode_address_candidate([$wrong],$entered)===null,'Different known house number refuses address rewrite');
$dir=sys_get_temp_dir().'/sd-geocode-'.bin2hex(random_bytes(6));mkdir($dir,0700);
try{
 $config=['geocoding_state_directory'=>$dir,'geocoding_enabled'=>true,'geocoding_spelling_enabled'=>false];$calls=0;
 $transport=function($url)use(&$calls,$row){$calls++;parse_str(parse_url($url,PHP_URL_QUERY),$query);geo_check($query['street']==='5 Example Street'&&!isset($query['email'])&&!isset($query['name']),'Provider receives only structured address');return json_encode([$row]);};
 geo_check(Smartdock\geocode_lookup(array_replace($config,['geocoding_state_directory'=>__FILE__.'/cannot-create']),$a,$transport)['reason']==='storage_directory','Storage failure is distinct from provider outage');
 geo_check(Smartdock\geocode_lookup($config,array_replace($a,['city'=>'']),$transport)['status']==='incomplete','Incomplete address sends no request');
 geo_check(Smartdock\geocode_lookup(array_replace($config,['geocoding_enabled'=>false]),$a,$transport)['status']==='disabled','Provider can be disabled without software update');
 geo_check(Smartdock\geocode_lookup(array_replace($config,['geocoding_endpoint'=>'http://example.invalid']),$a,$transport)['status']==='unavailable','Only HTTPS provider URLs accepted');
 geo_check(Smartdock\geocode_lookup($config,$a,$transport)['status']==='found','Lookup accepts a unique precise result');
 geo_check(Smartdock\geocode_lookup($config,$a,$transport)['status']==='found'&&$calls===1,'Cached address does not repeat external request');
 geo_check(Smartdock\geocode_lookup($config,array_replace($a,['house_number'=>'6']),$transport)['status']==='busy'&&$calls===1,'Global request spacing enforced');
 $lock=fopen($dir.'/provider.lock','c+');flock($lock,LOCK_EX);geo_check(Smartdock\geocode_lookup($config,$a,$transport)['status']==='busy','Concurrent request cannot bypass shared lock');flock($lock,LOCK_UN);fclose($lock);
 file_put_contents($dir.'/provider.lock','0');
 geo_check(Smartdock\geocode_lookup($config,array_replace($a,['house_number'=>'6']),fn()=>'{broken')['status']==='unavailable','Malformed provider output is recoverable');
 file_put_contents($dir.'/provider.lock','0');
 geo_check(Smartdock\geocode_lookup($config,array_replace($a,['house_number'=>'7']),fn()=>throw new RuntimeException('http_403'))['reason']==='http_403','Provider rejection remains diagnosable without address disclosure');
 file_put_contents($dir.'/provider.lock','0');$fallbackCalls=[];$fallbackTimes=[];
 $photon=['features'=>[['properties'=>['street'=>'Example Street','housenumber'=>'5','postcode'=>'24340','city'=>'Example City','countrycode'=>'DE'],'geometry'=>['type'=>'Point','coordinates'=>[9.8,54.5]]]]];
 $fuzzyTransport=function($url)use(&$fallbackCalls,&$fallbackTimes,$photon){$fallbackCalls[]=$url;$fallbackTimes[]=microtime(true);if(count($fallbackCalls)===1)return '[]';return json_encode($photon);};
 $fuzzy=Smartdock\geocode_lookup(array_replace($config,['geocoding_spelling_enabled'=>true]),array_replace($a,['street'=>'Example Stret']),$fuzzyTransport);
 geo_check($fuzzy['status']==='suggested'&&$fuzzy['latitude']===54.5&&$fuzzy['longitude']===9.8,'Photon typo match is a draft with correct longitude/latitude order');
 geo_check(count($fallbackCalls)===2&&str_starts_with($fallbackCalls[1],'https://photon.komoot.io/api/?'),'At most one optional fuzzy fallback');
 geo_check($fallbackTimes[1]-$fallbackTimes[0]>=1.05,'Fallback observes shared request spacing');
 geo_check(str_contains($fuzzy['matched_address'],'Example Street 5'),'Suggested spelling can be shown to the admin');
}finally{foreach(glob($dir.'/*') as $file)unlink($file);rmdir($dir);}
echo "Geocoding checks passed.\n";
