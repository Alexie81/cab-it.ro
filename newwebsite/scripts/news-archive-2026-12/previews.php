<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

/**
 * Offline CMS preview builder. Accepts a JSON array of selected local images on
 * stdin. Only use "cover" for photos after checking the crop. Screens and charts
 * always fit inside the canvas. Never overwrite an original or flatten a GIF.
 */
function news_preview(string $file, string $fit): string
{
    if (!is_file($file) || !in_array($fit, ['contain','cover'], true)) {
        throw new InvalidArgumentException('Expected a local image and contain or cover');
    }
    [$w, $h, $type] = getimagesize($file);
    if (!in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
        || $w < 1200 || $w * $h > 32000000) {
        throw new RuntimeException("Invalid preview source $file");
    }
    $bytes = file_get_contents($file);
    if ($type === IMAGETYPE_WEBP && $w === 1600 && $h === 900) return $bytes;

    $width = min(1600, intdiv($w, 16) * 16);
    $height = intdiv($width * 9, 16);
    $ratio = $fit === 'cover' ? max($width/$w, $height/$h) : min($width/$w, $height/$h);
    if ($ratio > 1) throw new RuntimeException('Photo is too small to fill the frame');
    $dw = (int)round($w * $ratio);
    $dh = (int)round($h * $ratio);
    $src = imagecreatefromstring($bytes);
    $canvas = imagecreatetruecolor($width, $height);
    $edge = imagecolorsforindex($src, imagecolorat($src, 0, 0));
    $color = $edge['alpha'] ? 0xffffff : ($edge['red'] << 16 | $edge['green'] << 8 | $edge['blue']);
    imagefill($canvas, 0, 0, $color);
    imagecopyresampled($canvas, $src, intdiv($width-$dw, 2), intdiv($height-$dh, 2), 0, 0, $dw, $dh, $w, $h);
    ob_start();
    try {
        if (!imagewebp($canvas, null, $fit === 'cover' ? 85 : 93)) throw new RuntimeException('WebP failed');
        return ob_get_contents();
    } finally { ob_end_clean(); }
}

if (!extension_loaded('gd') || !function_exists('imagewebp')) throw new RuntimeException('GD with WebP required');
$out = dirname(__DIR__, 2).'/uploads/news/decembrie-2026-arhiva';
if (!is_dir($out) && !mkdir($out, 0755, true)) throw new RuntimeException('Could not create output folder');
$batch = json_decode(stream_get_contents(STDIN), true, 32, JSON_THROW_ON_ERROR);
$result = [];
foreach ($batch as $slug => $job) {
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)) throw new InvalidArgumentException('Invalid slug');
    $body = news_preview($job['file'], $job['fit']);
    [$w, $h, $type] = getimagesizefromstring($body);
    if ($type !== IMAGETYPE_WEBP || $w < 1200 || $w*9 !== $h*16) throw new RuntimeException($slug);
    $name = $slug.'-'.substr(hash('sha256', $body), 0, 10).'.webp';
    $path = $out.'/'.$name;
    if (is_file($path) ? file_get_contents($path) !== $body : file_put_contents($path, $body) !== strlen($body)) {
        throw new RuntimeException("Cannot save $name");
    }
    $result[$slug] = ['image'=>'/uploads/news/decembrie-2026-arhiva/'.$name, 'width'=>$w, 'height'=>$h];
}
echo json_encode($result, JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
