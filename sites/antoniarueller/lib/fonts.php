<?php
declare(strict_types=1);

/**
 * Schriften der Seite: je Rolle (Überschrift in Großbuchstaben, Serifenschrift, Fließtext, Beschriftungen) die jetzige Schrift
 * plus drei Alternativen, alle selbst gehostet (SIL Open Font License). Auf der Seite werden nur die gewählten Schriften geladen:
 * Es steht nur deren @font-face im Quelltext, und nur die wichtigsten Dateien werden vorab geladen.
 *
 * Eintrag: Schlüssel => [Name, CSS-Familie, Ersatzschrift, Charakter, Schnitte [Dicke, Stil, Dateiname, (deklarierte Dicke)]]
 */
const FONT_LATIN = 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD';
const FONT_LATIN_EXT = 'U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF';

function font_catalog(): array
{
    return [
        'display' => ['franklin' => ['Libre Franklin', 'Libre Franklin', 'system-ui, sans-serif', 'Grotesk für Abschnittstitel und große Beschriftungen', [['300 800', 'normal', 'libre-franklin']]]],
        'serif' => ['caslon' => ['Libre Caslon Text', 'Libre Caslon Text', 'Georgia, serif', 'Klassische Serife für Namen, Titel und Fließtext', [[400, 'normal', 'libre-caslon-text'], [400, 'italic', 'libre-caslon-text'], [700, 'normal', 'libre-caslon-text']]]],
        'sans' => ['caslon' => ['Libre Caslon Text', 'Libre Caslon Text', 'Georgia, serif', 'Fließtext', [[400, 'normal', 'libre-caslon-text'], [400, 'italic', 'libre-caslon-text'], [700, 'normal', 'libre-caslon-text']]]],
        'mono' => ['franklin' => ['Libre Franklin', 'Libre Franklin', 'system-ui, sans-serif', 'Beschriftungen, Knöpfe, Zeiträume', [['300 800', 'normal', 'libre-franklin']]]],
    ];
}

/** Rollen: Schlüssel der Einstellung => [Rolle, Bezeichnung im Backend, CSS-Variable, Beispieltext] */
function font_roles(): array
{
    return [
        'font_display' => ['display', 'Große Überschriften (Großbuchstaben)', '--anton', 'ANTONIA RÜLLER'],
        'font_serif' => ['serif', 'Titel und Hervorhebungen (Serifenschrift)', '--serif', 'Journalistin aus Bremen'],
        'font_sans' => ['sans', 'Fließtext und Knöpfe', '--sans', 'Recherche und dokumentarisches Erzählen für Radio, Podcast und Bewegtbild.'],
        'font_mono' => ['mono', 'Beschriftungen (REC-Zeilen, Zeiträume)', '--mono', 'REC 03 — LEBENSLAUF · 2015 — HEUTE'],
    ];
}

/** Optionen einer Rolle für die Auswahl: Schlüssel => Name. */
function font_options(string $role): array
{
    return array_map(fn($f) => $f[0], font_catalog()[$role]);
}

function font_default(string $role): string
{
    return (string)array_key_first(font_catalog()[$role]);
}

/** Schriftgrößen: drei Voreinstellungen, je Faktor für Großschrift, Titel und Fließtext. Beschriftungen bleiben bei mindestens 12 px. */
function size_presets(): array
{
    return [
        'kompakt' => ['Kompakt', 'Etwas kleiner und dichter', ['d' => 0.86, 't' => 0.9, 'b' => 0.95]],
        'standard' => ['Standard', 'So, wie die Seite jetzt aussieht', ['d' => 1.0, 't' => 1.0, 'b' => 1.0]],
        'gross' => ['Groß', 'Größer und luftiger, gut lesbar', ['d' => 1.12, 't' => 1.1, 'b' => 1.08]],
    ];
}

/** @font-face-Regeln für die angegebenen Schriften (Rolle => Schlüssel); $base = Adresse des Ordners „fonts“. */
function font_faces_css(array $keys, string $base = 'fonts'): string
{
    $cat = font_catalog();
    $css = '';
    $done = [];
    foreach ($keys as $role => $key) {
        $f = $cat[$role][$key] ?? null;
        if (!$f || isset($done[$f[1]])) {
            continue;
        }
        $done[$f[1]] = true;
        foreach ($f[4] as $face) {
            [$w, $st, $file] = $face;
            foreach (['latin' => FONT_LATIN, 'latin-ext' => FONT_LATIN_EXT] as $sub => $range) {
                // „cormorant-garamond-500“: der Dateiname trägt die tatsächliche Dicke, die Datei heißt …-latin-500-…
                $name = preg_match('~^(.+)-(\d{3})$~', $file, $m) ? $m[1] . '-' . $sub . '-' . $m[2] . '-' . $st : $file . '-' . $sub . '-' . (is_string($w) ? 'wght' : $w) . '-' . $st;
                $css .= "@font-face{font-family:'" . $f[1] . "';font-style:" . $st . ';font-weight:' . $w . ';font-display:swap;src:url(' . $base . '/' . $name . '.woff2) format(\'woff2\');unicode-range:' . $range . "}\n";
            }
        }
    }
    return $css;
}

/** Gewählte Schriften aus den Einstellungen (ungültige Werte fallen auf die Standardschrift zurück). */
function chosen_fonts(array $typo): array
{
    $out = [];
    foreach (font_roles() as $key => [$role]) {
        $v = (string)($typo[$key] ?? '');
        $out[$role] = isset(font_catalog()[$role][$v]) ? $v : font_default($role);
    }
    return $out;
}

/** Kopfzeilen-Teil für die Seite: Vorab-Laden der wichtigsten Dateien, @font-face nur der gewählten Schriften, Variablen für Schrift und Größe. */
function font_head(array $typo): string
{
    $ch = chosen_fonts($typo);
    $cat = font_catalog();
    $base = AR_BASE . '/assets/fonts';
    $out = '';
    // Vorab laden: Großschrift, Serif (kursiv, falls vorhanden) und Fließtext, jeweils der lateinische Schnitt
    $seen = [];
    foreach (['display' => 0, 'sans' => 0] as $role => $idx) {
        $faces = $cat[$role][$ch[$role]][4];
        $face = $faces[min($idx, count($faces) - 1)];
        [$w, $st, $file] = $face;
        $name = preg_match('~^(.+)-(\d{3})$~', $file, $m) ? $m[1] . '-latin-' . $m[2] . '-' . $st : $file . '-latin-' . (is_string($w) ? 'wght' : $w) . '-' . $st;
        if (!isset($seen[$name])) {
            $seen[$name] = true;
            $out .= '<link rel="preload" href="' . $base . '/' . $name . '.woff2" as="font" type="font/woff2" crossorigin>' . "\n";
        }
    }
    $vars = '';
    foreach (font_roles() as [$role, , $var]) {
        $f = $cat[$role][$ch[$role]];
        $vars .= $var . ":'" . $f[1] . "'," . $f[2] . ';';
    }
    $sz = size_presets();
    $preset = (string)($typo['size_preset'] ?? 'standard');
    $k = ($sz[$preset] ?? $sz['standard'])[2];
    $vars .= '--fs-d:' . $k['d'] . ';--fs-t:' . $k['t'] . ';--fs-b:' . $k['b'] . ';';
    return $out . '<style>' . font_faces_css($ch, $base) . ':root{' . $vars . "}</style>\n";
}
