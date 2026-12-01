<?php
declare(strict_types=1);

require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/bot.php';

/**
 * Kontaktformular ohne Cookies und ohne Rechenaufgabe. Spamschutz:
 *  - unsichtbares Feld „website“ (nur Bots füllen es aus),
 *  - Zeitprüfung: ein Mensch braucht mehr als 4 Sekunden (signierter Zeitstempel, höchstens 48 Stunden alt),
 *  - unsichtbare Rechenaufgabe (Proof of Work): der Browser löst sie beim Absenden, ohne dass der Besucher etwas tun muss;
 *    Programme ohne JavaScript oder mit Massenversand scheitern daran oder werden stark gebremst,
 *  - keine Links im Text, keine doppelten Nachrichten,
 *  - Begrenzung je Gerät (IP nur als Kurzwert für die Zählung) und je Absenderadresse,
 *  - alle Eingaben werden gekürzt und von Zeilenumbrüchen in Kopfzeilen bereinigt.
 * Die Nachricht geht per E-Mail an die Adresse unter „Kontakt“; gespeichert wird sie nicht.
 */

/** Signierter Zeitstempel für das Formular. */
function contact_token(): string
{
    $t = (string)time();
    return $t . '.' . substr(hmac('form|' . $t), 0, 20);
}

/** @return int Alter des Tokens in Sekunden, -1 wenn ungültig */
function contact_token_age(string $token): int
{
    if (!preg_match('~^(\d{9,11})\.([a-f0-9]{20})$~', $token, $m) || !hash_equals(substr(hmac('form|' . $m[1]), 0, 20), $m[2])) {
        return -1;
    }
    return time() - (int)$m[1];
}

/**
 * Verarbeitet das abgeschickte Formular.
 * @return array{sent: bool, error: string, values: array<string, string>}
 */
function contact_handle(array $post): array
{
    $v = [
        'name' => mb_substr(trim((string)($post['name'] ?? '')), 0, 120),
        'email' => mb_substr(trim((string)($post['email'] ?? '')), 0, 160),
        'subject' => mb_substr(trim((string)($post['subject'] ?? '')), 0, 160),
        'message' => mb_substr(trim(str_replace("\r\n", "\n", (string)($post['message'] ?? ''))), 0, 5000),
    ];
    $res = fn(string $err) => ['sent' => false, 'error' => $err, 'values' => $v];

    // Bots: Feld „website“ ausgefüllt oder Formular zu schnell bzw. mit ungültigem Zeitstempel abgeschickt (still ablehnen)
    $age = contact_token_age((string)($post['t'] ?? ''));
    if (trim((string)($post['website'] ?? '')) !== '' || $age < 4 || $age > 172800) {
        usleep(random_int(300000, 800000));
        return ['sent' => true, 'error' => '', 'values' => []];
    }
    // Rechenaufgabe des Browsers (unsichtbar); fehlt sie, ist es meist ein Programm oder JavaScript ist aus
    if (!bot_verify(7200)) {
        return $res('Die Sicherheitsprüfung ist fehlgeschlagen. Bitte Seite neu laden und erneut senden (JavaScript muss aktiviert sein) oder direkt per E-Mail schreiben.');
    }
    if ($v['name'] === '' || $v['subject'] === '' || $v['message'] === '' || $v['email'] === '') {
        return $res('Bitte alle Pflichtfelder ausfüllen.');
    }
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        return $res('Bitte eine gültige E-Mail-Adresse angeben.');
    }
    if (empty($post['privacy'])) {
        return $res('Bitte die Datenschutzerklärung bestätigen.');
    }
    $cs = setting('contact');
    $to = trim((string)($cs['form_to'] ?? '')) !== '' ? trim((string)$cs['form_to']) : trim((string)$cs['email']);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        error_log('Kontaktformular: keine Empfängeradresse eingetragen');
        return $res('Das Senden hat nicht geklappt. Bitte schreiben Sie direkt an die E-Mail-Adresse.');
    }
    // Spam-typisch: viele Links, oder dieselbe Nachricht noch einmal
    if (preg_match('~(https?:|ftp:|www\.|<a\s|\[url|\b[a-z0-9-]{2,}\.(com|net|org|info|biz|ru|cn|xyz|top|shop|online|site|link|click|club|live|app)\b)~i', $v['name'] . ' ' . $v['subject'] . ' ' . $v['message'])) {
        return $res('Links sind im Formular nicht möglich. Bitte ohne Web-Adressen schreiben; Hinweise gern in Worten oder per E-Mail.');
    }
    $dupe = 'contactmsg:' . hmac(strtolower($v['email'] . '|' . $v['message']));
    if (throttle_count($dupe, 86400) > 0) {
        return ['sent' => true, 'error' => '', 'values' => []];
    }
    // Begrenzung: höchstens 5 Nachrichten pro Stunde je Gerät und 3 je Absenderadresse
    $dev = 'contact:' . hmac(client_ip());
    $adr = 'contactmail:' . hmac(strtolower($v['email']));
    if (throttle_count($dev, 3600) >= 5 || throttle_count($adr, 3600) >= 3) {
        return $res('Zu viele Nachrichten. Bitte später erneut versuchen.');
    }
    throttle_hit($dev);
    throttle_hit($adr);
    throttle_hit($dupe);
    $ok = send_styled_mail($to, '[Website] ' . $v['subject'], [
        'section' => 'Kontaktformular', 'heading' => 'Neue Nachricht',
        'rows' => ['Name' => mail_clean($v['name']), 'E-Mail' => mail_clean($v['email']), 'Betreff' => mail_clean($v['subject'])],
        'message' => $v['message'],
        'button' => ['Antworten', 'mailto:' . rawurlencode(mail_clean($v['email'])) . '?subject=' . rawurlencode('Re: ' . mail_clean($v['subject']))],
        'footer' => 'Gesendet am ' . date('d.m.Y, H:i') . ' Uhr über matthiaskoziorowski.de. „Antworten“ in deinem Mail-Programm geht ebenfalls direkt an den Absender.',
    ], $v['email']);
    if (!$ok) {
        error_log('Kontaktformular: Versand fehlgeschlagen (' . mail_last_error() . ')');
        return $res('Das Senden hat nicht geklappt. Bitte schreiben Sie direkt an die E-Mail-Adresse.');
    }
    require_once __DIR__ . '/stats.php';
    stats_count_event('form', 'sent');
    return ['sent' => true, 'error' => '', 'values' => []];
}
