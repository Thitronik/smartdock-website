<?php
require __DIR__.'/../private/newsletter.php';
use function Smartdock\{newsletter_group,newsletter_content,newsletter_html};
function expect($ok){if(!$ok)throw new RuntimeException('Newsletter regression failed');}
$dealers=[['public_email'=>'contact@boat.example','status'=>'active'],['public_email'=>'dealer@gmail.com','status'=>'active'],['public_email'=>'old@old.example','status'=>'archived']];
expect(newsletter_group('NEW@BOAT.EXAMPLE',$dealers)==='dealer');
expect(newsletter_group('new@boat.example.evil',$dealers)==='customer');
expect(newsletter_group('other@gmail.com',$dealers)==='customer');
expect(newsletter_group('dealer@gmail.com',$dealers)==='dealer');
expect(newsletter_group('new@old.example',$dealers)==='customer');
$content=newsletter_content(['subject'=>'Neuigkeiten','title'=>'<img src=x onerror=alert(1)>','text'=>'Hallo & willkommen']);
$html=newsletter_html($content,'https://example.test/unsubscribe',['origin'=>'https://example.test']);
expect(str_contains($html,'&lt;img src=x onerror=alert(1)&gt;'));
expect(str_contains($html,'https://example.test/unsubscribe'));
expect(!str_contains($html,'class="sd-cta-text"')); // no CTA without target
expect(str_contains($html,'color-scheme'));
expect(str_contains($html,'bgcolor="#ffffff"'));
expect(str_contains($html,'border="0" cellpadding="0" cellspacing="0"'));
expect(preg_match('/<h1[^>]*style="[^"]*color:#1d1d1b/', $html)===1);
expect(str_contains($html,'prefers-color-scheme:dark'));
expect(str_contains($html,'https://example.test/media/newsletter-template/dark.png'));
// Outlook may annotate only the background, or annotate the text itself.
foreach(['[data-ogsc] .sd-copy','[data-ogsb] .sd-copy','.sd-copy[data-ogsc]','.sd-copy[data-ogsb]'] as $selector) {
 expect(preg_match('/'.preg_quote($selector,'/').'[^{}]*\\{color:#f4f5f6!important\\}/',$html)===1);
}
foreach(['[data-ogsc] .sd-content','[data-ogsb] .sd-content'] as $selector) {
 expect(preg_match('/'.preg_quote($selector,'/').'[^{}]*\\{background-color:#191c20!important;[^{}]*color:#f4f5f6!important\\}/',$html)===1);
}
$cta=newsletter_html(newsletter_content(['subject'=>'x','title'=>'x','text'=>'x','button_label'=>'Weiter','button_url'=>'https://example.test']), 'https://example.test/unsubscribe',['origin'=>'https://example.test']);
expect(str_contains($cta,'class="sd-cta-text"'));
expect(str_contains($cta,'background:transparent;border:2px solid #bceb02'));
expect(!str_contains($cta,'bgcolor="#bceb02"'));
foreach(['javascript:alert(1)','http://example.test','https://user:secret@example.test'] as $url){try{newsletter_content(['subject'=>'x','title'=>'x','text'=>'x','image_url'=>$url]);throw new RuntimeException('Unsafe URL accepted');}catch(InvalidArgumentException){}}
try{newsletter_content(['subject'=>"x\r\nBcc: victim@example.test",'title'=>'x','text'=>'x']);throw new RuntimeException('Header injection accepted');}catch(InvalidArgumentException){}
echo "Newsletter grouping and template checks passed.\n";

$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aD1sAAAAASUVORK5CYII=');
if(\Smartdock\newsletter_image_info($png)[0]!==1)throw new RuntimeException('Valid PNG rejected');
foreach(['<?php echo 1;','<svg xmlns="http://www.w3.org/2000/svg"></svg>',str_repeat('x',5*1024*1024+1)] as $invalid){try{\Smartdock\newsletter_image_info($invalid);throw new RuntimeException('Invalid image accepted');}catch(InvalidArgumentException){}}
$large=substr_replace($png,pack('NN',6001,1),16,8);
try{\Smartdock\newsletter_image_info($large);throw new RuntimeException('Oversized dimensions accepted');}catch(InvalidArgumentException){}
echo "Newsletter upload validation passed.\n";

$pdf=\Smartdock\newsletter_pdf(newsletter_content(['subject'=>'Test','title'=>'SMARTDOCK News','text'=>str_repeat("Eine Nachricht.\n",120)]),'https://example.test/unsubscribe',['origin'=>'https://example.test']);
expect(str_starts_with($pdf,'%PDF-'));
expect(!str_contains($html,'bgcolor="#f1f2f3"'));

require_once __DIR__.'/../private/newsletter-enrollment.php';
foreach(['a.b.c.d.ef.123@gmail.com','ab.c.d.ef.g.h12@googlemail.com'] as $email)expect(\Smartdock\newsletter_spam_pattern($email));
foreach(['first.last@gmail.com','user123456@gmail.com','a.b.c.d.e.f@boat.example','a.b.c.d.lastname@gmail.com','sales+boat@gmail.com'] as $email)expect(!\Smartdock\newsletter_spam_pattern($email));
expect(newsletter_group('other@yahoo.fr',[['public_email'=>'dealer@yahoo.fr','status'=>'active']])==='customer');
echo "Newsletter signup pattern and shared-provider checks passed.\n";

expect(newsletter_group('other@internal.example',[['public_email'=>'person@internal.example','status'=>'active','exact_only'=>1]])==='customer');
expect(newsletter_group('person@internal.example',[['public_email'=>'person@internal.example','status'=>'active','exact_only'=>1]])==='dealer');

$brand=\Smartdock\mail_brand_header(['origin'=>'https://example.test']);
expect(substr_count($html,$brand)===1);
foreach(['Kundenbestätigung','Händlereinladung','Interne Konfigurationsanfrage','Passwort festlegen','Admin-Einladung','Newsletter-Anmeldung'] as $subject){
 $message=\Smartdock\transactional_mail_html(['origin'=>'https://example.test'],$subject,'Hallo <script>alert(1)</script>');
 expect(substr_count($message,$brand)===1);expect(str_contains($message,'href="https://www.smartdock.de/"'));expect(str_contains($message,'width="240"'));expect(str_contains($message,'padding:28px;text-align:left'));expect(!str_contains($message,'<script>'));expect(str_contains($message,'&lt;script&gt;'));
}
$action=\Smartdock\transactional_mail_html(['origin'=>'https://example.test'],'Einladung','https://example.test/api/index.php?action=dealer-invitation&token='.str_repeat('a',64));
expect(str_contains($action,'Händlerzugang einrichten'));expect(str_contains($action,'&amp;token='.str_repeat('a',64)));
echo "Shared linked mail header and transactional template checks passed.\n";

$contacts=[['id'=>1,'email'=>'sales@boat.example','status'=>'confirmed'],['id'=>2,'email'=>'person@example.test','status'=>'confirmed'],['id'=>3,'email'=>'SALES@BOAT.EXAMPLE','status'=>'confirmed'],['id'=>4,'email'=>'unsub@example.test','status'=>'unsubscribed'],['id'=>5,'email'=>'pending@example.test','status'=>'pending'],['id'=>6,'email'=>'blocked@example.test','status'=>'blocked']];
expect(array_column(\Smartdock\newsletter_select_recipients($contacts,$dealers,'all'),'id')===[1,2]);
expect(array_column(\Smartdock\newsletter_select_recipients($contacts,$dealers,'dealer'),'id')===[1]);
expect(array_column(\Smartdock\newsletter_select_recipients($contacts,$dealers,'customer'),'id')===[2]);
expect(\Smartdock\newsletter_audience(['audience'=>'customer','content_json'=>'{"audience":"all"}'])==='all');
expect(\Smartdock\newsletter_audience(['audience'=>'dealer','content_json'=>'{"subject":"existing draft"}'])==='dealer');
expect(\Smartdock\newsletter_audience(['audience'=>'customer','content_json'=>'{"audience":"invalid"}'])==='customer');
echo "Combined newsletter audience, deduplication and existing campaign compatibility passed.\n";

expect(\Smartdock\newsletter_text_html('Hallo **Welt** & <script>')==='Hallo <strong style="font-weight:700">Welt</strong> &amp; &lt;script&gt;');
expect(\Smartdock\newsletter_text_plain('Hallo **Welt**!')==='Hallo Welt!');
expect(\Smartdock\newsletter_text_plain('Unfertig **Text')==='Unfertig **Text');
expect(array_column(\Smartdock\newsletter_text_runs('**ÄÖÜ** normal **zwei**'),'bold')===[true,false,true]);
expect(!str_contains(\Smartdock\newsletter_text_html('**<img src=x onerror=alert(1)>**'),'<img'));
$pdf=\Smartdock\newsletter_pdf(newsletter_content(['subject'=>'Fett','title'=>'Fett','text'=>str_repeat("Normal **Fett** weiter.\n",200)]),'',['origin'=>'https://example.test']);
expect(str_starts_with($pdf,'%PDF-'));
echo "Newsletter bold formatting, escaping, plain text and multipage PDF passed.\n";

$longButton=str_repeat('ä',92);
expect(newsletter_content(['subject'=>'News','title'=>'News','text'=>'News','button_label'=>$longButton,'button_url'=>'https://example.test'])['button_label']===$longButton);
try{newsletter_content(['subject'=>'News','title'=>'News','text'=>'News','button_label'=>str_repeat('x',161),'button_url'=>'https://example.test']);throw new RuntimeException('Long button accepted');}catch(InvalidArgumentException $e){expect(str_contains($e->getMessage(),'Buttontext'));expect(str_contains($e->getMessage(),'160'));}
echo "Newsletter button text accepts 92 Unicode characters and reports the exact field limit.\n";
