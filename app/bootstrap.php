<?php
declare(strict_types=1);

function db(): PDO {
    static $db;
    if (!$db) {
        $config = require __DIR__ . '/config.php';
        $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if (!empty($config['ssl'])) {
            $ca = $config['ssl_ca'] ?? '';
            if ($ca === '') {
                foreach (['/etc/pki/tls/certs/ca-bundle.crt','/etc/ssl/certs/ca-certificates.crt','/etc/ssl/cert.pem'] as $candidate) {
                    if (is_file($candidate)) { $ca = $candidate; break; }
                }
            }
            if ($ca !== '') $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
        $db = new PDO($dsn, $config['user'], $config['password'], $options);
        $db->exec("SET time_zone = '+00:00'");
    }
    return $db;
}
function query(string $sql, array $params = []): PDOStatement {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
function rows(string $sql, array $params = []): array { return query($sql, $params)->fetchAll(); }
function row(string $sql, array $params = []): ?array { return query($sql, $params)->fetch() ?: null; }
function atomic(callable $operation): mixed {
    db()->beginTransaction();
    try {
        $result = $operation();
        db()->commit();
        return $result;
    } catch (Throwable $error) {
        db()->rollBack();
        throw $error;
    }
}
function h(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function input(string $key, array $source = []): string {
    $value = $source[$key] ?? '';
    return is_string($value) ? $value : '';
}
function requestId(string $name = 'id'): int { return max(0, (int) input($name, $_GET)); }
function settings(): array {
    return array_column(rows('SELECT setting_key, setting_value FROM site_settings'), 'setting_value', 'setting_key');
}
function setSetting(string $key, string $value): void {
    query('INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$key, $value]);
}
function sessionReady(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('XYPortfolio');
    session_set_cookie_params([
        'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}
function csrf(): string {
    $key = appKey();
    if ($key !== '') {
        $time = (string)time();
        return $time . '.' . hash_hmac('sha256', 'csrf|' . $time, $key);
    }
    sessionReady();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function csrfValid(): bool {
    $token = input('csrf', $_POST);
    $key = appKey();
    if ($key !== '') {
        [$time,$mac] = array_pad(explode('.', $token, 2), 2, '');
        $age = time() - (int)$time;
        return ctype_digit($time) && $age >= 0 && $age < 7200
            && hash_equals(hash_hmac('sha256', 'csrf|' . $time, $key), $mac);
    }
    return hash_equals(csrf(), $token);
}
function appKey(): string { return (string)getenv('PORTFOLIO_APP_KEY'); }
function contactCsrfKey(): string {
    $key = appKey();
    if ($key === '') $key = (string)(require __DIR__ . '/config.php')['password'];
    if ($key === '') throw new RuntimeException('Set PORTFOLIO_APP_KEY for the contact form.');
    return hash('sha256', $key, true);
}
function validContactCsrf(string $token): bool {
    if (!preg_match('/^(\d{10})\.([a-f0-9]{32})\.([a-f0-9]{64})$/D', $token, $parts)) return false;
    $issued = (int)$parts[1];
    if ($issued > time() + 60 || $issued < time() - 7200) return false;
    return hash_equals(hash_hmac('sha256', $parts[1] . '.' . $parts[2], contactCsrfKey()), $parts[3]);
}
function contactCsrf(): string {
    $token = input('XYContactCsrf', $_COOKIE);
    if (!validContactCsrf($token)) {
        $payload = time() . '.' . bin2hex(random_bytes(16));
        $token = $payload . '.' . hash_hmac('sha256', $payload, contactCsrfKey());
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || input('HTTP_X_FORWARDED_PROTO', $_SERVER) === 'https';
    setcookie('XYContactCsrf', $token, [
        'expires'=>time() + 7200, 'path'=>'/', 'secure'=>$https,
        'httponly'=>true, 'samesite'=>'Strict',
    ]);
    return $token;
}
function contactCsrfValid(): bool {
    $cookie = input('XYContactCsrf', $_COOKIE);
    $submitted = input('csrf', $_POST);
    return $cookie !== '' && $submitted !== '' && hash_equals($cookie, $submitted) && validContactCsrf($cookie);
}
function localCmsAccess(): bool {
    if (getenv('PORTFOLIO_CMS_PUBLIC') === '1') return true;
    if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true)) return false;
    if (isset($_SERVER['HTTP_FORWARDED']) || isset($_SERVER['HTTP_X_FORWARDED_FOR']) || isset($_SERVER['HTTP_X_FORWARDED_HOST'])) return false;
    return preg_match('/^(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]{1,5})?$/iD', $_SERVER['HTTP_HOST'] ?? '') === 1;
}
function lockSiteSettings(): void {
    if (!row("SELECT setting_key FROM site_settings WHERE setting_key='site_name' FOR UPDATE")) {
        throw new DomainException('Import the schema and seed SQL files first.');
    }
}
function redirect(string $url): never { header('Location: ' . $url, true, 303); exit; }
function jsonResponse(array $body, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($body, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    exit;
}
function securityHeaders(): void {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' blob:; frame-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
}
function limited(string $bucket, int $maximum, int $seconds): bool {
    $key = hash('sha256', $bucket . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'local'));
    $window = intdiv(time(), $seconds);
    query('INSERT INTO rate_limits (bucket, period, attempts, expires_at) VALUES (?, ?, 1, ?) ON DUPLICATE KEY UPDATE attempts = attempts + 1', [$key, $window, ($window + 1) * $seconds]);
    query('DELETE FROM rate_limits WHERE expires_at < ?', [time() - 3600]);
    return (int) row('SELECT attempts FROM rate_limits WHERE bucket = ? AND period = ?', [$key, $window])['attempts'] > $maximum;
}
function httpUrl(string $value): bool {
    return filter_var($value, FILTER_VALIDATE_URL) !== false
        && in_array(strtolower((string)parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true)
        && parse_url($value, PHP_URL_USER) === null;
}
function destination(string $value): bool { return preg_match('/^#[a-z][a-z0-9-]*$/D', $value) === 1 || httpUrl($value); }
function mediaUrl(mixed $id, bool $download = false): string { return 'media.php?id=' . (int)$id . ($download ? '&amp;download=1' : ''); }
function assetTag(mixed $id, string $alt, string $prefix = '', string $attrs = ''): string {
    return (int)$id > 0 ? '<img src="' . $prefix . mediaUrl($id) . '" alt="' . h($alt) . '" ' . $attrs . '>' : '';
}
function icon(string $name): string {
    $paths = [
        'web' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18m-14-2h.01m3 0h.01"/>',
        'mobile' => '<rect x="7" y="2.5" width="10" height="19" rx="2"/><path d="M11 18h2"/>',
        'desktop' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M12 16v4m-4 0h8"/>',
        'code' => '<path d="m8 6-6 6 6 6m8-12 6 6-6 6M14 3l-4 18"/>',
        'link' => '<path d="m10 14 4-4m-6 7-1 1a3.54 3.54 0 0 1-5-5l4-4a3.54 3.54 0 0 1 5 0m2 6a3.54 3.54 0 0 0 5 0l4-4a3.54 3.54 0 0 0-5-5l-1 1"/>',
        'file' => '<path d="M6 3h8l4 4v14H6zM14 3v5h4m-9 4h6m-6 4h6"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 7 9-7"/>',
    ];
    return '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? $paths['code']) . '</svg>';
}
function initials(string $name): string {
    $words = preg_split('/[\s]+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    return $words ? mb_strtoupper(mb_substr($words[0], 0, 1) . (count($words) > 1 ? mb_substr(end($words), 0, 1) : '')) : 'P';
}
function abortPage(int $status, string $message): never {
    http_response_code($status);
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>' . $status . '</title><h1>' . h($message) . '</h1><p><a href="index.php">Continue</a></p></html>';
    exit;
}
