<?php
declare(strict_types=1);

const CABIT_REMEMBER_COOKIE = 'CABIT_ADMIN_DEVICE';
const CABIT_REMEMBER_DAYS = 30;

function cms_remember_schema(PDO $pdo): void
{
    $pdo->exec('CREATE TABLE IF NOT EXISTS admin_devices (
        token_hash TEXT PRIMARY KEY NOT NULL,
        admin_id INTEGER NOT NULL REFERENCES admins(id) ON DELETE CASCADE,
        expires_at INTEGER NOT NULL
    )');
    $pdo->exec('CREATE TRIGGER IF NOT EXISTS revoke_admin_devices_on_password_change
        AFTER UPDATE OF password_hash ON admins WHEN OLD.password_hash <> NEW.password_hash
        BEGIN DELETE FROM admin_devices WHERE admin_id = OLD.id; END');
}

function cms_device_cookie(string $value, int $expires): void
{
    $params = session_get_cookie_params();
    $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && in_array(parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST), ['localhost', '127.0.0.1', '[::1]'], true);
    setcookie(CABIT_REMEMBER_COOKIE, $value, [
        'expires' => $expires, 'path' => $params['path'],
        'secure' => $params['secure'] || !$local, 'httponly' => true, 'samesite' => 'Strict',
    ]);
}

function cms_device_digest(): ?string
{
    $token = $_COOKIE[CABIT_REMEMBER_COOKIE] ?? null;
    return is_string($token) && preg_match('/^[a-f0-9]{64}$/D', $token) ? hash('sha256', $token) : null;
}

function cms_forget_device(PDO $pdo): void
{
    $digest = $_SESSION['device_digest'] ?? cms_device_digest();
    if ($digest !== null) {
        cms_remember_schema($pdo);
        $pdo->prepare('DELETE FROM admin_devices WHERE token_hash = ?')->execute([$digest]);
    }
    unset($_SESSION['device_digest']);
    if (isset($_COOKIE[CABIT_REMEMBER_COOKIE])) {
        cms_device_cookie('', time() - 86400);
        unset($_COOKIE[CABIT_REMEMBER_COOKIE]);
    }
}

function cms_remember_device(PDO $pdo): void
{
    cms_remember_schema($pdo);
    $now = time();
    $expires = $now + CABIT_REMEMBER_DAYS * 86400;
    $token = bin2hex(random_bytes(32));
    $digest = hash('sha256', $token);
    $pdo->prepare('DELETE FROM admin_devices WHERE expires_at <= ?')->execute([$now]);
    $pdo->prepare('INSERT INTO admin_devices (token_hash, admin_id, expires_at) VALUES (?, ?, ?)')
        ->execute([$digest, $_SESSION['admin_id'], $expires]);
    $_SESSION['device_digest'] = $digest;
    cms_device_cookie($token, $expires);
}

function cms_resume_device(PDO $pdo): void
{
    $bound = $_SESSION['device_digest'] ?? null;
    if ($bound === null && (cms_is_admin() || $_SERVER['REQUEST_METHOD'] !== 'GET')) {
        return;
    }
    $digest = $bound ?? cms_device_digest();
    if ($digest === null) {
        return;
    }
    cms_remember_schema($pdo);
    $lookup = $pdo->prepare('SELECT a.id, a.username FROM admin_devices d
        JOIN admins a ON a.id = d.admin_id WHERE d.token_hash = ? AND d.expires_at > ?');
    $lookup->execute([$digest, time()]);
    $admin = $lookup->fetch(PDO::FETCH_ASSOC);
    if (!$admin || ($bound !== null && (int) $_SESSION['admin_id'] !== (int) $admin['id'])) {
        if ($bound !== null) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        cms_device_cookie('', time() - 86400);
        unset($_COOKIE[CABIT_REMEMBER_COOKIE]);
        return;
    }
    if ($bound === null) {
        session_regenerate_id(true);
        $_SESSION = ['admin_id' => (int) $admin['id'], 'admin_username' => $admin['username'], 'device_digest' => $digest];
    }
}
