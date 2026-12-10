<?php
declare(strict_types=1);
namespace Smartdock;

// Original media stay outside the public webroot and public Git repository.
function dealer_download(\PDO $db,array $user,bool $dealerPortal): never {
    if (!$dealerPortal) reply(403,['error'=>'Bitte separat im Händlerbereich anmelden.']);
    $q=$db->prepare("SELECT 1 FROM sd_dealer_memberships m JOIN sd_dealer d ON d.id=m.dealer_id WHERE m.user_id=? AND m.status='approved' AND d.status='active' LIMIT 1");
    $q->execute([$user['id']]);
    if (!$q->fetchColumn()) reply(403,['error'=>'Kein freigeschalteter Händlerzugang.']);
    $files=[
        'logos'=>['SD_Logoset.zip','application/zip'],
        'presentation'=>['presenting_smartdock_FullHD.mp4','video/mp4'],
    ];
    $item=$files[(string)($_GET['file']??'')]??null;
    if (!$item) reply(404,['error'=>'Download nicht gefunden.']);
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
