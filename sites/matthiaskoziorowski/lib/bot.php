<?php
declare(strict_types=1);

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

function bot_verify(int $maxAge = 1800): bool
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
    if ($age < 1 || $age > $maxAge) {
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
