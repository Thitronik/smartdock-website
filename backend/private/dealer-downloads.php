<?php
declare(strict_types=1);
namespace Smartdock;

// Original media stay outside the public webroot and public Git repository.
const DEALER_DOWNLOAD_TERMS_VERSION='media-20261210-v1';
function dealer_download(\PDO $db,array $user,bool $dealerPortal,string $action='dealer-download',array $data=[]): never {
    if (!$dealerPortal) reply(403,['error'=>'Bitte separat im Händlerbereich anmelden.']);
    $q=$db->prepare("SELECT 1 FROM sd_dealer_memberships m JOIN sd_dealer d ON d.id=m.dealer_id WHERE m.user_id=? AND m.status='approved' AND d.status='active' LIMIT 1");
    $q->execute([$user['id']]);
    if (!$q->fetchColumn()) reply(403,['error'=>'Kein freigeschalteter Händlerzugang.']);
    if($action==='dealer-download-accept'){
        if(($data['accepted']??null)!==true||($data['version']??'')!==DEALER_DOWNLOAD_TERMS_VERSION||!in_array($data['language']??'', ['de','en','fr','nl','es'],true))reply(400,['error'=>'Bitte die aktuellen Nutzungsbedingungen lesen und akzeptieren.']);
        if(($_SESSION['dealer_download_terms']??'')!==DEALER_DOWNLOAD_TERMS_VERSION){
            audit($db,(int)$user['id'],'dealer.download_terms_accepted','user',(int)$user['id'],['version'=>DEALER_DOWNLOAD_TERMS_VERSION,'language'=>$data['language']]);
            $_SESSION['dealer_download_terms']=DEALER_DOWNLOAD_TERMS_VERSION;
        }
        reply(200,['ok'=>true,'version'=>DEALER_DOWNLOAD_TERMS_VERSION]);
    }
    $files=[
        'logos'=>['SD_Logoset.zip','application/zip'],
        'images'=>['SMARTDOCK-Bilderpaket.zip','application/zip'],
        'presentation'=>['presenting_smartdock_FullHD.mp4','video/mp4'],
    ];
    $item=$files[(string)($_GET['file']??'')]??null;
    if (!$item) reply(404,['error'=>'Download nicht gefunden.']);
    if(($_SESSION['dealer_download_terms']??'')!==DEALER_DOWNLOAD_TERMS_VERSION)reply(403,['error'=>'Bitte zuerst die Nutzungsbedingungen im Downloadbereich akzeptieren.']);
    $file=__DIR__.'/dealer-downloads/'.$item[0];
    if (!is_file($file)||!is_readable($file)) reply(503,['error'=>'Der Download ist momentan nicht verfügbar.']);
    $size=filesize($file);
    if ($size===false) reply(503,['error'=>'Der Download ist momentan nicht verfügbar.']);
    session_write_close();
    header('Content-Type: '.$item[1]);
    header('Content-Disposition: attachment; filename="'.$item[0].'"');
    header('Content-Length: '.$size);
    header('Cache-Control: private, no-store');
    $stream=fopen($file,'rb');
    if ($stream===false) exit;
    fpassthru($stream);fclose($stream);exit;
}
