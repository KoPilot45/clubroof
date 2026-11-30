<?php
declare(strict_types=1);

require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/reset.php';

const AR_COOKIE = 'ar_admin';

function find_user(string $email): ?array
{
    $r = q('SELECT * FROM ar_users WHERE email = ?', [strtolower(trim($email))])->fetch();
    return $r ?: null;
}

/** Schritt 1: Code anfordern. Antwort nach außen immer gleich (verrät nicht, ob die Adresse existiert). */
function login_request(string $email): void
{
    $email = strtolower(trim($email));
    if (login_lock_remaining($email) > 0) {
        return;
    }
    $ipb = 'ip:' . hmac(client_ip());
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || throttle_count($ipb, 3600) >= 12) {
        usleep(random_int(200000, 500000));
        return;
    }
    throttle_hit($ipb);
    $user = find_user($email);
    if (!$user) {
        usleep(random_int(300000, 700000));
        return;
    }
    $eb = 'mail:' . hmac($email);
    if (throttle_count($eb, 600) >= 3) {
        return;
    }
    throttle_hit($eb);
    $code = str_pad((string)random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
    q('UPDATE ar_login_codes SET used = 1 WHERE email = ?', [$email]);
    q('INSERT INTO ar_login_codes (email, code_hash, expires, created_at) VALUES (?,?,?,?)', [$email, hmac($email . '|' . $code), time() + 60 * (int)cfg('code_valid_minutes', 10), time()]);
    $min = (int)cfg('code_valid_minutes', 10);
    $pretty = substr($code, 0, 4) . ' ' . substr($code, 4);
    $ok = send_mail($email, 'Dein Anmeldecode: ' . $pretty,
        "Hallo" . ($user['name'] ? ' ' . $user['name'] : '') . ",\n\n" .
        "dein Anmeldecode für die Verwaltung von matthiaskoziorowski.de lautet:\n\n    $pretty\n\n" .
        "Er ist $min Minuten gültig und kann nur einmal verwendet werden.\n" .
        "Wenn du dich nicht anmelden wolltest, ignoriere diese Mail – ohne den Code kann sich niemand anmelden.\n");
    if (!$ok) {
        audit($email, 'login_mail_failed', mail_last_error());
    }
}

/** Schritt 2: Code prüfen, Sitzung anlegen. */
function login_verify(string $email, string $code, string $password = ''): bool
{
    $email = strtolower(trim($email));
    if (login_lock_remaining($email) > 0) {
        return false;
    }
    $code = preg_replace('~\D~', '', $code);
    $fb = 'fail:' . hmac(client_ip());
    if (throttle_count($fb, 3600) >= 20) {
        return false;
    }
    $row = q('SELECT * FROM ar_login_codes WHERE email = ? AND used = 0 AND expires > ? ORDER BY id DESC LIMIT 1', [$email, time()])->fetch();
    $user = find_user($email);
    if (!$row || !$user || strlen($code) !== 8) {
        throttle_hit($fb);
        login_fail($email);
        return false;
    }
    q('UPDATE ar_login_codes SET attempts = attempts + 1 WHERE id = ?', [$row['id']]);
    if ((int)$row['attempts'] + 1 >= 5) {
        q('UPDATE ar_login_codes SET used = 1 WHERE id = ?', [$row['id']]);
    }
    if (!hash_equals((string)$row['code_hash'], hmac($email . '|' . $code))) {
        throttle_hit($fb);
        audit($email, 'login_failed');
        login_fail($email);
        return false;
    }
    if (!empty($user['pw_hash']) && !password_verify($password, (string)$user['pw_hash'])) {
        throttle_hit($fb);
        audit($email, 'login_failed_pw');
        login_fail($email);
        return false;
    }
    q('UPDATE ar_login_codes SET used = 1 WHERE id = ?', [$row['id']]);
    $token = bin2hex(random_bytes(32));
    q('INSERT INTO ar_sessions (token_hash, user_id, csrf, created_at, last_seen, ua_hash, ua_text) VALUES (?,?,?,?,?,?,?)',
        [hmac($token), $user['id'], bin2hex(random_bytes(24)), time(), time(), hmac($_SERVER['HTTP_USER_AGENT'] ?? ''), ua_label((string)($_SERVER['HTTP_USER_AGENT'] ?? ''))]);
    q('UPDATE ar_users SET last_login = ? WHERE id = ?', [time(), $user['id']]);
    set_session_cookie($token, 0);
    audit($email, 'login', ua_label((string)($_SERVER['HTTP_USER_AGENT'] ?? '')));
    require_once __DIR__ . '/backup.php';
    try {
        maybe_backup();
    } catch (Throwable $e) {
        error_log('Backup: ' . $e->getMessage());
    }
    send_mail($email, 'Neue Anmeldung bei der Verwaltung', "Es gab soeben eine Anmeldung bei der Verwaltung von matthiaskoziorowski.de (" . date('d.m.Y H:i') . " Uhr).\nWar das nicht du? Dann bitte sofort melden.\n");
    return true;
}

function set_session_cookie(string $token, int $expires): void
{
    setcookie(AR_COOKIE, $token, [
        'expires' => $expires, 'path' => AR_BASE . '/admin/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Strict',
    ]);
}

function current_user(): ?array
{
    static $u = false;
    if ($u !== false) {
        return $u;
    }
    $u = null;
    $token = $_COOKIE[AR_COOKIE] ?? '';
    if (!is_string($token) || !preg_match('~^[a-f0-9]{64}$~', $token)) {
        return null;
    }
    $s = q('SELECT s.*, u.email, u.name, u.role FROM ar_sessions s JOIN ar_users u ON u.id = s.user_id WHERE s.token_hash = ?', [hmac($token)])->fetch();
    if (!$s) {
        return null;
    }
    $idle = 60 * (int)cfg('session_idle_minutes', 60);
    $max = 3600 * (int)cfg('session_max_hours', 12);
    if (time() - (int)$s['last_seen'] > $idle || time() - (int)$s['created_at'] > $max || !hash_equals((string)$s['ua_hash'], hmac($_SERVER['HTTP_USER_AGENT'] ?? ''))) {
        q('DELETE FROM ar_sessions WHERE token_hash = ?', [hmac($token)]);
        return null;
    }
    if (time() - (int)$s['last_seen'] > 60) {
        q('UPDATE ar_sessions SET last_seen = ? WHERE token_hash = ?', [time(), hmac($token)]);
    }
    return $u = $s;
}

function logout(): void
{
    $token = $_COOKIE[AR_COOKIE] ?? '';
    if (is_string($token) && $token !== '') {
        q('DELETE FROM ar_sessions WHERE token_hash = ?', [hmac($token)]);
    }
    set_session_cookie('', time() - 3600);
}

/** Cross-Site-Schutz für alle POST-Anfragen. */
function check_origin(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }
    $o = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($o !== '' && parse_url($o, PHP_URL_HOST) !== ($_SERVER['HTTP_HOST'] ?? '')) {
        // Host kann einen Port enthalten
        $h = explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0];
        if (parse_url($o, PHP_URL_HOST) !== $h) {
            fatal('Ungültige Herkunft der Anfrage.', 403);
        }
    }
}

function csrf_check(array $user): void
{
    if (!hash_equals((string)$user['csrf'], (string)($_POST['_csrf'] ?? ''))) {
        fatal('Sitzung abgelaufen oder ungültige Anfrage. Bitte Seite neu laden.', 403);
    }
}

function ua_label(string $ua): string
{
    $b = 'Browser';
    foreach (['Edg/' => 'Edge', 'OPR/' => 'Opera', 'Firefox/' => 'Firefox', 'Chrome/' => 'Chrome', 'Safari/' => 'Safari'] as $k => $n) {
        if (str_contains($ua, $k)) {
            $b = $n;
            break;
        }
    }
    $os = 'unbekanntes System';
    foreach (['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS X' => 'Mac', 'Linux' => 'Linux'] as $k => $n) {
        if (str_contains($ua, $k)) {
            $os = $n;
            break;
        }
    }
    return $b . ' auf ' . $os;
}

function current_token_hash(): string
{
    $t = $_COOKIE[AR_COOKIE] ?? '';
    return is_string($t) && $t !== '' ? hmac($t) : '';
}


// ---------- „Ich bin kein Roboter“ (ohne externen Dienst) ----------
// Der Browser löst beim Anhaken eine kleine Rechenaufgabe (Proof of Work, ca. eine Sekunde). Der Server prüft Signatur, Alter,
// Lösung und dass die Aufgabe nur einmal verwendet wird. Programme, die massenhaft Codes anfordern, werden dadurch teuer und langsam.
const BOT_BITS = 14;

function bot_challenge_token(): string
{
    $ts = time();
    $rand = bin2hex(random_bytes(8));
    return $ts . '.' . $rand . '.' . substr(hmac('bot|' . $ts . '|' . $rand), 0, 32);
}

function bot_check_html(): string
{
    return '<div class="bot" data-bot data-bits="' . BOT_BITS . '"><label class="bot-l"><input type="checkbox" data-bot-cb> <span>Ich bin kein Roboter</span></label>'
        . '<span class="bot-s" data-bot-state role="status" aria-live="polite"></span>'
        . '<input type="hidden" name="bot_t" value="' . e(bot_challenge_token()) . '"><input type="hidden" name="bot_n" value="">'
        . '<noscript><span class="bot-ns">Für die Anmeldung wird JavaScript benötigt.</span></noscript></div>';
}

function bot_verify(): bool
{
    $t = (string)($_POST['bot_t'] ?? '');
    $n = (string)($_POST['bot_n'] ?? '');
    if (!preg_match('~^(\d{9,11})\.([a-f0-9]{16})\.([a-f0-9]{32})$~', $t, $m) || !preg_match('~^\d{1,10}$~', $n)) {
        return false;
    }
    if (!hash_equals(substr(hmac('bot|' . $m[1] . '|' . $m[2]), 0, 32), $m[3])) {
        return false;
    }
    $age = time() - (int)$m[1];
    if ($age < 1 || $age > 1800) {
        return false;
    }
    $h = hash('sha256', $t . ':' . $n, true);
    if (ord($h[0]) !== 0 || (ord($h[1]) >> (16 - BOT_BITS)) !== 0) {
        return false;
    }
    $bucket = 'bot:' . $m[3];
    if (throttle_count($bucket, 1800) > 0) {
        return false; // Aufgabe schon benutzt
    }
    throttle_hit($bucket);
    return true;
}
