<?php
declare(strict_types=1);
namespace Smartdock;

// Only aggregates leave this private module. No IP, agent, full referrer or form data is stored.
function analytics_week(int $time): string {return (new \DateTimeImmutable('@'.$time))->setTimezone(new \DateTimeZone('Europe/Berlin'))->modify('monday this week')->format('Y-m-d');}
function analytics_source(string $url): string {
    $host=strtolower((string)parse_url($url,PHP_URL_HOST));
    if(!$host)return 'Direkt / unbekannt';
    $host=preg_replace('/^www\./','',$host);
    if(in_array($host,['smartdock.de','test.smartdock.de'],true))return 'Intern';
    if(strlen($host)>150||!preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/D',$host))return 'Sonstige';
    return $host;
}
function analytics_page(string $url): ?string {
    $path=parse_url($url,PHP_URL_PATH);if(!is_string($path)||strlen($path)>160)return null;
    $path=preg_replace('~^/(en|fr|nl|es)(?=/|$)~','',$path);$path='/'.trim($path,'/');
    // Enumerated content routes: never record tokens, queries, accounts, API or arbitrary paths.
    return in_array($path,['/','/produkt','/product','/produit','/producto','/functies','/funktionen','/features','/functions','/fonctionnalites','/funciones','/installation','/faq','/kontakt','/contact','/contacto','/konfigurator','/configurator','/configurateur','/configurador','/haendlerfinder','/dealers','/dealer-locator','/impressum','/datenschutz','/privacy','/confidentialite','/privacidad','/wipro-marine'],true)?$path:null;
}
function analytics_dir(array $config): string {
    $dir=$config['state_directory'].'/analytics';
    if(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))throw new \RuntimeException('Analytics unavailable.');
    return $dir;
}
function analytics_read(string $file): array {
    if(!is_file($file))return [];
    $raw=file_get_contents($file);if($raw===false)throw new \RuntimeException('Analytics read failed.');
    return json_decode($raw,true,32,JSON_THROW_ON_ERROR);
}
function analytics_write(string $file,array $data): void {
    $tmp=$file.'.'.bin2hex(random_bytes(6));
    try {if(file_put_contents($tmp,json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE))===false)throw new \RuntimeException('Analytics write failed.');chmod($tmp,0600);if(!rename($tmp,$file))throw new \RuntimeException('Analytics replace failed.');}
    finally {if(is_file($tmp))unlink($tmp);}
}
function analytics_event(array $config,array $data): void {
    if(($data['consent']??null)!==true)reply(400,['error'=>'Zustimmung erforderlich.']);
    $id=$data['visit']??'';$page=analytics_page((string)($data['page']??''));$event=$data['event']??'';
    $events=['page','active','config_open','step1_country','step2_system','step3_manufacturer','step4_mer_joy','step5_mer_sys','step6_yam_joy','step8_yam_sys','step9_vol_joy','step10_vol_joy_mod','step_vol_sys','step_thruster','step_install','step_unified','step10_confirmation','installation','dealer','submitted'];
    if(!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id)||!$page||!in_array($event,$events,true))reply(400,['error'=>'Ungültiges Statistikereignis.']);
    $now=time();$week=analytics_week($now);$dir=analytics_dir($config);$key=hash_hmac('sha256',$week.':'.$id,$config['rate_key']);
    $network=hash_hmac('sha256',(string)($_SERVER['REMOTE_ADDR']??''),$config['rate_key']);
    if(!rate_limit($config['state_directory'],'analytics-'.$network,$now,300))reply(429,['error'=>'Zu viele Statistikereignisse.']);
    $lock=fopen($dir.'/events.lock','c+');if(!$lock||!flock($lock,LOCK_EX))throw new \RuntimeException('Analytics lock unavailable.');chmod($dir.'/events.lock',0600);
    try {
        $file=$dir.'/events-'.$week.'.json';$state=analytics_read($file);$state['visits']??=[];
        if(!isset($state['visits'][$key])&&count($state['visits'])>=20000)reply(429,['error'=>'Statistiklimit erreicht.']);
        $v=$state['visits'][$key]??['source'=>analytics_source((string)($data['source']??'')),'pages'=>[],'steps'=>[],'seconds'=>0,'last'=>[]];
        if(($v['last'][$event]??0)>$now-8)reply(202,['ok'=>true]);
        $v['last'][$event]=$now;
        if(str_starts_with($event,'step'))$v['last_step']=$event;
        if($event==='submitted'&&empty($_SESSION['analytics_submit']))reply(400,['error'=>'Keine bestätigte Anfrage.']);
        if($event==='submitted')unset($_SESSION['analytics_submit']);
        if($event==='page')$v['pages'][$page]=min(100,($v['pages'][$page]??0)+1);
        elseif($event==='active')$v['seconds']+=max(0,min(20,(int)($data['seconds']??0)));
        else $v['steps'][$event]=true;
        $state['visits'][$key]=$v;$state['updated_at']=gmdate('c');analytics_write($file,$state);
        // Keep eight weeks of short-lived journey keys; archive only aggregate values.
        foreach(glob($dir.'/events-*.json')?:[] as $old)if(basename($old)<'events-'.date('Y-m-d',$now-56*86400).'.json'){
            $archive=analytics_event_summary(analytics_read($old));analytics_write(str_replace('/events-','/archive-',$old),$archive);unlink($old);
        }
    } finally {flock($lock,LOCK_UN);fclose($lock);}
    reply(202,['ok'=>true]);
}
function analytics_event_summary(array $state): array {
    $out=['visits'=>0,'pages'=>0,'seconds'=>0,'steps'=>[],'sources'=>[],'exits'=>[]];
    foreach($state['visits']??[] as $v){if(empty($v['steps']['config_open']))continue;$out['visits']++;$out['pages']+=array_sum($v['pages']);$out['seconds']+=$v['seconds'];$out['sources'][$v['source']]=($out['sources'][$v['source']]??0)+1;foreach($v['steps'] as $s=>$yes)$out['steps'][$s]=($out['steps'][$s]??0)+1;
        if(empty($v['steps']['submitted'])&&!empty($v['last_step'])&&max($v['last']??[0])<time()-1800)$out['exits'][$v['last_step']]=($out['exits'][$v['last_step']]??0)+1;
    }
    return $out;
}
function analytics_snapshot(array $config): array {
    $dir=analytics_dir($config);$report=analytics_read($dir.'/report.json');$journeys=[];
    foreach(glob($dir.'/events-*.json')?:[] as $file)$journeys[substr(basename($file),7,10)]=analytics_event_summary(analytics_read($file));
    foreach(glob($dir.'/archive-*.json')?:[] as $file)$journeys[substr(basename($file),8,10)]=analytics_read($file);
    ksort($journeys);
    return ['report'=>$report?:null,'importStatus'=>analytics_read($dir.'/import-status.json'),'journeys'=>$journeys,'currentWeek'=>analytics_week(time()),'timezone'=>'Europe/Berlin','collectionStarted'=>'2026-12-16'];
}

// Combined/common Apache log format; raw network identifiers exist only during this import.
function analytics_log_line(string $line): ?array {
    if(!preg_match('~^(\S+) \S+ \S+ \[([^\]]+)\] "GET (\S+) HTTP/[^"]+" (\d{3}) \S+(?: "([^"]*)" "([^"]*)")?~',$line,$m))return null;
    if((int)$m[4]<200||(int)$m[4]>=300||preg_match('/bot|crawl|spider|slurp|curl|wget|python|headless|monitor/i',$m[6]??''))return null;
    $page=analytics_page($m[3]);if(!$page)return null;
    $time=\DateTimeImmutable::createFromFormat('d/M/Y:H:i:s O',$m[2]);if(!$time)return null;
    return ['time'=>$time->getTimestamp(),'ip'=>$m[1],'agent'=>$m[6]??'','page'=>$page,'source'=>analytics_source($m[5]??'')];
}
function analytics_log_report(array $records,string $key): array {
    usort($records,static fn($a,$b)=>$a['time']<=>$b['time']);$weeks=[];$visitors=[];
    foreach($records as $r){$w=analytics_week($r['time']);$weeks[$w]??=['visits'=>0,'visitors'=>0,'pages'=>0,'seconds'=>0,'sources'=>[],'configurator'=>0,'first'=>(new \DateTimeImmutable('@'.$r['time']))->setTimezone(new \DateTimeZone('Europe/Berlin'))->format('Y-m-d'),'last'=>(new \DateTimeImmutable('@'.$r['time']))->setTimezone(new \DateTimeZone('Europe/Berlin'))->format('Y-m-d')];
        $vkey=hash_hmac('sha256',$w.$r['ip'].$r['agent'],$key);$v=$visitors[$vkey]??['last'=>0,'config'=>false];$new=$r['time']-$v['last']>1800;
        if(!isset($visitors[$vkey]))$weeks[$w]['visitors']++;
        if($new){$weeks[$w]['visits']++;$weeks[$w]['sources'][$r['source']]=($weeks[$w]['sources'][$r['source']]??0)+1;$v['config']=false;}
        else $weeks[$w]['seconds']+=$r['time']-$v['last'];
        if(in_array($r['page'],['/konfigurator','/configurator','/configurateur','/configurador'],true)&&!$v['config']){$weeks[$w]['configurator']++;$v['config']=true;}
        $weeks[$w]['pages']++;$weeks[$w]['last']=(new \DateTimeImmutable('@'.$r['time']))->setTimezone(new \DateTimeZone('Europe/Berlin'))->format('Y-m-d');$v['last']=$r['time'];$visitors[$vkey]=$v;
    }return $weeks;
}
function analytics_refresh(array $config,bool $force=false): void {
    $dir=analytics_dir($config);$file=$dir.'/report.json';$week=analytics_week(time());
    // Hetzner rotates yesterday's logs around noon. Wait until Monday 14:00 Berlin.
    $deadline=(new \DateTimeImmutable($week.' 14:00:00',new \DateTimeZone('Europe/Berlin')))->getTimestamp();
    if(!$force&&is_file($file)&&(time()<$deadline||filemtime($file)>=$deadline))return;
    $previous=analytics_read($dir.'/import-status.json');
    if(!$force&&($previous['ok']??null)===false&&strtotime($previous['checked_at']??'')>time()-3600)return;
    $lock=fopen($dir.'/import.lock','c+');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))return;chmod($dir.'/import.lock',0600);
    try {
        $origin=parse_url($config['origin'],PHP_URL_HOST);if(!in_array($origin,['smartdock.de','www.smartdock.de','test.smartdock.de'],true))return;
        $logs=dirname(__DIR__).'/www_logs/smartdock.de';
        if(!is_dir($logs))throw new \RuntimeException('Logquelle nicht verfügbar.');
        $records=[];$files=0;$bytes=0;
        foreach(glob($logs.'/access.log.*.gz')?:[] as $log){if(!preg_match('/access\.log\.(\d{8})\.gz$/D',$log,$m)||$m[1]<'20261027')continue;
            $handle=gzopen($log,'rb');if(!$handle)throw new \RuntimeException('Logdatei nicht lesbar.');$files++;
            try {while(!gzeof($handle)){$line=gzgets($handle,32768);if($line===false)break;$bytes+=strlen($line);if($bytes>150000000||count($records)>250000)throw new \RuntimeException('Importlimit erreicht.');$r=analytics_log_line($line);if($r)$records[]=$r;}}finally{gzclose($handle);}
        }
        if(!$files||!$records)throw new \RuntimeException('Keine auswertbaren Inhaltsaufrufe gefunden.');
        $weeks=analytics_log_report($records,$config['rate_key']);
        analytics_write($file,['updated_at'=>gmdate('c'),'weeks'=>$weeks,'source'=>'Serverlogs smartdock.de','method'=>'Inhaltsseiten, erfolgreiche GET-Aufrufe, bekannte Bots gefiltert, Besuch nach 30 Minuten Inaktivität.']);
        analytics_write($dir.'/import-status.json',['ok'=>true,'checked_at'=>gmdate('c')]);
    }catch(\Throwable){analytics_write($dir.'/import-status.json',['ok'=>false,'checked_at'=>gmdate('c'),'error'=>'Serverlog-Import fehlgeschlagen. Bestehende Zahlen bleiben erhalten.']);}
    finally{flock($lock,LOCK_UN);fclose($lock);}
}
