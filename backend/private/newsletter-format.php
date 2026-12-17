<?php
declare(strict_types=1);
namespace Smartdock;

// Only **bold** is supported. All other text, including HTML, stays literal.
function newsletter_text_runs(string $text): array {
    preg_match_all('/\*\*(.+?)\*\*/su',$text,$matches,PREG_OFFSET_CAPTURE);
    $runs=[];$offset=0;
    foreach($matches[0] as $i=>$match){
        if($match[1]>$offset)$runs[]=['text'=>substr($text,$offset,$match[1]-$offset),'bold'=>false];
        $runs[]=['text'=>$matches[1][$i][0],'bold'=>true];$offset=$match[1]+strlen($match[0]);
    }
    if($offset<strlen($text))$runs[]=['text'=>substr($text,$offset),'bold'=>false];
    return $runs;
}
function newsletter_text_html(string $text): string {
    $html='';
    foreach(newsletter_text_runs($text) as $run){
        $value=nl2br(htmlspecialchars($run['text'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'));
        $html.=$run['bold']?'<strong style="font-weight:700">'.$value.'</strong>':$value;
    }
    return $html;
}
function newsletter_text_plain(string $text): string {
    return implode('',array_column(newsletter_text_runs($text),'text'));
}
