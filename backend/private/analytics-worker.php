<?php
declare(strict_types=1);
// Dedicated private CLI job. No database or mail dispatch required.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/analytics.php';
try {
    $config=require __DIR__.'/config.php';
    Smartdock\analytics_refresh($config);
    $status=Smartdock\analytics_read(Smartdock\analytics_dir($config).'/import-status.json');
    if(empty($status['ok']))throw new RuntimeException('Import unavailable.');
    echo "SMARTDOCK weekly analytics refreshed.\n";
}catch(Throwable){fwrite(STDERR,"SMARTDOCK analytics import failed. See private import status.\n");exit(1);}
