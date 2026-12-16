<?php
declare(strict_types=1);
require __DIR__.'/../private/analytics.php';
use function Smartdock\analytics_log_line;
use function Smartdock\analytics_log_report;
use function Smartdock\analytics_page;
use function Smartdock\analytics_source;
use function Smartdock\analytics_event_summary;
function check($condition){if(!$condition)throw new RuntimeException('Analytics regression failed.');}
check(analytics_page('/api/?token=secret')===null);
check(analytics_page('/admin/')===null);
check(analytics_page('/en/configurator/?email=secret')==='/configurator');
check(analytics_source('https://floatmagazin.de/article?email=secret')==='floatmagazin.de');
$line=static fn($time,$page,$agent='Mozilla/5.0')=>'192.0.2.0 - - ['.$time.'] "GET '.$page.' HTTP/1.1" 200 1234 "https://floatmagazin.de/story?token=hidden" "'.$agent.'"';
check(analytics_log_line($line('13/Dec/2026:12:00:00 +0100','/','Googlebot'))===null);
check(analytics_log_line($line('13/Dec/2026:12:00:00 +0100','/assets/app.js'))===null);
$records=[analytics_log_line($line('13/Dec/2026:12:00:00 +0100','/')),analytics_log_line($line('13/Dec/2026:12:02:00 +0100','/konfigurator/')),analytics_log_line($line('13/Dec/2026:13:00:00 +0100','/')),analytics_log_line($line('14/Dec/2026:12:00:00 +0100','/'))];
$report=analytics_log_report($records,str_repeat('x',64));
check(count($report)===2);check($report['2026-12-07']['visits']===2);check($report['2026-12-07']['visitors']===1);check($report['2026-12-07']['pages']===3);check($report['2026-12-07']['seconds']===120);check($report['2026-12-07']['configurator']===1);check(!str_contains(json_encode($report),'192.0.2.0'));check(!str_contains(json_encode($report),'hidden'));
$summary=analytics_event_summary(['visits'=>[['pages'=>['/'=>1],'seconds'=>15,'source'=>'Direkt / unbekannt','steps'=>[]],['pages'=>['/konfigurator'=>1],'seconds'=>30,'source'=>'google.com','steps'=>['config_open'=>true,'step1_country'=>true,'step2_system'=>true]]]]);
check($summary['visits']===1&&$summary['steps']['step2_system']===1&&$summary['seconds']===30);
echo "Analytics parsing, week boundaries, sessions, bot filtering and privacy checks passed.\n";
