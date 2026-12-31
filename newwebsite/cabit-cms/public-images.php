<?php
declare(strict_types=1);

/** Build a compact rendering of a known local public image. Never replace an original. */
function cabit_webp_variant(string $file, string $target, int $width, int $quality): bool
{
    if (is_file($target)) return true;
    if (!is_file($file) || !function_exists('imagewebp') || filesize($file)>8*1024*1024) return false;
    $info = @getimagesize($file);
    if (!$info || $info[0]*$info[1]>6500000 || $info[0]<1 || $info[1]<1) return false;
    $decoder = [IMAGETYPE_JPEG=>'imagecreatefromjpeg',IMAGETYPE_PNG=>'imagecreatefrompng',IMAGETYPE_WEBP=>'imagecreatefromwebp'][$info[2]] ?? null;
    if (!$decoder || !function_exists($decoder)) return false;
    $limit = ini_parse_quantity(ini_get('memory_limit'));
    if ($limit > 0 && $limit - memory_get_usage(true) < 8*$info[0]*$info[1]+8388608) return false;
    $source = @$decoder($file);
    if (!$source) return false;
    $width = min($width,$info[0]);
    $height = max(1,(int)round($info[1]*$width/$info[0]));
    $small = imagecreatetruecolor($width,$height);
    imagealphablending($small,false);
    imagesavealpha($small,true);
    imagecopyresampled($small,$source,0,0,0,0,$width,$height,$info[0],$info[1]);
    $tmp = $target.'.'.bin2hex(random_bytes(6)).'.webp';
    try {
        return @imagewebp($small,$tmp,$quality) && is_file($tmp) && filesize($tmp)>0 && @rename($tmp,$target);
    } finally {
        if (is_file($tmp)) @unlink($tmp);
    }
}

/** Only immutable, published CMS covers from the eight homepage cards. No request parameter or remote URL. */
function cabit_news_card_url(string $url, string $root): string
{
    if (!preg_match('~^/uploads/editorial/([a-f0-9]{32})\.(?:jpg|jpeg|png|webp)$~D',$url,$m)) return $url;
    $card = '/assets/img/cards/'.$m[1].'-336.webp';
    if (is_file($root.$card)) return $card;
    if (!is_dir($root.'/assets/img/cards') || !is_writable($root.'/assets/img/cards')) return $url;
    try {
        return cabit_webp_variant($root.$url,$root.$card,336,81) ? $card : $url;
    } catch (Throwable $e) {
        return $url;
    }
}
