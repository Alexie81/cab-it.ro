<?php
declare(strict_types=1);
require_once __DIR__ . '/../cabit-cms/bootstrap.php';
require_once __DIR__ . '/../cabit-cms/remember-login.php';
require_once __DIR__ . '/../cabit-cms/categories.php';
cms_start_session();
$pdo = cms_db();
cms_resume_device($pdo);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
if (!cms_is_admin()) { http_response_code(401); echo json_encode(['error' => 'Autentifică-te din nou.']); exit; }
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals(cms_csrf(), (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
            http_response_code(403); echo json_encode(['error' => 'Sesiunea formularului a expirat. Reîncarcă pagina.']); exit;
        }
        $raw = file_get_contents('php://input', false, null, 0, 4097);
        if (strlen($raw) > 4096) throw new InvalidArgumentException('Solicitare prea mare.');
        $input = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        if (!is_array($input)) throw new InvalidArgumentException('Solicitare invalidă.');
        foreach (['action','name','slug','revision'] as $key) if (isset($input[$key]) && !is_string($input[$key])) throw new InvalidArgumentException('Date invalide.');
        $result = cms_category_change($pdo, $input);
        $response = ['ok' => true, 'id' => $result['id']];
        try { cms_category_refresh_pages($pdo, $result['affected_works']); }
        catch (Throwable $error) {
            error_log('Category page refresh failed: ' . $error->getMessage());
            $response['warning'] = 'Categoria a fost salvată în panou, dar paginile portofoliului nu au putut fi actualizate. Reîncearcă salvarea după verificarea fișierelor.';
        }
        echo json_encode($response, JSON_UNESCAPED_UNICODE); exit;
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); header('Allow: GET, POST'); echo json_encode(['error' => 'Metodă neacceptată.']); exit; }
    foreach ($_GET as $value) if (!is_string($value)) throw new InvalidArgumentException('Filtru invalid.');
    echo json_encode(isset($_GET['id']) ? ['item' => cms_category_get($pdo, (int) $_GET['id'])] : cms_category_list($pdo, $_GET), JSON_UNESCAPED_UNICODE);
} catch (OutOfBoundsException $error) { http_response_code(404); echo json_encode(['error' => $error->getMessage()]); }
catch (UnexpectedValueException $error) { http_response_code(409); echo json_encode(['error' => $error->getMessage()]); }
catch (InvalidArgumentException | JsonException $error) { http_response_code(400); echo json_encode(['error' => $error->getMessage()]); }
catch (Throwable $error) { error_log('Category management: ' . $error->getMessage()); http_response_code(500); echo json_encode(['error' => 'Nu am putut salva acum. Încearcă din nou.']); }
