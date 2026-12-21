<?php
declare(strict_types=1);

header('X-Robots-Tag: noindex, nofollow', true);
header('Cache-Control: no-store, max-age=0', true);

$measurementAllowed=false;
$ajax = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
function whatsapp_response(bool $ok, string $url, int $status=200): never {
    global $ajax,$measurementAllowed;
    if ($ajax) { http_response_code($status); header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['measurement_allowed'=>$measurementAllowed,'ok'=>$ok,'url'=>$ok?$url:null,'message'=>$ok?'Continuă în WhatsApp pentru a trimite mesajul.':'Verifică numele, emailul și mesajul.'],JSON_UNESCAPED_UNICODE); }
    else header('Location: '.$url,true,303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /contact/', true, 303);
    exit;
}

$origin=$_SERVER['HTTP_ORIGIN'] ?? ''; $host=$_SERVER['HTTP_HOST'] ?? '';
if (($origin && !in_array($origin,['https://'.$host,'http://'.$host],true))
    || !in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin',['same-origin','none'],true)) {
    whatsapp_response(false,'/contact/?contact=error#formular',403);
}
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0)>20000) whatsapp_response(false,'/contact/?contact=error#formular',413);
foreach (['name','email','phone','company','service','subject','message','website','attribution','submission_id'] as $field)
    if (isset($_POST[$field]) && !is_string($_POST[$field])) whatsapp_response(false,'/contact/?contact=error#formular',422);

if (trim((string) ($_POST['website'] ?? '')) !== '') {
    whatsapp_response(false,'/contact/?contact=error#formular',422);
}

$name = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));
$company = trim((string) ($_POST['company'] ?? ''));
$service = trim((string) ($_POST['service'] ?? $_POST['subject'] ?? 'Solicitare generală'));
$message = trim((string) ($_POST['message'] ?? ''));

if (mb_strlen($name)<2 || mb_strlen($name)>120 || mb_strlen($message)<3 || mb_strlen($message)>6000
    || ($email!=='' && !filter_var($email,FILTER_VALIDATE_EMAIL)) || strlen($phone)>40 || mb_strlen($company)>190 || mb_strlen($service)>120) {
    whatsapp_response(false,'/contact/?contact=error#formular',422);
}

$lines = [
    'Bună! Am completat formularul de pe cab-it.ro și doresc mai multe informații.',
    '',
    'Nume: ' . $name,
    'Serviciu: ' . ($service !== '' ? $service : 'Nespecificat'),
];
if ($company !== '') {
    $lines[] = 'Companie: ' . $company;
}
if ($email !== '') {
    $lines[] = 'Email: ' . $email;
}
if ($phone !== '') {
    $lines[] = 'Telefon: ' . $phone;
}
$lines[] = '';
$lines[] = 'Mesaj: ' . $message;

if (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'same-origin'
    && ($_SERVER['HTTP_DNT'] ?? '') !== '1' && ($_SERVER['HTTP_SEC_GPC'] ?? '') !== '1') {
    try {
        require_once __DIR__ . '/cabit-cms/site-statistics.php';
        $raw = json_decode($_POST['attribution'] ?? '{}',true);
        $metadata = is_array($raw)?$raw:[];
        $metadata['placement']='contact-form'; $metadata['target']='40771532949';
        $metadata['id']=$_POST['submission_id'] ?? '';
        $measurementAllowed=!cms_acquisition_excluded() && empty($metadata['disabled']);
        if ($measurementAllowed) cms_stats_record('whatsapp', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '',$metadata,true);
    } catch (Throwable $error) {
        // The handoff to WhatsApp must also work when reporting is unavailable.
    }
}

// No contact request or form contents are stored: only the anonymous handoff metric.
whatsapp_response(true,'https://wa.me/40771532949?text=' . rawurlencode(implode("\n", $lines)));
