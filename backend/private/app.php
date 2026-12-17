<?php
declare(strict_types=1);
namespace Smartdock;
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/staff-management.php';
require_once __DIR__ . '/newsletter.php';
require_once __DIR__ . '/dealer-profile.php';
require_once __DIR__ . '/dealer-company-changes.php';
require_once __DIR__ . '/dealer-geocoding.php';
require_once __DIR__ . '/analytics.php';

function reply(int $status, array $data): never {
    http_response_code($status);
    echo json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    exit;
}

function database(array $config): \PDO {
    $options = [
        \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
        \PDO::ATTR_EMULATE_PREPARES => false,
        \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
        \PDO::ATTR_STRINGIFY_FETCHES => false,
    ];
    if (!empty($config['database_ssl_ca'])) {
        if (!is_readable($config['database_ssl_ca'])) throw new \RuntimeException('Database CA unavailable.');
        $options[\PDO::MYSQL_ATTR_SSL_CA] = $config['database_ssl_ca'];
        $options[\PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
    } elseif (!str_starts_with($config['dsn'], 'mysql:host=127.0.0.1;')) {
        throw new \RuntimeException('Verified database TLS required.');
    }
    $db = new \PDO($config['dsn'], $config['database_user'], $config['database_password'], $options);
    $db->exec("SET time_zone = '+00:00'");
    return $db;
}

function run(array $config): never {
    $origin = 'https://' . ($_SERVER['HTTP_HOST'] ?? '');
    if (($_SERVER['HTTPS'] ?? '') !== 'on' || $origin !== $config['origin']) reply(403, ['error' => 'Zugriff nicht erlaubt.']);
    if (strlen($config['rate_key'] ?? '') < 64 || empty($config['dummy_password_hash'])) {
        reply(503, ['error' => 'Die Anmeldung ist noch nicht eingerichtet.']);
    }
    if (!is_dir($config['session_directory']) || !is_writable($config['session_directory'])) throw new \RuntimeException('Session directory unavailable.');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', '28800');
    session_save_path($config['session_directory']);
    $action = (string)($_GET['action'] ?? 'session');
    $dealerPortal=($_GET['portal']??'')==='dealer'||in_array($action,['dealer-invitation','dealer-password','dealer-confirm'],true);
    $testEnvironment=parse_url($config['origin'],PHP_URL_HOST)==='test.smartdock.de';
    session_name($dealerPortal?($testEnvironment?'__Host-smartdock_dealer_test':'__Host-smartdock_dealer'):($testEnvironment?'__Host-smartdock_test':'__Host-smartdock'));
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
    if (!session_start()) throw new \RuntimeException('Session unavailable.');
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    require_once __DIR__.'/dealer-access.php';
    require_once __DIR__.'/dealer-invitations.php';
    if($action==='dealer-invitation')dealer_invitation_page($config);
    require_once __DIR__.'/public-forms.php';
    if($action==='staff-invitation')staff_invitation_page($config);
    if(in_array($action,['newsletter-confirm','newsletter-unsubscribe'],true))newsletter_page($config,$action);
    if(in_array($action,['dealer-confirm','dealer-password','dealer-approve'],true))access_token_page($config,$action);
    if (in_array($action,['bootstrap','activate-admin'],true)) {
        require_once __DIR__ . '/bootstrap.php';
        if($action==='activate-admin'){require_once __DIR__.'/staff-activation.php';staff_activation_request($config);}
        bootstrap_request($config);
    }
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $read = in_array($action, ['session', 'admin', 'analytics', 'dealer','dealer-profile','finder','newsletter-admin','dealer-download'], true);
    if (($read && $method !== 'GET') || (!$read && $method !== 'POST')) reply(405, ['error' => 'Methode nicht erlaubt.']);
    $data = [];
    if (!$read) {
        if (($_SERVER['HTTP_ORIGIN'] ?? '') !== $config['origin']
            || !hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) reply(403, ['error' => 'Anfrage nicht erlaubt.']);
        if ($action === 'newsletter-upload') {
            if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 5300000) reply(413, ['error'=>'Das Bild darf höchstens 5 MB groß sein.']);
            if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'multipart/form-data') reply(415, ['error'=>'Bilddatei erforderlich.']);
        } else {
        if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 16384) reply(413, ['error' => 'Anfrage zu groß.']);
        if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') reply(415, ['error' => 'JSON erforderlich.']);
        $raw = file_get_contents('php://input', false, null, 0, 16385);
        if ($raw === false || strlen($raw) > 16384) reply(413, ['error' => 'Anfrage zu groß.']);
        try { $data = json_decode($raw, false, 16, JSON_THROW_ON_ERROR); }
        catch (\JsonException) { reply(400, ['error' => 'Ungültige Anfrage.']); }
        if (!$data instanceof \stdClass) reply(400, ['error' => 'Ungültige Anfrage.']);
        $data = (array)$data;
        }
    }
    $db = database($config);
    $user = current_user($db, $config);
    if ($action === 'analytics-event') {
        if($user)reply(202,['ok'=>true]); // Authenticated staff/dealer traffic is excluded.
        analytics_event($config,$data);
    }
    if ($action === 'session') {$_SESSION['public_form_started']??=time();reply(200, ['csrf' => $_SESSION['csrf'], 'user' => $user ? public_user($user) : null]);}
    if ($action === 'login') login($db, $config, $data, $dealerPortal);
    if ($action === 'dealer-request') dealer_request($db,$config,$data);
    if ($action === 'password-request') dealer_password_request($db,$config,$data);
    if ($action === 'newsletter-request') newsletter_request($db,$config,$data);
    if ($action === 'contact-request') public_inquiry($db,$config,$data,'contact');
    if ($action === 'configuration-request') public_inquiry($db,$config,$data,'configuration');
    if ($action === 'finder') {
        $rows=$db->query("SELECT id,company_name,name_de,name_en,name_fr,original_address,street,house_number,postal_code,city,country_code,original_country,public_email,public_phone,website,website_secondary,latitude,longitude FROM sd_dealer WHERE status='active' AND finder_status='approved' AND latitude IS NOT NULL AND longitude IS NOT NULL ORDER BY company_name")->fetchAll();
        reply(200,['dealers'=>$rows]);
    }
    if ($action === 'logout') {
        if (isset($_SESSION['auth_id'])) {
            $q = $db->prepare('UPDATE sd_user_sessions SET revoked_at=UTC_TIMESTAMP(6) WHERE id=?'); $q->execute([$_SESSION['auth_id']]);
        }
        $_SESSION = []; session_destroy();
        setcookie(session_name(), '', ['expires' => time()-3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
        reply(200, ['ok' => true]);
    }
    if (!$user) reply(401, ['error' => 'Bitte anmelden.']);
    if (in_array($action,['dealer-download','dealer-download-accept'],true)) {
        require_once __DIR__.'/dealer-downloads.php';
        dealer_download($db,$user,$dealerPortal,$action,$data);
    }
    if ($action === 'dealer') {
        if(!$dealerPortal)reply(403,['error'=>'Bitte separat im Händlerbereich anmelden.']);
        $q=$db->prepare("SELECT d.id,d.company_name,(d.source_system IS NULL OR d.source_system<>'smartdock-internal') AS can_invite FROM sd_dealer_memberships m JOIN sd_dealer d ON d.id=m.dealer_id WHERE m.user_id=? AND m.status='approved' AND d.status='active'");
        $q->execute([$user['id']]); $companies=$q->fetchAll();
        if (!$companies) reply(403, ['error'=>'Kein freigeschalteter Händlerzugang.']);
        reply(200, ['companies'=>$companies]);
    }
    if(in_array($action,['dealer-profile','dealer-profile-save','dealer-company-save'],true)) {
        if(!$dealerPortal)reply(403,['error'=>'Bitte separat im Händlerbereich anmelden.']);
        dealer_profile_route($db,$user,$action,$data,$config);
    }
    if($action==='dealer-employee-invite')dealer_employee_invite($db,$config,$user,$data);
    require_staff($user);
    if($action==='analytics-refresh'){
        $force=($data['force']??false)===true;
        if($force&&!rate_limit($config['state_directory'],'analytics-refresh-'.(int)$user['id'],time(),4))reply(429,['error'=>'Bitte einige Minuten warten. Es sind höchstens vier manuelle Aktualisierungen in 15 Minuten möglich.']);
        analytics_refresh($config,$force);reply(200,analytics_snapshot($config));
    }
    if($action==='analytics')reply(200,analytics_snapshot($config));
    if(in_array($action,['newsletter-import','newsletter-subscriber-status','newsletter-upload','newsletter-admin','newsletter-save','newsletter-preview','newsletter-test','newsletter-send'],true))newsletter_route($db,$config,$user,$action,$data);
    if ($action === 'admin') {
        reply(200, [
            'user'=>public_user($user),
            'staffManagement'=>staff_management_snapshot($db,$config,$user),
            'dealers'=>array_map(__NAMESPACE__.'\\dealer_address_fields',$db->query('SELECT id,source_system,source_id,dealer_number,company_name,original_address,street,house_number,postal_code,city,country_code,public_email,public_phone,website,latitude,longitude,status,finder_status FROM sd_dealer ORDER BY company_name')->fetchAll()),
            'companyChanges'=>dealer_company_changes($db),
            'memberships'=>$db->query('SELECT m.id,m.dealer_id,m.user_id,m.status,m.position,m.phone,u.first_name,u.last_name,u.email,u.status AS user_status FROM sd_dealer_memberships m JOIN sd_users u ON u.id=m.user_id ORDER BY m.requested_at DESC')->fetchAll(),
            'extraInvitations'=>$db->query("SELECT i.id,i.email,i.expires_at,o.status AS mail_status FROM sd_dealer_invitations i JOIN sd_dealer d ON d.id=i.dealer_id LEFT JOIN sd_mail_outbox o ON o.deduplication_key=CONCAT('dealer-invitation-',i.id) WHERE d.source_system='smartdock-internal' AND d.source_id='extra-access' AND i.consumed_at IS NULL AND i.revoked_at IS NULL ORDER BY i.created_at DESC")->fetchAll(),
            'requests'=>$db->query("SELECT r.*,u.email FROM sd_dealer_access_requests r JOIN sd_users u ON u.id=r.user_id ORDER BY r.created_at DESC")->fetchAll(),
            'mailStatus'=>$db->query('SELECT status,COUNT(*) AS count FROM sd_mail_outbox GROUP BY status')->fetchAll(),
            'configurations'=>$db->query('SELECT id,public_reference,contact_name,email,company,phone,selection_json,price_snapshot_json,status,created_at FROM sd_configuration_requests ORDER BY created_at DESC LIMIT 100')->fetchAll(),
            'newsletterSubscribers'=>$db->query("SELECT id,email,status,created_at,confirmed_at FROM sd_newsletter_subscribers WHERE status IN ('pending','confirmed') ORDER BY created_at DESC")->fetchAll(),
            'newsletterStatus'=>$db->query("SELECT status,COUNT(*) AS count FROM sd_newsletter_subscribers WHERE status IN ('pending','confirmed') GROUP BY status")->fetchAll(),
        ]);
    }
    if($action==='dealer-company-change-decision')dealer_company_change_decision($db,$config,$user,$data);
    if($action==='staff-invite'){staff_invite($db,$config,$user,$data);}
    if($action==='staff-delete'){staff_delete($db,$config,$user,$data);}
    if($action==='staff-revoke'){staff_revoke($db,$config,$user,$data);}
    if($action==='dealer-request-approve') {
        require_staff($user,['admin','approver']);
        $id=filter_var($data['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if(!$id)reply(400,['error'=>'Händleranfrage fehlt.']);
        $db->beginTransaction();
        try{approve_dealer_request($db,$config,$id,$user);$db->commit();}
        catch(\InvalidArgumentException $error){if($db->inTransaction())$db->rollBack();reply(400,['error'=>$error->getMessage()]);}
        catch(\Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
        $geocoding=geocode_request_dealer($db,$config,$id,(int)$user['id']);
        dispatch_mail($db,$config);reply(200,['ok'=>true,'geocoding'=>$geocoding]);
    }
    if($action==='dealer-request-number') {
        require_staff($user,['admin','approver']);
        $id=filter_var($data['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        try{$number=access_field($data,'dealer_number',100,true);}catch(\InvalidArgumentException){reply(400,['error'=>'Bitte eine Händlernummer mit maximal 100 Zeichen eingeben.']);}
        if(!$id)reply(400,['error'=>'Händleranfrage fehlt.']);
        $db->beginTransaction();
        try{
            $q=$db->prepare('SELECT user_id,status,dealer_number FROM sd_dealer_access_requests WHERE id=? FOR UPDATE');$q->execute([$id]);$old=$q->fetch();
            if(!$old||!in_array($old['status'],['pending','email_pending','approved'],true)){$db->rollBack();reply(409,['error'=>'Diese Händleranfrage kann nicht mehr bearbeitet werden.']);}
            $q=$db->prepare('UPDATE sd_dealer_access_requests SET dealer_number=? WHERE id=?');$q->execute([$number,$id]);
            audit($db,(int)$user['id'],'dealer.request_number_updated','user',(int)$old['user_id'],['request_id'=>$id,'before'=>$old['dealer_number'],'after'=>$number]);$db->commit();
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        reply(200,['ok'=>true]);
    }
    if($action==='dealer-confirmation-resend'){dealer_confirmation_reminder($db,$config,$user,$data);}
    if($action==='configuration-delete') {
        require_staff($user,['admin']);
        try{$deleted=delete_configuration_requests($db,(int)$user['id'],$data['requests']??null);}
        catch(\InvalidArgumentException $e){reply(400,['error'=>$e->getMessage()]);}
        catch(\DomainException $e){reply(409,['error'=>$e->getMessage()]);}
        reply(200,['ok'=>true,'deleted'=>$deleted]);
    }
    if($action==='configuration-status') {
        require_staff($user,['admin','approver']);
        $id=filter_var($data['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$status=$data['status']??'';
        if(!$id||!in_array($status,['new','completed'],true))reply(400,['error'=>'Ungültiger Status.']);
        $q=$db->prepare('UPDATE sd_configuration_requests SET status=? WHERE id=?');$q->execute([$status,$id]);reply(200,['ok'=>true]);
    }
    if($action==='extra-access-invite') {
        require_staff($user,['admin']);
        try{$email=normalized_email(access_field($data,'email',254));$db->beginTransaction();$id=independent_access_container($db);$invitationId=queue_dealer_invitation($db,$config,$id,$email,(int)$user['id']);audit($db,(int)$user['id'],'access.invited','dealer',$id,[]);$db->commit();}
        catch(\InvalidArgumentException $e){if($db->inTransaction())$db->rollBack();reply(400,['error'=>$e->getMessage()]);}
        catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        dispatch_mail($db,$config);$q=$db->prepare('SELECT status FROM sd_mail_outbox WHERE deduplication_key=?');$q->execute(['dealer-invitation-'.$invitationId]);reply(200,['ok'=>true,'mailStatus'=>$q->fetchColumn()]);
    }
    if($action==='dealer-invite') {
        require_staff($user,['admin','approver']);
        $id=(int)($data['id']??0);$q=$db->prepare("SELECT id FROM sd_dealer WHERE id=? AND status='active'");$q->execute([$id]);if(!$q->fetch())reply(404,['error'=>'Firma nicht gefunden.']);
        try{$email=normalized_email(access_field($data,'email',254));$db->beginTransaction();queue_dealer_invitation($db,$config,$id,$email,(int)$user['id']);$db->commit();}catch(\InvalidArgumentException $e){if($db->inTransaction())$db->rollBack();reply(400,['error'=>$e->getMessage()]);}catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        dispatch_mail($db,$config);reply(200,['ok'=>true]);
    }
    if(in_array($action,['dealer-update','dealer-create'],true)) {
        require_staff($user,['admin','approver']);
        $id=filter_var($data['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id&&$action!=='dealer-create')reply(400,['error'=>'Firma fehlt.']);
        try {
            $v=[];foreach(['company_name'=>254,'dealer_number'=>100,'original_address'=>2000,'street'=>200,'house_number'=>50,'postal_code'=>32,'city'=>200,'country_code'=>2,'public_email'=>254,'public_phone'=>100,'website'=>2048] as $key=>$max)$v[$key]=access_field($data,$key,$max,in_array($key,['company_name','country_code'],true));
            $v['country_code']=strtoupper($v['country_code']);
            $addressParts=[$v['street'],$v['house_number'],$v['postal_code'],$v['city']];
            if(count(array_filter($addressParts,fn($part)=>$part!==''))>0&&in_array('',$addressParts,true))throw new \InvalidArgumentException();
            $v['original_address']=dealer_address_text($v);if(!preg_match('/\A[A-Z]{2}\z/D',$v['country_code']))throw new \InvalidArgumentException();
            if($v['public_email']!=='')$v['public_email']=normalized_email($v['public_email']);
            if($v['website']!==''&&(!filter_var($v['website'],FILTER_VALIDATE_URL)||!in_array(strtolower(parse_url($v['website'],PHP_URL_SCHEME)??''),['http','https'],true)))throw new \InvalidArgumentException();
            $lat=$data['latitude']??'';$lng=$data['longitude']??'';
            if($lat===''&&$lng===''){$lat=null;$lng=null;}elseif(!is_numeric($lat)||!is_numeric($lng)||abs((float)$lat)>90||abs((float)$lng)>180)throw new \InvalidArgumentException();
        }catch(\InvalidArgumentException){reply(400,['error'=>'Bitte Firmenname, vollständige Anschrift (Straße, Hausnummer, PLZ, Stadt), Ländercode, öffentliche Kontakte und Koordinaten prüfen.']);}
        $addressCheck=geocode_lookup($config,geocode_address($v));$v=geocode_apply_spelling($v,$addressCheck);
        if($action==='dealer-create') {
            try{$inviteEmail=normalized_email(access_field($data,'invite_email',254));}catch(\InvalidArgumentException){reply(400,['error'=>'Bitte die E-Mail-Adresse für die Einladung eingeben.']);}
            $db->beginTransaction();
            try{$q=$db->prepare('INSERT INTO sd_dealer(company_name,dealer_number,original_address,street,house_number,postal_code,city,country_code,public_email,public_phone,website,latitude,longitude) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)');$q->execute([...array_values($v),$lat,$lng]);$id=(int)$db->lastInsertId();queue_dealer_invitation($db,$config,$id,$inviteEmail,(int)$user['id']);audit($db,(int)$user['id'],'dealer.created','dealer',$id,[]);$db->commit();}
            catch(\InvalidArgumentException $e){if($db->inTransaction())$db->rollBack();reply(409,['error'=>$e->getMessage()]);}
            catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
            $geocoding=geocode_dealer($db,$config,$id,(int)$user['id']);dispatch_mail($db,$config);reply(200,['ok'=>true,'geocoding'=>$geocoding,'address_match'=>$addressCheck['address_match']??null]);
        }
        $db->beginTransaction();
        try {
            $q=$db->prepare('SELECT * FROM sd_dealer WHERE id=? FOR UPDATE');$q->execute([$id]);$existing=$q->fetch();if(!$existing){$db->rollBack();reply(404,['error'=>'Firma nicht gefunden.']);}
            if(!array_key_exists('latitude',$data)&&!array_key_exists('longitude',$data)){$lat=$existing['latitude'];$lng=$existing['longitude'];}
            if($v['original_address']==='')$v['original_address']=$existing['original_address'];
            if(!array_key_exists('dealer_number',$data))$v['dealer_number']=$existing['dealer_number'];
            $oldAddress=geocode_address($existing);$moved=!geocode_same_location(geocode_address($v),$oldAddress);
            if($moved&&$lat!==null&&$lng!==null&&(float)$lat===(float)$existing['latitude']&&(float)$lng===(float)$existing['longitude']){$lat=null;$lng=null;}
            $coordinatesChanged=($lat===null)!==($existing['latitude']===null)||($lng===null)!==($existing['longitude']===null)||($lat!==null&&abs((float)$lat-(float)$existing['latitude'])>0.000001)||($lng!==null&&abs((float)$lng-(float)$existing['longitude'])>0.000001);
            if($moved||$coordinatesChanged){$q=$db->prepare("UPDATE sd_dealer SET finder_status=IF(finder_status='approved','pending',finder_status) WHERE id=?");$q->execute([$id]);}
            $q=$db->prepare('UPDATE sd_dealer SET company_name=?,dealer_number=?,original_address=?,street=?,house_number=?,postal_code=?,city=?,country_code=?,public_email=?,public_phone=?,website=?,latitude=?,longitude=? WHERE id=?');
            $q->execute([...array_values($v),$lat,$lng,$id]);audit($db,(int)$user['id'],'dealer.updated','dealer',$id,['fields'=>array_keys($v)]);$db->commit();
        }catch(\Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
        $geocoding=geocode_dealer($db,$config,$id,(int)$user['id']);reply(200,['ok'=>true,'geocoding'=>$geocoding,'address_match'=>$addressCheck['address_match']??null]);
    }
    if(in_array($action,['dealer-delete','dealer-restore'],true)) {
        require_staff($user,['admin','approver']);
        $id=filter_var($data['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if(!$id)reply(400,['error'=>'Firma fehlt.']);
        $db->beginTransaction();
        try{
            $q=$db->prepare('SELECT * FROM sd_dealer WHERE id=? FOR UPDATE');$q->execute([$id]);$company=$q->fetch();
            if(!$company||$company['source_system']==='smartdock-internal'){$db->rollBack();reply(404,['error'=>'Firma nicht gefunden.']);}
            if($action==='dealer-delete'){
                $q=$db->prepare("UPDATE sd_dealer_memberships SET status='suspended',decided_at=UTC_TIMESTAMP(6),decided_by=? WHERE dealer_id=?");$q->execute([$user['id'],$id]);
                $q=$db->prepare("UPDATE sd_dealer_invitations SET revoked_at=UTC_TIMESTAMP(6) WHERE dealer_id=? AND consumed_at IS NULL AND revoked_at IS NULL");$q->execute([$id]);
                $q=$db->prepare("UPDATE sd_user_tokens SET revoked_at=UTC_TIMESTAMP(6) WHERE membership_id IN (SELECT id FROM sd_dealer_memberships WHERE dealer_id=?) AND consumed_at IS NULL AND revoked_at IS NULL");$q->execute([$id]);
                $q=$db->prepare("UPDATE sd_dealer SET status='archived',finder_status='suspended' WHERE id=?");$q->execute([$id]);
            }else{
                $q=$db->prepare("UPDATE sd_dealer SET status='active',finder_status='unlisted' WHERE id=?");$q->execute([$id]);
            }
            audit($db,(int)$user['id'],$action==='dealer-delete'?'dealer.deleted':'dealer.restored','dealer',$id,[]);$db->commit();
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        reply(200,['ok'=>true]);
    }
    if($action==='dealer-request-company') {
        require_staff($user,['admin','approver']);
        $id=filter_var($data['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if(!$id)reply(400,['error'=>'Anfrage fehlt.']);
        $db->beginTransaction();
        try{
            $q=$db->prepare("SELECT r.*,u.email,m.dealer_id,m.status AS member_status,d.source_system FROM sd_dealer_access_requests r JOIN sd_users u ON u.id=r.user_id JOIN sd_dealer_memberships m ON m.id=r.membership_id JOIN sd_dealer d ON d.id=m.dealer_id WHERE r.id=? AND u.login_realm='dealer' FOR UPDATE");$q->execute([$id]);$r=$q->fetch();
            if(!$r||$r['status']!=='approved'||$r['member_status']!=='approved'||$r['source_system']!=='smartdock-internal'||trim($r['company_name'])===''){$db->rollBack();reply(409,['error'=>'Nur bereits freigegebene weitere Zugänge mit Firmenanfrage können übernommen werden.']);}
            $dealerId=dealer_company_for_request($db,$r);
            $q=$db->prepare('UPDATE sd_dealer_memberships SET dealer_id=? WHERE id=?');$q->execute([$dealerId,$r['membership_id']]);
            audit($db,(int)$user['id'],'dealer.request_company_repaired','membership',(int)$r['membership_id'],['dealer_id'=>$dealerId]);$db->commit();
        }catch(\InvalidArgumentException $e){if($db->inTransaction())$db->rollBack();reply(400,['error'=>$e->getMessage()]);}
        catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        $geocoding=geocode_request_dealer($db,$config,$id,(int)$user['id']);reply(200,['ok'=>true,'geocoding'=>$geocoding]);
    }
    if($action==='membership-delete') {
        require_staff($user,['admin','approver']);
        $id=filter_var($data['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if(!$id)reply(400,['error'=>'Zugang fehlt.']);
        $db->beginTransaction();
        try {
            $q=$db->prepare('SELECT m.id,m.status,u.email_normalized FROM sd_dealer_memberships m JOIN sd_users u ON u.id=m.user_id WHERE m.id=? FOR UPDATE');$q->execute([$id]);$target=$q->fetch();
            if(!$target){$db->rollBack();reply(404,['error'=>'Zugang nicht gefunden.']);}
            if(!access_can_delete($target['status'])){$db->rollBack();reply(409,['error'=>'Nur zuvor gesperrte Händlerzugänge dürfen gelöscht werden. Adminzugänge bleiben unverändert.']);}
            $q=$db->prepare("UPDATE sd_mail_outbox SET status='cancelled' WHERE status IN ('queued','failed') AND user_token_id IN (SELECT id FROM sd_user_tokens WHERE membership_id=?)");$q->execute([$id]);
            // Delete only this company access, not other memberships or the firm.
            $q=$db->prepare("DELETE FROM sd_dealer_memberships WHERE id=? AND status='suspended'");$q->execute([$id]);
            audit($db,(int)$user['id'],'membership.deleted','membership',$id,[]);$db->commit();
        }catch(\Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
        reply(200,['ok'=>true]);
    }
    if ($action === 'membership-decision') {
        require_staff($user, ['admin','approver']);
        $id=filter_var($data['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $decision=$data['status'] ?? '';
        if (!$id || !in_array($decision,['approved','rejected','suspended'],true)) reply(400,['error'=>'Ungültige Freigabe.']);
        $db->beginTransaction();
        try {
            if($decision==='approved') {
                approve_dealer_membership($db,$config,$id,$user);$db->commit();dispatch_mail($db,$config);reply(200,['ok'=>true]);
            }
            $q=$db->prepare('SELECT id,status FROM sd_dealer_memberships WHERE id=? FOR UPDATE'); $q->execute([$id]); $old=$q->fetch();
            if (!$old) { $db->rollBack(); reply(404,['error'=>'Zuordnung nicht gefunden.']); }
            $q=$db->prepare('UPDATE sd_dealer_memberships SET status=?,decided_at=UTC_TIMESTAMP(6),decided_by=? WHERE id=?');$q->execute([$decision,$user['id'],$id]);
            $q=$db->prepare("UPDATE sd_dealer_access_requests SET status='rejected' WHERE membership_id=?");$q->execute([$id]);
            audit($db,$user['id'],'membership.decision','membership',$id,['from'=>$old['status'],'to'=>$decision]); $db->commit();
        } catch (\Throwable $error) { if($db->inTransaction())$db->rollBack();throw $error; }
        reply(200,['ok'=>true]);
    }
    if($action==='membership-company') {
        require_staff($user,['admin','approver']);
        $id=filter_var($data['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$dealerId=filter_var($data['dealer_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if(!$id||!$dealerId)reply(400,['error'=>'Bitte eine Firma auswählen.']);
        $db->beginTransaction();
        try {
            $q=$db->prepare("SELECT id,dealer_id,user_id FROM sd_dealer_memberships WHERE id=? FOR UPDATE");$q->execute([$id]);$old=$q->fetch();
            $q=$db->prepare("SELECT id FROM sd_dealer WHERE id=? AND status='active'");$q->execute([$dealerId]);
            if(!$old||!$q->fetch()){$db->rollBack();reply(400,['error'=>'Der Zugang muss vorhanden und die gewählte Firma aktiv sein.']);}
            if((int)$old['dealer_id']===$dealerId){$db->rollBack();reply(200,['ok'=>true]);}
            $q=$db->prepare('SELECT id FROM sd_dealer_memberships WHERE dealer_id=? AND user_id=?');$q->execute([$dealerId,$old['user_id']]);if($q->fetch()){$db->rollBack();reply(409,['error'=>'Dieser Mitarbeiter ist der Firma bereits zugeordnet.']);}
            $q=$db->prepare("UPDATE sd_dealer_memberships SET dealer_id=?,status='pending',decided_at=NULL,decided_by=NULL WHERE id=?");$q->execute([$dealerId,$id]);
            $q=$db->prepare("UPDATE sd_user_tokens SET revoked_at=UTC_TIMESTAMP(6) WHERE membership_id=? AND consumed_at IS NULL AND revoked_at IS NULL");$q->execute([$id]);
            audit($db,(int)$user['id'],'membership.company','membership',$id,['from'=>$old['dealer_id'],'to'=>$dealerId]);$db->commit();
        }catch(\Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
        reply(200,['ok'=>true]);
    }
    if($action==='mail-retry') {require_staff($user,['admin']);dispatch_mail($db,$config);reply(200,['ok'=>true]);}
    if($action==='dealer-address-apply') {
        require_staff($user,['admin','approver']);
        $id=(int)($data['id']??0);$token=is_string($data['token']??null)?$data['token']:'';$proposal=$_SESSION['dealer_address_proposals'][$token]??null;
        if(!$proposal||$proposal['dealer_id']!==$id||$proposal['expires']<time())reply(409,['error'=>'Bitte die Anschrift erneut abgleichen. Der Vorschlag ist abgelaufen.']);
        $db->beginTransaction();try{
            $q=$db->prepare("SELECT * FROM sd_dealer WHERE id=? AND status='active' FOR UPDATE");$q->execute([$id]);$old=$q->fetch();
            if(!$old||geocode_address($old)!==$proposal['address']){$db->rollBack();reply(409,['error'=>'Die Anschrift wurde inzwischen geändert. Bitte erneut abgleichen.']);}
            $v=$proposal['fields'];$v['original_address']=dealer_address_text($v);
            $q=$db->prepare('UPDATE sd_dealer SET street=?,house_number=?,postal_code=?,city=?,country_code=?,original_address=? WHERE id=?');$q->execute([$v['street'],$v['house_number'],$v['postal_code'],$v['city'],$v['country_code'],$v['original_address'],$id]);
            audit($db,(int)$user['id'],'dealer.address_confirmed','dealer',$id,[]);$db->commit();unset($_SESSION['dealer_address_proposals'][$token]);
        }catch(\Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
        reply(200,['ok'=>true,'address'=>$v]);
    }
    if($action==='dealer-coordinates') {
        require_staff($user,['admin','approver']);
        $id=filter_var($data['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $lat=$data['latitude']??'';$lng=$data['longitude']??'';
        if(!$id||!is_numeric($lat)||!is_numeric($lng)||!is_finite((float)$lat)||!is_finite((float)$lng)||abs((float)$lat)>90||abs((float)$lng)>180)reply(400,['error'=>'Bitte gültigen Breitengrad (−90 bis 90) und Längengrad (−180 bis 180) eingeben.']);
        $db->beginTransaction();
        try{
            $q=$db->prepare("SELECT * FROM sd_dealer WHERE id=? AND status='active' FOR UPDATE");$q->execute([$id]);$old=$q->fetch();
            if(!$old||$old['source_system']==='smartdock-internal'){$db->rollBack();reply(404,['error'=>'Firma nicht gefunden.']);}
            $addressUpdated=false;$addressToken=is_string($data['address_token']??null)?$data['address_token']:'';
            if($addressToken!==''){
                $proposal=$_SESSION['dealer_address_proposals'][$addressToken]??null;
                if(!$proposal||$proposal['dealer_id']!==$id||$proposal['expires']<time()||($proposal['status']??'')!=='normalized'||geocode_address($old)!==$proposal['address']){$db->rollBack();reply(409,['error'=>'Bitte die Anschrift erneut abgleichen. Der Vorschlag ist abgelaufen oder die Adresse wurde geändert.']);}
                $v=$proposal['fields'];$q=$db->prepare('UPDATE sd_dealer SET street=?,house_number=?,postal_code=?,city=?,country_code=?,original_address=? WHERE id=?');$q->execute([$v['street'],$v['house_number'],$v['postal_code'],$v['city'],$v['country_code'],dealer_address_text($v),$id]);
                audit($db,(int)$user['id'],'dealer.address_normalized','dealer',$id,[]);$addressUpdated=true;
            }
            $changed=$old['latitude']===null||$old['longitude']===null||abs((float)$old['latitude']-(float)$lat)>0.000001||abs((float)$old['longitude']-(float)$lng)>0.000001;
            $q=$db->prepare("UPDATE sd_dealer SET latitude=?,longitude=?,finder_status=IF(? AND finder_status='approved','pending',finder_status) WHERE id=?");$q->execute([$lat,$lng,(int)$changed,$id]);
            audit($db,(int)$user['id'],'dealer.coordinates','dealer',$id,[]);$db->commit();if($addressUpdated)unset($_SESSION['dealer_address_proposals'][$addressToken]);
        }catch(\Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
        reply(200,['ok'=>true,'addressUpdated'=>$addressUpdated]);
    }
    if($action==='dealer-geocode') {
        require_staff($user,['admin','approver']);
        $id=filter_var($data['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id)reply(400,['error'=>'Firma fehlt.']);
        $result=geocode_dealer_preview($db,$config,$id);reply(200,['ok'=>true,'geocoding'=>$result]);
    }
    if ($action === 'finder-decision') {
        require_staff($user,['admin','approver']);
        $id=filter_var($data['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$status=$data['status'] ?? '';
        if (!$id || !in_array($status,['approved','unlisted','suspended'],true)) reply(400,['error'=>'Ungültige Kartenfreigabe.']);
        $db->beginTransaction();
        try {
            $q=$db->prepare('SELECT id,finder_status,source_system,status,latitude,longitude FROM sd_dealer WHERE id=? FOR UPDATE');$q->execute([$id]);$old=$q->fetch();
            if (!$old) {$db->rollBack();reply(404,['error'=>'Firma nicht gefunden.']);}
            if($old['source_system']==='smartdock-internal'){$db->rollBack();reply(409,['error'=>'Weitere Zugänge können nicht im Händlerfinder veröffentlicht werden.']);}
            if($old['status']!=='active'||($status==='approved'&&($old['latitude']===null||$old['longitude']===null))){$db->rollBack();reply(409,['error'=>'Vor der Händlerfinder-Freigabe bitte gültige Koordinaten ermitteln oder eintragen.']);}
            $q=$db->prepare("UPDATE sd_dealer SET finder_status=?,finder_approved_at=CASE WHEN ?='approved' THEN UTC_TIMESTAMP(6) ELSE NULL END,finder_approved_by=CASE WHEN ?='approved' THEN ? ELSE NULL END WHERE id=?");
            $q->execute([$status,$status,$status,$user['id'],$id]);audit($db,$user['id'],'dealer.finder','dealer',$id,['from'=>$old['finder_status'],'to'=>$status]);$db->commit();
        }catch(\Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
        reply(200,['ok'=>true]);
    }
    reply(404,['error'=>'Nicht gefunden.']);
}

function staff_mail_verified(\PDO $db,array $user): bool {
    $q=$db->prepare("SELECT id FROM sd_admin_audit_events WHERE action='staff.email_verified' AND target_type='user' AND target_id=? AND JSON_UNQUOTE(JSON_EXTRACT(details_json,'$.email_hash'))=? LIMIT 1");
    $q->execute([$user['id'],hash('sha256',$user['email_normalized'])]);
    return !empty($user['email_verified_at']) && (bool)$q->fetchColumn();
}

function current_user(\PDO $db,array $config): ?array {
    if (empty($_SESSION['auth_id']) || empty($_SESSION['proof'])) return null;
    $q=$db->prepare('SELECT s.id AS session_id,s.staff_mfa_verified_at,u.* FROM sd_user_sessions s JOIN sd_users u ON u.id=s.user_id WHERE s.id=? AND s.session_hash=? AND s.csrf_hash=? AND s.revoked_at IS NULL AND s.expires_at>UTC_TIMESTAMP(6) AND s.last_seen_at>DATE_SUB(UTC_TIMESTAMP(6),INTERVAL 30 MINUTE)');
    $q->execute([$_SESSION['auth_id'],hash('sha256',$_SESSION['proof'],true),hash('sha256',$_SESSION['csrf'],true)]);$user=$q->fetch();
    $realm=in_array(session_name(),['__Host-smartdock_dealer_test','__Host-smartdock_dealer'],true)?'dealer':'staff';
    if (!$user || $user['login_realm']!==$realm || !active_user($user)) { unset($_SESSION['auth_id'],$_SESSION['proof']);return null; }
    $user['roles']=[];
    if ($realm==='staff' && staff_address_authorized($db,$config,$user) && staff_mail_verified($db,$user) && !empty($user['staff_mfa_verified_at']) && staff_secret($config,$user['email_normalized']) !== '') {
        $q=$db->prepare('SELECT role FROM sd_staff_roles WHERE user_id=? AND revoked_at IS NULL');$q->execute([$user['id']]);$user['roles']=$q->fetchAll(\PDO::FETCH_COLUMN);
    }
    $q=$db->prepare('UPDATE sd_user_sessions SET last_seen_at=UTC_TIMESTAMP(6) WHERE id=?');$q->execute([$user['session_id']]);
    return $user;
}

function login(\PDO $db,array $config,array $data,bool $dealerPortal=false): never {
    if (!is_string($data['email'] ?? null) || !is_string($data['password'] ?? null) || strlen($data['password'])>1024 || !is_string($data['otp'] ?? '')) reply(400,['error'=>'Ungültige Anmeldung.']);
    try {$email=normalized_email($data['email']);}catch(\InvalidArgumentException){$email='invalid';}
    $key=hash_hmac('sha256',$email,$config['rate_key']);$ip=hash_hmac('sha256',$_SERVER['REMOTE_ADDR'] ?? '',$config['rate_key']);
    if (!rate_limit($config['state_directory'],'login-ip-'.$ip,time(),40)) reply(429,['error'=>'Zu viele Versuche. Bitte später erneut versuchen.']);
    if (!rate_limit($config['state_directory'],'login-account-'.($dealerPortal?'dealer-':'staff-').$key,time())) reply(429,['error'=>'Zu viele Versuche. Bitte später erneut versuchen.']);
    $q=$db->prepare('SELECT * FROM sd_users WHERE email_normalized=? AND login_realm=? LIMIT 1');$q->execute([$email,$dealerPortal?'dealer':'staff']);$user=$q->fetch();
    $valid=password_verify($data['password'],$user['password_hash'] ?? $config['dummy_password_hash']);
    if (!$valid || !$user || !active_user($user)) reply(401,['error'=>'Anmeldung nicht möglich.']);
    $q=$db->prepare('SELECT role FROM sd_staff_roles WHERE user_id=? AND revoked_at IS NULL');$q->execute([$user['id']]);$roles=$q->fetchAll(\PDO::FETCH_COLUMN);
    $staff=false;
    if ($roles) {
        $secret=staff_secret($config,$email);
        if (!staff_address_authorized($db,$config,$user) || !staff_mail_verified($db,$user) || !$secret) reply(401,['error'=>'Anmeldung nicht möglich.']);
        $step=totp_step($secret,$data['otp'] ?? '',time());
        if ($step===null || !consume_totp($config['state_directory'],'totp-'.$key,$step)) reply(401,['error'=>'Anmeldung nicht möglich.']);
        $staff=true;
    } elseif($dealerPortal) {
        $q=$db->prepare("SELECT m.id FROM sd_dealer_memberships m JOIN sd_dealer d ON d.id=m.dealer_id WHERE m.user_id=? AND m.status='approved' AND d.status='active' LIMIT 1");$q->execute([$user['id']]);
        if (!$q->fetch()) reply(401,['error'=>'Anmeldung nicht möglich.']);
    }
    if(!$dealerPortal&&!$staff)reply(401,['error'=>'Anmeldung nicht möglich.']);
    // Re-authentication revokes the old login instead of leaving a parallel session.
    if (!empty($_SESSION['auth_id'])) {$q=$db->prepare('UPDATE sd_user_sessions SET revoked_at=UTC_TIMESTAMP(6) WHERE id=?');$q->execute([$_SESSION['auth_id']]);}
    if (!session_regenerate_id(true)) throw new \RuntimeException('Session unavailable.');
    $_SESSION=['csrf'=>bin2hex(random_bytes(32)),'proof'=>bin2hex(random_bytes(32))];
    $q=$db->prepare('INSERT INTO sd_user_sessions(user_id,session_hash,csrf_hash,expires_at,staff_mfa_verified_at) VALUES(?,?,?,DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 8 HOUR),?)');
    $q->execute([$user['id'],hash('sha256',$_SESSION['proof'],true),hash('sha256',$_SESSION['csrf'],true),$staff?gmdate('Y-m-d H:i:s'):null]);$_SESSION['auth_id']=(int)$db->lastInsertId();
    reply(200,['ok'=>true,'csrf'=>$_SESSION['csrf']]);
}

function public_user(array $user): array {return ['id'=>$user['id'],'firstName'=>$user['first_name'],'lastName'=>$user['last_name'],'roles'=>$user['roles'] ?? []];}
function require_staff(array $user,array $roles=['admin','approver']): void {
    if (!array_intersect($user['roles'] ?? [],$roles)) reply(403,['error'=>'Keine Verwaltungsberechtigung.']);
}
function audit(\PDO $db,int $userId,string $action,string $target,int $targetId,array $details): void {
    $q=$db->prepare('INSERT INTO sd_admin_audit_events(actor_user_id,action,target_type,target_id,details_json) VALUES(?,?,?,?,?)');$q->execute([$userId,$action,$target,$targetId,json_encode($details,JSON_THROW_ON_ERROR)]);
}

// Scoped administrative deletion: no query by name or broad date range.
function delete_configuration_requests(\PDO $db,int $actorId,mixed $requests): int {
    if(!is_array($requests)||!array_is_list($requests)||count($requests)<1||count($requests)>100)throw new \InvalidArgumentException('Bitte 1 bis 100 Anfragen auswählen.');
    $selected=[];
    foreach($requests as $request){
        if(!is_array($request))throw new \InvalidArgumentException('Ungültige Anfrageauswahl.');
        $id=filter_var($request['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $reference=$request['reference']??null;
        if(!$id||!is_string($reference)||!preg_match('/^SD-[0-9]{4}-[0-9]{4}$/D',$reference)||isset($selected[$id]))throw new \InvalidArgumentException('Ungültige Anfrageauswahl.');
        $selected[$id]=$reference;
    }
    $ids=array_keys($selected);$slots=implode(',',array_fill(0,count($ids),'?'));
    $db->beginTransaction();
    try{
        $q=$db->prepare('SELECT id,public_reference FROM sd_configuration_requests WHERE id IN ('.$slots.') FOR UPDATE');$q->execute($ids);$rows=$q->fetchAll();
        if(count($rows)!==count($ids))throw new \DomainException('Die Auswahl hat sich geändert. Bitte die Liste neu laden.');
        foreach($rows as $row)if($selected[(int)$row['id']]!==$row['public_reference'])throw new \DomainException('Die Anfragereferenz stimmt nicht mehr überein. Bitte die Liste neu laden.');
        $q=$db->prepare('SELECT status FROM sd_mail_outbox WHERE configuration_request_id IN ('.$slots.') FOR UPDATE');$q->execute($ids);
        foreach($q->fetchAll() as $mail)if($mail['status']==='processing')throw new \DomainException('Für eine ausgewählte Anfrage läuft gerade der Mailversand. Bitte kurz warten.');
        $q=$db->prepare("UPDATE sd_mail_outbox SET status='cancelled',payload_encrypted=NULL,payload_json=NULL,locked_at=NULL,locked_by=NULL WHERE configuration_request_id IN (".$slots.") AND status IN ('queued','failed')");$q->execute($ids);
        $q=$db->prepare('DELETE FROM sd_configuration_requests WHERE id IN ('.$slots.')');$q->execute($ids);
        foreach($selected as $id=>$reference)audit($db,$actorId,'configuration.deleted','configuration',(int)$id,['reference'=>$reference]);
        $db->commit();return count($selected);
    }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
