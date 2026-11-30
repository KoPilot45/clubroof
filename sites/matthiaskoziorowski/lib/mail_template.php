<?php
declare(strict_types=1);

/**
 * Einheitliche Gestaltung aller Mails der Website (Entwurf B): dunkles Kopfband mit Namen, helles Papier, goldene Akzente.
 * Nur Text und Farbe, keine Bilder. Jede Mail geht als Text- UND HTML-Fassung raus (multipart/alternative).
 *
 * Aufbau $o: section (Beschriftung im Kopfband), heading, paras[] (Absätze), code (großer Code), rows[Beschriftung => Wert],
 * message (Nachrichtentext im Kasten), button [Beschriftung, Adresse], note (kleiner Hinweis), footer.
 */

function mail_site_base(): string
{
    $base = rtrim((string)cfg('site_url'), '/');
    if ($base === '') {
        $base = (is_https() ? 'https' : 'http') . '://' . preg_replace('~[^A-Za-z0-9.:-]~', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')) . AR_BASE;
    }
    return $base;
}

function mail_brand(): string
{
    try {
        $f = setting('footer');
        $first = trim((string)($f['first'] ?? ''));
        $last = trim((string)($f['last'] ?? ''));
        if ($last !== '') {
            return ($first !== '' ? mb_substr($first, 0, 1) . '. ' : '') . $last;
        }
    } catch (Throwable $e) {
    }
    return 'M. Koziorowski';
}

/** Textfassung zur Mail. */
function mail_layout_text(array $o): string
{
    $t = [];
    if (!empty($o['heading'])) {
        $t[] = mb_strtoupper((string)$o['heading']);
    }
    foreach ((array)($o['paras'] ?? []) as $p) {
        $t[] = (string)$p;
    }
    if (!empty($o['code'])) {
        $t[] = '    ' . $o['code'];
    }
    if (!empty($o['rows'])) {
        $r = [];
        foreach ($o['rows'] as $k => $v) {
            $r[] = $k . ': ' . $v;
        }
        $t[] = implode("\n", $r);
    }
    if (!empty($o['message'])) {
        $t[] = "----------------------------------------\n" . $o['message'] . "\n----------------------------------------";
    }
    if (!empty($o['button'])) {
        $t[] = $o['button'][0] . ":\n" . $o['button'][1];
    }
    if (!empty($o['note'])) {
        $t[] = (string)$o['note'];
    }
    $t[] = '-- ' . mail_brand() . ' · ' . (string)($o['footer'] ?? 'Diese Mail wurde automatisch versendet.');
    return implode("\n\n", $t) . "\n";
}

/** HTML-Fassung (Tabellenaufbau mit Inline-Stilen, damit sie in allen Mail-Programmen gleich aussieht). */
function mail_layout_html(array $o): string
{
    $h = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $serif = "Georgia,'Times New Roman',serif";
    $sans = "Arial,Helvetica,sans-serif";
    $body = '';
    if (!empty($o['heading'])) {
        $body .= '<h1 style="margin:0 0 14px;font:400 26px/1.2 ' . $serif . ';color:#1c1a17">' . $h((string)$o['heading']) . '</h1>';
    }
    foreach ((array)($o['paras'] ?? []) as $p) {
        $body .= '<p style="margin:0 0 14px;font:15px/1.6 ' . $sans . ';color:#1c1a17">' . nl2br($h((string)$p)) . '</p>';
    }
    if (!empty($o['code'])) {
        $body .= '<div style="background:#ffffff;border:1px solid #d9d5cb;border-left:4px solid #c8a46a;padding:18px 20px;margin:18px 0;font:600 30px/1 \'Courier New\',monospace;letter-spacing:4px;color:#1c1a17">' . $h((string)$o['code']) . '</div>';
    }
    if (!empty($o['rows'])) {
        $body .= '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 14px;border-collapse:collapse">';
        foreach ($o['rows'] as $k => $v) {
            $body .= '<tr><td style="padding:3px 12px 3px 0;font:11px/1.5 ' . $sans . ';letter-spacing:1.5px;text-transform:uppercase;color:#6a655c;vertical-align:top;white-space:nowrap">' . $h((string)$k) . '</td><td style="padding:3px 0;font:14px/1.5 ' . $sans . ';color:#1c1a17">' . $h((string)$v) . '</td></tr>';
        }
        $body .= '</table>';
    }
    if (!empty($o['message'])) {
        $body .= '<div style="background:#ffffff;border:1px solid #d9d5cb;padding:14px 16px;margin:16px 0;font:15px/1.6 ' . $sans . ';color:#1c1a17">' . nl2br($h((string)$o['message'])) . '</div>';
    }
    if (!empty($o['button'])) {
        $body .= '<p style="margin:18px 0 6px"><a href="' . $h((string)$o['button'][1]) . '" style="display:inline-block;background:#0e0d0c;color:#f1ece2;padding:12px 22px;text-decoration:none;font:12px ' . $sans . ';letter-spacing:2px;text-transform:uppercase">' . $h((string)$o['button'][0]) . '</a></p>';
    }
    if (!empty($o['note'])) {
        $body .= '<p style="margin:16px 0 0;font:13px/1.5 ' . $sans . ';color:#6a655c">' . nl2br($h((string)$o['note'])) . '</p>';
    }
    $brand = $h(mail_brand());
    $section = $h((string)($o['section'] ?? 'Verwaltung'));
    $footer = $h((string)($o['footer'] ?? 'Diese Mail wurde automatisch versendet.'));
    return '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><title>' . $h((string)($o['heading'] ?? '')) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#e9e6df">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#e9e6df"><tr><td align="center" style="padding:24px 12px">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#f3f2ee">'
        . '<tr><td style="background:#0e0d0c;padding:18px 28px"><span style="font:italic 22px ' . $serif . ';color:#f1ece2">' . $brand . '</span><span style="font:11px ' . $sans . ';letter-spacing:3px;text-transform:uppercase;color:#c8a46a;margin-left:12px">' . $section . '</span></td></tr>'
        . '<tr><td style="padding:28px">' . $body . '</td></tr>'
        . '<tr><td style="padding:16px 28px;border-top:1px solid #d9d5cb;font:12px/1.5 ' . $sans . ';color:#6a655c">' . $footer . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}

/** Verschickt eine Mail im einheitlichen Stil (Text- und HTML-Fassung). */
function send_styled_mail(string $to, string $subject, array $layout, string $replyTo = ''): bool
{
    return send_mail($to, $subject, mail_layout_text($layout), [], $replyTo, mail_layout_html($layout));
}
