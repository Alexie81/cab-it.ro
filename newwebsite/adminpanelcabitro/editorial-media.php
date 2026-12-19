<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/editorial-api.php';
editorial_auth();

function editorial_download(mixed $url): string
{
    // Only signed file references from the GPT file host. Never forward our API key.
    if (!is_string($url) || !preg_match('~^https://files\.oaiusercontent\.com/[^\s\\\\]+$~D',$url))
        throw new InvalidArgumentException('Referință de fișier invalidă.');
    $handle = curl_init($url);
    $bytes = '';
    curl_setopt_array($handle, [
        CURLOPT_FOLLOWLOCATION=>false, CURLOPT_CONNECTTIMEOUT=>4, CURLOPT_TIMEOUT=>15,
        CURLOPT_WRITEFUNCTION=>static function ($handle, $chunk) use (&$bytes) {
            if (strlen($bytes)+strlen($chunk) > CABIT_MAX_UPLOAD_BYTES) return 0;
            $bytes .= $chunk;
            return strlen($chunk);
        },
    ]);
    if (!curl_exec($handle) || curl_getinfo($handle,CURLINFO_RESPONSE_CODE) !== 200)
        throw new InvalidArgumentException('Fișier indisponibil, expirat sau prea mare.');
    return $bytes;
}

try {
    require_once __DIR__.'/../cabit-cms/config.php';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        editorial_reply(['error'=>'Folosește POST.'],405);
    }
    if (isset($_FILES['image'])) {
        $file = $_FILES['image'];
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > CABIT_MAX_UPLOAD_BYTES || !is_uploaded_file($file['tmp_name']))
            throw new InvalidArgumentException('Încărcare invalidă sau peste 8 MiB.');
        $bytes = file_get_contents($file['tmp_name']);
    } else {
        $refs = editorial_json()['openaiFileIdRefs'] ?? null;
        if (!is_array($refs) || count($refs) !== 1) throw new InvalidArgumentException('Trimite o singură imagine.');
        $bytes = editorial_download($refs[0]['download_link'] ?? null);
    }
    $size = @getimagesizefromstring($bytes);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
    $extensions = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
    if (!$size || !isset($extensions[$mime]) || $size['mime'] !== $mime || !$size[0] || !$size[1])
        throw new InvalidArgumentException('Imagine JPG, PNG, WebP sau GIF invalidă.');
    $folder = CABIT_UPLOADS_DIR.'/editorial';
    if (!is_dir($folder) && !mkdir($folder,0755,true) && !is_dir($folder)) throw new RuntimeException('Director indisponibil.');
    $name = bin2hex(random_bytes(16)).'.'.$extensions[$mime];
    if (file_put_contents($folder.'/'.$name,$bytes,LOCK_EX) !== strlen($bytes)) {
        @unlink($folder.'/'.$name);
        throw new RuntimeException('Scriere eșuată.');
    }
    editorial_reply(['url'=>'/uploads/editorial/'.$name,'mime'=>$mime,'width'=>$size[0],'height'=>$size[1]],201);
} catch (Throwable $e) {
    editorial_error($e);
}
