<?php
declare(strict_types=1);
namespace Smartdock;

// Append-only proposals and decisions share the existing audited event journal.
// A dealer row lock serialises submissions and decisions; published data stay untouched.
function dealer_company_changes(\PDO $db,?int $dealerId=null): array {
    $sql="SELECT e.id,e.actor_user_id,e.target_id AS dealer_id,e.details_json,e.occurred_at,d.company_name,u.email FROM sd_admin_audit_events e JOIN sd_dealer d ON d.id=e.target_id LEFT JOIN sd_users u ON u.id=e.actor_user_id WHERE e.action='dealer.company_change_requested' AND e.target_type='dealer' AND NOT EXISTS (SELECT 1 FROM sd_admin_audit_events c WHERE c.action='dealer.company_change_closed' AND c.target_type='dealer' AND c.target_id=e.target_id AND JSON_UNQUOTE(JSON_EXTRACT(c.details_json,'$.request_id'))=CAST(e.id AS CHAR))";
    if($dealerId!==null)$sql.=' AND e.target_id=?';
    $q=$db->prepare($sql.' ORDER BY e.id DESC');$q->execute($dealerId===null?[]:[$dealerId]);
    return array_map(function($row){$details=json_decode($row['details_json'],true,16,JSON_THROW_ON_ERROR);unset($row['details_json']);return $row+['values'=>$details['values'],'previous'=>$details['previous'],'revision'=>$details['revision']];},$q->fetchAll());
}
function dealer_company_change_decision(\PDO $db,array $config,array $user,array $data): never {
    require_staff($user);
    $id=filter_var($data['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$decision=$data['decision']??'';
    if(!$id||!in_array($decision,['approved','rejected'],true))reply(400,['error'=>'Ungültige Entscheidung.']);
    $q=$db->prepare("SELECT target_id FROM sd_admin_audit_events WHERE id=? AND action='dealer.company_change_requested' AND target_type='dealer'");$q->execute([$id]);$dealerId=$q->fetchColumn();
    if(!$dealerId)reply(404,['error'=>'Änderungsanfrage nicht gefunden.']);
    $db->beginTransaction();
    try{
        $q=$db->prepare('SELECT * FROM sd_dealer WHERE id=? FOR UPDATE');$q->execute([$dealerId]);$company=$q->fetch();
        $request=null;foreach(dealer_company_changes($db,(int)$dealerId) as $r)if((int)$r['id']===$id)$request=$r;
        if(!$company||!$request){$db->rollBack();reply(409,['error'=>'Die Änderungsanfrage wurde bereits bearbeitet.']);}
        $moved=false;
        if($decision==='approved'){
            if($company['status']!=='active'||$request['revision']!==$company['updated_at']){$db->rollBack();reply(409,['error'=>'Die Firmendaten wurden inzwischen geändert. Bitte die Anfrage ablehnen und neue Angaben anfordern.']);}
            $q=$db->prepare("SELECT 1 FROM sd_dealer_memberships m JOIN sd_users u ON u.id=m.user_id WHERE m.user_id=? AND m.dealer_id=? AND m.status='approved' AND u.status='active'");$q->execute([$request['actor_user_id'],$dealerId]);
            if(!$q->fetchColumn()){$db->rollBack();reply(409,['error'=>'Der anfragende Händlerzugang ist nicht mehr freigeschaltet.']);}
            $v=$request['values'];$moved=!geocode_same_location(geocode_address($company),geocode_address($v));
            $q=$db->prepare("UPDATE sd_dealer SET company_name=?,street=?,house_number=?,postal_code=?,city=?,country_code=?,public_phone=?,website=?,original_address=?,latitude=IF(?,NULL,latitude),longitude=IF(?,NULL,longitude),finder_status=IF(? AND finder_status='approved','pending',finder_status) WHERE id=?");
            $q->execute([$v['company_name'],$v['street'],$v['house_number'],$v['postal_code'],$v['city'],$v['country_code'],$v['public_phone']?:null,$v['website']?:null,dealer_address_text($v),(int)$moved,(int)$moved,(int)$moved,$dealerId]);
        }
        audit($db,(int)$user['id'],'dealer.company_change_closed','dealer',(int)$dealerId,['request_id'=>$id,'decision'=>$decision,'address_changed'=>$moved]);$db->commit();
    }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    $geocoding=$moved?geocode_dealer($db,$config,(int)$dealerId,(int)$user['id']):['status'=>'not_applicable'];
    reply(200,['ok'=>true,'decision'=>$decision,'addressChanged'=>$moved,'geocoding'=>$geocoding]);
}
