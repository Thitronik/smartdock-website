<?php
declare(strict_types=1);
namespace Smartdock;

function dealer_profile_memberships(\PDO $db,int $userId,bool $lock=false): array {
    $q=$db->prepare("SELECT m.id AS membership_id,m.position,m.phone,d.id,d.company_name,d.original_address,d.street,d.house_number,d.postal_code,d.city,d.country_code,d.public_phone,d.website,d.source_system,d.updated_at FROM sd_dealer_memberships m JOIN sd_dealer d ON d.id=m.dealer_id WHERE m.user_id=? AND m.status='approved' AND d.status='active' ORDER BY d.id".($lock?' FOR UPDATE':''));
    $q->execute([$userId]);return $q->fetchAll();
}
function dealer_profile_route(\PDO $db,array $user,string $action,array $data,array $config): never {
    if(($user['login_realm']??'')!=='dealer')reply(403,['error'=>'Kein Händlerkonto.']);
    if($action==='dealer-profile'){
        $companies=dealer_profile_memberships($db,(int)$user['id']);
        if(!$companies)reply(403,['error'=>'Kein freigeschalteter Händlerzugang.']);
        reply(200,['person'=>['first_name'=>$user['first_name'],'last_name'=>$user['last_name']], 'companies'=>array_map(function($d){$d=dealer_address_fields($d);$d['can_edit_company']=($d['source_system']??'')!=='smartdock-internal';unset($d['source_system']);return $d;},$companies)]);
    }
    // Reject protected/unknown keys rather than silently accepting tampered forms.
    $allowed=$action==='dealer-profile-save'?['dealer_id','first_name','last_name','position','phone']:['dealer_id','updated_at','company_name','street','house_number','postal_code','city','country_code','public_phone','website'];
    if(array_diff(array_keys($data),$allowed))reply(400,['error'=>'Nicht erlaubte Profilfelder.']);
    $id=filter_var($data['dealer_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if(!$id)reply(400,['error'=>'Firma fehlt.']);
    try{
        $v=[];$fields=$action==='dealer-profile-save'?['first_name'=>200,'last_name'=>200,'position'=>200,'phone'=>100]:['company_name'=>254,'street'=>200,'house_number'=>50,'postal_code'=>32,'city'=>200,'country_code'=>2,'public_phone'=>100,'website'=>2048];
        foreach($fields as $key=>$max)$v[$key]=access_field($data,$key,$max,!in_array($key,['position','phone','public_phone','website'],true));
        if($action==='dealer-company-save'){
            $v['country_code']=strtoupper($v['country_code']);
            // Dealer addresses need real countries, not the configurator's export tax category.
            if(!in_array($v['country_code'],json_decode(file_get_contents(__DIR__.'/profile-countries.json'),true,8,JSON_THROW_ON_ERROR),true))throw new \InvalidArgumentException();
            if($v['website']!==''&&(!filter_var($v['website'],FILTER_VALIDATE_URL)||!in_array(strtolower(parse_url($v['website'],PHP_URL_SCHEME)??''),['http','https'],true)))throw new \InvalidArgumentException();
            $revision=access_field($data,'updated_at',32);
        }
    }catch(\InvalidArgumentException){reply(400,['error'=>'Bitte prüfe deine Profilangaben.']);}
    if($action==='dealer-company-save'){
        $known=null;foreach(dealer_profile_memberships($db,(int)$user['id']) as $m)if((int)$m['id']===$id)$known=$m;
        if(!$known||($known['source_system']??'')==='smartdock-internal')reply(403,['error'=>'Keine Berechtigung für diese Firma.']);
        if($revision!==$known['updated_at'])reply(409,['error'=>'Die Firmendaten wurden inzwischen geändert. Bitte lade das Profil neu.']);
        $addressCheck=geocode_lookup($config,geocode_address($v));$v=geocode_apply_spelling($v,$addressCheck);unset($v['original_address']);
    }
    $db->beginTransaction();
    try{
        $memberships=dealer_profile_memberships($db,(int)$user['id'],true);$company=null;
        foreach($memberships as $m)if((int)$m['id']===$id)$company=$m;
        if(!$company){$db->rollBack();reply(403,['error'=>'Keine Berechtigung für diese Firma.']);}
        if($action==='dealer-profile-save'){
            $q=$db->prepare("UPDATE sd_users SET first_name=?,last_name=? WHERE id=? AND login_realm='dealer'");$q->execute([$v['first_name'],$v['last_name'],$user['id']]);
            $q=$db->prepare('UPDATE sd_dealer_memberships SET position=?,phone=? WHERE id=?');$q->execute([$v['position']?:null,$v['phone']?:null,$company['membership_id']]);
            audit($db,(int)$user['id'],'dealer.profile_updated','user',(int)$user['id'],['fields'=>array_keys($v)]);
        }else{
            if(($company['source_system']??'')==='smartdock-internal'){$db->rollBack();reply(403,['error'=>'Dieser Zugang hat keine bearbeitbare Händlerfirma.']);}
            if($revision!==$company['updated_at']){$db->rollBack();reply(409,['error'=>'Die Firmendaten wurden inzwischen geändert. Bitte lade das Profil neu.']);}
            $old=dealer_address_fields($company);$moved=!geocode_same_location(geocode_address($old),geocode_address($v));
            $q=$db->prepare('UPDATE sd_dealer SET company_name=?,street=?,house_number=?,postal_code=?,city=?,country_code=?,public_phone=?,website=?,original_address=?,latitude=IF(?,NULL,latitude),longitude=IF(?,NULL,longitude),finder_status=IF(? AND finder_status=\'approved\',\'pending\',finder_status) WHERE id=?');
            $q->execute([...array_values($v),dealer_address_text($v),$moved,$moved,$moved,$id]);
            audit($db,(int)$user['id'],'dealer.company_profile_updated','dealer',$id,['fields'=>array_keys($v),'address_changed'=>$moved]);
        }
        $db->commit();
    }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    $geocoding=$action==='dealer-company-save'&&($moved??false)?geocode_dealer($db,$config,$id,(int)$user['id']):['status'=>'not_applicable'];
    reply(200,['ok'=>true,'addressChanged'=>$moved??false,'geocoding'=>$geocoding]);
}
