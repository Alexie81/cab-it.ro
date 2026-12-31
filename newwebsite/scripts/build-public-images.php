<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {http_response_code(404); exit;}
require_once __DIR__.'/../cabit-cms/public-images.php';
$root = dirname(__DIR__).'/assets/img/';
if (!is_dir($root.'cards')) mkdir($root.'cards',0755,true);
$variants = [
    'seasonal/santa-hat-realistic-v2.webp'=>['santa-hat-240',240,86],
    'seasonal/cab-it-christmas-logo-v2.webp'=>['cab-it-christmas-208',208,91],
    'seasonal/snow-ice-edge.webp'=>['snow-1000',1000,81],
    'case-studies/maison-bebe.png'=>['maison-bebe-800',800,88],
    'cab-ai/asistent.webp'=>['asistent-360',360,84],
    'cab-ai/programari.webp'=>['programari-360',360,84],
    'cab-ai/magazin.webp'=>['magazin-360',360,84],
    'cab-ai/demo-headphones.webp'=>['demo-headphones-360',360,84],
];
foreach ($variants as $file=>[$name,$width,$quality]) {
    $out = $root.'cards/'.$name.'.webp';
    if (!cabit_webp_variant($root.$file,$out,$width,$quality)) throw new RuntimeException('Check GD and input '.$file);
    echo $name.' '.filesize($out).PHP_EOL;
}
