<?php
declare(strict_types=1);
namespace Smartdock;
require_once __DIR__.'/mail.php';

function access_field(array $data,string $key,int $max,bool $required=true): string {
    if(!is_string($data[$key]??''))throw new \InvalidArgumentException('Invalid field.');
    $value=trim($data[$key]??'');
    if(($required&&$value==='')||strlen($value)>$max||preg_match('/[\x00-\x1F\x7F]/',$value))throw new \InvalidArgumentException('Invalid field.');
    return $value;
}
// Legacy imports stored a single address. Populate only unambiguous supported formats;
// preserve all original data when parsing is not safe or structured fields already exist.
function dealer_address_fields(array $dealer): array {
    foreach(['street','house_number','postal_code','city'] as $key)if(trim((string)($dealer[$key]??''))!=='')return $dealer;
    $raw=trim((string)($dealer['original_address']??''));$country=$dealer['country_code']??'';
    $number='[0-9]+(?:[–-][0-9]+)?(?:\\s?[A-Za-z])?';
    if(in_array($country,['DE','CH'],true)&&preg_match('/\\A(.+?)\\s+('.$number.'),\\s*([0-9]{4,5})\\s+([^,]+)(?:,\\s*(?:Deutschland|Germany|Schweiz|Switzerland))?\\z/u',$raw,$m))
        return array_replace($dealer,['street'=>$m[1],'house_number'=>$m[2],'postal_code'=>$m[3],'city'=>trim($m[4])]);
    if($country==='FR'&&preg_match('/\\A('.$number.')\\s+([^,]+),\\s*([0-9]{5})\\s+([^,]+)\\z/u',$raw,$m))
        return array_replace($dealer,['street'=>trim($m[2]),'house_number'=>$m[1],'postal_code'=>$m[3],'city'=>trim($m[4])]);
    return $dealer;
}
function dealer_address_text(array $dealer): string {
    $street=trim(implode(' ',array_filter([$dealer['street']??'',$dealer['house_number']??''],fn($v)=>trim((string)$v)!=='')));
    if(($dealer['country_code']??'')==='FR')$street=trim(($dealer['house_number']??'').' '.($dealer['street']??''));
    $city=trim(($dealer['postal_code']??'').' '.($dealer['city']??''));
    return implode(', ',array_filter([$street,$city],fn($v)=>$v!==''));
}
function access_limit(array $config,string $purpose,string $email=''): void {
    $ip=hash_hmac('sha256',$_SERVER['REMOTE_ADDR']??'',$config['rate_key']);
    if(!rate_limit($config['state_directory'],$purpose.'-ip-'.$ip,time(),15)||($email!==''&&!rate_limit($config['state_directory'],$purpose.'-email-'.hash_hmac('sha256',$email,$config['rate_key']),time(),3)))reply(429,['error'=>'Zu viele Anfragen. Bitte später erneut versuchen.']);
}
function access_token(\PDO $db,int $userId,string $purpose,?int $membershipId=null,?int $requestId=null,int $hours=24): array {
    $raw=bin2hex(random_bytes(32));
    $q=$db->prepare('INSERT INTO sd_user_tokens(user_id,purpose,token_hash,membership_id,access_request_id,expires_at) VALUES(?,?,?,?,?,DATE_ADD(UTC_TIMESTAMP(6),INTERVAL ? HOUR))');
    $q->execute([$userId,$purpose,hash('sha256',$raw,true),$membershipId,$requestId,$hours]);
    return ['id'=>(int)$db->lastInsertId(),'raw'=>$raw];
}
function access_link(array $config,string $action,string $raw): string {return $config['origin'].'/api/index.php?action='.$action.'&token='.$raw;}
function dealer_request_messages(string $language): array {
    return ([
        'de'=>['E-Mail-Adresse bestätigen','Bitte bestätige deine Anfrage für den SMARTDOCK Händlerbereich über diesen Link.','Der Link ist 24 Stunden gültig. Danach prüfen wir deine Händlernummer. Zugriff erhältst du erst nach Freigabe. Falls du die Anfrage nicht gestellt hast, ignoriere diese E-Mail.','E-Mail bestätigt','Deine E-Mail-Adresse ist bestätigt. Wir prüfen deine Händlernummer und informieren dich über die Freigabe.','Zum Händlerbereich','Ihr persönlicher Händlerbereich-Zugang wurde freigeschaltet','Herzlichen Glückwunsch! Ihr persönlicher Händlerbereich-Zugang wurde freigeschaltet. Sie können sich jetzt mit Ihrer E-Mail-Adresse und Ihrem selbst gewählten Händlerpasswort anmelden.'],
        'en'=>['Confirm your email address','Please confirm your request for access to the SMARTDOCK dealer area using this link.','The link is valid for 24 hours. We will then check your dealer number. Access requires approval. If you did not make this request, ignore this email.','Email confirmed','Your email address is confirmed. We will check your dealer number and notify you of approval.','Go to the dealer area','Your dealer access is approved','Your dealer access has been approved. You can now sign in with your email address and the dealer password you chose.'],
        'fr'=>['Confirmer votre adresse e-mail','Veuillez confirmer votre demande d’accès à l’espace revendeurs SMARTDOCK à l’aide de ce lien.','Le lien est valable 24 heures. Nous vérifierons ensuite votre numéro de revendeur. L’accès nécessite une validation. Si vous n’avez pas fait cette demande, ignorez cet e-mail.','Adresse e-mail confirmée','Votre adresse e-mail est confirmée. Nous vérifierons votre numéro de revendeur et vous informerons de la validation.','Accéder à l’espace revendeurs','Votre accès revendeur est validé','Votre accès revendeur a été validé. Vous pouvez vous connecter avec votre adresse e-mail et le mot de passe revendeur que vous avez choisi.'],
        'nl'=>['Bevestig je e-mailadres','Bevestig je aanvraag voor het SMARTDOCK-dealerportaal via deze link.','De link is 24 uur geldig. Daarna controleren we je dealernummer. Toegang vereist goedkeuring. Negeer deze e-mail als je geen aanvraag hebt gedaan.','E-mailadres bevestigd','Je e-mailadres is bevestigd. We controleren je dealernummer en informeren je over de goedkeuring.','Naar het dealerportaal','Je dealertoegang is goedgekeurd','Je dealertoegang is goedgekeurd. Je kunt nu inloggen met je e-mailadres en je zelfgekozen dealerwachtwoord.'],
        'es'=>['Confirma tu correo electrónico','Confirma tu solicitud de acceso al área de distribuidores SMARTDOCK mediante este enlace.','El enlace es válido durante 24 horas. Después comprobaremos tu número de distribuidor. El acceso requiere aprobación. Si no has enviado esta solicitud, ignora este correo.','Correo confirmado','Tu correo electrónico está confirmado. Comprobaremos tu número de distribuidor y te informaremos de la aprobación.','Ir al área de distribuidores','Tu acceso de distribuidor está aprobado','Tu acceso de distribuidor ha sido aprobado. Ya puedes iniciar sesión con tu correo electrónico y la contraseña de distribuidor que elegiste.'],
    ][$language]??dealer_request_messages('de'));
}
function queue_dealer_confirmation(\PDO $db,array $config,array $user,int $requestId): void {
    $q=$db->prepare("UPDATE sd_user_tokens SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND purpose='verify_email' AND access_request_id=? AND consumed_at IS NULL AND revoked_at IS NULL");$q->execute([$user['id'],$requestId]);
    $token=access_token($db,(int)$user['id'],'verify_email',null,$requestId);
    $q=$db->prepare('SELECT language FROM sd_dealer_access_requests WHERE id=?');$q->execute([$requestId]);$lang=$q->fetchColumn()?:'de';
    $copy=dealer_request_messages($lang);
    queue_mail($db,$config,'dealer_email_confirmation',$user['email'],'SMARTDOCK: '.$copy[0],$copy[1]."\n\n".access_link($config,'dealer-confirm',$token['raw'])."\n\n".$copy[2],'dealer-confirm-'.$token['id'],(int)$user['id'],$token['id']);
}
function dealer_confirmation_reminder(\PDO $db,array $config,array $staff,array $data): never {
    require_staff($staff,['admin','approver']);
    $id=filter_var($data['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if(!$id)reply(400,['error'=>'Zugangsanfrage fehlt.']);
    access_limit($config,'dealer-reminder',(string)$id);
    $db->beginTransaction();
    try {
        $q=$db->prepare("SELECT u.* FROM sd_users u JOIN sd_dealer_access_requests r ON r.user_id=u.id WHERE r.id=? AND r.status='email_pending' AND u.status='invited' AND u.email_verified_at IS NULL AND NOT EXISTS(SELECT 1 FROM sd_staff_roles s WHERE s.user_id=u.id) FOR UPDATE");$q->execute([$id]);$target=$q->fetch();
        if(!$target){$db->rollBack();reply(409,['error'=>'Diese Anfrage wartet nicht mehr auf eine E-Mail-Bestätigung.']);}
        queue_dealer_confirmation($db,$config,$target,$id);
        audit($db,(int)$staff['id'],'dealer.confirmation_resent','user',(int)$target['id'],['request_id'=>$id]);
        $db->commit();
    }catch(\Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
    dispatch_mail($db,$config);reply(200,['ok'=>true]);
}
function dealer_request_values(array $data): array {
    $v=[];
    foreach(['company'=>254,'dealer_number'=>100,'vat_id'=>100,'street'=>200,'house_number'=>50,'postal_code'=>32,'city'=>200,'country'=>8,'phone'=>100,'first_name'=>200,'last_name'=>200] as $key=>$max) {
        $v[$key]=access_field($data,$key,$max,in_array($key,['first_name','last_name'],true));
    }
    $v['email']=normalized_email(access_field($data,'email',254));
    $v['language']=$data['language']??'de';
    if(!in_array($v['language'],['de','en','fr','nl','es'],true))throw new \InvalidArgumentException('Invalid language.');
    if(($data['terms']??false)!==true||!in_array($data['terms_version']??'',['dealer-terms-2026-12-01','dealer-terms-2026-12-02'],true))throw new \InvalidArgumentException('Terms required.');
    $countries=json_decode(file_get_contents(__DIR__.'/configuration-countries.json'),true,16,JSON_THROW_ON_ERROR);
    if($v['country']!==''&&!in_array($v['country'],array_column($countries,'code'),true))throw new \InvalidArgumentException('Invalid country.');
    $password=$data['password']??null;
    if(!is_string($password)||strlen($password)<12||strlen($password)>72||str_contains($password,"\0")||!is_string($data['repeat']??null)||!hash_equals($password,$data['repeat']))throw new \InvalidArgumentException('Invalid password.');
    return $v;
}
function dealer_request(\PDO $db,array $config,array $data): never {
    try{$v=dealer_request_values($data);}catch(\InvalidArgumentException){reply(400,['error'=>'Bitte Pflichtfelder, Passwort und Nutzungsbedingungen prüfen.','code'=>'invalid_fields']);}
    $email=$v['email'];
    access_limit($config,'dealer-request',$email);
    $response=['ok'=>true];
    if(!empty($data['website']))reply(200,$response);
    $db->beginTransaction();
    try {
        // Existing credentials and approved/suspended accounts are never replaced by a public request.
        $q=$db->prepare("SELECT * FROM sd_users WHERE login_realm='dealer' AND email_normalized=? FOR UPDATE");$q->execute([$email]);
        if($existing=$q->fetch()){
            $db->commit();dispatch_mail($db,$config);reply(200,$response);
        }
        $q=$db->prepare("INSERT INTO sd_users(first_name,last_name,email,email_normalized,password_hash,password_set_at,login_realm) VALUES(?,?,?,?,?,UTC_TIMESTAMP(6),'dealer')");
        $q->execute([$v['first_name'],$v['last_name'],$email,$email,password_hash($data['password'],PASSWORD_DEFAULT)]);$userId=(int)$db->lastInsertId();
        $q=$db->prepare("INSERT INTO sd_dealer_access_requests(user_id,first_name,last_name,company_name,street,house_number,postal_code,city,country,phone,language,privacy_version,dealer_number,vat_id,contact_name,terms_version,terms_accepted_at,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,NULL,?,UTC_TIMESTAMP(6),'pending')");
        $q->execute([$userId,$v['first_name'],$v['last_name'],$v['company'],$v['street'],$v['house_number'],$v['postal_code'],$v['city'],$v['country'],$v['phone']?:null,$v['language'],'dealer-access-2026-12-01',$v['dealer_number'],$v['vat_id']?:null,$data['terms_version']]);$requestId=(int)$db->lastInsertId();
        $recipient=$config['dealer_approval_email']??'';if($recipient==='')throw new \RuntimeException('Approval recipient unavailable.');
        $lines=["Eine neue Anfrage für den SMARTDOCK Händlerbereich ist eingegangen.","","Firma: ".$v['company'],"Händlernummer: ".($v['dealer_number']?:'Nicht angegeben'),"Name: ".$v['last_name'],"Vorname: ".$v['first_name'],"E-Mail: ".$email,"USt-ID: ".$v['vat_id'],"Anschrift: ".$v['street'].' '.$v['house_number'].', '.$v['postal_code'].' '.$v['city'].', '.$v['country'],"Telefon: ".$v['phone'],"","Bitte melde dich im Adminbereich an und prüfe vor der Freigabe, ob die angegebene Händlernummer zur Firma gehört.",$config['origin'].'/admin/?bereich=dealer-data#dealer-requests'];
        queue_mail($db,$config,'dealer_approval_notification',$recipient,'SMARTDOCK: Neue Händlerbereich-Anfrage – Händlernummer prüfen',implode("\n",$lines),'dealer-request-received-'.$requestId,$userId);
        $db->commit();
    }catch(\PDOException $error){if($db->inTransaction())$db->rollBack();if($error->getCode()!=='23000')throw $error;reply(200,$response);}
    catch(\Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
    dispatch_mail($db,$config);reply(200,$response);
}
function dealer_password_request(\PDO $db,array $config,array $data): never {
    try{$email=normalized_email(access_field($data,'email',254));}catch(\InvalidArgumentException){reply(400,['error'=>'Bitte eine gültige E-Mail-Adresse eingeben.']);}
    access_limit($config,'password-request',$email);
    $db->beginTransaction();
    try {
        $q=$db->prepare("SELECT u.* FROM sd_users u WHERE login_realm='dealer' AND email_normalized=? AND status IN ('active','invited') AND email_verified_at IS NOT NULL AND EXISTS(SELECT 1 FROM sd_dealer_memberships m JOIN sd_dealer d ON d.id=m.dealer_id WHERE m.user_id=u.id AND m.status='approved' AND d.status='active') AND NOT EXISTS(SELECT 1 FROM sd_staff_roles s WHERE s.user_id=u.id) FOR UPDATE");$q->execute([$email]);$user=$q->fetch();
        if($user){queue_dealer_password($db,$config,$user);}
        $db->commit();
    }catch(\Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
    dispatch_mail($db,$config);reply(200,['ok'=>true,'message'=>'Falls ein freigeschalteter Händlerzugang vorliegt, erhältst du eine E-Mail zum Festlegen deines Passworts.']);
}
function queue_dealer_password(\PDO $db,array $config,array $user): void {
    $q=$db->prepare("UPDATE sd_user_tokens SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND purpose IN ('set_password','reset_password') AND consumed_at IS NULL AND revoked_at IS NULL");$q->execute([$user['id']]);
    $token=access_token($db,(int)$user['id'],empty($user['password_hash'])?'set_password':'reset_password',null,null,1);
    queue_mail($db,$config,'dealer_password',$user['email'],'SMARTDOCK: Passwort festlegen',"Dein persönlicher Händlerzugang ist freigeschaltet. Lege dein Passwort über diesen Link fest:\n\n".access_link($config,'dealer-password',$token['raw'])."\n\nDer Link gilt eine Stunde und kann einmal verwendet werden. Falls du dies nicht angefordert hast, ignoriere diese E-Mail.",'dealer-password-'.$token['id'],(int)$user['id'],$token['id']);
}
function access_html(int $status,string $title,string $content,string $language='de'): never {
    require_once __DIR__.'/bootstrap.php';http_response_code($status);header('Content-Type: text/html; charset=UTF-8');header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'none'; style-src 'self' 'unsafe-inline'; img-src 'self'; script-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    $language=in_array($language,['de','en','fr','nl','es'],true)?$language:'de';
    echo str_replace('<html lang="de">','<html lang="'.$language.'">',bootstrap_document($title,'<h1>'.access_escape($title).'</h1>'.$content));exit;
}
function access_escape(string $text): string {return htmlspecialchars($text,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
// Domain matching only chooses a firm; approval still requires an authorized admin.
function matching_dealer_domain(string $email,array $dealers): ?int {
    $domain=strtolower(substr(strrchr($email,'@')?:'',1));
    if(!$domain||in_array($domain,['gmail.com','googlemail.com','outlook.com','hotmail.com','live.com','icloud.com','me.com','gmx.de','gmx.net','web.de','yahoo.com','yahoo.de','aol.com','t-online.de','mail.de','freenet.de','proton.me','protonmail.com'],true))return null;
    $ids=[];foreach($dealers as $dealer){$other=strtolower(substr(strrchr($dealer['public_email']??'','@')?:'',1));if($domain===$other)$ids[(int)$dealer['id']]=true;}
    return count($ids)===1?(int)array_key_first($ids):null;
}
function confirm_dealer_request(\PDO $db,array $config,array $token,array $user): void {
    $q=$db->prepare("SELECT * FROM sd_dealer_access_requests WHERE id=? AND user_id=? AND status='email_pending' FOR UPDATE");$q->execute([$token['access_request_id'],$user['id']]);$request=$q->fetch();
    if(!$request)throw new \RuntimeException('Request unavailable.');
    $q=$db->prepare('UPDATE sd_users SET email_verified_at=UTC_TIMESTAMP(6) WHERE id=?');$q->execute([$user['id']]);
    // A public request never changes an existing firm's public address or approval.
    // Only an unambiguous full company/address match may reuse its company record.
    $q=$db->prepare("SELECT id FROM sd_dealer WHERE status='active' AND company_name=? AND street=? AND house_number=? AND postal_code=? AND city=? AND original_country=? LIMIT 2 FOR UPDATE");
    $q->execute([$request['company_name'],$request['street'],$request['house_number'],$request['postal_code'],$request['city'],$request['country']]);$matches=$q->fetchAll();
    $domainDealer=matching_dealer_domain($user['email'],$db->query("SELECT id,public_email FROM sd_dealer WHERE status='active'")->fetchAll());
    if(count($matches)===1)$dealerId=(int)$matches[0]['id'];
    elseif($domainDealer!==null)$dealerId=$domainDealer;
    else {
        // Imported international addresses remain intact. Staff can assign the
        // pending employee to an existing company before approving the request.
        $country=strtoupper(trim($request['country']));$countries=['DEUTSCHLAND'=>'DE','GERMANY'=>'DE','FRANCE'=>'FR','FRANKREICH'=>'FR','SPAIN'=>'ES','ESPAÑA'=>'ES','NEDERLAND'=>'NL','NETHERLANDS'=>'NL','AUSTRALIA'=>'AU','AUSTRALIEN'=>'AU','SWITZERLAND'=>'CH','SCHWEIZ'=>'CH'];
        $country=$countries[$country]??(preg_match('/\A[A-Z]{2}\z/D',$country)?$country:'ZZ');
        $q=$db->prepare("INSERT INTO sd_dealer(company_name,street,house_number,postal_code,city,country_code,original_country,finder_status) VALUES(?,?,?,?,?,?,?,'pending')");
        $q->execute([$request['company_name'],$request['street'],$request['house_number'],$request['postal_code'],$request['city'],$country,$request['country']]);$dealerId=(int)$db->lastInsertId();
    }
    $q=$db->prepare('INSERT INTO sd_dealer_memberships(dealer_id,user_id) VALUES(?,?)');$q->execute([$dealerId,$user['id']]);$membershipId=(int)$db->lastInsertId();
    $q=$db->prepare("UPDATE sd_dealer_access_requests SET status='pending',membership_id=? WHERE id=?");$q->execute([$membershipId,$request['id']]);
    if(!empty($request['terms_version']))return;
    $approval=access_token($db,(int)$user['id'],'approve_membership',$membershipId,(int)$request['id'],168);
    $lines=['Neue bestätigte Händler-Zugangsanfrage.',''];
    foreach(['first_name'=>'Vorname','last_name'=>'Nachname','company_name'=>'Unternehmen','street'=>'Straße','house_number'=>'Hausnummer','postal_code'=>'PLZ','city'=>'Stadt','country'=>'Land','phone'=>'Telefon'] as $key=>$label)$lines[]=$label.': '.($request[$key]??'');
    $lines[]='E-Mail: '.$user['email'];$lines[]='';$lines[]='Händler für den Händlerbereich freischalten!';$lines[]=access_link($config,'dealer-approve',$approval['raw']);$lines[]='';$lines[]='7 Tage gültig. Nur nach Anmeldung eines persönlich freigeschalteten Thitronik-Mitarbeiters. Die Kartenfreigabe erfolgt separat in der Administration.';
    $recipient=$config['dealer_approval_email']??'';if($recipient==='')throw new \RuntimeException('Approval recipient unavailable.');
    queue_mail($db,$config,'dealer_approval_notification',$recipient,'SMARTDOCK: Händlerzugang prüfen',implode("\n",$lines),'dealer-approval-'.$approval['id'],(int)$user['id'],$approval['id']);
}
// Only the staff approval creates/reuses a company; a blank company is independent access.
function dealer_company_for_request(\PDO $db,array $request): int {
    if(trim((string)$request['company_name'])==='')return independent_access_container($db);
    // Serialise company matching/creation to avoid duplicate firms on concurrent approvals.
    $dealers=$db->query("SELECT id,company_name,public_email FROM sd_dealer WHERE status='active' AND (source_system IS NULL OR source_system<>'smartdock-internal') ORDER BY id FOR UPDATE")->fetchAll();
    $id=matching_dealer_domain($request['email'],$dealers);
    if($id!==null)return $id;
    $q=$db->prepare("SELECT id FROM sd_dealer WHERE status='active' AND (source_system IS NULL OR source_system<>'smartdock-internal') AND company_name=? LIMIT 2 FOR UPDATE");$q->execute([trim($request['company_name'])]);$matches=$q->fetchAll();
    if(count($matches)>1)throw new \InvalidArgumentException('Mehrere Firmen mit diesem Namen vorhanden. Bitte die Firmenzuordnung zuerst prüfen.');
    if($matches)return (int)$matches[0]['id'];
    $country=preg_match('/\A[A-Z]{2}\z/D',$request['country']??'')?$request['country']:'ZZ';
    $address=['street'=>$request['street'],'house_number'=>$request['house_number'],'postal_code'=>$request['postal_code'],'city'=>$request['city'],'country_code'=>$country];
    $q=$db->prepare("INSERT INTO sd_dealer(company_name,dealer_number,street,house_number,postal_code,city,country_code,original_country,original_address,public_email,public_phone,finder_status) VALUES(?,?,?,?,?,?,?,?,?,?,?,'unlisted')");
    $q->execute([$request['company_name'],$request['dealer_number']?:null,$request['street'],$request['house_number'],$request['postal_code'],$request['city'],$country,$request['country'],dealer_address_text($address),$request['email'],$request['phone']]);
    return (int)$db->lastInsertId();
}
function approve_dealer_request(\PDO $db,array $config,int $id,array $staff): void {
    require_staff($staff,['admin','approver']);
    $q=$db->prepare('SELECT r.*,u.email,u.login_realm,u.status AS user_status FROM sd_dealer_access_requests r JOIN sd_users u ON u.id=r.user_id WHERE r.id=? FOR UPDATE');$q->execute([$id]);$request=$q->fetch();
    if(!$request||$request['login_realm']!=='dealer'||$request['user_status']==='suspended')throw new \InvalidArgumentException('Diese Händleranfrage kann nicht freigeschaltet werden.');
    if($request['status']==='approved')return;
    if(!in_array($request['status'],['pending','email_pending'],true))throw new \InvalidArgumentException('Diese Anfrage ist nicht mehr offen.');
    $dealerId=dealer_company_for_request($db,$request);
    // A verified company number is never silently overwritten by another applicant.
    if(!empty($request['dealer_number'])){
        $q=$db->prepare("UPDATE sd_dealer SET dealer_number=? WHERE id=? AND (dealer_number IS NULL OR dealer_number='') AND (source_system IS NULL OR source_system<>'smartdock-internal')");$q->execute([$request['dealer_number'],$dealerId]);
    }
    $q=$db->prepare('SELECT * FROM sd_dealer WHERE id=? FOR UPDATE');$q->execute([$dealerId]);$company=$q->fetch();
    if($company&&($company['source_system']??'')!=='smartdock-internal'){
        $address=dealer_address_fields($company);
        if(trim((string)($company['original_address']??''))===''&&!array_filter([$company['street'],$company['house_number'],$company['postal_code'],$company['city']])){
            foreach(['street','house_number','postal_code','city'] as $key)$address[$key]=$request[$key]??'';
            if(preg_match('/\\A[A-Z]{2}\\z/D',$request['country']??''))$address['country_code']=$request['country'];
        }
        if(!in_array('',array_map(fn($key)=>trim((string)($address[$key]??'')),['street','house_number','postal_code','city']),true)){
            $q=$db->prepare('UPDATE sd_dealer SET street=?,house_number=?,postal_code=?,city=?,country_code=?,original_address=? WHERE id=?');
            $q->execute([$address['street'],$address['house_number'],$address['postal_code'],$address['city'],$address['country_code'],dealer_address_text($address),$dealerId]);
        }
    }
    if($request['membership_id']){
        $q=$db->prepare('SELECT * FROM sd_dealer_memberships WHERE id=? AND user_id=? FOR UPDATE');$q->execute([$request['membership_id'],$request['user_id']]);$membership=$q->fetch();
        if(!$membership||$membership['status']!=='pending')throw new \InvalidArgumentException('Bitte den bestehenden Zugang separat verwalten.');
        $membershipId=(int)$membership['id'];
        $q=$db->prepare('UPDATE sd_dealer_memberships SET dealer_id=? WHERE id=?');$q->execute([$dealerId,$membershipId]);
    }else{
        $q=$db->prepare('SELECT id FROM sd_dealer_memberships WHERE dealer_id=? AND user_id=? FOR UPDATE');$q->execute([$dealerId,$request['user_id']]);
        if($q->fetch())throw new \InvalidArgumentException('Für diese Firma besteht bereits ein Zugang.');
        $q=$db->prepare("INSERT INTO sd_dealer_memberships(dealer_id,user_id,status) VALUES(?,?,'pending')");$q->execute([$dealerId,$request['user_id']]);$membershipId=(int)$db->lastInsertId();
    }
    // The admin's explicit approval replaces the separate dealer email-link step.
    // This is dealer-only and never grants or changes any staff role or MFA.
    $q=$db->prepare("UPDATE sd_users SET email_verified_at=COALESCE(email_verified_at,UTC_TIMESTAMP(6)) WHERE id=? AND login_realm='dealer'");$q->execute([$request['user_id']]);
    $q=$db->prepare("UPDATE sd_dealer_access_requests SET membership_id=?,status='pending' WHERE id=?");$q->execute([$membershipId,$id]);
    $q=$db->prepare("UPDATE sd_user_tokens SET revoked_at=UTC_TIMESTAMP(6) WHERE access_request_id=? AND purpose IN ('verify_email','approve_membership') AND consumed_at IS NULL AND revoked_at IS NULL");$q->execute([$id]);
    audit($db,(int)$staff['id'],'dealer.request_approved','user',(int)$request['user_id'],['request_id'=>$id,'dealer_id'=>$dealerId,'email_link_replaced_by_admin_approval'=>true]);
    approve_dealer_membership($db,$config,$membershipId,$staff);
}
function approve_dealer_membership(\PDO $db,array $config,int $id,array $staff): void {
    require_staff($staff,['admin','approver']);
    $q=$db->prepare("SELECT m.*,u.email,u.password_hash,u.email_verified_at,u.status AS user_status FROM sd_dealer_memberships m JOIN sd_users u ON u.id=m.user_id JOIN sd_dealer d ON d.id=m.dealer_id WHERE m.id=? AND d.status='active' FOR UPDATE");$q->execute([$id]);$membership=$q->fetch();
    if(!$membership||!$membership['email_verified_at']||$membership['user_status']==='suspended')throw new \InvalidArgumentException('Eine bestätigte E-Mail und eine aktive Firma sind erforderlich.');
    if($membership['status']==='approved')return;
    $q=$db->prepare("UPDATE sd_dealer_memberships SET status='approved',decided_at=UTC_TIMESTAMP(6),decided_by=? WHERE id=?");$q->execute([$staff['id'],$id]);
    $q=$db->prepare("UPDATE sd_dealer_access_requests SET status='approved' WHERE membership_id=?");$q->execute([$id]);
    $q=$db->prepare("UPDATE sd_users SET status='active' WHERE id=? AND login_realm='dealer' AND status='invited' AND email_verified_at IS NOT NULL AND password_hash IS NOT NULL");$q->execute([$membership['user_id']]);
    audit($db,(int)$staff['id'],'membership.decision','membership',$id,['from'=>$membership['status'],'to'=>'approved']);
    require_once __DIR__.'/newsletter-enrollment.php';
    enroll_newsletter($db,$membership['email'],'de','dealer-enrollment-2026-11-02','Automatische Aufnahme bei Freigabe eines Händlerzugangs. Bestehende Abmeldungen bleiben erhalten.');
    if(empty($membership['password_hash']))queue_dealer_password($db,$config,['id'=>$membership['user_id'],'email'=>$membership['email'],'password_hash'=>$membership['password_hash']]);
    else {
        $q=$db->prepare('SELECT language FROM sd_dealer_access_requests WHERE membership_id=?');$q->execute([$id]);$language=$q->fetchColumn()?:'de';$copy=dealer_request_messages($language);
        queue_mail($db,$config,'dealer_decision',$membership['email'],'SMARTDOCK: '.$copy[6],$copy[7]."\n\n".$config['origin'].($language==='de'?'':'/'.$language).'/haendlerbereich/','dealer-approved-'.$id.'-'.bin2hex(random_bytes(8)),(int)$membership['user_id']);
    }
}
function access_form(string $button,string $extra=''): string {return '<form method="post"><input type="hidden" name="csrf" value="'.access_escape($_SESSION['csrf']).'">'.$extra.'<button class="primary-button" style="background:#bceb02;border-color:#bceb02;color:#1d1d1b;white-space:normal">'.access_escape($button).'</button></form>';}
function access_token_page(array $config,string $action): never {
    $db=database($config);access_limit($config,'token-page');$method=$_SERVER['REQUEST_METHOD']??'GET';
    if(!in_array($method,['GET','POST'],true))access_html(405,'Nicht erlaubt','<p>Methode nicht erlaubt.</p>');
    if($method==='GET'&&isset($_GET['token'])) {
        $raw=$_GET['token'];if(!is_string($raw)||!preg_match('/\A[a-f0-9]{64}\z/D',$raw))access_html(403,'Ungültiger Link','<p>Bitte einen aktuellen Link anfordern.</p>');
        session_regenerate_id(true);$_SESSION['access-token-'.$action]=hash('sha256',$raw,true);
        header('Referrer-Policy: no-referrer');header('Location: /api/index.php?action='.$action,true,303);exit;
    }
    $hash=$_SESSION['access-token-'.$action]??'';
    $purpose=$action==='dealer-confirm'?['verify_email']:($action==='dealer-approve'?['approve_membership']:['set_password','reset_password']);
    $q=$db->prepare("SELECT t.*,u.email,u.email_normalized,u.status AS user_status,u.email_verified_at FROM sd_user_tokens t JOIN sd_users u ON u.id=t.user_id WHERE t.token_hash=? AND t.consumed_at IS NULL AND t.revoked_at IS NULL AND t.expires_at>UTC_TIMESTAMP(6)");$q->execute([$hash]);$token=$q->fetch();
    if(!$token||!in_array($token['purpose'],$purpose,true)||$token['user_status']==='suspended'||($action==='dealer-confirm'&&!$token['access_request_id']))access_html(403,'Link nicht gültig','<p>Der Link ist abgelaufen oder wurde bereits verwendet. Bitte einen neuen Link anfordern.</p>');
    $requestLanguage='de';if($action==='dealer-confirm'){$q=$db->prepare('SELECT language FROM sd_dealer_access_requests WHERE id=?');$q->execute([$token['access_request_id']]);$requestLanguage=$q->fetchColumn()?:'de';}
    $requestCopy=dealer_request_messages($requestLanguage);
    $staff=null;
    if($action==='dealer-approve') {
        $staff=current_user($db,$config);
        if(!$staff||!array_intersect($staff['roles']??[],['admin','approver']))access_html(403,'Anmeldung erforderlich','<p>Bitte mit deinem freigeschalteten Thitronik-Konto <a href="/admin/" target="_blank" rel="noopener">die Administration in einem neuen Tab öffnen und anmelden</a>. Kehre anschließend zu dieser Seite zurück und lade sie neu.</p>');
    }
    $error='';
    if($method==='POST') {
        if(($_SERVER['HTTP_ORIGIN']??'')!==$config['origin']||!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf']))access_html(403,'Anfrage nicht erlaubt','<p>Bitte die Seite neu öffnen.</p>');
        $password='';
        if($action==='dealer-password') {
            $password=$_POST['password']??'';$repeat=$_POST['repeat']??'';
            if(!is_string($password)||strlen($password)<12||strlen($password)>72||!is_string($repeat)||!hash_equals($password,$repeat))$error='<p role="alert">Bitte zweimal dasselbe Passwort mit 12 bis 72 Zeichen eingeben.</p>';
        }
        if($error==='') {
            $db->beginTransaction();
            try {
                $q=$db->prepare('SELECT * FROM sd_users WHERE id=? FOR UPDATE');$q->execute([$token['user_id']]);$owner=$q->fetch();
                $q=$db->prepare('SELECT * FROM sd_user_tokens WHERE id=? AND consumed_at IS NULL AND revoked_at IS NULL AND expires_at>UTC_TIMESTAMP(6) FOR UPDATE');$q->execute([$token['id']]);$fresh=$q->fetch();
                if(!$fresh||!$owner||$owner['status']==='suspended'||($action==='dealer-password'&&$owner['login_realm']!=='dealer')){$db->rollBack();access_html(403,'Link nicht gültig','<p>Bitte einen neuen Link anfordern.</p>');}
                if($action==='dealer-confirm')confirm_dealer_request($db,$config,$fresh,$owner);
                elseif($action==='dealer-approve') {
                    $q=$db->prepare("SELECT id FROM sd_dealer_memberships WHERE id=? AND status='pending' FOR UPDATE");$q->execute([$fresh['membership_id']]);
                    if(!$q->fetch()){$db->rollBack();access_html(409,'Bereits entschieden','<p>Diese Anfrage wurde bereits bearbeitet. Änderungen sind nur direkt in der Administration möglich.</p>');}
                    approve_dealer_membership($db,$config,(int)$fresh['membership_id'],$staff);
                }
                else {
                    $q=$db->prepare("SELECT m.id FROM sd_dealer_memberships m JOIN sd_dealer d ON d.id=m.dealer_id WHERE m.user_id=? AND m.status='approved' AND d.status='active' LIMIT 1");$q->execute([$owner['id']]);
                    $s=$db->prepare('SELECT user_id FROM sd_staff_roles WHERE user_id=? LIMIT 1');$s->execute([$owner['id']]);
                    if(!$q->fetch()||$s->fetch()||!$owner['email_verified_at']){$db->rollBack();access_html(403,'Kein Händlerzugang','<p>Bitte an SMARTDOCK wenden.</p>');}
                    $q=$db->prepare("UPDATE sd_users SET password_hash=?,password_set_at=UTC_TIMESTAMP(6),status='active' WHERE id=?");$q->execute([password_hash($password,PASSWORD_DEFAULT),$owner['id']]);
                    $q=$db->prepare('UPDATE sd_user_sessions SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND revoked_at IS NULL');$q->execute([$owner['id']]);
                    $q=$db->prepare("UPDATE sd_user_tokens SET revoked_at=UTC_TIMESTAMP(6) WHERE user_id=? AND purpose IN ('set_password','reset_password') AND id<>? AND consumed_at IS NULL");$q->execute([$owner['id'],$fresh['id']]);
                }
                $q=$db->prepare('UPDATE sd_user_tokens SET consumed_at=UTC_TIMESTAMP(6) WHERE id=?');$q->execute([$fresh['id']]);$db->commit();
                unset($_SESSION['access-token-'.$action]);session_regenerate_id(true);dispatch_mail($db,$config);
                $text=$action==='dealer-confirm'?'Deine E-Mail-Adresse ist bestätigt. Du erhältst in Kürze eine Antwort auf deine Zugangsanfrage.':($action==='dealer-approve'?'Der persönliche Mitarbeiterzugang ist freigegeben. Die Person erhält eine E-Mail zum Festlegen des Passworts.':'Dein Passwort wurde gespeichert. Du kannst dich jetzt im Händlerbereich anmelden.');
                if($action==='dealer-confirm')access_html(200,$requestCopy[3],'<p>'.access_escape($requestCopy[4]).'</p><p><a href="'.($requestLanguage==='de'?'':'/'.$requestLanguage).'/haendlerbereich/">'.access_escape($requestCopy[5]).'</a></p>',$requestLanguage);
                access_html(200,'Erfolgreich','<p>'.access_escape($text).'</p><p><a href="/haendlerbereich/">Zum Händlerbereich</a></p>');
            }catch(\Throwable $exception){if($db->inTransaction())$db->rollBack();throw $exception;}
        }
    }
    $title=$action==='dealer-confirm'?$requestCopy[0]:($action==='dealer-approve'?'Mitarbeiter freischalten':'Passwort festlegen');
    $extra=$action==='dealer-password'?'<label>Neues Passwort<input name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></label><label>Passwort wiederholen<input name="repeat" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>':'';
    access_html(200,$title,'<p>'.access_escape($token['email']).'</p>'.$error.access_form($title,$extra),$requestLanguage);
}
