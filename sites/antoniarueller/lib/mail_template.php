<?php
declare(strict_types=1);

/**
 * Einheitliche Gestaltung aller Mails der Website: Kopfband in Petrol (Palette der Seite) mit Namen und rotem REC-Punkt,
 * helles Papier, ruhige Typografie. Nur Text und Farbe, keine Bilder, kein Tracking. Jede Mail geht als Text- und
 * HTML-Fassung heraus (multipart/alternative).
 *
 * Aufbau $o: section (Beschriftung im Kopfband), heading, paras[] (Absätze), code (großer Code), rows[Beschriftung => Wert],
 * button [Beschriftung, Adresse], note (kleiner Hinweis), footer.
 */

/** Name im Kopfband und in der Fußzeile. */
function mail_brand(): string
{
    try {
        $h = setting('hero');
        $n = trim(trim((string)($h['first'] ?? '')) . ' ' . trim((string)($h['last'] ?? '')));
        if ($n !== '') {
            return $n;
        }
    } catch (Throwable $e) {
        // Standard unten
    }
    return 'Antonia Rüller';
}

/** Farben der gewählten Palette (für die HTML-Fassung). */
function mail_colors(): array
{
    try {
        return palette_tokens(palette_base(setting('colors')));
    } catch (Throwable $e) {
        return palette_tokens(palette_presets()['standard'][2]);
    }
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
    if (!empty($o['button'])) {
        $t[] = $o['button'][0] . ":\n" . $o['button'][1];
    }
    if (!empty($o['note'])) {
        $t[] = (string)$o['note'];
    }
    $t[] = '-- ' . mail_brand() . ' · ' . (string)($o['footer'] ?? 'Diese Mail wurde automatisch von der Verwaltung versendet.');
    return implode("\n\n", $t) . "\n";
}

/** HTML-Fassung (Tabellenaufbau mit Inline-Stilen, damit sie in allen Mail-Programmen gleich aussieht). */
function mail_layout_html(array $o): string
{
    $c = mail_colors();
    $h = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $serif = "Georgia,'Times New Roman',serif";
    $sans = "Arial,Helvetica,sans-serif";
    $mono = "'Courier New',Courier,monospace";
    $body = '';
    if (!empty($o['heading'])) {
        $body .= '<h1 style="margin:0 0 16px;font:400 26px/1.2 ' . $serif . ';color:' . $c['ink'] . '">' . $h((string)$o['heading']) . '</h1>';
    }
    foreach ((array)($o['paras'] ?? []) as $p) {
        $body .= '<p style="margin:0 0 14px;font:15px/1.6 ' . $sans . ';color:' . $c['body'] . '">' . nl2br($h((string)$p)) . '</p>';
    }
    if (!empty($o['code'])) {
        $body .= '<div style="background:#ffffff;border:1px solid ' . $c['line'] . ';border-left:4px solid ' . $c['teal'] . ';padding:18px 20px;margin:18px 0;font:700 30px/1 ' . $mono . ';letter-spacing:4px;color:' . $c['ink'] . '">' . $h((string)$o['code']) . '</div>';
    }
    if (!empty($o['rows'])) {
        $body .= '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 14px;border-collapse:collapse">';
        foreach ($o['rows'] as $k => $v) {
            $body .= '<tr><td style="padding:3px 14px 3px 0;font:11px/1.5 ' . $mono . ';letter-spacing:1.5px;text-transform:uppercase;color:' . $c['mute'] . ';vertical-align:top;white-space:nowrap">' . $h((string)$k) . '</td><td style="padding:3px 0;font:15px/1.5 ' . $sans . ';color:' . $c['ink'] . '">' . $h((string)$v) . '</td></tr>';
        }
        $body .= '</table>';
    }
    if (!empty($o['button'])) {
        $body .= '<p style="margin:20px 0"><a href="' . $h((string)$o['button'][1]) . '" style="display:inline-block;background:' . $c['teal'] . ';color:#ffffff;text-decoration:none;font:700 13px/1 ' . $mono . ';letter-spacing:1.2px;text-transform:uppercase;padding:14px 22px">' . $h((string)$o['button'][0]) . ' &rarr;</a></p>'
            . '<p style="margin:0 0 14px;font:12px/1.5 ' . $sans . ';color:' . $c['mute'] . ';word-break:break-all">' . $h((string)$o['button'][1]) . '</p>';
    }
    if (!empty($o['note'])) {
        $body .= '<p style="margin:18px 0 0;padding-top:14px;border-top:1px solid ' . $c['line'] . ';font:13px/1.55 ' . $sans . ';color:' . $c['mute'] . '">' . nl2br($h((string)$o['note'])) . '</p>';
    }
    $section = (string)($o['section'] ?? 'Verwaltung');
    $footer = (string)($o['footer'] ?? 'Diese Mail wurde automatisch von der Verwaltung versendet.');
    $name = mail_brand();
    return '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><title>' . $h((string)($o['heading'] ?? $name)) . '</title></head>'
        . '<body style="margin:0;padding:0;background:' . $c['sand'] . '"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . $c['sand'] . '"><tr><td align="center" style="padding:28px 12px">'
        . '<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="width:100%;max-width:560px;background:' . $c['paper'] . ';border:1px solid ' . $c['line'] . '">'
        . '<tr><td style="background:' . $c['teal'] . ';padding:20px 28px"><span style="font:400 22px/1.2 ' . $serif . ';color:#ffffff">' . $h($name) . '</span>'
        . '<br><span style="font:11px/2 ' . $mono . ';letter-spacing:2px;text-transform:uppercase;color:' . $c['mint'] . '"><span style="color:' . $c['rec'] . '">&#9679;</span> REC &nbsp;' . $h($section) . '</span></td></tr>'
        . '<tr><td style="padding:30px 28px 26px">' . $body . '</td></tr>'
        . '<tr><td style="padding:16px 28px;border-top:1px solid ' . $c['line'] . ';background:' . $c['sand2'] . ';font:12px/1.5 ' . $sans . ';color:' . $c['mute'] . '">' . $h($name) . ' &middot; ' . $h($footer) . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}

/** Verschickt eine gestaltete Mail (Text und HTML). Rückgabe true bei Erfolg. */
function send_styled_mail(string $to, string $subject, array $o, array $attachments = []): bool
{
    return send_mail($to, $subject, mail_layout_text($o), $attachments, mail_layout_html($o));
}
